-- Migration: account-lockout columns for brute-force protection.
-- Run ONCE against an existing prism_db. New installs already include these
-- columns via schema.sql / forceschema.sql.
--
-- Usage:
--   "C:\xampp\mysql\bin\mysql.exe" -u root prism_db < db/add_account_lockout.sql

ALTER TABLE users
    ADD COLUMN failed_login_attempts INT NOT NULL DEFAULT 0,
    ADD COLUMN locked_until DATETIME DEFAULT NULL;
