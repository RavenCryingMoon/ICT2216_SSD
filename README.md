PRISM — Setup & Deployment Guide

PRISM is a secure mobile e-commerce web application built with PHP 8.2, MySQL 8, and vanilla JavaScript. It is an academic project for ICT2216 Secure Software Development.

This guide covers three deployment paths:


Local development with XAMPP
Local development with Docker Compose
Production deployment on AWS EC2 (automated via CI/CD)



Table of Contents


CI/CD Pipeline
Local Development (XAMPP)
Local Development (Docker Compose)
Running Tests
EC2 Production Deployment
Default Accounts
Key Pages
Stripe Setup
Folder Reference
Troubleshooting
Environment Variables Reference
Security Controls Deep-Dive



Part 1 — CI/CD Pipeline

PRISM uses a GitHub Actions pipeline (.github/workflows/ci-cd.yml) that runs automatically on every push and pull request to main. The pipeline consists of five sequential jobs:

push / PR to main
       │
       ├─ Job 1: Build & Lint  ──────────────────────────── (all triggers)
       │    ├─ PHP 8.2 syntax check on all source files
       │    └─ Composer dependency install
       │
       ├─ Job 2: Security Scan ──────────────────────────── (all triggers)
       │    ├─ Gitleaks — secret/credential leak detection (full git history)
       │    ├─ composer audit — known CVE check on dependencies
       │    ├─ Semgrep SAST — PHP, OWASP Top 10, and secrets rulesets
       │    └─ OWASP Dependency-Check — CVE report (uploaded as artifact)
       │
       ├─ Job 3: Database Test & Automated Testing ──────── (after 1 & 2 pass)
       │    ├─ Spins up a MySQL 8 service container
       │    ├─ Imports db/schema.sql and verifies all 16 tables are created
       │    ├─ Imports db/seed.sql and verifies product/user counts
       │    ├─ Re-applies db/forceschema.sql + db/forceseed.sql (reset path)
       │    ├─ Validates db/add_account_lockout.sql and
       │    │   db/add_support_ticket_token.sql against a simulated legacy schema
       │    ├─ Verifies PHP ↔ DB connection
       │    ├─ Starts the PHP built-in server (127.0.0.1:8080)
       │    └─ Runs the PHPUnit suite (`vendor/bin/phpunit`) — unit + integration tests
       │
       ├─ Job 4: Docker Image ───────────────────────────── (push to main only)
       │    ├─ Builds the Docker image
       │    └─ Pushes to GitHub Container Registry (GHCR) with :latest and :<sha> tags
       │
       └─ Job 5: Deploy to EC2 ─────────────────────────── (push to main only)
            ├─ SSH into the EC2 instance
            ├─ Pulls the new image from GHCR
            ├─ Stops and removes the old container
            └─ Starts the new container (ports 80 & 443, --env-file .env)

Required GitHub Secrets

The following secrets must be configured in Settings → Secrets and variables → Actions for the full pipeline to work:

SecretUsed ByDescriptionGITHUB_TOKENJobs 2, 4Auto-provided by GitHub; grants GHCR push & Gitleaks accessSTRIPE_SECRET_KEYJob 3Stripe secret key (written to CI .env)STRIPE_PUBLIC_KEYJob 3Stripe publishable key (written to CI .env)SMTP_HOSTJob 3SMTP server hostnameSMTP_USERJob 3SMTP username / emailSMTP_PASSJob 3SMTP password / app passwordEC2_SSH_PRIVATE_KEYJob 5Private key to SSH into the EC2 instanceEC2_HOSTJob 5Public IP or hostname of the EC2 instanceEC2_USERJob 5SSH username on EC2 (e.g. ubuntu)EC2_DEPLOY_PATHJob 5Absolute path on EC2 where the .env file lives


Stripe/SMTP secrets are optional for the CI database test — missing values will simply write empty strings into the CI .env, which only affects Stripe and email features.




Part 2 — Local Development (XAMPP)

Prerequisites

ToolVersionNotesXAMPP8.xIncludes Apache, MySQL, PHP 8.2Composer2.xPHP dependency managerGitAnyFor cloning the repo


2.1 Clone / Place the Project

