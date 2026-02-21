# 📧 Multi-Tenant Microsoft Graph DMI (Direct Mail Integration)

> 🎨 **NEW:** Full UI implementation with user authentication, dashboard, and visual admin consent flow!

Production-ready Laravel SaaS app for sending emails from customer-owned Microsoft 365 tenants using Microsoft Graph API with admin consent flow.

## 🎯 What This Does

This Laravel application enables your SaaS platform to send emails **from your customers' own Microsoft 365 tenants** after they grant admin consent through an intuitive web interface. Perfect for:

- **Security Awareness Training** (like CanIPhish)
- **Phishing Simulations**  
- **Email Campaign Management**
- **Multi-tenant Email Delivery**
- **Compliance Training Platforms**

Each customer maintains full control over their email infrastructure while your app sends emails on their behalf.

---

## ✨ Features

### 🎨 UI & User Experience
- ✅ **User Authentication** - Login/Register with Laravel Auth
- ✅ **Visual Dashboard** - Manage all connected tenants in one place
- ✅ **Guided Admin Consent** - Step-by-step Microsoft integration flow
- ✅ **Tenant Management** - Add, view, and monitor customer connections
- ✅ **Status Indicators** - Visual feedback for connection states
- ✅ **Responsive Design** - Works on desktop, tablet, and mobile

### 🔧 Core Functionality
- ✅ **Multi-Tenant Azure AD Integration** - Support unlimited customer tenants
- ✅ **Admin Consent Flow** - OAuth 2.0 with automatic token refresh
- ✅ **Tenant-wise Token Storage** - Secure, encrypted token management
- ✅ **Microsoft Graph API** - Send emails, manage mailboxes, get user info
- ✅ **Custom Headers** - Add tracking headers for campaigns (DMI)
- ✅ **Bulk Email Sending** - Send to multiple recipients with rate limiting
- ✅ **Production Ready** - Error handling, logging, security best practices
- ✅ **Auto Token Refresh** - Seamless token renewal
- ✅ **Send on Behalf** - Support for shared mailboxes

---

## 🚀 Quick Start (UI-Driven Flow)

### 1. Install & Configure

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve
```

### 2. Configure Azure AD

See **[QUICK_START.md](QUICK_START.md)** for 5-minute setup guide.

**TL;DR:**
1. Create multi-tenant app in Azure Portal
2. Add `Mail.Send`, `User.Read`, `offline_access` permissions
3. Create client secret
4. Update `.env` with credentials

### 3. Use the Web Interface

**Register your account:**
```
Visit: http://localhost:8000/register
```

**Add your first tenant:**
1. Login to the dashboard
2. Click "Add New Tenant"
3. Enter company details
4. Click "Connect with Microsoft"
5. Complete Microsoft admin consent
6. Send test email from tenant details page

See **[UI_IMPLEMENTATION_GUIDE.md](UI_IMPLEMENTATION_GUIDE.md)** for complete UI walkthrough.

---

## 🎨 UI-Driven Workflow

This application now includes a full web interface for managing tenant connections:

### User Journey
```
1. Register/Login → 2. Dashboard → 3. Add Tenant → 4. Microsoft Consent → 5. Send Emails
```

### Available Pages
- 🔐 **Login/Register** - User authentication
- 📊 **Dashboard** - View all connected tenants with status
- ➕ **Add Tenant** - Create new customer tenants
- 🔗 **Admin Consent** - Guided Microsoft OAuth flow
- 📧 **Tenant Details** - Manage individual tenants, send test emails

### API Alternative

For programmatic access, you can still use the API endpoints:

### 4. Customer Onboarding (API Method)

Direct customers to: `https://yourdomain.com/azure/admin-consent`

They sign in with M365 admin account and accept permissions.

### 5. Send Email (Programmatic)

```php
use App\Services\TeamsServiceEmail;

$service = app(TeamsServiceEmail::class);

$result = $service
    ->forTenant('customer-tenant-id')
    ->sendEmail(
        fromEmail: 'sender@customer.com',
        to: 'recipient@example.com',
        subject: 'Security Training',
        htmlBody: '<h1>Welcome!</h1>'
    );
```

---

## 📚 Documentation

| Document | Description |
|----------|-------------|
| **[UI_IMPLEMENTATION_GUIDE.md](UI_IMPLEMENTATION_GUIDE.md)** | 🎨 **NEW:** Complete UI walkthrough, customization, testing |
| **[QUICK_START.md](QUICK_START.md)** | 5-minute setup guide |
| **[MULTI_TENANT_DMI_GUIDE.md](MULTI_TENANT_DMI_GUIDE.md)** | Complete implementation guide with Azure setup |
| **[API_REFERENCE.md](API_REFERENCE.md)** | Full API documentation and examples |

---

## 🗂️ Project Structure

