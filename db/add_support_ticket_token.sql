-- Migration: add public_token to support_tickets for IDOR prevention.
-- Run ONCE against an existing prism_db. New installs already include this
-- column via schema.sql / forceschema.sql.
--
-- Usage:
--   "C:\xampp\mysql\bin\mysql.exe" -u root prism_db < db/add_support_ticket_token.sql

ALTER TABLE support_tickets
    ADD COLUMN public_token CHAR(32) NOT NULL DEFAULT '' AFTER ticket_id,
    ADD UNIQUE KEY uq_support_public_token (public_token);

-- Back-fill existing rows with a random token using a UUID-derived value.
UPDATE support_tickets
    SET public_token = LOWER(REPLACE(UUID(), '-', ''))
    WHERE public_token = '';
