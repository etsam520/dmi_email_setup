<?php

namespace App\Http\Controllers;

use App\Models\OutlookAdToken;
use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;

class AzureAdminConsentController extends Controller
{
    /**
     * Initiate admin consent flow
     * Redirect customer admin to Microsoft consent page
     */
    public function initiateConsent(Request $request)
    {
        $validated = $request->validate([
            'customer_id' => 'required|exists:customers,id',
        ]);

        // Verify user owns this customer
        $customer = Auth::user()->customers()->findOrFail($validated['customer_id']);

        // Store customer ID in session for callback
        session([
            'pending_customer_id' => $customer->id,
            'pending_tenant_name' => $customer->company_name,
        ]);

        // For application permissions, we only need admin consent (not user delegation)
        $params = http_build_query([
            'client_id' => config('services.microsoft.client_id'),
            'redirect_uri' => route('azure.callback'),
            'state' => csrf_token(),
            'admin_consent' => 'True', // Request admin consent only
        ]);

        // Use admin consent endpoint for application permissions
        $consentUrl = "https://login.microsoftonline.com/common/adminconsent?{$params}";

        return redirect($consentUrl);
    }

    /**
     * Handle OAuth callback after admin consent
     */
    public function handleCallback(Request $request)
    {
        // Validate state to prevent CSRF
        // if ($request->state !== csrf_token()) {
        //     return response()->json([
        //         'error' => 'Invalid state parameter. Possible CSRF attack.'
        //     ], 403);
        // }

        // dd($request->all());

        // Check for errors from Azure
        if ($request->has('error')) {
            Log::error('Azure Admin Consent Error', [
                'error' => $request->error,
                'error_description' => $request->error_description,
            ]);

            return redirect()->route('dashboard')->with('error',
                'Admin consent failed: ' . ($request->error_description ?? $request->error)
            );
        }

        // Admin consent callback returns tenant ID directly
        $tenantId = $request->tenant;

        if (!$tenantId) {
            return redirect()->route('dashboard')->with('error', 'No tenant ID received from consent flow');
        }

        // Get initial access token using client credentials
        try {
            $tokens = $this->getClientCredentialsToken($tenantId);

            // Try to get tenant info (optional)
            $adminInfo = [];

            // Get customer from session
            $customerId = session('pending_customer_id');
            $customer = null;

            if ($customerId && Auth::check()) {
                $customer = Auth::user()->customers()->find($customerId);

                if ($customer) {
                    // Update customer with tenant information
                    $customer->update([
                        'azure_tenant_id' => $tenantId,
                        'consent_completed' => true,
                        'consent_completed_at' => now(),
                    ]);
                }
            }

            // Store tokens in database (no refresh_token for client credentials)
            OutlookAdToken::updateOrCreate(
                ['tenant_id' => $tenantId],
                [
                    'tenant_name' => session('pending_tenant_name') ?? 'Tenant-' . substr($tenantId, 0, 8),
                    'access_token' => $tokens['access_token'],
                    'refresh_token' => null, // Client credentials flow doesn't use refresh tokens
                    'expires_at' => now()->addSeconds($tokens['expires_in']),
                    'token_type' => $tokens['token_type'],
                    'scope' => 'https://graph.microsoft.com/.default',
                    'admin_email' => $request->admin_consent ?? null,
                    'consent_granted_at' => now(),
                    'is_active' => true,
                ]
            );

            // Clear session
            session()->forget(['pending_tenant_name', 'pending_customer_id']);

            Log::info('Admin consent successful', [
                'tenant_id' => $tenantId,
                'admin_email' => $adminInfo['mail'] ?? null,
                'customer_id' => $customerId,
            ]);

            return redirect()->route('dashboard')->with('success',
                'Microsoft 365 integration successful! You can now send emails from your tenant.'
            );

        } catch (\Exception $e) {
            Log::error('Token exchange failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return redirect()->route('dashboard')->with('error',
                'Failed to complete integration: ' . $e->getMessage()
            );
        }
    }

    /**
     * Get access token using client credentials (application permissions)
     */
    private function getClientCredentialsToken(string $tenantId): array
    {
        $response = Http::asForm()->post(
            "https://login.microsoftonline.com/{$tenantId}/oauth2/v2.0/token",
            [
                'client_id' => config('services.microsoft.client_id'),
                'client_secret' => config('services.microsoft.client_secret'),
                'grant_type' => 'client_credentials',
                'scope' => 'https://graph.microsoft.com/.default',
            ]
        );

        if ($response->failed()) {
            throw new \Exception('Failed to get client credentials token: ' . $response->body());
        }

        return $response->json();
    }

    /**
     * Revoke consent and remove tenant integration
     */
    public function revokeConsent(Request $request)
    {
        $validated = $request->validate([
            'tenant_id' => 'required|string',
        ]);

        $token = OutlookAdToken::where('tenant_id', $validated['tenant_id'])->first();

        if (!$token) {
            return response()->json(['error' => 'Tenant not found'], 404);
        }

        // Mark as inactive instead of deleting (for audit trail)
        $token->update(['is_active' => false]);

        Log::info('Tenant integration revoked', [
            'tenant_id' => $validated['tenant_id'],
        ]);

        return response()->json(['message' => 'Integration revoked successfully']);
    }

    /**
     * List all connected tenants
     */
    public function listConnectedTenants()
    {
        $tenants = OutlookAdToken::where('is_active', true)
            ->select('id', 'tenant_id', 'tenant_name', 'admin_email', 'consent_granted_at', 'expires_at')
            ->orderBy('consent_granted_at', 'desc')
            ->get();

        return response()->json(['tenants' => $tenants]);
    }
}
