# Password reset mail setup

1. Run `database/password_resets.sql` against the application's MySQL database.
2. Run `composer install` in the application directory to install PHPMailer.
3. Set these environment variables in the hosting control panel (do not commit SMTP secrets):
   - `SMTP_USERNAME=admin@giamsat.tde.vn`
   - `SMTP_PASSWORD` to the mailbox's Hostinger password
   - `SMTP_HOST=smtp.hostinger.com`
   - `SMTP_PORT=465` (implicit TLS; port `587` uses STARTTLS)
   - `APP_URL=https://giamsat.tde.vn/tde_monitoring` (the public base URL of this app, without a trailing slash)
4. Confirm the domain's SPF/DKIM records and that outbound SMTP is enabled by the hosting provider.

Reset links expire after 60 minutes and are stored as SHA-256 hashes. The request page intentionally shows the same response whether or not an account exists. Mail delivery errors are written to the PHP error log; they are not exposed to the requester.