Place the ICT2216_SSD folder inside your XAMPP htdocs directory:

C:\xampp\htdocs\ICT2216_SSD\


2.2 Start XAMPP


Open the XAMPP Control Panel
Click Start next to Apache
Click Start next to MySQL



2.3 Install PHP Dependencies

Open a terminal in the project root and run:

cd C:\xampp\htdocs\ICT2216_SSD
composer install

This installs:


stripe/stripe-php — Stripe payment integration
vlucas/phpdotenv — .env file loader
phpmailer/phpmailer — Email integration for OTPs
spomky-labs/otphp — TOTP/HOTP library for 2FA
chillerlan/php-qrcode — QR code generation for 2FA setup
phpunit/phpunit (dev) — automated test runner (see Part 4)



2.4 Configure Environment

Copy the example environment file and fill in your values:

copy .env.example .env

Edit .env:

envDB_HOST=localhost
DB_USER=root
DB_PASS=
DB_NAME=prism_db
DB_PORT=3306

STRIPE_SECRET_KEY=sk_test_YOUR_KEY_HERE
STRIPE_PUBLIC_KEY=pk_test_YOUR_KEY_HERE
STRIPE_WEBHOOK_SECRET=whsec_YOUR_WEBHOOK_SIGNING_SECRET

SMTP_HOST=
SMTP_USER=
SMTP_PASS=
SMTP_PORT=587
SMTP_FROM=noreply@prism.com


How Configuration Works: PRISM uses config.php to safely load variables from .env via vlucas/phpdotenv. config.php parses the .env file and defines PHP constants. The hardcoded values in config.php are strictly local development fallbacks used only if .env is missing or a key is omitted.

Security Rule: Always store real credentials in .env. The .env file is git-ignored to prevent secret leaks; config.php is tracked and contains only non-sensitive placeholder defaults.




Note: If you have no Stripe keys yet, leave them blank. Stripe-dependent pages (payment, webhook) will not work, but all other pages will.




2.5 Set Up the Database

Option A — phpMyAdmin (recommended)


Open http://localhost/phpmyadmin
Click Import
Import db/schema.sql — creates the prism_db database and all tables
Import db/seed.sql — populates sample products and the default admin account


(To wipe and reset completely, import forceschema.sql then forceseed.sql instead — they include DROP IF EXISTS statements.)

Option B — Command line

bash"C:\xampp\mysql\bin\mysql.exe" -u root < db/schema.sql
"C:\xampp\mysql\bin\mysql.exe" -u root < db/seed.sql


Warning: Only run seed.sql once. Running it again will create duplicate products. Use forceseed.sql to re-seed safely.




Migrations: schema.sql already includes every column the app needs (account lockout, support ticket tokens, etc.), so a fresh install does not need to run the migration files. db/add_account_lockout.sql and db/add_support_ticket_token.sql are only for upgrading a pre-existing/legacy database that predates those columns.




2.6 Open the Site

Visit: http://localhost/ICT2216_SSD/


2.7 Local Development: Password Reset & Email OTPs

PRISM uses PHPMailer to send OTPs for registration and password reset. If SMTP_HOST is left blank in .env, PRISM silently falls back to logging the OTP to the Apache error log.

How to find your local fallback OTP:


Submit your email on the Forgot Password form.
Open your XAMPP Apache error log (usually at C:\xampp\apache\logs\error.log).
Look for a block like:


text   [Mon Oct 24 10:15:30.123456 2026] [php:notice] PASSWORD RESET OTP FOR test@example.com IS: 123456


Enter this 6-digit code on the reset verification page.



Part 3 — Local Development (Docker Compose)

Docker Compose is the fastest way to spin up an isolated local environment without XAMPP.

Prerequisites

ToolVersionDocker DesktopLatestDocker Composev2 (bundled with Docker Desktop)

3.1 Start the Stack

bashdocker compose up --build

This starts two containers:


web — PHP 8.2 + Apache (HTTP on 8080, HTTPS on 8443)
db — MySQL 8 with prism_db auto-created from db/schema.sql and db/seed.sql


The web container reads DB credentials from environment variables set in docker-compose.yml. Optional secrets (Stripe, SMTP) are passed through from your host .env file.

