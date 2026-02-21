# 🧪 Testing Guide - Multi-Tenant DMI

This guide will help you test the complete UI-driven multi-tenant Microsoft Graph DMI implementation.

---

## ✅ Pre-Test Checklist

Before starting tests, ensure:

- [ ] Laravel dependencies installed (`composer install`)
- [ ] Database migrated (`php artisan migrate`)
- [ ] `.env` file configured (at minimum `APP_URL`, `DB_*`)
- [ ] Development server running (`php artisan serve`)

---

## 🧪 Test Suite

### Test 1: Application Access ✅

**Goal:** Verify the application is running

**Steps:**
1. Start Laravel server:
   ```bash
   php artisan serve
   ```
2. Open browser and navigate to: `http://localhost:8000`

**Expected Result:**
- ✅ Homepage loads successfully
- ✅ Navigation bar visible
- ✅ Links to Login/Register present

**Troubleshooting:**
- If 404: Check that `php artisan serve` is running
- If 500 error: Run `php artisan config:clear`

---

### Test 2: User Registration ✅

**Goal:** Create a new user account

**Steps:**
1. Navigate to: `http://localhost:8000/register`
2. Fill in the form:
   - **Name:** Test User
   - **Email:** test@example.com
   - **Company Name:** Test Company
   - **Domain (optional):** test.com
   - **Password:** password123
   - **Confirm Password:** password123
3. Click "Create Account"

**Expected Result:**
- ✅ Form submits successfully
- ✅ User created in `users` table
- ✅ Customer created in `customers` table with same company name
- ✅ Automatically logged in
- ✅ Redirected to `/dashboard`
- ✅ Success message displayed: "Account created successfully!"

**Database Verification:**
```sql
SELECT * FROM users WHERE email = 'test@example.com';
SELECT * FROM customers WHERE user_id = 1;
```

**Troubleshooting:**
- Validation errors: Check all fields are filled correctly
- CSRF token error: Clear cache (`php artisan cache:clear`)

---

### Test 3: User Login ✅

**Goal:** Login with existing credentials

**Steps:**
1. Logout (if logged in)
2. Navigate to: `http://localhost:8000/login`
3. Enter:
   - **Email:** test@example.com
   - **Password:** password123
4. Click "Sign in"

**Expected Result:**
- ✅ Login successful
- ✅ Redirected to `/dashboard`
- ✅ User's name visible in navbar ("Test User")

**Troubleshooting:**
- "Invalid credentials": Double-check email/password
- Redirect loop: Clear sessions (`php artisan session:clear`)

---

### Test 4: Dashboard View ✅

**Goal:** View the main dashboard

**Steps:**
1. Login (if not already)
2. Navigate to: `http://localhost:8000/dashboard`

**Expected Result:**
- ✅ Dashboard page loads
- ✅ Stats section visible showing:
  - Total Tenants: 1 (from registration)
  - Connected: 0
  - Pending: 1
- ✅ Tenant card displays:
  - Company: "Test Company"
  - Domain: "test.com"
  - Status: "Pending" (yellow badge)
  - Tenant ID: "Not connected yet"
- ✅ "Add New Tenant" button present
- ✅ "View" button on tenant card

**Troubleshooting:**
- No tenants showing: Check database for customers with `user_id = <your_user_id>`
- Layout broken: Ensure internet connection (for Tailwind CDN)

---

### Test 5: Add New Tenant ✅

**Goal:** Create additional tenant via modal

**Steps:**
1. On dashboard, click "Add New Tenant" button
2. Modal should open
3. Fill in:
   - **Company Name:** Second Company
   - **Domain:** second.com
4. Click "Continue to Microsoft Login"

**Expected Result:**
- ✅ Modal opens successfully
- ✅ Form submits
- ✅ New customer created in database
- ✅ Redirected to `/dashboard/consent?customer_id=2`
- ✅ Consent page loads with "Second Company" displayed

**Database Verification:**
```sql
SELECT * FROM customers WHERE company_name = 'Second Company';
```

**Troubleshooting:**
- Modal doesn't open: Check browser console for JavaScript errors
- Form doesn't submit: Check CSRF token in form

---

### Test 6: Consent Page Display ✅

