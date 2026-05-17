# Laravel Admin Panel - Setup Guide

This is a Laravel-based admin panel migrated from core PHP with Skin Tone and Coupon management features.

## Requirements

- PHP >= 8.1
- Composer
- MySQL/MariaDB
- Node.js & NPM (optional, for asset compilation)

## Installation Steps

### 1. Configure Database

Edit `.env` file and set your database credentials:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=your_database_name
DB_USERNAME=your_username
DB_PASSWORD=your_password
```

### 2. Install Dependencies

```bash
composer install
```

### 3. Generate Application Key

```bash
php artisan key:generate
```

### 4. Run Migrations

```bash
php artisan migrate
```

### 5. Start Development Server

```bash
php artisan serve
```

The application will be available at: `http://localhost:8000`

## Features

### Skin Tone Management
- **CRUD Operations**: Create, Read, Update, Delete skin tones
- **Fields**:
  - Name (required)
  - Color Code (required, hex color picker)
  - Title (optional)
  - Subtitle (optional)
  - Description (optional)
- **Server-side Pagination**: 12 items per page
- **Validation**: Proper form validation with error messages

### Coupon Management
- **CRUD Operations**: Full coupon management
- **Fields**:
  - Code (unique, required)
  - Title (required)
  - Discount Type (percentage/flat)
  - Discount Value
  - Max Discount
  - Minimum Booking Amount
  - Total Usage Limit
  - Per User Limit
  - Start Date & End Date
  - Status (Active/Inactive/Expired)
- **Features**:
  - Toggle coupon status
  - Soft delete functionality
  - Most used coupons report
  - Server-side pagination (10 items per page)
  - Automatic expiry detection

## Routes

### Skin Tones
- `GET /skin-tones` - List all skin tones
- `GET /skin-tones/create` - Create form
- `POST /skin-tones` - Store new skin tone
- `GET /skin-tones/{id}/edit` - Edit form
- `PUT /skin-tones/{id}` - Update skin tone
- `DELETE /skin-tones/{id}` - Delete skin tone

### Coupons
- `GET /coupons` - List all coupons
- `GET /coupons/create` - Create form
- `POST /coupons` - Store new coupon
- `GET /coupons/{id}/edit` - Edit form
- `PUT /coupons/{id}` - Update coupon
- `DELETE /coupons/{id}` - Soft delete coupon
- `POST /coupons/{id}/toggle-status` - Toggle coupon status

## Layout Structure

The application uses a common Blade layout system:

- **Main Layout**: `resources/views/layouts/app.blade.php`
- **Header**: `resources/views/layouts/header.blade.php`
- **Sidebar**: `resources/views/layouts/sidebar.blade.php`
- **Footer**: `resources/views/layouts/footer.blade.php`

## Assets

All assets from the original admin panel have been copied to:
- `public/assets/`

## Database Schema

### skin_tones Table
```sql
- id (bigint, primary key)
- name (varchar)
- color_code (varchar)
- title (varchar, nullable)
- subtitle (varchar, nullable)
- description (text, nullable)
- created_at (timestamp)
- updated_at (timestamp)
```

### coupons Table
```sql
- id (bigint, primary key)
- code (varchar, unique)
- title (varchar)
- discount_type (enum: percentage, flat)
- discount_value (decimal)
- max_discount (decimal, nullable)
- min_amount (decimal)
- total_limit (integer)
- per_user_limit (integer)
- used (integer)
- total_discount (decimal)
- start_date (date)
- end_date (date)
- status (enum: Active, Inactive, Expired)
- is_deleted (boolean)
- created_at (timestamp)
- updated_at (timestamp)
```

## Troubleshooting

### Port Already in Use
If port 8000 is already in use, specify a different port:
```bash
php artisan serve --port=8001
```

### Permission Issues
If you encounter permission issues:
```bash
chmod -R 775 storage bootstrap/cache
```

### Database Connection Error
Make sure your MySQL service is running and credentials in `.env` are correct.

## Development

To modify the admin panel:
1. Controllers are in `app/Http/Controllers/`
2. Models are in `app/Models/`
3. Views are in `resources/views/`
4. Routes are in `routes/web.php`
5. Validation rules are in `app/Http/Requests/`

## Production Deployment

Before deploying to production:

```bash
# Optimize configuration
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Set APP_ENV to production in .env
APP_ENV=production
APP_DEBUG=false
```

## Support

For issues or questions, please refer to the Laravel documentation: https://laravel.com/docs
