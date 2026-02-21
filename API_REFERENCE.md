# 📚 API Reference - Multi-Tenant DMI

## Authentication

All DMI endpoints should verify tenant ownership to prevent unauthorized access.

```php
// Example middleware
class VerifyTenantOwnership
{
    public function handle($request, Closure $next)
    {
        $tenantId = $request->input('tenant_id');
        $customer = auth()->user();
        
        // Verify this customer owns this tenant
        if ($customer->azure_tenant_id !== $tenantId) {
            abort(403, 'Unauthorized tenant access');
        }
        
        return $next($request);
    }
}
```

---

## Endpoints

### 1. Admin Consent Flow

#### Initiate Admin Consent
```http
GET /azure/admin-consent
```

**Query Parameters:**
- `tenant_name` (optional): Customer company name

**Response:**
Redirects to Microsoft consent page

---

#### Handle OAuth Callback
```http
GET /azure/callback?code={auth_code}&state={csrf_token}
```

Automatically called by Microsoft after consent.

---

#### List Connected Tenants
```http
GET /azure/connected-tenants
```

**Response:**
```json
{
  "tenants": [
    {
      "id": 1,
      "tenant_id": "12345-abcde",
      "tenant_name": "Acme Corp",
      "admin_email": "admin@acme.com",
      "consent_granted_at": "2026-02-20T10:30:00Z",
      "expires_at": "2026-02-20T11:30:00Z"
    }
  ]
}
```

---

#### Revoke Consent
```http
POST /azure/revoke-consent
```

**Request Body:**
```json
{
  "tenant_id": "12345-abcde"
}
```

**Response:**
```json
{
  "message": "Integration revoked successfully"
}
```

---

### 2. Email Sending

#### Send Campaign Email
```http
POST /dmi/send-campaign-email
```

**Request Body:**
```json
{
  "tenant_id": "12345-abcde",
  "from_email": "security@customer.com",
  "to_email": "employee@customer.com",
  "subject": "Security Training",
  "html_body": "<h1>Training Required</h1>",
  "campaign_id": "campaign-001"
}
```

**Response:**
```json
{
  "success": true,
  "message": "Email sent successfully",
  "campaign_id": "campaign-001"
}
```

---

#### Send Bulk Emails
```http
POST /dmi/send-bulk-emails
```

**Request Body:**
```json
{
  "tenant_id": "12345-abcde",
  "from_email": "hr@customer.com",
  "recipients": [
    "employee1@customer.com",
    "employee2@customer.com",
    "employee3@customer.com"
  ],
  "subject": "Company Update",
  "html_body": "<h1>Important Announcement</h1>"
}
```

**Response:**
```json
{
  "total": 3,
  "results": [
    {
      "recipient": "employee1@customer.com",
      "status": "sent",
      "result": { "success": true }
    },
    {
      "recipient": "employee2@customer.com",
      "status": "sent",
      "result": { "success": true }
    },
    {
      "recipient": "employee3@customer.com",
      "status": "failed",
      "error": "User not found"
    }
  ]
}
```

---

#### Get Available Senders
```http
POST /dmi/available-senders
```

**Request Body:**
```json
{
  "tenant_id": "12345-abcde"
}
```

**Response:**
```json
{
  "senders": [
    {
      "email": "user1@customer.com",
      "name": "John Doe"
    },
    {
      "email": "user2@customer.com",
      "name": "Jane Smith"
    }
  ]
}
```

---

## Service API

### TeamsServiceEmail Class

#### Set Tenant Context
```php
$service->forTenant(string $tenantId): self
```

**Example:**
```php
$service = app(TeamsServiceEmail::class);
$service->forTenant('tenant-123');
```

---

#### Send Email
```php
$service->sendEmail(
    string $fromEmail,
    string|array $to,
    string $subject,
    string $htmlBody,
    array $options = []
): array
```

**Parameters:**
- `fromEmail`: Sender's email (must exist in customer's M365)
- `to`: Single recipient or array of recipients
- `subject`: Email subject
- `htmlBody`: HTML content
- `options`: Optional settings

