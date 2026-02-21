# 🗺️ Routes & Endpoints Reference

Quick reference for all available routes in the Multi-Tenant DMI application.

---

## 🌐 Web Routes (UI)

### Public Routes
| Method | URI | Name | Description |
|--------|-----|------|-------------|
| GET | `/` | home | Homepage/Welcome |

### Guest Routes (Not Authenticated)
| Method | URI | Name | Controller@Method |
|--------|-----|------|-------------------|
| GET | `/login` | login | AuthController@showLogin |
| POST | `/login` | login.submit | AuthController@login |
| GET | `/register` | register | AuthController@showRegister |
| POST | `/register` | register.submit | AuthController@register |

### Authenticated Routes (Require Login)

#### Dashboard
| Method | URI | Name | Controller@Method |
|--------|-----|------|-------------------|
| GET | `/dashboard` | dashboard | DashboardController@index |
| POST | `/dashboard/customer` | dashboard.customer.create | DashboardController@createCustomer |
| GET | `/dashboard/consent` | dashboard.consent | DashboardController@showConsent |
| GET | `/dashboard/tenant/{customer}` | dashboard.tenant.show | DashboardController@showTenant |
| POST | `/logout` | logout | AuthController@logout |

#### Azure OAuth
| Method | URI | Name | Controller@Method |
|--------|-----|------|-------------------|
| GET | `/azure/admin-consent` | azure.admin.consent | AzureAdminConsentController@initiateConsent |
| GET | `/azure/callback` | azure.callback | AzureAdminConsentController@handleCallback |

#### DMI (Email Sending)
| Method | URI | Name | Controller@Method |
|--------|-----|------|-------------------|
| GET | `/dmi/send-email-example` | dmi.example | DmiController@sendEmailExample |
| POST | `/dmi/send-email` | dmi.send | DmiController@sendEmail |

---

## 📍 Route Usage Examples

### 1. User Registration Flow

**Step 1:** Show registration form
```
GET /register
```

**Step 2:** Submit registration
```
POST /register
Body:
- name: string
- email: string (valid email)
- company_name: string
- domain: string (optional)
- password: string (min:8)
- password_confirmation: string (must match)

Response: Redirect to /dashboard with session
```

---

### 2. Login Flow

**Step 1:** Show login form
```
GET /login
```

**Step 2:** Submit credentials
```
POST /login
Body:
- email: string
- password: string
- remember: boolean (optional)

Response: Redirect to /dashboard
```

---

### 3. Dashboard Access

**View all tenants:**
```
GET /dashboard

Response: Blade view with:
- User's customers
- Connection status
- Stats (total, connected, pending)
```

---

### 4. Add Tenant Flow

**Step 1:** Create customer (from modal)
```
POST /dashboard/customer
Body:
- company_name: string
- domain: string (optional)

Response: Redirect to /dashboard/consent?customer_id=X
```

**Step 2:** View consent page
```
GET /dashboard/consent?customer_id=1

Response: Blade view with instructions
```

**Step 3:** Initiate Microsoft OAuth
```
GET /azure/admin-consent?customer_id=1

Response: Redirect to Microsoft login
```

**Step 4:** Microsoft redirects back
```
GET /azure/callback?code=...&state=...

Response: 
- Stores tokens
- Updates customer
- Redirect to /dashboard
```

---

### 5. View Tenant Details

```
GET /dashboard/tenant/{customer_id}

Response: Blade view showing:
- Tenant information
- Token status
- Actions (send test, revoke)
```

---

### 6. Send Email (API)

**Example endpoint (GET):**
```
GET /dmi/send-email-example

Description: Demonstrates sending test email
Response: JSON with message ID or error
```

**Send email (POST):**
```
POST /dmi/send-email
Body:
- tenant_id: string (Azure tenant ID)
- from_email: string (sender@domain.com)
- to: string or array
- subject: string
- html_body: string
- cc: array (optional)
- bcc: array (optional)

Response: JSON
{
    "success": true,
    "message_id": "AAMkAGI...",
    "tenant_id": "xxx-xxx-xxx"
}
```

---

### 7. Logout

```
POST /logout

Response: Redirect to /login
```

---

## 🔐 Middleware Applied

### Route Groups

**Guest Middleware** (`guest`)
- `/login` (GET, POST)
- `/register` (GET, POST)
- Redirects to `/dashboard` if already authenticated

**Auth Middleware** (`auth`)
- `/dashboard` and all sub-routes
- `/azure/*` routes
- `/dmi/*` routes
- `/logout`
- Redirects to `/login` if not authenticated

---

## 🎯 Named Routes (Usage in Code)

### In Controllers

**Redirect examples:**
```php
// Redirect to dashboard
return redirect()->route('dashboard');

// Redirect to login
return redirect()->route('login');

// Redirect to consent page with customer ID
return redirect()->route('dashboard.consent', ['customer_id' => $customer->id]);

// Redirect to tenant details
return redirect()->route('dashboard.tenant.show', $customer);
```

### In Blade Views