**Goal:** View the admin consent guidance page

**Steps:**
1. After adding tenant, you should be at: `/dashboard/consent?customer_id=2`
2. Review the page content

**Expected Result:**
- ✅ Page displays company name ("Second Company")
- ✅ Microsoft logo visible
- ✅ Step-by-step instructions displayed
- ✅ Required permissions listed:
  - Mail.Send
  - User.Read
  - offline_access
- ✅ Security notice present
- ✅ "Connect with Microsoft" button visible
- ✅ FAQ section at bottom

**Troubleshooting:**
- 404 error: Check route is defined in `web.php`
- Missing customer_id: URL must include `?customer_id=X`

---

### Test 7: Admin Consent Flow (Without Azure Config) ⚠️

**Goal:** Test what happens when Azure is not configured

**Steps:**
1. On consent page, click "Connect with Microsoft"

**Expected Result:**
- ✅ Redirected to Azure OAuth endpoint
- ❌ Azure shows error: "AADSTS700016: Application not found"

**Why this fails:**
- Azure app not configured in `.env`
- This is expected before Azure setup

**Next Step:**
- Skip to Test 10 for Azure configuration

---

### Test 8: View Tenant Details (Pending State) ✅

**Goal:** View details of a tenant without consent

**Steps:**
1. Navigate to dashboard: `http://localhost:8000/dashboard`
2. Find "Test Company" tenant card
3. Click "View" button

**Expected Result:**
- ✅ Redirected to `/dashboard/tenant/{id}`
- ✅ Page shows tenant information:
  - Company Name
  - Domain
  - Status: "Pending" or "No active integration"
  - Tenant ID: "-" or "Not connected"
- ✅ Token section shows: "No active integration"
- ✅ "Test Email" button disabled or shows warning
- ✅ "Revoke Access" button disabled

**Troubleshooting:**
- 404: Ensure tenant belongs to logged-in user
- 403: Check auth middleware

---

### Test 9: Logout ✅

**Goal:** Test logout functionality

**Steps:**
1. While logged in, click your name in navbar
2. Click "Logout" button

**Expected Result:**
- ✅ Logged out successfully
- ✅ Redirected to `/login`
- ✅ Success message: "Logged out successfully"
- ✅ Accessing `/dashboard` redirects to login

**Troubleshooting:**
- Still logged in: Check `AuthController@logout` method
- Session persists: Clear browser cookies

---

## 🔧 Azure Configuration Tests

### Test 10: Azure App Setup ✅

**Goal:** Configure Azure AD app for testing

**Prerequisites:**
- Microsoft 365 tenant with admin access
- Azure Portal access