3.2 Access the Site

URLDescriptionhttp://localhost:8080/HTTP (auto-redirected to HTTPS for non-local hosts)https://localhost:8443/HTTPS with self-signed cert (browser warning expected)

3.3 Stop the Stack

bashdocker compose down

To also remove the MySQL volume (wipe the database):

bashdocker compose down -v


Note: The Docker image is also built and published automatically by the CI/CD pipeline (Job 4) to GHCR on every push to main.




Part 4 — Running Tests

PRISM has a PHPUnit test suite (phpunit.xml) covering both unit and integration tests, run automatically in CI (Part 1, Job 3) but also runnable locally.

tests/
├── Unit/                                # Pure logic, no DB/HTTP required
│   ├── ConfigUnitTest.php
│   ├── CsrfHelperTest.php
│   ├── SessionManagerTest.php
│   └── ValidationHelperTest.php
└── Integration/                         # Hit a live DB and/or HTTP server
    ├── AccountLockoutIntegrationTest.php
    ├── AdminAccessControlIntegrationTest.php
    ├── AuthWorkflowIntegrationTest.php
    ├── CartEndpointIntegrationTest.php / CartFunctionIntegrationTest.php
    ├── DatabaseIntegrationTest.php
    ├── ForumReplyDeleteIntegrationTest.php / ForumWorkflowIntegrationTest.php
    ├── InvalidWebhookIntegrationTest.php / WebhookSafetyIntegrationTest.php
    ├── PasswordResetValidationIntegrationTest.php / ResetOtpIntegrationTest.php
    ├── ProfileWorkflowIntegrationTest.php
    ├── PublicPagesIntegrationTest.php
    ├── RegisterOtpIntegrationTest.php / RegistrationWorkflowIntegrationTest.php
    ├── ReviewWorkflowIntegrationTest.php
    ├── SupportWorkflowIntegrationTest.php
    ├── SurveyWorkflowIntegrationTest.php
    └── TwoFactorBackupCodeIntegrationTest.php

Run locally

bashcomposer install

# Unit tests only (no DB/server required)
vendor/bin/phpunit --testsuite "Unit Tests"

# Full suite (requires the DB to be set up per Part 2.5, plus a running PHP server)
php -S 127.0.0.1:8080 -t . &
PRISM_BASE_URL=http://127.0.0.1:8080 vendor/bin/phpunit

Integration tests read the PRISM_BASE_URL environment variable to know which server to send HTTP requests to. If unset, they default to https://ict2216_ssd-web-1 (the Docker Compose service hostname) — so when running locally outside Docker, always set PRISM_BASE_URL explicitly, as shown above.


Part 5 — EC2 Production Deployment


CI/CD Auto-Deploy: When code is pushed to main and all pipeline jobs pass, the EC2 instance is updated automatically (see Part 1, Job 5). The manual steps below are for initial server setup only.



ItemValuePublic IP3.19.71.233SSH Usernamestudent16Key FileICT2216-AY2526-T3-student16.pemOSUbuntu (AWS EC2)StackDocker + GHCR


5.1 Connect to the EC2 Instance

Mac / Linux:

bashchmod 400 ICT2216-AY2526-T3-student16.pem
ssh -i ICT2216-AY2526-T3-student16.pem student16@3.19.71.233

Windows — PuTTY:


Open PuTTYgen, load ICT2216-AY2526-T3-student16.pem, save as .ppk.
In PuTTY, set Host Name to student16@3.19.71.233, then under Connection → SSH → Auth, browse to the .ppk file and click Open.



5.2 Install Docker on EC2

bashsudo apt update && sudo apt install -y docker.io
sudo systemctl enable --now docker
sudo usermod -aG docker $USER   # log out and back in after this


5.3 Create the Production .env File

bashmkdir -p ~/prism
nano ~/prism/.env

Fill in production values:

envDB_HOST=<rds-or-mysql-host>
DB_USER=prism_user
DB_PASS=your_secure_password
DB_NAME=prism_db
DB_PORT=3306

