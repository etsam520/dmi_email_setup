# Multi-Tenant Microsoft Graph DMI Implementation Guide

## 🎯 Overview

This implementation allows your Laravel SaaS app to send emails from **customer-owned Microsoft 365 tenants** after admin consent. Each customer maintains full control over their email infrastructure while your app sends emails on their behalf.

---

## 📋 Prerequisites

- Active Microsoft 365 subscription (for each customer)
- Azure AD admin access (for app registration)
- Laravel 11.x application
- Basic understanding of OAuth 2.0

---

## 🔧 Part 1: Azure AD App Registration

### Step 1: Create Multi-Tenant App Registration

1. Go to [Azure Portal](https://portal.azure.com)
2. Navigate to **Azure Active Directory** → **App registrations** → **New registration**

3. Configure the registration:
   ```
   Name: [Your SaaS App Name] Email Integration
   Supported account types: Accounts in any organizational directory (Any Azure AD directory - Multitenant)
   Redirect URI: https://yourdomain.com/azure/callback
   ```

4. Click **Register**

### Step 2: Configure API Permissions

1. Go to **API permissions** → **Add a permission**
2. Select **Microsoft Graph** → **Delegated permissions**
3. Add the following permissions:
   - ✅ `Mail.Send` - Send mail as any user
   - ✅ `User.Read` - Read user profile
   - ✅ `offline_access` - Maintain access to data

4. **DO NOT** grant admin consent yet (each customer will grant it)

### Step 3: Create Client Secret

1. Go to **Certificates & secrets** → **New client secret**
2. Description: `Production Secret`
3. Expires: `24 months` (recommended)
4. Click **Add** and **copy the secret value immediately** (you won't see it again)

### Step 4: Configure Authentication

1. Go to **Authentication**
2. Under **Platform configurations** → **Web**
3. Add redirect URI: `https://yourdomain.com/azure/callback`
4. Under **Implicit grant and hybrid flows**: Leave unchecked
5. Save changes

### Step 5: Copy Credentials

Copy these values to your `.env` file:

```env
AZURE_CLIENT_ID=your-application-client-id
AZURE_CLIENT_SECRET=your-client-secret-value
AZURE_REDIRECT_URI=https://yourdomain.com/azure/callback
AZURE_TENANT_ID=common
```

---

## 🚀 Part 2: Laravel Implementation

### Step 1: Update Environment Variables

Add to your `.env` file:

```env
# Azure Multi-Tenant Configuration
AZURE_CLIENT_ID=YOUR_CLIENT_ID_HERE
AZURE_CLIENT_SECRET=YOUR_CLIENT_SECRET_HERE
AZURE_REDIRECT_URI=${APP_URL}/azure/callback
AZURE_TENANT_ID=common
AZURE_GRAPH_VERSION=v1.0
```

### Step 2: Run Database Migration

```bash
php artisan migrate
```

This creates the `outlook_ad_tokens` table to store tenant-specific tokens.

### Step 3: Clear Configuration Cache

```bash
php artisan config:clear
php artisan cache:clear
```

---

## 👥 Part 3: Customer Onboarding Flow

### For Each Customer Tenant

1. **Customer initiates consent:**
   - Customer clicks "Connect Microsoft 365" in your SaaS dashboard
   - They are redirected to: `https://yourdomain.com/azure/admin-consent`

2. **Admin consent flow:**
   - Customer is redirected to Microsoft login
   - They sign in with their Microsoft 365 admin account
   - Microsoft shows permissions your app needs
   - Admin clicks "Accept"

3. **Callback handling:**
   - Customer is redirected back to your app
   - Your app exchanges the code for tokens
   - Tokens are stored with the customer's tenant ID

4. **Ready to send:**
   - Your app can now send emails from that customer's tenant

---

## 📧 Part 4: Sending Emails

### Example 1: Basic Email Sending

```php
use App\Services\TeamsServiceEmail;

$emailService = app(TeamsServiceEmail::class);

// Set the customer's tenant context
$emailService->forTenant('customer-tenant-id-here');

// Send email
$result = $emailService->sendEmail(
    fromEmail: 'sender@customer-domain.com',      // Must exist in customer's M365
    to: 'recipient@example.com',
    subject: 'Security Awareness Training',
    htmlBody: '<h1>Welcome to Training</h1><p>Click here to start...</p>'
);
```

### Example 2: Email with Custom Headers (DMI Tracking)

```php
$result = $emailService->forTenant('customer-tenant-id')
    ->sendEmail(
        fromEmail: 'training@customer.com',
        to: 'employee@customer.com',
        subject: 'Security Alert',
        htmlBody: '<h1>Phishing Simulation</h1>',
        options: [
            'campaign_id' => 'campaign-123',
            'headers' => [
                'X-DMI-Campaign-ID' => 'phish-test-001',
                'X-Custom-Header' => 'value'
            ],
            'save_to_sent' => false,  // Don't save in sent items
            'importance' => 'high'     // low, normal, high
        ]
    );
```

### Example 3: Multiple Recipients with CC/BCC

```php
$result = $emailService->forTenant('customer-tenant-id')
    ->sendEmail(
        fromEmail: 'hr@customer.com',
        to: ['employee1@customer.com', 'employee2@customer.com'],
        subject: 'Team Update',
        htmlBody: '<p>Important team announcement</p>',
        options: [
            'cc' => 'manager@customer.com',
            'bcc' => ['audit@customer.com', 'compliance@customer.com'],
            'reply_to' => 'noreply@customer.com'
        ]
    );
```

### Example 4: Send On Behalf Of

```php
// Requires "Send on behalf" permission in M365
$result = $emailService->forTenant('customer-tenant-id')
    ->sendOnBehalf(
        mailboxOwner: 'shared-mailbox@customer.com',
        fromDisplay: 'ceo@customer.com',
        to: 'all-staff@customer.com',
        subject: 'CEO Message',
        htmlBody: '<p>Message from the CEO</p>'
    );
```

---

## 🔄 Part 5: Token Management

### Automatic Token Refresh

Tokens are automatically refreshed when expired:

```php
// No manual refresh needed - handled automatically
$emailService->forTenant('tenant-id')->sendEmail(...);
```

### Manual Token Validation

```php
$isValid = $emailService->forTenant('tenant-id')->validatePermissions();

if (!$isValid) {
    // Prompt customer to re-consent
}
```

---

## 🎨 Part 6: Frontend Integration

### Admin Consent Button

```html
<!-- In your SaaS dashboard -->
<form action="/azure/admin-consent" method="GET">
    <input type="hidden" name="tenant_name" value="Acme Corporation">
    <button type="submit" class="btn btn-primary">
        Connect Microsoft 365
    </button>
</form>
```

### List Connected Tenants

```javascript
// AJAX call to get connected tenants
fetch('/azure/connected-tenants')
    .then(response => response.json())
    .then(data => {
        console.log(data.tenants);
        // Display tenant list
    });
```

### Revoke Consent

```javascript
// Revoke tenant integration
fetch('/azure/revoke-consent', {
    method: 'POST',
    headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
    },
    body: JSON.stringify({
        tenant_id: 'customer-tenant-id'
    })
})
.then(response => response.json())
.then(data => console.log(data.message));
```

---

## 🛠️ Part 7: Advanced Features

### Get Available Mailboxes

```php
// List all mailboxes in customer's tenant
$mailboxes = $emailService->forTenant('tenant-id')->listMailboxes();

foreach ($mailboxes as $mailbox) {
    echo $mailbox['mail']; // email address
    echo $mailbox['displayName']; // user's name
}
```

### Get User Information

```php
$userInfo = $emailService->forTenant('tenant-id')
    ->getUserInfo('user@customer.com');

echo $userInfo['displayName'];
echo $userInfo['jobTitle'];
```

---

## 🔒 Part 8: Security Best Practices

### 1. Validate Tenant Association

```php
// Always validate that the tenant belongs to the authenticated customer
public function sendCampaignEmail(Request $request)
{
    $customer = auth()->user();
    
    // Verify tenant ownership
    if ($customer->tenant_id !== $request->tenant_id) {
        abort(403, 'Unauthorized tenant access');
    }
    
    $emailService->forTenant($customer->tenant_id)->sendEmail(...);
}
```

### 2. Rate Limiting

```php
// In routes/web.php
Route::middleware(['throttle:60,1'])->group(function () {
    Route::post('/send-campaign-email', [CampaignController::class, 'send']);
});
```

### 3. Encrypt Tokens

Add to `app/Models/OutlookAdToken.php`:

```php
protected $casts = [
    'access_token' => 'encrypted',
    'refresh_token' => 'encrypted',
    'expires_at' => 'datetime',
];
```

### 4. Audit Logging

```php
// Log all email sends
Log::info('Campaign email sent', [
    'tenant_id' => $tenantId,
    'from' => $fromEmail,
    'to' => $to,
    'campaign_id' => $campaignId,
    'user_id' => auth()->id(),
]);
```

---

## 🧪 Part 9: Testing

### Test Admin Consent Flow

```bash
# 1. Start local server with ngrok for testing
ngrok http 8000

# 2. Update Azure redirect URI to ngrok URL
https://your-ngrok-url.ngrok.io/azure/callback

# 3. Update .env
AZURE_REDIRECT_URI=https://your-ngrok-url.ngrok.io/azure/callback
APP_URL=https://your-ngrok-url.ngrok.io

# 4. Test the flow
```

### Test Email Sending

```php
// In DmiController.php or create test route
Route::get('/test-multi-tenant-email', function () {
    $service = app(\App\Services\TeamsServiceEmail::class);
    
    try {
        $result = $service
            ->forTenant('YOUR_TEST_TENANT_ID')
            ->sendEmail(
                fromEmail: 'test@yourdomain.com',
                to: 'recipient@test.com',
                subject: 'Test Email',
                htmlBody: '<h1>Test</h1>'
            );
        
        return response()->json($result);
    } catch (\Exception $e) {
        return response()->json(['error' => $e->getMessage()], 500);
    }
});
```

---

## ❗ Troubleshooting

### Common Issues

#### 1. "AADSTS65001: The user or administrator has not consented"

**Solution:** Customer needs to complete admin consent flow again.

#### 2. "AADSTS50020: User account from identity provider does not exist"

**Solution:** Ensure the `fromEmail` address exists in the customer's M365 tenant.

#### 3. "Tenant ID not set. Call forTenant() first."

**Solution:** Always call `forTenant()` before any operation:
```php
$service->forTenant('tenant-id')->sendEmail(...);
```

#### 4. Token refresh fails

**Solution:** 
- Check that `offline_access` permission is granted
- Verify customer hasn't revoked consent in Azure AD
- Ask customer to re-consent

#### 5. "ErrorAccessDenied: Access is denied"

**Solution:**
- Verify sender email exists in customer's tenant
- Check that Mail.Send permission is granted
- Ensure the user account is active

---

## 📊 Part 10: Production Checklist

- [ ] Azure app registration created with multi-tenant support
- [ ] API permissions configured (Mail.Send, User.Read, offline_access)
- [ ] Client secret created and stored securely
- [ ] Redirect URI configured correctly in Azure and .env
- [ ] Database migration run
- [ ] Token encryption enabled
- [ ] Rate limiting configured
- [ ] Audit logging implemented
- [ ] Error handling and user-friendly messages
- [ ] Admin consent flow tested with real tenant
- [ ] Email sending tested from customer tenant
- [ ] Token refresh mechanism tested
- [ ] Security review completed
- [ ] Documentation provided to customers

---

## 📚 Additional Resources

- [Microsoft Graph API Documentation](https://learn.microsoft.com/en-us/graph/api/user-sendmail)
- [Azure AD Multi-Tenant Apps](https://learn.microsoft.com/en-us/azure/active-directory/develop/howto-convert-app-to-be-multi-tenant)
- [OAuth 2.0 Authorization Code Flow](https://learn.microsoft.com/en-us/azure/active-directory/develop/v2-oauth2-auth-code-flow)

---

## 🎯 Quick Reference

### Customer Tenant ID Storage

Store the tenant ID with your customer record:

```php
// In Customer model
public function outlookToken()
{
    return $this->hasOne(OutlookAdToken::class, 'tenant_id', 'azure_tenant_id');
}

// Usage
$customer = auth()->user();
$emailService->forTenant($customer->azure_tenant_id)->sendEmail(...);
```

### Environment Variables Summary

```env
AZURE_CLIENT_ID=your-app-id
AZURE_CLIENT_SECRET=your-secret
AZURE_REDIRECT_URI=${APP_URL}/azure/callback
AZURE_TENANT_ID=common
AZURE_GRAPH_VERSION=v1.0
```

---

**🎉 You're all set! Your multi-tenant DMI implementation is ready for production.**
