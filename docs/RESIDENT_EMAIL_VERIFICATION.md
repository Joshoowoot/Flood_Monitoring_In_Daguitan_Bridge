# Resident email verification

Resident registrations remain inactive until the resident enters the six-digit code emailed to them. Entering or pasting all six digits submits the confirmation form; a valid code signs the resident in and opens the Resident Portal. Codes expire after 10 minutes, can only be used once, and are limited to five incorrect attempts. Resend requests are limited to once per minute and five per hour per account.

The sender address is `mdrrmodulag2026@gmail.com`. SMTP authentication uses the existing `DAGUITAN_SMTP_USER`, `DAGUITAN_SMTP_APP_PASSWORD`, `DAGUITAN_SMTP_HOST`, and `DAGUITAN_SMTP_PORT` environment settings (or the application's private local configuration). The authenticated mailbox must be permitted to send from the configured sender. Use a Gmail App Password, not the mailbox's regular password, and keep it out of source control.

## Database and sync

The local application adds the `email`, `email_verified_at`, and unique email index to an existing `users` table when its sync/auth models initialize. Existing residents are not automatically verified. When an existing resident signs in successfully, they are prompted to add an email address and verify it.

The baseline schemas in `database/mdrrmo_dulag.sql` and `database/hybrid_sync.sql` include the new fields. If using a separately hosted production cloud database, add nullable `email VARCHAR(254)` and `email_verified_at DATETIME` columns to its `users` table and a unique index on `email` before enabling sync. The application checks for these cloud columns and logs a schema error rather than silently syncing an incomplete user record. Verification codes are stored as keyed hashes in the local database and are never copied to the cloud.

Resident and admin accounts can be synchronized whether or not the resident email has been verified. Admins can import missing resident accounts from the cloud; imports do not overwrite local accounts and preserve the cloud verification status. Email verification is still required before a resident can activate and use the account.

## Resident flow

1. A resident registers with a valid email address.
2. The system creates an unverified account and emails a one-time six-digit code.
3. The resident enters or pastes the code; a valid code opens the Resident Portal.
4. If delivery fails or the code expires, signing in again opens a page with a resend option. Existing residents with no email can add one there.

Email delivery depends on valid SMTP credentials and network access. The site shows a delivery error and logs a server-side error when sending fails; it does not mark the account verified.