**Options:**
```php
[
    'cc' => 'cc@example.com',              // CC recipients
    'bcc' => ['bcc1@example.com'],         // BCC recipients
    'reply_to' => 'noreply@example.com',   // Reply-to address
    'campaign_id' => 'campaign-123',       // Campaign identifier
    'headers' => [                         // Custom headers
        'X-Custom-Header' => 'value'
    ],
    'save_to_sent' => false,               // Save to sent items
    'importance' => 'high'                 // low, normal, high
]
```

**Example:**
```php
$result = $service
    ->forTenant('tenant-id')
    ->sendEmail(
        fromEmail: 'sender@customer.com',
        to: ['user1@test.com', 'user2@test.com'],
        subject: 'Important Update',
        htmlBody: '<h1>Hello</h1>',
        options: [
            'cc' => 'manager@customer.com',
            'importance' => 'high',
            'headers' => [
                'X-Campaign-ID' => 'spring-2026'
            ]
        ]
    );
```

---

#### Send On Behalf
```php
$service->sendOnBehalf(
    string $mailboxOwner,
    string $fromDisplay,
    string|array $to,
    string $subject,
    string $htmlBody,
    array $options = []
): array
```

**Example:**
```php
$result = $service
    ->forTenant('tenant-id')
    ->sendOnBehalf(
        mailboxOwner: 'shared@customer.com',
        fromDisplay: 'ceo@customer.com',
        to: 'all-staff@customer.com',
        subject: 'CEO Message',
        htmlBody: '<p>Important message</p>'
    );
```

---

#### Get User Info
```php
$service->getUserInfo(string $userEmail): array
```

**Example:**
```php
$info = $service
    ->forTenant('tenant-id')
    ->getUserInfo('user@customer.com');

echo $info['displayName'];
echo $info['jobTitle'];
echo $info['mail'];
```

---

#### List Mailboxes
```php
$service->listMailboxes(int $limit = 100): array
```

**Example:**
```php
$mailboxes = $service
    ->forTenant('tenant-id')
    ->listMailboxes(50);

foreach ($mailboxes as $mailbox) {
    echo $mailbox['mail'];
    echo $mailbox['displayName'];
}
```

---

#### Validate Permissions
```php
$service->validatePermissions(): bool
```

**Example:**
```php
$isValid = $service
    ->forTenant('tenant-id')
    ->validatePermissions();

if (!$isValid) {
    // Prompt customer to re-consent
}
```

---

## Error Handling

### Common Exceptions

```php
try {
    $service->forTenant($tenantId)->sendEmail(...);
} catch (\Exception $e) {
    
    switch (true) {
        case str_contains($e->getMessage(), 'No active token'):
            // Customer needs to complete admin consent
            return redirect('/azure/admin-consent')
                ->with('error', 'Please connect your Microsoft 365 account');
            
        case str_contains($e->getMessage(), 'Tenant ID not set'):
            // Developer error - forgot to call forTenant()
            throw new \LogicException('Tenant context not set');
            
        case str_contains($e->getMessage(), 'Failed to refresh'):
            // Token refresh failed - need new consent
            return response()->json([
                'error' => 'Token expired. Please reconnect your account.',
                'action' => 'admin_consent_required'
            ], 401);
            
        case str_contains($e->getMessage(), 'ErrorAccessDenied'):
            // Sender email doesn't exist or lacks permission
            return response()->json([
                'error' => 'Sender email not found in your M365 tenant',
                'hint' => 'Use /dmi/available-senders to get valid senders'
            ], 403);
            
        default:
            // Log and return generic error
            Log::error('DMI email failed', [
                'error' => $e->getMessage(),
                'tenant_id' => $tenantId
            ]);
            
            return response()->json([
                'error' => 'Failed to send email. Please try again.'
            ], 500);
    }
}
```

---

## Rate Limiting

### Microsoft Graph Limits

Microsoft throttles requests. Recommended limits:

- **Per recipient**: Max 30 emails/minute
- **Per tenant**: Max 10,000 emails/day
- **Between emails**: 100-200ms delay

### Implementation

```php
// In routes/web.php
Route::middleware(['throttle:30,1'])->group(function () {
    Route::post('/dmi/send-campaign-email', ...);
});

// In bulk sending
foreach ($recipients as $recipient) {
    $service->sendEmail(...);
    usleep(150000); // 150ms delay
}
```