STRIPE_SECRET_KEY=sk_live_YOUR_KEY
STRIPE_PUBLIC_KEY=pk_live_YOUR_KEY
STRIPE_WEBHOOK_SECRET=whsec_YOUR_WEBHOOK_SIGNING_SECRET

SMTP_HOST=smtp.gmail.com
SMTP_USER=your_email@gmail.com
SMTP_PASS=your_gmail_app_password
SMTP_PORT=587
SMTP_FROM=noreply@prism.com

Set strict permissions:

bashchmod 600 ~/prism/.env


Make sure the EC2_DEPLOY_PATH GitHub secret is set to the directory containing this .env (e.g. /home/student16/prism).




5.4 First Manual Deploy

On the first deployment (before CI/CD runs), pull and start the image manually:

bashecho "$GITHUB_TOKEN" | docker login ghcr.io -u <github-username> --password-stdin
docker pull ghcr.io/<org>/<repo>:latest
docker run -d \
  --name prism-app \
  --restart unless-stopped \
  -p 80:80 \
  -p 443:443 \
  --env-file ~/prism/.env \
  ghcr.io/<org>/<repo>:latest

After this, all subsequent deployments are handled automatically by the pipeline.


5.5 EC2 Security Group

Ensure the following inbound rules are set in the AWS Console:

PortProtocolSourcePurpose22TCPYour IPSSH access80TCP0.0.0.0/0HTTP (redirects to HTTPS)443TCP0.0.0.0/0HTTPS


Part 6 — Default Accounts

After running seed.sql (or starting Docker Compose), the following account is available:

RoleEmailPasswordAdminadmin@example.comTest1234

Register a new account through the site for a standard user account.


Part 7 — Key Pages

URLDescription/index.phpHome page/brands.phpBrowse phones by brand/phone.phpProduct detail page/compare.phpSide-by-side spec comparison/survey.phpPRISM Match recommendation survey/community.phpCommunity forum overview/forum_thread.phpView individual forum threads/about.phpAbout PRISM/profile.phpUser profile (login required)/edit_profile.phpEdit profile details (login required)/checkout.phpCheckout (login + cart required)/payment.phpStripe payment page/order_success.phpOrder confirmation (Stripe and offline/mock payment flows)/orders.phpView your orders (login required)/ordersdetail.phpView a single order's details (login required)/support.phpSubmit & check customer support tickets/setup_2fa.phpSet up TOTP two-factor authentication/verify_2fa.php2FA verification on login/dev.phpAdmin dashboard (admin role required)

Admin Dashboard (/dev.php)

Log in as admin@example.com / Test1234 and you will be redirected to dev.php.

From the admin dashboard you can:


Products — Create, edit, and delete products
Users — Search, create, edit, and delete user accounts
2FA Management — Remove 2FA from any standard user account
Orders — View all orders and update order status
Support Tickets — View user support requests and reply to tickets
Security Logs — Review system security events and failed login attempts



Part 8 — Stripe Setup

To enable real payments:


Create a free account at https://stripe.com
Go to Developers → API Keys
Copy your test secret key (sk_test_...) and publishable key (pk_test_...)
Add STRIPE_WEBHOOK_SECRET from Developers → Webhooks → your endpoint → Signing secret
Paste all values into your .env file


Webhook endpoints:


Local (XAMPP): http://localhost/ICT2216_SSD/webhook.php
Local (Docker): http://localhost:8080/webhook.php
Production: http://3.19.71.233/webhook.php



In production, replace test keys with live keys (sk_live_... / pk_live_...) and ensure HTTPS is enabled.




Part 9 — Folder Reference

