<?php
namespace App\Services;

use App\Models\OutlookAdToken;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class TeamsServiceEmail
{
    private $currentTenantId;

    /**
     * Set the tenant context for subsequent operations
     *
     * @param string $tenantId Customer's Azure AD Tenant ID
     * @return self
     */
    public function forTenant(string $tenantId): self
    {
        $this->currentTenantId = $tenantId;
        return $this;
    }

    /**
     * Get valid access token for the current tenant
     * Automatically refreshes if expired
     *
     * @return string
     * @throws \Exception
     */
    public function getAccessToken(): string
    {
        if (!$this->currentTenantId) {
            throw new \Exception('Tenant ID not set. Call forTenant() first.');
        }

        $tokenRecord = OutlookAdToken::where('tenant_id', $this->currentTenantId)
            ->where('is_active', true)
            ->first();

        if (!$tokenRecord) {
            throw new \Exception("No active token found for tenant: {$this->currentTenantId}");
        }

        // Check if token is expired or will expire in next 5 minutes
        if (now()->addMinutes(5)->greaterThan($tokenRecord->expires_at)) {
            Log::info('Token expired or expiring soon, refreshing', [
                'tenant_id' => $this->currentTenantId,
            ]);
            return $this->refreshAccessToken($tokenRecord);
        }

        return $tokenRecord->access_token;
    }

    /**
     * Refresh access token using client credentials (application permissions)
     *
     * @param OutlookAdToken $tokenRecord
     * @return string New access token
     * @throws \Exception
     */
    private function refreshAccessToken(OutlookAdToken $tokenRecord): string
    {
        // Use client credentials flow for application permissions
        $response = Http::asForm()->post(
            "https://login.microsoftonline.com/{$tokenRecord->tenant_id}/oauth2/v2.0/token",
            [
                'client_id' => config('services.microsoft.client_id'),
                'client_secret' => config('services.microsoft.client_secret'),
                'grant_type' => 'client_credentials',
                'scope' => 'https://graph.microsoft.com/.default',
            ]
        );

        if ($response->failed()) {
            Log::error('Token refresh failed', [
                'tenant_id' => $tokenRecord->tenant_id,
                'error' => $response->body(),
            ]);
            throw new \Exception('Failed to refresh access token: ' . $response->body());
        }

        $data = $response->json();

        // Update token in database (client credentials doesn't return refresh token)
        $tokenRecord->update([
            'access_token' => $data['access_token'],
            'expires_at' => now()->addSeconds($data['expires_in']),
        ]);

        Log::info('Token refreshed successfully', [
            'tenant_id' => $tokenRecord->tenant_id,
        ]);

        return $data['access_token'];
    }

    /**
     * Send email using Microsoft Graph API from customer's tenant
     *
     * @param string $fromEmail Sender email (must exist in customer's M365 tenant)
     * @param string|array $to Recipient email(s)
     * @param string $subject Email subject
     * @param string $htmlBody Email body (HTML)
     * @param array $options Additional options (cc, bcc, attachments, etc.)
     * @return array Response from Graph API
     * @throws \Exception
     */
    public function sendEmail(string $fromEmail, $to, string $subject, string $htmlBody, array $options = []): array
    {
        $token = $this->getAccessToken();

        // Prepare recipients
        $toRecipients = is_array($to)
            ? array_map(fn($email) => ['emailAddress' => ['address' => $email]], $to)
            : [['emailAddress' => ['address' => $to]]];

        $message = [
            'subject' => $subject,
            'body' => [
                'contentType' => 'HTML',
                'content' => $htmlBody,
            ],
            'toRecipients' => $toRecipients,
        ];

        // Add CC recipients
        if (!empty($options['cc'])) {
            $message['ccRecipients'] = is_array($options['cc'])
                ? array_map(fn($email) => ['emailAddress' => ['address' => $email]], $options['cc'])
                : [['emailAddress' => ['address' => $options['cc']]]];
        }

        // Add BCC recipients
        if (!empty($options['bcc'])) {
            $message['bccRecipients'] = is_array($options['bcc'])
                ? array_map(fn($email) => ['emailAddress' => ['address' => $email]], $options['bcc'])
                : [['emailAddress' => ['address' => $options['bcc']]]];
        }

        // Add custom headers
        if (!empty($options['headers'])) {
            $message['internetMessageHeaders'] = [];
            foreach ($options['headers'] as $name => $value) {
                $message['internetMessageHeaders'][] = [
                    'name' => $name,
                    'value' => $value,
                ];
            }
        }

        // Add DMI tracking header (like CanIPhish)
        // $message['internetMessageHeaders'][] = [
        //     'name' => 'X-DMI-Campaign-ID',
        //     'value' => $options['campaign_id'] ?? uniqid('dmi-', true),
        // ];

        // Add reply-to
        if (!empty($options['reply_to'])) {
            $message['replyTo'] = [['emailAddress' => ['address' => $options['reply_to']]]];
        }

        // Add importance
        if (!empty($options['importance'])) {
            $message['importance'] = $options['importance']; // low, normal, high
        }

        $payload = [
            'message' => $message,
            'saveToSentItems' => $options['save_to_sent'] ?? false,
        ];

        // Send email via Graph API
        $response = Http::withToken($token)
            ->post("https://graph.microsoft.com/v1.0/users/{$fromEmail}/sendMail", $payload);

        if ($response->failed()) {
            Log::error('Email send failed', [
                'tenant_id' => $this->currentTenantId,
                'from' => $fromEmail,
                'to' => $to,
                'status' => $response->status(),
                'error' => $response->body(),
            ]);

            throw new \Exception('Failed to send email: ' . $response->body());
        }

        Log::info('Email sent successfully', [
            'tenant_id' => $this->currentTenantId,
            'from' => $fromEmail,
            'to' => $to,
            'subject' => $subject,
        ]);

        return [
            'success' => true,
            'message' => 'Email sent successfully',
            'campaign_id' => $options['campaign_id'] ?? null,
        ];
    }

    /**
     * Send email on behalf of another user
     * Requires "Send on behalf" permission configured in M365
     *
     * @param string $mailboxOwner The mailbox to send from
     * @param string $fromDisplay The display "From" address
     * @param string|array $to Recipients
     * @param string $subject Subject
     * @param string $htmlBody HTML body
     * @param array $options Additional options
     * @return array
     */
    public function sendOnBehalf(string $mailboxOwner, string $fromDisplay, $to, string $subject, string $htmlBody, array $options = []): array
    {
        $token = $this->getAccessToken();

        $toRecipients = is_array($to)
            ? array_map(fn($email) => ['emailAddress' => ['address' => $email]], $to)
            : [['emailAddress' => ['address' => $to]]];

        $message = [
            'subject' => $subject,
            'body' => [
                'contentType' => 'HTML',
                'content' => $htmlBody,
            ],
            'from' => [
                'emailAddress' => ['address' => $fromDisplay]
            ],
            'toRecipients' => $toRecipients,
        ];

        // Add custom headers
        if (!empty($options['headers'])) {
            $message['internetMessageHeaders'] = [];
            foreach ($options['headers'] as $name => $value) {
                $message['internetMessageHeaders'][] = [
                    'name' => $name,
                    'value' => $value,
                ];
            }
        }

        $payload = [
            'message' => $message,
            'saveToSentItems' => $options['save_to_sent'] ?? true,
        ];

        $response = Http::withToken($token)
            ->post("https://graph.microsoft.com/v1.0/users/{$mailboxOwner}/sendMail", $payload);

        if ($response->failed()) {
            Log::error('Send on behalf failed', [
                'tenant_id' => $this->currentTenantId,
                'mailbox_owner' => $mailboxOwner,
                'from_display' => $fromDisplay,
                'error' => $response->body(),
            ]);

            throw new \Exception('Failed to send email on behalf: ' . $response->body());
        }

        return [
            'success' => true,
            'message' => 'Email sent on behalf successfully',
        ];
    }

    /**
     * Get user information from Microsoft Graph
     *
     * @param string $userEmail User's email address
     * @return array User information
     */
    public function getUserInfo(string $userEmail): array
    {
        $token = $this->getAccessToken();

        $response = Http::withToken($token)
            ->get("https://graph.microsoft.com/v1.0/users/{$userEmail}");

        if ($response->failed()) {
            throw new \Exception('Failed to get user info: ' . $response->body());
        }

        return $response->json();
    }

    /**
     * List all mailboxes in the tenant
     * Useful for showing available "from" addresses
     *
     * @param int $limit Maximum number of mailboxes to return
     * @return array
     */
    public function listMailboxes(int $limit = 100): array
    {
        $token = $this->getAccessToken();

        $response = Http::withToken($token)
            ->get("https://graph.microsoft.com/v1.0/users?\$top={$limit}&\$select=id,displayName,mail,userPrincipalName");

        if ($response->failed()) {
            throw new \Exception('Failed to list mailboxes: ' . $response->body());
        }

        return $response->json()['value'] ?? [];
    }

    /**
     * Validate that the tenant has proper permissions
     *
     * @return bool
     */
    public function validatePermissions(): bool
    {
        try {
            $token = $this->getAccessToken();

            // Try to access Graph API
            $response = Http::withToken($token)
                ->get('https://graph.microsoft.com/v1.0/me');

            return $response->successful();
        } catch (\Exception $e) {
            Log::error('Permission validation failed', [
                'tenant_id' => $this->currentTenantId,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }
}