---

## Security Best Practices

### 1. Always Verify Tenant Ownership

```php
public function sendEmail(Request $request)
{
    $customer = auth()->user();
    
    // Verify tenant belongs to this customer
    if ($customer->azure_tenant_id !== $request->tenant_id) {
        abort(403);
    }
    
    // Proceed with sending
}
```

### 2. Sanitize Email Content

```php
use Illuminate\Support\Facades\Validator;

$validated = $request->validate([
    'html_body' => ['required', 'string', 'max:50000'],
    'to_email' => ['required', 'email:rfc,dns'],
]);

// Strip malicious scripts if needed
$htmlBody = strip_tags($validated['html_body'], '<p><h1><h2><h3><a><strong><em>');
```

### 3. Encrypt Tokens

Already implemented in the model:
```php
protected $casts = [
    'access_token' => 'encrypted',
    'refresh_token' => 'encrypted',
];
```

### 4. Audit Logging

```php
Log::info('DMI email sent', [
    'tenant_id' => $tenantId,
    'from' => $fromEmail,
    'to' => $to,
    'campaign_id' => $campaignId,
    'user_id' => auth()->id(),
    'ip' => $request->ip(),
]);
```

---

## Testing Examples

### PHPUnit Test

```php
use Tests\TestCase;
use App\Services\TeamsServiceEmail;
use App\Models\OutlookAdToken;

class DmiEmailTest extends TestCase
{
    public function test_sends_email_successfully()
    {
        // Create test token
        OutlookAdToken::factory()->create([
            'tenant_id' => 'test-tenant',
            'is_active' => true,
        ]);
        
        $service = app(TeamsServiceEmail::class);
        
        $result = $service
            ->forTenant('test-tenant')
            ->sendEmail(
                fromEmail: 'test@example.com',
                to: 'recipient@test.com',
                subject: 'Test',
                htmlBody: '<h1>Test</h1>'
            );
        
        $this->assertTrue($result['success']);
    }
}
```

### Postman Collection

```json
{
  "name": "DMI Email API",
  "requests": [
    {
      "name": "Send Campaign Email",
      "request": {
        "method": "POST",
        "url": "{{base_url}}/dmi/send-campaign-email",
        "body": {
          "mode": "raw",
          "raw": {
            "tenant_id": "{{tenant_id}}",
            "from_email": "sender@customer.com",
            "to_email": "recipient@test.com",
            "subject": "Test Email",
            "html_body": "<h1>Hello</h1>",
            "campaign_id": "test-001"
          }
        }
      }
    }
  ]
}
```

---

## Performance Optimization

### 1. Queue Email Sending

```php
use Illuminate\Support\Facades\Queue;

Queue::push(function () use ($tenantId, $emailData) {
    $service = app(TeamsServiceEmail::class);
    $service->forTenant($tenantId)->sendEmail(...);
});
```

### 2. Cache Mailbox List

```php
use Illuminate\Support\Facades\Cache;

$mailboxes = Cache::remember(
    "mailboxes_{$tenantId}",
    now()->addHours(6),
    fn() => $service->forTenant($tenantId)->listMailboxes()
);
```

### 3. Batch Processing

```php
// Process emails in chunks
$recipients = User::where('customer_id', $customerId)
    ->pluck('email')
    ->chunk(100);

foreach ($recipients as $chunk) {
    foreach ($chunk as $email) {
        $service->sendEmail(...);
        usleep(150000);
    }
    
    // Pause between chunks
    sleep(5);
}
```

---

## Monitoring & Alerts

### Track Email Metrics

```php
// Store email send metrics
DB::table('email_metrics')->insert([
    'tenant_id' => $tenantId,
    'campaign_id' => $campaignId,
    'sent_count' => $sentCount,
    'failed_count' => $failedCount,
    'sent_at' => now(),
]);
```

### Setup Alerts

```php
use Illuminate\Support\Facades\Notification;

if ($failedCount > 10) {
    Notification::route('slack', env('SLACK_WEBHOOK'))
        ->notify(new HighFailureRate($tenantId, $failedCount));
}
```

---

**Complete API reference for your Multi-Tenant DMI implementation.**