ICT2216_SSD/
├── .github/
│   └── workflows/
│       └── ci-cd.yml                # GitHub Actions CI/CD pipeline (5 jobs)
├── db/
│   ├── schema.sql                   # Creates database and all 16 tables (includes all migration columns)
│   ├── seed.sql                     # Sample products + default admin user
│   ├── forceschema.sql              # Schema recreation (DROP IF EXISTS)
│   ├── forceseed.sql                # Seed recreation (DROP IF EXISTS)
│   ├── add_account_lockout.sql      # Legacy-DB migration: adds account lockout columns
│   └── add_support_ticket_token.sql # Legacy-DB migration: adds support ticket public_token
├── inc/                             # Reusable PHP partials
│   ├── nav.php                      # Navigation bar
│   ├── head.php                     # HTML <head> with meta tags
│   ├── banner.php                   # Hero/banner section
│   ├── footer.php                   # Page footer
│   ├── login.php                    # Login modal
│   ├── register.php                 # Registration modal
│   ├── cart.php                     # Cart sidebar
│   ├── forgotPassword.php           # Forgot password modal
│   ├── dev_modals.php               # Admin dashboard modals (CRUD)
│   ├── getProductDetails.php        # AJAX product detail partial
│   ├── productCreateForm.php        # Admin: create product form
│   ├── productEditForm.php          # Admin: edit product form
│   └── productDeleteForm.php        # Admin: delete product form
├── tests/                           # PHPUnit suite — see Part 4
│   ├── Unit/                        # Logic-only tests (config, CSRF, session, validation)
│   └── Integration/                 # DB- and HTTP-backed workflow tests
├── css/                             # Stylesheets (one per page + main.css)
├── js/                              # Frontend JavaScript (one per page + main.js)
├── images/                          # Product and brand images
├── vendor/                          # Composer dependencies (auto-generated)
│
│   # Pages (public / customer-facing)
├── index.php                        # Home page
├── about.php                        # About PRISM
├── brands.php                       # Browse phones by brand
├── phone.php                        # Product detail page
├── compare.php                      # Side-by-side spec comparison
├── survey.php                       # PRISM Match recommendation survey
├── community.php                    # Community forum overview
├── forum_thread.php                 # View an individual forum thread
├── forum.php / thread.php           # Legacy URL redirects → community.php / forum_thread.php
├── support.php                      # Submit & check customer support tickets
│
│   # Auth & account
├── login_process.php                # Login, brute-force lockout, 2FA redirect
├── logout.php                       # Session logout
├── process_register.php             # Registration + OTP email
├── verify_register_otp.php          # Registration OTP verification page
├── forgotPassword_process.php       # Forgot password OTP dispatch
├── resetPassword_process.php        # Password reset with OTP verification
├── password_reset_success.php       # Password reset confirmation page
├── verify_reset_2fa.php             # 2FA verification during password reset
├── setup_2fa.php                    # TOTP 2FA enrolment (QR code generation)
├── verify_2fa.php                   # TOTP 2FA verification on login
├── profile.php                      # User profile (view)
├── edit_profile.php                 # Edit profile details
│
│   # Cart, checkout & payment
├── add_to_cart.php                  # AJAX: add item to cart
├── get_cart.php                     # AJAX: fetch current cart contents
├── update_cart.php                  # AJAX: update cart item quantity
├── save_cart_to_server.php          # Persist guest/local cart to server-side session
├── cartFunctions.php                # Cart add/update/remove helpers
├── checkout.php                     # Checkout (login + cart required)
├── checkout_info.php                # Checkout shipping/billing info step
├── checkout_functions.php           # Checkout processing helpers
├── payment.php                      # Stripe payment page
├── success_payment.php              # Stripe payment success handler (primary flow)
├── success_payment2.php             # Alternative/legacy Stripe success handler
├── order_success.php                # Order confirmation (Stripe + offline/mock flows)
├── webhook.php                      # Stripe webhook handler
├── db_insert.php                    # insertPayment() — writes payment records
├── orders.php / vieworders.php      # View your orders
├── ordersdetail.php / viewordersdetail.php # View a single order's details
│
│   # Admin dashboard
├── dev.php                          # Admin dashboard (admin role required)
├── devFunctions.php                 # Admin CRUD business logic
│
│   # Forum, reviews & survey handlers
├── forum_process.php                # Forum post/thread write operations
├── review_process.php               # Product review submit/validate
├── support_process.php              # Support ticket submission
├── survey_process.php               # Survey response handling
│
│   # Core / shared infrastructure
├── config.php                       # Loads .env and defines PHP constants
├── db.php                           # MySQLi singleton connection class
├── product_db.php                   # Exposes $conn for procedural pages
├── session_manager.php              # Session config, start, and role-check helpers
├── csrf_helper.php                  # CSRF token generation and validation
├── validation_helper.php            # Input sanitisation and validation functions
├── error_helper.php                 # Client-safe error messages for caught Throwables
├── mailer.php                       # PHPMailer wrapper for OTP emails
│
├── test_db.php                      # Manual dev script — simulates a registration POST
│
├── Dockerfile                       # Multi-stage Docker build (Composer + PHP/Apache)
├── docker-compose.yml                # Local dev stack (web + db containers)
├── composer.json / composer.lock    # PHP dependency manifest + lockfile
├── phpunit.xml                      # PHPUnit config (Unit + Integration suites)
├── .env.example                     # Environment variable template (committed)
├── .env                             # Local secrets (git-ignored, never committed)
├── .gitignore                       # Excludes vendor/, .env, IDE files
├── .semgrepignore                   # Excludes seed SQL files from SAST scans
├── .dockerignore                    # Excludes dev files from Docker build context
├── SECURITY.md                      # Vulnerability reporting policy & security controls
└── README.md                        # This file


