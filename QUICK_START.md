# 🚀 Quick Start Guide - Multi-Tenant DMI

## Prerequisites
- Azure AD admin access
- Laravel 11.x installed
- Database configured

## 5-Minute Setup

### 1️⃣ Azure App Registration (5 minutes)

1. Go to https://portal.azure.com
2. **Azure Active Directory** → **App registrations** → **New registration**
3. Configure:
   - **Name**: Your SaaS App DMI
   - **Supported types**: Multitenant
   - **Redirect URI**: `https://yourdomain.com/azure/callback`
4. **API Permissions** → Add:
   - `Mail.Send` (Delegated)
   - `User.Read` (Delegated)
   - `offline_access` (Delegated)
5. **Certificates & secrets** → New client secret → Copy it
6. Copy **Application (client) ID**

### 2️⃣ Configure Laravel (2 minutes)

```bash
# Update .env with your Azure credentials
AZURE_CLIENT_ID=paste-client-id-here
AZURE_CLIENT_SECRET=paste-secret-here
AZURE_REDIRECT_URI=${APP_URL}/azure/callback
AZURE_TENANT_ID=common

# Run migration
php artisan migrate

# Clear cache
php artisan config:clear
```

### 3️⃣ Customer Onboarding (3 minutes per customer)

1. Customer visits: `https://yourdomain.com/azure/admin-consent`
2. They sign in with M365 admin account
3. Click "Accept" on permissions
4. Done! Tokens are stored automatically

### 4️⃣ Send Email (1 minute)

```php
use App\Services\TeamsServiceEmail;

$service = app(TeamsServiceEmail::class);

$result = $service
    ->forTenant('customer-tenant-id')  // Get from database
    ->sendEmail(
        fromEmail: 'sender@customer.com',
        to: 'recipient@example.com',
        subject: 'Test Email',
        htmlBody: '<h1>Hello from DMI!</h1>'
    );
```

## Test the Implementation

### Option A: Quick Test Route

```php
// Add to routes/web.php
Route::get('/test-dmi', function () {
    // Get tenant ID from database after customer consent
    $tenantId = \App\Models\OutlookAdToken::first()->tenant_id;
    
    $service = app(\App\Services\TeamsServiceEmail::class);
    
    return $service
        ->forTenant($tenantId)
        ->sendEmail(
            fromEmail: 'test@yourcustomerdomain.com',
            to: 'yourpersonalemail@gmail.com',
            subject: 'DMI Test',
            htmlBody: '<h1>Success!</h1>'
        );
});
```

### Option B: Use Existing Test Endpoint

Visit: `http://localhost:8000/send-mail-test`

## Common Issues & Fixes

| Issue | Solution |
|-------|----------|
| "Tenant ID not set" | Call `forTenant($id)` first |
| "No active token found" | Complete admin consent at `/azure/admin-consent` |
| "Access denied" | Verify sender email exists in customer's M365 |
| "Invalid redirect_uri" | Must match exactly in Azure & .env |

## Next Steps

1. ✅ Test admin consent flow with a real M365 tenant
2. ✅ Send a test email
3. ✅ Implement in your SaaS flow
4. ✅ Add rate limiting
5. ✅ Enable encryption for tokens
6. ✅ Set up monitoring/logging

## Support

- Full guide: See `MULTI_TENANT_DMI_GUIDE.md`
- Microsoft Graph docs: https://learn.microsoft.com/en-us/graph/
- Azure AD multi-tenant: https://learn.microsoft.com/en-us/azure/active-directory/develop/

---

**Ready to go!** Visit `/azure/admin-consent` to connect your first customer tenant.