```
app/
├── Http/Controllers/
│   ├── AuthController.php               # 🆕 User login/register
│   ├── DashboardController.php          # 🆕 Tenant management UI
│   ├── AzureAdminConsentController.php  # OAuth flow & consent
│   └── DmiController.php                # Email sending examples
├── Models/
│   ├── User.php                         # 🆕 User model with relationships
│   ├── Customer.php                     # 🆕 Customer/Tenant model
│   └── OutlookAdToken.php               # Token storage model
└── Services/
    └── TeamsServiceEmail.php            # Core email service

resources/views/
├── layouts/
│   └── app.blade.php                    # 🆕 Main layout
├── auth/
│   ├── login.blade.php                  # 🆕 Login page
│   └── register.blade.php               # 🆕 Register page
└── dashboard/
    ├── index.blade.php                  # 🆕 Dashboard
    ├── consent.blade.php                # 🆕 Consent flow
    └── tenant-details.blade.php         # 🆕 Tenant details

database/migrations/
├── 0001_01_01_000000_create_users_table.php
├── 2026_02_04_065242_create_outlook_ad_tokens_table.php
└── 2026_02_20_114329_create_customers_table.php  # 🆕

routes/
└── web.php                              # UI + API routes

config/
└── services.php                         # Azure configuration
```

---

## 🔧 Configuration

### Environment Variables

```env
AZURE_CLIENT_ID=your-client-id
AZURE_CLIENT_SECRET=your-secret
AZURE_REDIRECT_URI=${APP_URL}/azure/callback
AZURE_TENANT_ID=common
```

See `.env.example` for complete configuration.

---

## 🚀 Usage Examples

### Basic Email

```php
$service->forTenant($tenantId)
    ->sendEmail(
        fromEmail: 'hr@customer.com',
        to: 'employee@customer.com',
        subject: 'Welcome',
        htmlBody: '<h1>Welcome aboard!</h1>'
    );
```

### With Custom Headers (DMI Tracking)

```php
$service->forTenant($tenantId)
    ->sendEmail(
        fromEmail: 'security@customer.com',
        to: 'user@customer.com',
        subject: 'Phishing Test',
        htmlBody: '<h1>Security Alert</h1>',
        options: [
            'campaign_id' => 'phish-001',
            'headers' => [
                'X-Campaign-ID' => 'spring-2026',
                'X-DMI-Test' => 'true'
            ],
            'save_to_sent' => false
        ]
    );
```

### Bulk Sending with CC/BCC

```php
$service->forTenant($tenantId)
    ->sendEmail(
        fromEmail: 'announcements@customer.com',
        to: ['emp1@customer.com', 'emp2@customer.com'],
        subject: 'Update',
        htmlBody: '<p>Company update</p>',
        options: [
            'cc' => 'manager@customer.com',
            'bcc' => ['audit@customer.com'],
            'importance' => 'high'
        ]
    );
```

---

## 🛣️ API Routes

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/azure/admin-consent` | Initiate admin consent |
| GET | `/azure/callback` | OAuth callback handler |
| GET | `/azure/connected-tenants` | List all connected tenants |
| POST | `/azure/revoke-consent` | Revoke tenant integration |
| POST | `/dmi/send-campaign-email` | Send single campaign email |
| POST | `/dmi/send-bulk-emails` | Send to multiple recipients |
| POST | `/dmi/available-senders` | Get available sender addresses |

---

## 🔒 Security

- ✅ Token encryption at rest
- ✅ CSRF protection on OAuth flow
- ✅ Tenant ownership verification
- ✅ Rate limiting
- ✅ Audit logging
- ✅ Secure token refresh

---

## 🧪 Testing

```bash
# Test endpoint
php artisan serve
# Visit: http://localhost:8000/send-mail-test
```

Or create a test route:

```php
Route::get('/test', function () {
    $tenantId = \App\Models\OutlookAdToken::first()->tenant_id;
    
    return app(\App\Services\TeamsServiceEmail::class)
        ->forTenant($tenantId)
        ->sendEmail(
            fromEmail: 'test@customer.com',
            to: 'your@email.com',
            subject: 'Test',
            htmlBody: '<h1>Success!</h1>'
        );
});
```

---

## 🤝 Contributing

1. Fork the repository
2. Create your feature branch (`git checkout -b feature/amazing-feature`)
3. Commit changes (`git commit -m 'Add amazing feature'`)
4. Push to branch (`git push origin feature/amazing-feature`)
5. Open a Pull Request

---

## 📝 License

This project is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

---

## 🆘 Support

- **Issues**: Report bugs via GitHub Issues
- **Documentation**: See `MULTI_TENANT_DMI_GUIDE.md`
- **Microsoft Graph**: https://learn.microsoft.com/en-us/graph/

---

## 🎯 Roadmap

- [ ] Add webhook support for email tracking
- [ ] Implement template management
- [ ] Add campaign analytics dashboard
- [ ] Support for attachments
- [ ] Email scheduling
- [ ] A/B testing capabilities

---

**Built with ❤️ for Laravel developers implementing multi-tenant email solutions**

---

## About Laravel


Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework. You can also check out [Laravel Learn](https://laravel.com/learn), where you will be guided through building a modern Laravel application.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
