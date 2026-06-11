# PRISM — Setup Guide

PRISM is a secure mobile e-commerce web application built with PHP 8, MySQL, and vanilla JavaScript. This guide covers two deployment paths: **local development with XAMPP** and **production deployment on AWS EC2**.

---

## Table of Contents

1. [Local Development (XAMPP)](#part-1--local-development-xampp)
2. [EC2 Production Deployment](#part-2--ec2-production-deployment)
3. [Default Accounts](#part-3--default-accounts)
4. [Key Pages](#part-4--key-pages)
5. [Stripe Setup](#part-5--stripe-setup)
6. [Folder Reference](#part-6--folder-reference)
7. [Troubleshooting](#part-7--troubleshooting)

---

## Part 1 — Local Development (XAMPP)

### Prerequisites

| Tool | Version | Notes |
|------|---------|-------|
| XAMPP | 8.x | Includes Apache, MySQL, PHP 8.2 |
| Composer | 2.x | PHP dependency manager |
| Git | Any | Optional, for cloning the repo |

---

### 1.1 Clone / Place the Project

Place the `ICT2216_SSD` folder inside your XAMPP `htdocs` directory:

```
C:\xampp\htdocs\ICT2216_SSD\
```

Your folder structure should look like:

```
ICT2216_SSD/
├── db/
│   ├── schema.sql
│   ├── seed.sql
│   ├── forceschema.sql
│   └── forceseed.sql
├── inc/
├── js/
├── css/
├── images/
├── vendor/
├── config.php
├── db.php
├── index.php
├── support.php
├── thread.php
└── ...
```

---

### 1.2 Start XAMPP

1. Open the **XAMPP Control Panel**
2. Click **Start** next to **Apache**
3. Click **Start** next to **MySQL**

---

### 1.3 Install PHP Dependencies

Open a terminal in the project root and run:

```
cd C:\xampp\htdocs\ICT2216_SSD
composer install
```

This installs:
- `stripe/stripe-php` — Stripe payment integration
- `vlucas/phpdotenv` — `.env` file loader
- `phpmailer/phpmailer` — Email integration for OTPs

---

### 1.4 Configure Environment

Copy the example environment file and fill in your values:

```
copy .env.example .env
```

Edit `.env`:

```
DB_HOST=localhost
DB_USER=root
DB_PASS=
DB_NAME=prism_db
DB_PORT=3306

STRIPE_SECRET_KEY=sk_test_YOUR_KEY_HERE
STRIPE_PUBLIC_KEY=pk_test_YOUR_KEY_HERE

SMTP_HOST=
SMTP_USER=
SMTP_PASS=
SMTP_PORT=587
SMTP_FROM=noreply@prism.com
```

> **How Configuration Works (`.env` vs `config.php`)**: PRISM uses `config.php` to safely load variables from `.env` using `vlucas/phpdotenv`. `config.php` parses the `.env` file and defines PHP constants for the app to use. The hardcoded values you see in `config.php` (like `'root'`) are strictly **local development fallbacks** used only if the `.env` file is missing or a key is omitted.
> 
> **Security Rule**: Always store your real, secure credentials in `.env`. The `.env` file is untracked by Git (via `.gitignore`) to prevent secret leaks, whereas `config.php` is tracked in version control and only contains non-sensitive default placeholders.

> **Note:** If you have no Stripe keys yet, leave them blank. Stripe-dependent pages (payment, webhook) will not work, but all other pages will.

---

### 1.5 Set Up the Database

#### Option A — phpMyAdmin (recommended)

1. Open `http://localhost/phpmyadmin`
2. Click **Import**
3. Import `db/schema.sql` — creates the `prism_db` database and all tables
4. Import `db/seed.sql` — populates sample products and the default admin account

*(Note: If you need to wipe and reset your database completely, you can import `forceschema.sql` and `forceseed.sql` instead, which contain `DROP IF EXISTS` commands to cleanly overwrite the existing tables).*

#### Option B — Command line

```
"C:\xampp\mysql\bin\mysql.exe" -u root < db/schema.sql
"C:\xampp\mysql\bin\mysql.exe" -u root < db/seed.sql
```

> **Warning:** Only run `seed.sql` once. Running it again will create duplicate products. If you need to re-seed, truncate the `product` and `users` tables first in phpMyAdmin, or run `forceseed.sql` instead.

---

### 1.6 Open the Site

Visit: `http://localhost/ICT2216_SSD/`

---

### 1.7 Local Development: Password Reset & Email OTPs

When users forget their password, they must use an Email OTP to verify their identity (2FA is disabled for password resets). 

PRISM uses **PHPMailer** to send these OTPs. If you have provided valid `SMTP_` variables in your `.env` file, the OTP will be emailed to the user directly. 

If you are developing locally without an SMTP server (i.e. `SMTP_HOST` is left blank), PRISM will silently fallback and log the OTP directly to the local server's Apache error log.

**How to find your local fallback OTP:**
1. Submit your email on the "Forgot Password" form.
2. Open your XAMPP Apache error log. Depending on your configuration, this is usually located at:
   `C:\xampp\apache\logs\error.log` (or your OS equivalent).
3. Scroll to the bottom of the log to find the OTP block:
   ```text
   [Mon Oct 24 10:15:30.123456 2026] [php:notice] [pid 1234] [client 127.0.0.1:54321] =========================================
   [Mon Oct 24 10:15:30.123456 2026] [php:notice] [pid 1234] [client 127.0.0.1:54321] PASSWORD RESET OTP FOR test@example.com IS: 123456
   [Mon Oct 24 10:15:30.123456 2026] [php:notice] [pid 1234] [client 127.0.0.1:54321] =========================================
   ```
4. Enter this 6-digit code on the reset verification page.

---

## Part 2 — EC2 Production Deployment

| Item | Value |
|------|-------|
| Public IP | `3.19.71.233` |
| SSH Username | `student16` |
| Key File | `ICT2216-AY2526-T3-student16.pem` |
| OS | Ubuntu (AWS EC2) |
| Stack | Apache 2, PHP 8.2, MySQL, Composer |

---

### 2.1 Connect to the EC2 Instance

**Mac / Linux** — set key permissions first, then SSH in:

```bash
chmod 400 ICT2216-AY2526-T3-student16.pem
ssh -i ICT2216-AY2526-T3-student16.pem student16@3.19.71.233
```

**Windows** — use **PuTTY**:
1. Open **PuTTYgen**, load `ICT2216-AY2526-T3-student16.pem`, and save it as a `.ppk` file.
2. In **PuTTY**, set Host Name to `student16@3.19.71.233`, then under **Connection → SSH → Auth**, browse to the `.ppk` file and click **Open**.

---

### 2.2 Install Required Software

> Skip any package that is already installed on the instance.

```bash
sudo apt update && sudo apt upgrade -y
sudo apt install -y apache2 php8.2 php8.2-mysqli php8.2-mbstring php8.2-xml php8.2-curl \
    libapache2-mod-php8.2 mysql-server composer unzip git
sudo systemctl enable apache2 mysql
sudo systemctl start apache2 mysql
```

---

### 2.3 Deploy the Application Files

#### Option A — SCP from your local machine

Run this from your **local terminal** (not the EC2 shell):

```bash
scp -i ICT2216-AY2526-T3-student16.pem -r ./ICT2216_SSD student16@3.19.71.233:/var/www/html/
```

#### Option B — Git clone on the server

Run these commands on the **EC2 instance**:

```bash
cd /var/www/html
sudo git clone <your-repo-url> ICT2216_SSD
sudo chown -R www-data:www-data ICT2216_SSD
```

---

### 2.4 Install Composer Dependencies on the Server

```bash
cd /var/www/html/ICT2216_SSD
sudo composer install --no-dev --optimize-autoloader
```

---

### 2.5 Configure the Environment File

```bash
cp .env.example .env
nano .env
```

Fill in the following values:

```
DB_HOST=localhost
DB_USER=prism_user
DB_PASS=your_secure_password
DB_NAME=prism_db
DB_PORT=3306

STRIPE_SECRET_KEY=sk_live_YOUR_KEY
STRIPE_PUBLIC_KEY=pk_live_YOUR_KEY

SMTP_HOST=smtp.gmail.com
SMTP_USER=your_email@gmail.com
SMTP_PASS=your_gmail_app_password
SMTP_PORT=587
SMTP_FROM=noreply@prism.com
```

> **Email Note:** To send real emails for OTPs, you MUST configure the `SMTP_` variables above. If you use Gmail, generate an **App Password** from your Google Account settings and use it as your `SMTP_PASS`. If `SMTP_HOST` is left blank, OTPs will silently fall back to `/var/log/apache2/prism_error.log` instead of sending real emails.

Set correct ownership and permissions so only Apache can read the file:

```bash
sudo chmod 640 .env
sudo chown www-data:www-data .env
```

---

### 2.6 Set Up MySQL on EC2

Log in to MySQL as root and create the application database and user:

```bash
sudo mysql -u root
```

```sql
CREATE DATABASE prism_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'prism_user'@'localhost' IDENTIFIED BY 'your_secure_password';
GRANT ALL PRIVILEGES ON prism_db.* TO 'prism_user'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

Import the schema and seed data:

```bash
mysql -u prism_user -p prism_db < /var/www/html/ICT2216_SSD/db/schema.sql
mysql -u prism_user -p prism_db < /var/www/html/ICT2216_SSD/db/seed.sql
```

> **Warning:** Only run `seed.sql` once. Running it again will create duplicate products.

---

### 2.7 Configure Apache Virtual Host

Create a new site configuration file:

```bash
sudo nano /etc/apache2/sites-available/prism.conf
```

Paste the following content:

```apache
<VirtualHost *:80>
    ServerName 3.19.71.233
    DocumentRoot /var/www/html/ICT2216_SSD

    <Directory /var/www/html/ICT2216_SSD>
        AllowOverride All
        Require all granted
    </Directory>

    ErrorLog ${APACHE_LOG_DIR}/prism_error.log
    CustomLog ${APACHE_LOG_DIR}/prism_access.log combined
</VirtualHost>
```

Enable the new site and required modules, then disable the default site:

```bash
sudo a2ensite prism.conf
sudo a2enmod rewrite
sudo a2dissite 000-default.conf
sudo systemctl reload apache2
```

---

### 2.8 Set File Permissions

```bash
sudo chown -R www-data:www-data /var/www/html/ICT2216_SSD
sudo find /var/www/html/ICT2216_SSD -type d -exec chmod 755 {} \;
sudo find /var/www/html/ICT2216_SSD -type f -exec chmod 644 {} \;
sudo chmod 640 /var/www/html/ICT2216_SSD/.env
```

---

### 2.9 Harden PHP for Production

Open the PHP configuration file:

```bash
sudo nano /etc/php/8.2/apache2/php.ini
```

Find and set the following directives:

```
display_errors = Off
log_errors = On
expose_php = Off
```

Reload Apache to apply the changes:

```bash
sudo systemctl reload apache2
```

---

### 2.10 Harden Session Cookies

In `session_manager.php`, add the following lines **before** the `session_start()` call:

```php
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', 1);
ini_set('session.cookie_samesite', 'Lax');
```

This prevents JavaScript from accessing the session cookie, restricts it to HTTPS, and blocks cross-site request forgery via cookie leakage.

---

### 2.11 (Optional) Enable HTTPS

#### With a domain name — Let's Encrypt (free, trusted certificate)

```bash
sudo apt install certbot python3-certbot-apache -y
sudo certbot --apache -d your-domain.com
```

#### IP-only access — Self-signed certificate

```bash
sudo openssl req -x509 -nodes -days 365 -newkey rsa:2048 \
  -keyout /etc/ssl/private/prism.key \
  -out /etc/ssl/certs/prism.crt
sudo a2enmod ssl
```

> **Note:** Self-signed certificates will trigger a browser warning for visitors. They are acceptable for internal or academic use but not recommended for public-facing production sites.

---

### 2.12 Access the Deployed Application

Open a browser and navigate to:

```
http://3.19.71.233/
```

If HTTPS was configured in step 2.11, use `https://` instead.

---

## Part 3 — Default Accounts

After running `seed.sql`, the following accounts are available:

| Role | Email | Password |
|------|-------|----------|
| Admin | `admin@example.com` | `Test1234` |

Register a new account through the site for a standard user account.

---

## Part 4 — Key Pages

| URL | Description |
|-----|-------------|
| `/index.php` | Home page |
| `/brands.php` | Browse phones by brand |
| `/compare.php` | Side-by-side spec comparison |
| `/survey.php` | PRISM Match recommendation survey |
| `/community.php` | Community forum overview |
| `/thread.php` | View individual community discussion threads |
| `/profile.php` | User profile (login required) |
| `/checkout.php` | Checkout (login + cart required) |
| `/dev.php` | Admin dashboard (admin role required) |
| `/support.php` | Submit & Check Customer Support Tickets |

### Admin Dashboard

Log in as `admin@example.com` / `Test1234` and you will be redirected to `dev.php`.

From the admin dashboard you can:
- **Products** — Create, edit, and delete products
- **Users** — Search, create, edit, and delete user accounts
- **2FA Management** — Remove 2FA from any standard user account
- **Orders** — View all orders and update order status
- **Support Tickets** — View user support requests and reply to tickets
- **Security Logs** — Review system security events and failed login attempts

---

## Part 5 — Stripe Setup

To enable real payments:

1. Create a free account at [https://stripe.com](https://stripe.com)
2. Go to **Developers → API Keys**
3. Copy your **test** secret key (`sk_test_...`) and publishable key (`pk_test_...`)
4. Paste them into your `.env` file
5. For local webhooks, set your endpoint to `http://localhost/ICT2216_SSD/webhook.php`
6. For production webhooks, set your endpoint to `http://3.19.71.233/webhook.php`

> In production, replace test keys with live keys (`sk_live_...` / `pk_live_...`) and ensure HTTPS is enabled (see step 2.11).

---

## Part 6 — Folder Reference

```
ICT2216_SSD/
├── db/                     # SQL setup files
│   ├── schema.sql          # Creates database and all tables
│   ├── seed.sql            # Sample products + default admin user
│   ├── forceschema.sql     # Schema recreation (DROP IF EXISTS)
│   └── forceseed.sql       # Seed recreation (DROP IF EXISTS)
├── inc/                    # Reusable PHP partials (nav, cart, modals)
├── js/                     # Frontend JavaScript
├── css/                    # Stylesheets
├── images/                 # Product and brand images
├── vendor/                 # Composer dependencies (PHPMailer, Stripe, vlucas)
├── config/                 # Additional config files
├── config.php              # Loads .env and defines constants
├── db.php                  # MySQLi singleton connection class
├── product_db.php          # Exposes $conn for procedural pages
├── session_manager.php     # Session start + role-check helpers
├── validation_helper.php   # Input validation functions
├── devFunctions.php        # Admin CRUD functions
├── support.php             # Customer support ticketing portal
├── thread.php              # Community forum thread viewer
└── README.md               # This file
```

---

## Part 7 — Troubleshooting

### Local (XAMPP)

**Blank page / JSON shown instead of the site**
- Make sure Apache is running in XAMPP
- Confirm the project is inside `htdocs/ICT2216_SSD/`

**"Connection failed" on page load**
- Check that MySQL is started in XAMPP
- Verify your `.env` DB credentials match your XAMPP MySQL setup (default: user `root`, no password)

**Register says "An error occurred"**
- Open browser DevTools → Network tab → check the response from `process_register.php`
- Ensure `vendor/` exists (run `composer install`)

**Images not showing**
- Confirm image files exist in the `images/` folder
- Check `image_url` values in the `product` table via phpMyAdmin match actual filenames

**Stripe errors**
- Double-check `STRIPE_SECRET_KEY` in `.env` starts with `sk_test_`
- Stripe requires HTTPS in production; use test mode locally

**"Call to undefined function" errors**
- Run `composer install` to restore the `vendor/` directory

---

### EC2 Production

**Apache not serving pages**
- Check the service status: `sudo systemctl status apache2`
- Review the error log: `sudo tail -n 50 /var/log/apache2/prism_error.log`
- Ensure the virtual host was enabled and Apache was reloaded (step 2.7)

**MySQL connection refused**
- Start the service: `sudo systemctl start mysql`
- Verify the `.env` credentials (`DB_USER`, `DB_PASS`, `DB_NAME`) match the user created in step 2.6

**Permission denied on files**
- Run: `sudo chown -R www-data:www-data /var/www/html/ICT2216_SSD`
- Reapply permissions from step 2.8

**`composer: command not found`**
- Install Composer: `sudo apt install composer -y`

**`vendor/` directory missing on the server**
- Run: `cd /var/www/html/ICT2216_SSD && sudo composer install`

**SSH key permission error (`WARNING: UNPROTECTED PRIVATE KEY FILE`)**
- Run: `chmod 400 ICT2216-AY2526-T3-student16.pem`

**Port 80 not reachable from browser**
- Check your EC2 Security Group in the AWS Console — ensure an inbound rule allows TCP port 80 (and port 443 if using HTTPS) from `0.0.0.0/0`