**Steps:**
1. Go to [Azure Portal](https://portal.azure.com)
2. Navigate to **Azure Active Directory** > **App registrations**
3. Click **New registration**
4. Fill in:
   - **Name:** Laravel DMI Test
   - **Supported account types:** Accounts in any organizational directory (Multitenant)
   - **Redirect URI:** 
     - Type: Web
     - URI: `http://localhost:8000/azure/callback`
5. Click **Register**
6. Copy **Application (client) ID**
7. Go to **Certificates & secrets**
8. Click **New client secret**
9. Add description: "Laravel DMI"
10. Copy the **Value** (client secret)
11. Go to **API permissions**
12. Click **Add a permission** > **Microsoft Graph** > **Delegated permissions**
13. Add:
    - `Mail.Send`
    - `User.Read`
    - `offline_access`
14. Click **Add permissions**

**Update .env:**
```env
AZURE_CLIENT_ID=your-client-id-here
AZURE_CLIENT_SECRET=your-secret-here
AZURE_REDIRECT_URI=http://localhost:8000/azure/callback
AZURE_TENANT_ID=common
```

15. Clear config cache:
```bash
php artisan config:clear
```

**Expected Result:**
- ✅ Azure app created
- ✅ Client ID and secret obtained
- ✅ Redirect URI configured
- ✅ Permissions added
- ✅ `.env` updated

---

### Test 11: Complete Admin Consent Flow ✅

**Goal:** Connect a tenant to Microsoft 365

**Prerequisites:**
- Azure configured (Test 10)
- Microsoft 365 admin account

**Steps:**
1. Login to Laravel app
2. Go to dashboard
3. Add new tenant OR use existing
4. Click "Connect with Microsoft"
5. **On Microsoft consent page:**
   - Sign in with M365 admin account
   - Review requested permissions
   - Check "Consent on behalf of organization"
   - Click "Accept"
6. You'll be redirected back to your app

**Expected Result:**
- ✅ Redirected to Microsoft login page
- ✅ Consent screen displays your app name
- ✅ Permissions listed correctly
- ✅ After accepting, redirect to `/azure/callback`
- ✅ Success message: "Admin consent granted successfully!"
- ✅ Redirected to dashboard
- ✅ Tenant card now shows:
  - Status: "Connected" (green badge)
  - Tenant ID: Shows actual Azure tenant ID
- ✅ Database updated:
  - `customers.azure_tenant_id` populated
  - `customers.consent_completed = 1`
  - `customers.consent_completed_at` has timestamp
  - `outlook_ad_tokens` has new row with encrypted tokens

**Database Verification:**
```sql
SELECT * FROM customers WHERE consent_completed = 1;
SELECT * FROM outlook_ad_tokens WHERE tenant_id = 'your-azure-tenant-id';
```

**Troubleshooting:**
- Redirect to error page: Check `AZURE_REDIRECT_URI` matches exactly
- "Admin consent required": Must use admin account
- Token not stored: Check error logs (`storage/logs/laravel.log`)

---

### Test 12: View Connected Tenant Details ✅

**Goal:** View full details of connected tenant

**Steps:**
1. On dashboard, find connected tenant (green "Connected" badge)
2. Click "View"

**Expected Result:**
- ✅ Page shows complete tenant information:
  - Company Name
  - Domain
  - Azure Tenant ID (actual ID)
  - Status: "Active Integration"
- ✅ Token section displays:
  - Admin Email: (M365 admin email)
  - Token Type: Bearer
  - Expires At: (future timestamp)
  - Scope: Mail.Send User.Read
  - Consent Granted: (date/time)
- ✅ "Send Test Email" button enabled
- ✅ "Revoke Access" button enabled

**Troubleshooting:**
- Token not showing: Check table join in `Customer` model
- Expires at in past: Token refresh may be needed

---

### Test 13: Send Test Email ✅

**Goal:** Send email using Microsoft Graph API

**Prerequisites:**
- Tenant connected (Test 11)
- Valid sender email address in M365 tenant

**Steps:**
1. On tenant details page, click "Send Test Email"
2. **OR** use the API:
```php
use App\Services\TeamsServiceEmail;

$service = app(TeamsServiceEmail::class);

$result = $service
    ->forTenant('your-azure-tenant-id')
    ->sendEmail(
        fromEmail: 'valid-user@yourdomain.com',
        to: 'recipient@example.com',
        subject: 'Test Email from Laravel',
        htmlBody: '<h1>This is a test</h1><p>Sent via Microsoft Graph API</p>'
    );

dd($result);
```

**Expected Result:**
- ✅ Email sent successfully
- ✅ Returns message ID
- ✅ Recipient receives email
- ✅ Email appears in sender's "Sent Items"

**Troubleshooting:**
- "Unauthorized": Token may be expired (check logs for refresh attempt)
- "User not found": `fromEmail` must be valid user in tenant
- "Insufficient privileges": Check Graph API permissions granted

---

### Test 14: Token Auto-Refresh ✅

**Goal:** Verify automatic token refresh works

**Prerequisites:**
- Connected tenant with token about to expire

**Simulate expired token:**
```sql
UPDATE outlook_ad_tokens 
SET expires_at = NOW() - INTERVAL 1 HOUR 
WHERE tenant_id = 'your-tenant-id';
```

**Steps:**
1. Attempt to send email (Test 13)

**Expected Result:**
- ✅ Service detects expired token
- ✅ Automatically calls refresh endpoint
- ✅ New access token obtained
- ✅ Database updated with new token and expiry
- ✅ Email sends successfully
- ✅ Log shows: "Token refreshed for tenant..."

**Database Verification:**
```sql
SELECT expires_at FROM outlook_ad_tokens WHERE tenant_id = 'your-tenant-id';
-- Should show future timestamp
```

**Troubleshooting:**
- Refresh fails: check `refresh_token` validity
- "Invalid grant": User may have revoked consent

---

### Test 15: Revoke Access ✅

**Goal:** Deactivate tenant integration

**Steps:**
1. On tenant details page
2. Click "Revoke Access"
3. Confirm the action

**Expected Result:**
- ✅ Confirmation prompt appears
- ✅ After confirming:
  - `outlook_ad_tokens.is_active = 0`
  - `customers.is_active = 0`
- ✅ Success message displayed
- ✅ Tenant status changes to "Inactive"
- ✅ Cannot send emails from this tenant anymore

**Database Verification:**
```sql
SELECT is_active FROM outlook_ad_tokens WHERE tenant_id = 'your-tenant-id';
SELECT is_active FROM customers WHERE azure_tenant_id = 'your-tenant-id';
```

**Troubleshooting:**
- No confirmation: Check JavaScript console
- Database not updated: Check controller method

---

## 📊 Complete Test Summary

| Test | Feature | Status |
|------|---------|--------|
| 1 | Application Access | ⬜ |
| 2 | User Registration | ⬜ |
| 3 | User Login | ⬜ |
| 4 | Dashboard View | ⬜ |
| 5 | Add New Tenant | ⬜ |
| 6 | Consent Page | ⬜ |
| 7 | Consent Flow (No Azure) | ⬜ |
| 8 | Tenant Details (Pending) | ⬜ |
| 9 | Logout | ⬜ |
| 10 | Azure App Setup | ⬜ |
| 11 | Complete Admin Consent | ⬜ |
| 12 | Connected Tenant Details | ⬜ |
| 13 | Send Test Email | ⬜ |
| 14 | Token Auto-Refresh | ⬜ |
| 15 | Revoke Access | ⬜ |

---

## 🎯 Quick Verification Commands

### Check if migrations ran:
```bash
php artisan migrate:status
```

### View all users:
```bash
php artisan tinker
>>> \App\Models\User::all();
```

### View all customers:
```bash
php artisan tinker
>>> \App\Models\Customer::with('user', 'outlookToken')->get();
```

### View all tokens:
```bash
php artisan tinker
>>> \App\Models\OutlookAdToken::all();
```

### Test email service:
```bash
php artisan tinker
>>> $service = app(\App\Services\TeamsServiceEmail::class);
>>> $result = $service->forTenant('tenant-id')->sendEmail(...);
```

### Clear all caches:
```bash
php artisan config:clear
php artisan cache:clear
php artisan route:clear
php artisan view:clear
```

---

## 🐛 Common Issues & Solutions

### Issue: "Class not found" errors
```bash
composer dump-autoload
php artisan config:clear
```

### Issue: "CSRF token mismatch"
```bash
php artisan cache:clear
php artisan session:clear
# Clear browser cookies
```

### Issue: Redirect loop on login
```bash
php artisan route:clear
# Check .env has correct APP_URL
```

### Issue: Database connection error
```bash
# Check .env database settings
php artisan migrate:fresh
```

### Issue: Blade views not updating
```bash
php artisan view:clear
```

### Issue: "Model not found" in relationships
```bash
# Check foreign keys match:
# customers.user_id → users.id
# customers.azure_tenant_id → outlook_ad_tokens.tenant_id
```

---

## ✅ Success Criteria

Your implementation is working correctly when:

1. ✅ Users can register and login
2. ✅ Dashboard displays all user's tenants
3. ✅ New tenants can be added via UI
4. ✅ Admin consent redirects to Microsoft
5. ✅ Successful consent stores tokens
6. ✅ Connected tenants show "Connected" status
7. ✅ Test emails send successfully
8. ✅ Tokens auto-refresh when expired
9. ✅ Access can be revoked

---

## 📞 Need Help?

If tests fail:
1. Check `storage/logs/laravel.log` for errors
2. Enable debug mode: `.env` → `APP_DEBUG=true`
3. Review the specific test's troubleshooting section
4. Verify database state with SQL queries
5. Check browser console for JavaScript errors

---

**Happy Testing! 🎉**