Note: forum.php and thread.php are legacy URLs kept only as 301 redirects; success_payment2.php is a legacy alternative to success_payment.php — see order_success.php for the page that handles both Stripe and offline payment flows. test_db.php is a manual developer script, not part of the served application.




Part 10 — Troubleshooting

Local (XAMPP)

Blank page / JSON shown instead of the site


Make sure Apache is running in XAMPP
Confirm the project is inside htdocs/ICT2216_SSD/


"Connection failed" on page load


Check that MySQL is started in XAMPP
Verify your .env DB credentials match your XAMPP MySQL setup (default: user root, no password)


Register says "An error occurred"


Open browser DevTools → Network tab → check the response from process_register.php
Ensure vendor/ exists (run composer install)


Images not showing


Confirm image files exist in the images/ folder
Check image_url values in the product table via phpMyAdmin match actual filenames


Stripe errors


Double-check STRIPE_SECRET_KEY in .env starts with sk_test_
Stripe requires HTTPS in production; use test mode locally


"Call to undefined function" errors


Run composer install to restore the vendor/ directory


2FA QR code not generating


Ensure spomky-labs/otphp and chillerlan/php-qrcode are installed (run composer install)



Local (Docker Compose)

Port already in use


Change 8080/8443 in docker-compose.yml to free ports, or stop any service using those ports


Database not initialising


Run docker compose down -v to wipe the volume and restart fresh
Check docker compose logs db for MySQL errors


HTTPS warning in browser


This is expected — the Docker image uses a self-signed certificate. Proceed through the browser warning.



CI/CD Pipeline

Job fails on composer audit


A known CVE was found in a dependency. Check the job output, then update the affected package in composer.json and run composer update


Semgrep SAST fails


Review the flagged code in the job output. If a finding is a false positive, add the file/pattern to .semgrepignore


PHPUnit tests fail in Job 3


