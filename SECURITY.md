# Security Policy

## Supported Versions

This is an academic project for ICT2216 Secure Software Development.
Only the latest version on the `main` branch is actively maintained and
receives security fixes.

| Version         | Supported          |
| --------------- | ------------------ |
| `main` (latest) | :white_check_mark: |
| older commits   | :x:                |

---

## Reporting a Vulnerability

**Please do not report security vulnerabilities through public GitHub
issues, discussions, or pull requests.**

Instead, report them privately using one of the following:

1. **GitHub Private Vulnerability Reporting** — go to the **Security** tab
   of this repository and click **"Report a vulnerability"**. *(Preferred.)*
2. **Email** — contact the maintainers directly.

Please include as much of the following as you can:

- Type of issue (e.g. SQL injection, XSS, CSRF, auth bypass, secret exposure)
- Affected file(s) and line number(s)
- Steps to reproduce / proof of concept
- Impact of the issue and how an attacker might exploit it

You can expect an acknowledgement within **5 business days**, and we will
keep you informed as we work on a fix.

---

## Scope

**In scope:**

- The application source code in this repository
- Authentication, session management, and account-lockout logic
- Input handling, database queries, and output rendering
- Payment (Stripe) and email (SMTP/PHPMailer) integration code
- 2FA (TOTP) enrolment and verification flows
- CI/CD pipeline configuration (`.github/workflows/ci-cd.yml`)
- Docker build and deployment configuration (`Dockerfile`, `docker-compose.yml`)

**Out of scope:**

- Third-party dependencies (report those upstream; we track them via
  `composer audit` and OWASP Dependency-Check in CI)
- Issues requiring physical access or a compromised host
- Denial-of-service / volumetric attacks
- Self-signed certificate browser warnings (by design for IP-only access)

---

## Security Controls in This Project

### Secrets Management

- **`.env` file** keeps all credentials (DB, Stripe, SMTP) out of source control; it is git-ignored via `.gitignore`.
- Only **`.env.example`** with placeholder values is committed.
- On EC2 production, the `.env` file is stored on the host and injected into the Docker container via `--env-file`, never baked into the image.
- **`config.php`** uses `vlucas/phpdotenv` to load the `.env` at runtime and expose constants; any values in `config.php` are non-sensitive local-development fallbacks only.

### CI/CD Security (`.github/workflows/ci-cd.yml`)

The pipeline runs five jobs on every push/PR to `main`:

| Job | Tool | What it checks |
|-----|------|---------------|
| Build & Lint | `php -l` | PHP syntax errors across all source files |
| Security Scan | **Gitleaks** | Secret/credential leaks in the full git history |
| Security Scan | `composer audit` | Known CVEs in Composer dependencies |
| Security Scan | **Semgrep** (`p/php`, `p/owasp-top-ten`, `p/secrets`) | SAST: injection, XSS, CSRF, auth issues, hardcoded secrets |
| Security Scan | **OWASP Dependency-Check** | Broader CVE report (uploaded as pipeline artifact) |
| Database Test | PHP + MySQL | Schema import and DB connectivity smoke test |
| Docker Image | GHCR | Builds and pushes image only after all security jobs pass |
| Deploy to EC2 | SSH + Docker | Rolls out the new image only after the Docker build succeeds |

Semgrep scan rules exclude `vendor/` and seed SQL files (via `.semgrepignore`) which contain intentional bcrypt hashes for demo accounts.

### Authentication & Session Management

- **Password hashing** uses PHP's `password_hash()` with `PASSWORD_BCRYPT`.
- **Account lockout** mitigates brute-force attacks (tracked in the database via `add_account_lockout.sql` migration).
- **Anti-enumeration** practices are applied on login and registration endpoints.
- **Session cookies** are configured in `session_manager.php` with:
  - `httponly = true` — blocks JavaScript access to the session cookie
  - `secure = true` — restricts cookie transmission to HTTPS only
  - `samesite = Lax` — reduces CSRF exposure via cross-site requests
- Sessions are started only once (guarded by `PHP_SESSION_NONE` check).

### Two-Factor Authentication (TOTP)

- TOTP 2FA (`setup_2fa.php`, `verify_2fa.php`) is implemented using `spomky-labs/otphp`, a standards-compliant RFC 6238 library.
- QR codes for authenticator app enrolment are generated server-side using `chillerlan/php-qrcode`.
- Admin users can revoke 2FA from the admin dashboard for account recovery.

### CSRF Protection

- **`csrf_helper.php`** generates cryptographically random tokens stored in the session.
- Tokens are validated server-side on all state-changing endpoints: authentication, cart, checkout, support tickets, forum posts, product reviews, profile updates, survey submissions, and 2FA operations.
- Frontend JavaScript (`main.js`) auto-attaches tokens as `X-CSRF-Token` headers on same-origin `fetch`/XHR requests.

### Input Handling & SQL Injection Prevention

- **Prepared statements / parameterised queries** are used for all user-supplied input across the application (MySQLi with `bind_param`).
- **`validation_helper.php`** centralises input sanitisation and validation rules.
- Output is HTML-escaped before rendering to prevent XSS.

### Dependency & Supply Chain Security

- **`composer audit`** runs on every CI run to catch known CVEs in Composer packages.
- **OWASP Dependency-Check** generates a full CVE report and uploads it as a pipeline artifact on every run.
- **Gitleaks** scans the full git history for accidentally committed secrets on every push.
- The `vendor/` directory is excluded from the repository (git-ignored) and is always installed fresh in CI and Docker builds.

### Docker & Infrastructure Hardening

- The Docker image uses a **multi-stage build**: Composer dependencies are installed in an isolated `composer:2` stage; only the `vendor/` output is copied into the final `php:8.2-apache` runtime image, preventing build tools from being included.
- Apache runs with the **production `php.ini`** (`display_errors = Off`, `expose_php = Off`, `log_errors = On`).
- HTTP-to-HTTPS redirect is enforced in the Apache vhost configuration baked into the Docker image (exceptions: `localhost`, `127.0.0.1`, and `/webhook.php` for Stripe compatibility in test mode).
- The `ssl` and `rewrite` Apache modules are enabled in the image.
- File ownership is set to `www-data` inside the container.

### Stripe Webhook Verification

- Incoming Stripe webhook events (`webhook.php`) are verified using the `STRIPE_WEBHOOK_SECRET` signing secret and `stripe/stripe-php`'s `Webhook::constructEvent()`, preventing spoofed payment events.
