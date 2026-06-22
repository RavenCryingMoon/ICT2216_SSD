# Security Policy

## Supported Versions

This is an academic project for ICT2216 Secure Software Development.
Only the latest version on the `main` branch is actively maintained and
receives security fixes.

| Version        | Supported          |
| -------------- | ------------------ |
| `main` (latest)| :white_check_mark: |
| older commits  | :x:                |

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

## Scope

In scope:

- The application source code in this repository
- Authentication, session, and account-lockout logic
- Input handling, database queries, and output rendering
- Payment (Stripe) and email (SMTP) integration code

Out of scope:

- Third-party dependencies (report those upstream; we track them via
  Dependabot and `composer audit`)
- Issues requiring physical access or a compromised host
- Denial-of-service / volumetric attacks

## Security Practices in This Project

This repository applies the following controls:

- **Secrets** are kept out of source control via `.env` (git-ignored);
  only `.env.example` with placeholders is committed.
- **Dependencies** are scanned for known CVEs by Dependabot and by
  `composer audit` in CI.
- **Static analysis (SAST)** runs on every push/PR via Semgrep
  (PHP, OWASP Top 10, and secret-detection rulesets).
- **Database access** uses prepared statements / parameterised queries for
  user-supplied input across the application.
- **Authentication** includes account lockout to mitigate brute-force
  attacks, and follows anti-enumeration practices.
- **CSRF protection** uses a constant-time token (`csrf_helper.php`). Tokens
  are auto-attached to same-origin `fetch`/XHR requests via an `X-CSRF-Token`
  header and validated on state-changing endpoints (auth, cart, support,
  survey, 2FA, forum, reviews, profile).
