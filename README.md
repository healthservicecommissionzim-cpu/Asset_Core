# HSC AssetCore

**Health Service Commission Asset Management System**

A comprehensive asset management system for the Health Service Commission of Zimbabwe, built with Laravel 10 and Tailwind CSS.

## Features

- 🏥 **Asset Registry** - Complete asset lifecycle management (vehicles, ICT equipment, furniture, medical equipment)
- 👥 **User Management** - Role-based access control with 5 user roles
- 📋 **Resource Requests** - Staff can request resources with approval workflow
- 🔧 **Maintenance Management** - Work orders, maintenance plans, and service tracking
- 🚗 **Fleet Management** - Vehicle tracking, fuel logs, trip management, incident reporting
- 💻 **ICT Asset Tracking** - Software licenses, data wipe checklists, computer inventory
- 📊 **Reports & Analytics** - Asset valuation, depreciation, TCO analysis
- 🔍 **Audit System** - Room audits, audit trails, compliance tracking
- 🏷️ **QR Code Labels** - Generate and print asset labels
- 📱 **Mobile Scanner** - Quick asset lookup via QR/barcode scanning
- 🔔 **Alert System** - Notifications for expiring warranties, low stock, overdue returns
- 🔐 **Security** - Two-factor authentication, idle timeout, password policies

## Tech Stack

- **Backend**: Laravel 10.x (PHP 8.1+)
- **Frontend**: Tailwind CSS 3.x, Alpine.js
- **Database**: MySQL 8.0+
- **Build**: Vite
- **Authentication**: Laravel Breeze + Spatie Permissions
- **Charts**: Custom SVG charts

## Requirements

- PHP 8.1 or higher
- Composer 2.x
- MySQL 8.0 or higher
- Node.js 18.x or higher
- NPM or Yarn

## Installation

### 1. Clone the Repository

```bash
git clone https://github.com/healthservicecommissionzim-cpu/Asset_Core.git
cd Asset_Core
```

### 2. Install Dependencies

```bash
# Install PHP dependencies
composer install

# Install Node dependencies
npm install
```

### 3. Environment Configuration

```bash
# Copy the example environment file
cp .env.example .env

# Generate application key
php artisan key:generate
```

### 4. Configure Database

Edit `.env` file with your database credentials:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=hsc_asset_manager
DB_USERNAME=your_database_user
DB_PASSWORD=your_database_password
```

### 5. Configure Email (Optional but Recommended)

For notifications and password resets:

```env
MAIL_MAILER=smtp
MAIL_HOST=your_smtp_host
MAIL_PORT=587
MAIL_USERNAME=your_email
MAIL_PASSWORD=your_password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=noreply@hsc.org.zw
MAIL_FROM_NAME="HSC AssetCore"
```

### 6. Run Database Migrations

```bash
# Create database tables
php artisan migrate
```

### 7. Seed the Database

```bash
# Seed essential data (roles, departments, provinces)
php artisan db:seed
```

This will create:
- ✅ **User Roles & Permissions** (super-admin, administration, procurement, transport-officer, accounts, employee)
- ✅ **HSC Departments** (11 departments: HCDM, SPPM, CSIR, SUPP, PAID, LPCA, ICTIM, IARM, PCO, PROC, CACC)
- ✅ **Zimbabwe Provinces** (10 provinces as locations)

### 8. Create First Admin User

```bash
php artisan tinker
```

Then in the Tinker console:

```php
$user = \App\Models\User::create([
    'name' => 'System Administrator',
    'email' => 'admin@hsc.org.zw',
    'password' => bcrypt('your_secure_password'),
    'is_active' => true,
]);

$user->assignRole('super-admin');
exit;
```

### 9. Build Frontend Assets

```bash
# For development
npm run dev

# For production
npm run build
```

### 10. Create Storage Link

```bash
php artisan storage:link
```

### 11. Start the Application

```bash
# Development server
php artisan serve
```

Visit: `http://127.0.0.1:8000`

## Production Deployment

### Additional Steps for Production

1. **Optimize Configuration**
```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

2. **Set Proper Permissions**
```bash
chmod -R 775 storage bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache
```

3. **Environment Settings**
```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain.com
```

4. **Configure Queue Worker** (for background jobs)
```bash
php artisan queue:work --daemon
```

5. **Setup Scheduled Tasks** (add to crontab)
```bash
* * * * * cd /path-to-your-project && php artisan schedule:run >> /dev/null 2>&1
```

## User Roles

### 1. Super Admin (IT System Administrator)
- Full system access
- User management
- System settings
- Security configuration
- Backup and restore

### 2. Administration
- Asset creation and management
- Approval of requests
- Maintenance scheduling
- Audit management
- Full asset lifecycle control

### 3. Procurement
- Asset registration
- Import assets
- License management
- Request fulfillment

### 4. Transport Officer
- Vehicle management
- Trip logging
- Fuel management
- Maintenance work orders

### 5. Accounts
- Financial approvals
- Valuation reports
- Audit flags
- Read-only asset access

### 6. Employee
- View assigned items
- Request resources
- Report issues
- Log trips (as driver)

## Default Credentials

**⚠️ IMPORTANT**: Change these immediately after first login!

The seeder does not create a default user. You must create the first admin user manually using the Tinker command above.

## Registration Requirements

New users registering through the system must provide:
- Employment Number (7 digits + 1 capital letter, e.g., 1234567A)
- Work Email (must end with @hsc.org.zw)
- Full name, designation, department, and province
- Password (minimum 8 characters)
- Accept Acceptable Use Policy

**Note**: Backend validates email and employment number silently without showing hints to users.

## Key Features

### Authentication
- Custom HSC-branded login page with green gradient
- Self-registration with email verification
- Password reset functionality
- Acceptable Use Policy agreement
- Welcome modal on first login (auto-closes after 3 seconds)

### Dashboard
- Personalized greeting (Good morning/afternoon/evening)
- Role-based widgets and statistics
- Quick action buttons
- Needs attention alerts
- Asset status overview

### Asset Management
- Multi-category support (vehicles, ICT, furniture, medical equipment)
- Complete asset lifecycle tracking
- QR code generation and scanning
- Photo uploads and document attachments
- Depreciation calculation
- Maintenance history

### Approvals
- Multi-level approval workflows
- Email notifications
- Approval history tracking

### Reports
- Asset valuation report
- Depreciation schedules
- Total Cost of Ownership (TCO)
- Custom date ranges
- Export capabilities

## Scheduled Tasks

The system includes automated tasks that run via Laravel scheduler:

- **Daily Alerts**: Checks for expiring warranties, low stock, overdue items
- **Maintenance Orders**: Generates work orders based on maintenance plans
- **Database Backup**: Creates automated backups (configure in settings)

## Support

For issues, questions, or support:
- **Email**: ict@hsc.org.zw
- **Phone**: +263 242 773297

## License

Proprietary software developed for the Health Service Commission of Zimbabwe.

---

**Health Service Commission** | Procurement, Deployment and Retention of Quality Health Personnel
