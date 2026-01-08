# Digital Product Selling Website

A comprehensive PHP-based digital product marketplace with full e-commerce functionality, responsive design, and admin dashboard.

## Features

### User Features
- **Authentication System**: Registration, login, forgot password, email verification
- **Product Catalog**: Browse products with filters, search, and pagination
- **Product Details**: Detailed product pages with image galleries
- **Shopping Cart**: Add/remove items, update quantities
- **Checkout Process**: Multi-step checkout with multiple payment methods
- **Order Management**: View order history and download purchased products
- **User Profile**: Manage account settings and personal information
- **Responsive Design**: Mobile-first design with bottom navigation
- **Dark/Light Mode**: Theme switching support

### Admin Features
- **Dashboard**: Overview of sales, orders, and statistics
- **Product Management**: Add, edit, delete products with file uploads
- **Order Management**: View and manage customer orders
- **User Management**: View and manage registered users
- **Coupon System**: Create and manage discount codes
- **Reports & Analytics**: Sales reports and product analytics
- **Settings**: Configure payment gateways, taxes, and site settings
- **Support System**: Manage customer support tickets and FAQ

### Payment Integration
- **Razorpay**: Indian payment gateway (Cards, UPI, Net Banking)
- **Stripe**: International card payments
- **PayPal**: Global payment platform
- **Bank Transfer**: Manual bank transfer option

## Technology Stack

- **Frontend**: PHP, Bootstrap 5, Font Awesome, Vanilla JavaScript
- **Backend**: PHP 7.4+, MySQL/MariaDB
- **Payment Gateways**: Razorpay, Stripe, PayPal APIs
- **File Management**: Secure file upload and download system
- **Security**: Password hashing, SQL injection prevention, XSS protection

## Installation

### Prerequisites
- PHP 7.4 or higher
- MySQL/MariaDB
- Web server (Apache/Nginx)
- XAMPP/WAMP/MAMP (for local development)

### Setup Instructions

1. **Clone/Download the Project**
   ```bash
   git clone <repository-url>
   cd "Product Selling"
   ```

2. **Database Setup**
   - Create a new database named `digital_product_store`
   - Import the `database.sql` file into your database
   ```sql
   mysql -u root -p digital_product_store < database.sql
   ```

3. **Configuration**
   - Open `config.php` and update the database credentials:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   define('DB_NAME', 'digital_product_store');
   ```

4. **Payment Gateway Setup**
   - Update payment gateway credentials in `config.php`:
   ```php
   define('RAZORPAY_KEY_ID', 'your_razorpay_key');
   define('RAZORPAY_KEY_SECRET', 'your_razorpay_secret');
   define('STRIPE_PUBLISHABLE_KEY', 'your_stripe_key');
   define('STRIPE_SECRET_KEY', 'your_stripe_secret');
   define('PAYPAL_CLIENT_ID', 'your_paypal_client_id');
   define('PAYPAL_CLIENT_SECRET', 'your_paypal_secret');
   ```

5. **File Permissions**
   - Create the `uploads/` directory if it doesn't exist
   - Set appropriate permissions (755 for directories, 644 for files)

6. **Web Server Configuration**
   - Point your web server to the project root
   - Ensure mod_rewrite is enabled for clean URLs
   - Configure virtual host if needed

### Default Admin Account
- **Email**: admin@digitalstore.com
- **Password**: admin123

⚠️ **Important**: Change the default admin password after first login

## Directory Structure

```
Product Selling/
├── admin/                  # Admin dashboard files
├── api/                    # API endpoints
├── assets/                 # Static assets (CSS, JS, images)
├── pages/                  # Page templates
├── uploads/                # User uploads (product files, images)
├── config.php              # Configuration file
├── functions.php           # Helper functions
├── database.sql            # Database schema
├── index.php               # Main router
├── auth.php                # Authentication handler
├── download.php            # File download handler
└── README.md               # This file
```

## Key Pages

### User Pages
- **Home** (`index.php`) - Landing page with featured products
- **Products** (`index.php?page=products`) - Product listing with filters
- **Product Detail** (`index.php?page=product&id=X`) - Individual product page
- **Cart** (`index.php?page=cart`) - Shopping cart management
- **Checkout** (`index.php?page=checkout`) - Multi-step checkout process
- **Payment** (`index.php?page=payment`) - Payment processing
- **Orders** (`index.php?page=orders`) - Order history
- **Dashboard** (`index.php?page=dashboard`) - User dashboard
- **Profile** (`index.php?page=profile`) - User profile management

### Authentication Pages
- **Login** (`index.php?page=login`) - User login
- **Register** (`index.php?page=register`) - User registration
- **Forgot Password** (`index.php?page=forgot_password`) - Password reset request
- **Reset Password** (`index.php?page=reset_password`) - Password reset form

### Admin Pages
- **Admin Dashboard** (`admin/index.php`) - Admin home
- **Products** (`admin/products.php`) - Product management
- **Orders** (`admin/orders.php`) - Order management
- **Users** (`admin/users.php`) - User management
- **Coupons** (`admin/coupons.php`) - Coupon management
- **Reports** (`admin/reports.php`) - Analytics and reports
- **Settings** (`admin/settings.php`) - Site configuration

## API Endpoints

### Cart API (`api/cart.php`)
- `POST` with `action=add` - Add item to cart
- `POST` with `action=remove` - Remove item from cart
- `POST` with `action=update` - Update cart quantity
- `POST` with `action=get` - Get cart contents

### Coupon API (`api/coupon.php`)
- `POST` with `action=validate` - Validate coupon code

### Search API (`api/search.php`)
- `GET` with `q=query` - Search products

## Security Features

- **Password Hashing**: Uses PHP's `password_hash()` function
- **SQL Injection Prevention**: Prepared statements for all database queries
- **XSS Protection**: Input sanitization and output escaping
- **CSRF Protection**: Token-based form protection
- **File Upload Security**: File type validation and secure storage
- **Session Security**: Secure session configuration
- **Access Control**: Role-based permissions