**URL generation:**
```blade
{{-- Login link --}}
<a href="{{ route('login') }}">Login</a>

{{-- Register link --}}
<a href="{{ route('register') }}">Register</a>

{{-- Dashboard link --}}
<a href="{{ route('dashboard') }}">Dashboard</a>

{{-- Tenant details link --}}
<a href="{{ route('dashboard.tenant.show', $customer->id) }}">View Tenant</a>

{{-- Logout form --}}
<form method="POST" action="{{ route('logout') }}">
    @csrf
    <button type="submit">Logout</button>
</form>
```

### In JavaScript (Blade)

```javascript
// Redirect via JS
window.location.href = "{{ route('dashboard') }}";

// AJAX endpoints
fetch("{{ route('dmi.send') }}", {
    method: 'POST',
    headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
    },
    body: JSON.stringify({
        tenant_id: 'xxx',
        from_email: 'user@example.com',
        to: 'recipient@example.com',
        subject: 'Test',
        html_body: '<p>Content</p>'
    })
});
```

---

## 🧪 Testing Routes

### Test with Browser

1. **Start server:**
   ```bash
   php artisan serve
   ```

2. **Access routes:**
   - Homepage: `http://localhost:8000`
   - Register: `http://localhost:8000/register`
   - Login: `http://localhost:8000/login`
   - Dashboard: `http://localhost:8000/dashboard` (after login)

### Test with cURL

**Register:**
```bash
curl -X POST http://localhost:8000/register \
  -H "Content-Type: application/x-www-form-urlencoded" \
  -d "name=Test User" \
  -d "email=test@example.com" \
  -d "company_name=Test Co" \
  -d "password=password123" \
  -d "password_confirmation=password123"
```

**Login:**
```bash
curl -X POST http://localhost:8000/login \
  -H "Content-Type: application/x-www-form-urlencoded" \
  -d "email=test@example.com" \
  -d "password=password123" \
  -c cookies.txt
```

**Access Dashboard:**
```bash
curl http://localhost:8000/dashboard \
  -b cookies.txt
```

### Test with Artisan

**List all routes:**
```bash
php artisan route:list
```

**Filter routes:**
```bash
# Show only auth routes
php artisan route:list --name=login

# Show dashboard routes
php artisan route:list --path=dashboard

# Show Azure routes
php artisan route:list --path=azure
```

---

## 📊 Route Summary by Feature

### Authentication (5 routes)
- `GET /login` - Show login form
- `POST /login` - Process login
- `GET /register` - Show registration form
- `POST /register` - Process registration
- `POST /logout` - Logout user

### Dashboard (4 routes)
- `GET /dashboard` - Main dashboard
- `POST /dashboard/customer` - Create tenant
- `GET /dashboard/consent` - Consent page
- `GET /dashboard/tenant/{id}` - Tenant details

### Azure Integration (2 routes)
- `GET /azure/admin-consent` - Initiate OAuth
- `GET /azure/callback` - OAuth callback

### Email Sending (2 routes)
- `GET /dmi/send-email-example` - Example
- `POST /dmi/send` - Send email API

**Total: 14 routes** (13 + homepage)

---

## 🔍 Route Debugging

### Check Route Registration

```bash
php artisan route:list
```

Expected output should include all routes above.

### Clear Route Cache

```bash
php artisan route:clear
php artisan route:cache  # For production
```

### Test Specific Route

```bash
php artisan tinker
>>> route('dashboard')
=> "http://localhost/dashboard"

>>> route('dashboard.tenant.show', 1)
=> "http://localhost/dashboard/tenant/1"
```

---

## 🚨 Common Route Issues

### Issue: 404 Not Found

**Solution:**
```bash
php artisan route:clear
php artisan config:clear
```

### Issue: MethodNotAllowedHttpException

**Cause:** Wrong HTTP method (GET vs POST)

**Solution:** Check form method matches route definition

### Issue: Route not found in views

**Cause:** Route name mismatch

**Solution:** Verify route name:
```bash
php artisan route:list --name=your-route
```

### Issue: Redirect loop

**Cause:** Auth middleware conflict

**Solution:** Check middleware in `routes/web.php`

---

## 📝 Adding New Routes

### Example: Add "Settings" page

**In routes/web.php:**
```php
Route::middleware('auth')->group(function () {
    // ... existing routes
    
    // Settings routes
    Route::get('/settings', [SettingsController::class, 'index'])
        ->name('settings');
    Route::post('/settings', [SettingsController::class, 'update'])
        ->name('settings.update');
});
```

**Create controller:**
```bash
php artisan make:controller SettingsController
```

**Link in view:**
```blade
<a href="{{ route('settings') }}">Settings</a>
```

---

## Quick Cheat Sheet

| I want to... | Route | Method |
|-------------|-------|--------|
| Show registration | `route('register')` | GET |
| Register user | `route('register.submit')` | POST |
| Show login | `route('login')` | GET |
| Login user | `route('login.submit')` | POST |
| Show dashboard | `route('dashboard')` | GET |
| Add tenant | `route('dashboard.customer.create')` | POST |
| Show consent page | `route('dashboard.consent')` | GET |
| Start OAuth | `route('azure.admin.consent')` | GET |
| View tenant | `route('dashboard.tenant.show', $id)` | GET |
| Send email | `route('dmi.send')` | POST |
| Logout | `route('logout')` | POST |

---

**💡 Tip:** Use `route()` helper instead of hardcoding URLs for better maintainability.