Reproduce locally per Part 4; check server.log (the PHP built-in server's output) in the job artifacts if integration tests can't reach the app


Docker job fails to push to GHCR


Ensure the repository's Actions settings have Read and write permissions for the GITHUB_TOKEN


Deploy job SSH timeout


Verify EC2_HOST and EC2_USER secrets are correct
Check the EC2 Security Group allows inbound SSH (port 22) from GitHub Actions IP ranges


Deploy job: .env not found on EC2


Ensure the production .env file exists at the path specified by EC2_DEPLOY_PATH



EC2 Production

Container not starting


Run docker ps -a to see stopped containers and docker logs prism-app for errors


MySQL connection refused


Verify the .env credentials match your database host and user


Port 80/443 not reachable from browser


Check your EC2 Security Group in the AWS Console — ensure inbound rules allow TCP 80 and 443 from 0.0.0.0/0


SSH key permission error (WARNING: UNPROTECTED PRIVATE KEY FILE)


Run: chmod 400 ICT2216-AY2526-T3-student16.pem



Part 11 — Environment Variables Reference

Every configuration value PRISM reads at runtime flows through .env → vlucas/phpdotenv → config.php, which defines the PHP constants used throughout the codebase. This section documents every key, grouped by concern, along with the effect of leaving it blank or unset.

11.1 Database Connection

KeyConsumed ByRequired?Effect if missing/blankDB_HOSTdb.phpYesFalls back to localhost; connection fails if MySQL isn't thereDB_USERdb.phpYesFalls back to root; auth failure on any hardened MySQL installDB_PASSdb.phpNo (XAMPP default is blank)Empty string sent as password; production MySQL should reject thisDB_NAMEdb.phpYesFalls back to prism_db; app throws on missing tables if the DB doesn't existDB_PORTdb.phpNoFalls back to 3306 (MySQL default)

db.php implements a MySQLi singleton — one shared connection object reused across a request rather than reopened per query. If any of the above four required values are wrong, every page that touches the database (which is nearly all of them) will throw at construction time, which is why DatabaseIntegrationTest.php and the CI Job 3 "verify PHP ↔ DB connection" step exist as an early-warning check before the rest of the suite runs.

11.2 Stripe Payment Integration

KeyConsumed ByRequired?Effect if missing/blankSTRIPE_SECRET_KEYpayment.php, webhook.php, success_payment.phpNoStripe API calls fail; payment.php should show a config error rather than a raw exceptionSTRIPE_PUBLIC_KEYpayment.php (frontend JS)NoStripe.js on the client has no publishable key to initialize with; card element won't renderSTRIPE_WEBHOOK_SECRETwebhook.phpNoSignature verification (Stripe\Webhook::constructEvent) cannot run; WebhookSafetyIntegrationTest.php covers the rejection path for a missing/invalid secret

Test vs. live keys are distinguished purely by prefix (sk_test_/pk_test_ vs sk_live_/pk_live_) — there is no separate flag; whichever key is in .env determines which Stripe mode the app runs in. This is why the troubleshooting section calls out double-checking the prefix as the first debugging step for payment errors.

11.3 SMTP / Email (OTP Delivery)

KeyConsumed ByRequired?Effect if missing/blankSMTP_HOSTmailer.phpNoIf blank, PRISM does not attempt to send mail — it logs the OTP to the PHP/Apache error log instead (see Part 2.7)SMTP_USERmailer.phpNo (unless SMTP_HOST set)PHPMailer auth fails if host is set but user/pass aren'tSMTP_PASSmailer.phpNo (unless SMTP_HOST set)Same as above — most providers (Gmail included) require an app password, not the account passwordSMTP_PORTmailer.phpNoFalls back to 587 (STARTTLS)SMTP_FROMmailer.phpNoFalls back to a default noreply@prism.com sender address

This fallback-to-log behavior is a deliberate developer-experience decision, not a bug: it means registration and password-reset flows are fully testable locally without ever configuring a real mail provider, at the cost of OTPs being visible in plaintext in the error log — which is fine for local dev and would be a real finding if it ever shipped to production.

11.4 Precedence and Loading Order


vlucas/phpdotenv reads .env from the project root (if present) and populates $_ENV / getenv().
config.php reads from those and defines constants (e.g. DB_HOST, STRIPE_SECRET_KEY).
If a key is absent from .env entirely, config.php's hardcoded local-dev fallback value is used instead.
In Docker Compose, DB_* values are instead supplied directly as container environment variables in docker-compose.yml, which take precedence over anything in a mounted .env for those specific keys — Stripe/SMTP values still come through from the host .env file.
In CI (Job 3), the pipeline writes its own throwaway .env from GitHub Secrets before running tests; this file never touches git and is discarded when the job container is torn down.


11.5 Quick Checklist Before Reporting a Config Bug


 .env exists (copy .env.example .env was run, not skipped)
 No trailing whitespace or quotes around values in .env (phpdotenv treats KEY="value" and KEY=value differently in edge cases)
 DB_* values match the actual running MySQL instance (XAMPP vs Docker vs RDS all differ)
 Stripe key prefix matches the intended mode (sk_test_ for local/staging, sk_live_ only in production)
 chmod 600 .env on any server (EC2) so the file isn't world-readable



Part 12 — Security Controls Deep-Dive

PRISM is a coursework project for a Secure Software Development module, so several of its architectural choices exist specifically to demonstrate and enforce a control, not just to make the app work. This section maps each control back to why it's there.

12.1 Authentication & Session Management


Session-based auth over JWT: session_manager.php centralizes session start, secure cookie flags, and role checks in one place, rather than each page rolling its own check. This makes it possible to audit "who can reach an admin page" by reading one file instead of grepping every controller.
Account lockout: repeated failed logins trip a lockout mechanism (login_process.php, backed by the add_account_lockout.sql columns), tested directly by AccountLockoutIntegrationTest.php. This is a mitigation against online brute-force credential guessing.
TOTP-based 2FA: setup_2fa.php and verify_2fa.php use spomky-labs/otphp for time-based one-time codes and chillerlan/php-qrcode to render the enrollment QR code, rather than SMS-based 2FA — TOTP avoids SIM-swap and SMS-interception classes of attack, at the cost of requiring the user to have an authenticator app.
2FA backup codes: TwoFactorBackupCodeIntegrationTest.php covers the account-recovery path for a user who has lost their TOTP device, so 2FA doesn't become a permanent lockout mechanism.


12.2 Input Handling & Injection Defenses


CSRF protection: csrf_helper.php generates and validates per-session (or per-form) tokens; CsrfHelperTest.php is a pure unit test of the token logic, decoupled from any HTTP request so it can run without a live server.
Input validation/sanitisation: validation_helper.php centralizes rules so the same validation logic is reused across registration, profile edits, reviews, and support tickets rather than duplicated ad hoc per form.
Parameterized queries: the MySQLi singleton pattern in db.php is the single choke point for all DB access, which is also where prepared statements are enforced, closing off classic SQL injection via string concatenation.
Error handling: error_helper.php maps caught Throwables to client-safe messages, so stack traces, file paths, and internal exception details are never leaked to the browser — a common information-disclosure mistake in student projects.


12.3 Payment & Webhook Integrity


Stripe signature verification: webhook.php validates every incoming webhook against STRIPE_WEBHOOK_SECRET before trusting the payload — InvalidWebhookIntegrationTest.php and WebhookSafetyIntegrationTest.php specifically assert that a forged or unsigned webhook is rejected, which matters because a webhook endpoint is a public URL that anyone can POST to.
Server-side payment recording: db_insert.php's insertPayment() writes the authoritative payment record from the server side (webhook/success handler), not from a value the client submits — this prevents a user from spoofing "payment succeeded" from the browser.


12.4 Access Control


Role-based admin gating: dev.php is reachable only to accounts with the admin role, enforced through session_manager.php's role-check helpers; AdminAccessControlIntegrationTest.php specifically tests that a standard user hitting /dev.php is rejected rather than just hidden from navigation (a common "security through obscurity" mistake where the link is hidden but the endpoint is still open).
Ownership checks on orders: orders.php / ordersdetail.php scope queries to the logged-in user's own orders, preventing one authenticated user from viewing another's order data by guessing an order ID (an IDOR — insecure direct object reference — class issue).


12.5 Secrets & Supply Chain (CI/CD Layer)

These controls run automatically in Job 2: Security Scan on every push/PR (see Part 1):


Gitleaks — scans full git history (not just the current diff) for committed secrets, so a credential leaked in an old commit and later removed is still caught.
composer audit — checks installed Composer packages against known CVE advisories; this is why a version bump sometimes shows up as a required fix rather than a style choice (see Troubleshooting: composer audit fails).
Semgrep SAST — static analysis against PHP-specific and OWASP Top 10 rule sets, plus a secrets ruleset as a second line of defense alongside Gitleaks. False positives are suppressed narrowly via .semgrepignore rather than disabling the rule globally.
OWASP Dependency-Check — produces a CVE report as a build artifact for manual review, distinct from composer audit in that it can catch vulnerabilities in transitive dependencies with a different (NVD-based) data source.


12.6 Why This Matters for the Module

Each of the above maps to a standard control category taught in secure software development coursework: authentication strength, session integrity, injection prevention, information disclosure, access control (including IDOR), secrets management, and software supply chain hygiene. Grading rubrics for this kind of project typically look for evidence that a control isn't just present but tested — which is why nearly every control above has a corresponding named test in tests/Integration/, rather than being an assertion made only in this document.