<?php

namespace App\Http\Controllers;

use App\Models\OutlookAdToken;
use Illuminate\Http\Request;
use App\Services\TeamsServiceEmail;

class DmiController extends Controller
{
    /**
     * Test Multi-Tenant DMI Email Sending
     *
     * This demonstrates how to send emails from customer-owned M365 tenants
     */
    public function sendMailTest()
    {
        $emailService = app(TeamsServiceEmail::class);

        // IMPORTANT: Replace with actual customer's tenant ID from your database
        // In production, get this from authenticated customer: auth()->user()->azure_tenant_id
        $customerTenantId = env('TEST_TENANT_ID', 'your-customer-tenant-id-here');

        try {
            // Example 1: Basic DMI Email
            $result = $emailService
                ->forTenant($customerTenantId)
                ->sendEmail(
                    fromEmail: 'test@securitynotice.org', // Must exist in customer's M365
                    // to: 'mdehtesham520@gmail.com',
                    to: 'testing@Simuphish.com',
                    subject: 'Multi-Tenant DMI Test',
                    htmlBody: '<h1>Multi Tenant Mail via Microsoft Graph</h1><p>This email was sent from your M365 tenant!</p>'
                );

            return response()->json([
                'success' => true,
                'message' => 'Email sent successfully via customer tenant',
                'result' => $result
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
                'hint' => 'Make sure you have completed admin consent flow first at /azure/admin-consent'
            ], 500);
        }
    }

    /**
     * Send DMI campaign email with tracking headers
     */
    public function sendCampaignEmail(Request $request)
    {
        // $validated = $request->validate([
        //     'tenant_id' => 'required|string',
        //     'from_email' => 'required|email',
        //     'to_email' => 'required|email',
        //     'subject' => 'required|string|max:255',
        //     'html_body' => 'required|string',
        //     'campaign_id' => 'nullable|string',
        // ]);

        $validated = [
            'tenant_id' => OutlookAdToken::where('is_active', true)->first()->tenant_id,
            'from_email' => 'test@securitynotice.org',
            'to_email' => 'testing@Simuphish.com',
            'subject' => 'Multi-Tenant DMI Test',
            'html_body' => '<h1>Multi Tenant Mail via Microsoft Graph</h1><p>This email was sent from your M365 tenant!</p>',
            'campaign_id' => 'test-campaign-001',
        ];

        $emailService = app(TeamsServiceEmail::class);

        try {
            $result = $emailService
                ->forTenant($validated['tenant_id'])
                ->sendEmail(
                    fromEmail: $validated['from_email'],
                    to: $validated['to_email'],
                    subject: $validated['subject'],
                    htmlBody: $validated['html_body'],
                    options: [
                        'campaign_id' => $validated['campaign_id'] ?? uniqid('campaign-'),
                        'headers' => [
                            'X-DMI-Campaign-ID' => $validated['campaign_id'] ?? uniqid('dmi-'),
                            'X-Phishing-Test' => 'true',
                        ],
                        'save_to_sent' => false, // Don't clutter sent items
                        'importance' => 'normal'
                    ]
                );

            return response()->json($result);

        } catch (\Exception $e) {
            return response()->json([
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Send bulk emails to multiple recipients
     */
    public function sendBulkEmails(Request $request)
    {
        $validated = $request->validate([
            'tenant_id' => 'required|string',
            'from_email' => 'required|email',
            'recipients' => 'required|array',
            'recipients.*' => 'email',
            'subject' => 'required|string',
            'html_body' => 'required|string',
        ]);

        $emailService = app(TeamsServiceEmail::class);
        $results = [];

        foreach ($validated['recipients'] as $recipient) {
            try {
                $result = $emailService
                    ->forTenant($validated['tenant_id'])
                    ->sendEmail(
                        fromEmail: $validated['from_email'],
                        to: $recipient,
                        subject: $validated['subject'],
                        htmlBody: $validated['html_body'],
                        options: [
                            'headers' => [
                                'X-Bulk-Email-ID' => uniqid('bulk-'),
                            ]
                        ]
                    );

                $results[] = [
                    'recipient' => $recipient,
                    'status' => 'sent',
                    'result' => $result
                ];

            } catch (\Exception $e) {
                $results[] = [
                    'recipient' => $recipient,
                    'status' => 'failed',
                    'error' => $e->getMessage()
                ];
            }

            // Rate limiting - avoid Microsoft throttling
            usleep(100000); // 100ms delay between emails
        }

        return response()->json([
            'total' => count($validated['recipients']),
            'results' => $results
        ]);
    }

    /**
     * Get available sender addresses from customer's tenant
     */
    public function getAvailableSenders(Request $request)
    {
        $validated = $request->validate([
            'tenant_id' => 'required|string',
        ]);

        $emailService = app(TeamsServiceEmail::class);

        try {
            $mailboxes = $emailService
                ->forTenant($validated['tenant_id'])
                ->listMailboxes(100);

            $senders = array_map(function($mailbox) {
                return [
                    'email' => $mailbox['mail'] ?? $mailbox['userPrincipalName'],
                    'name' => $mailbox['displayName'],
                ];
            }, $mailboxes);

            return response()->json([
                'senders' => $senders
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'error' => $e->getMessage()
            ], 500);
        }
    }
}

