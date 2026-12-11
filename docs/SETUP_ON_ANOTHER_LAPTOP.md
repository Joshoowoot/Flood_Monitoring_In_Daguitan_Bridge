# Set up the project on another laptop

This guide sets up the Daguitan Flood Monitor on a Windows laptop using XAMPP. The standard setup runs the application and its primary database locally. TiDB sync, email, SMS, browser push, and ESP32 monitoring are optional integrations and each needs its own credentials or hardware.

## 1. Prepare the laptop

Install the following:

- **XAMPP** with Apache, MySQL/MariaDB, and PHP 8.0 or newer. The project uses `mysqli`; enable PHP extensions `mysqli`, `curl`, `openssl`, `mbstring`, `json`, `fileinfo`, and `gd` in the active `php.ini` if they are not already enabled. Restart Apache after changing `php.ini`.
- **Git** to clone the repository, or copy the project folder using a trusted transfer method.
- **Composer** for the PHP Web Push dependency.
- A modern browser such as Chrome, Edge, or Firefox.

In XAMPP Control Panel, start **Apache** and **MySQL**. The steps below assume the project will be at `C:\xampp\htdocs\ONE_DULAG_MDRRMO` and the local database is `localhost`, user `root`, with a blank password. If MySQL uses different credentials, update `application/config/database.php` (the `default` group) accordingly.

## 2. Get the project files

Open PowerShell and run:

```powershell
cd C:\xampp\htdocs
git clone <repository-url> ONE_DULAG_MDRRMO
cd .\ONE_DULAG_MDRRMO
```

If the folder was copied rather than cloned, open PowerShell in that folder. Do not copy the old laptop's private `secrets.php`, `sms_credentials.php`, `web_push_keys.php`, `secrets.h`, or other credentials into the new machine. Configure new credentials locally. These files are excluded from Git by design.

## 3. Install PHP dependencies

Confirm that the PHP and Composer commands work:

```powershell
php -v
composer --version
```

From the project root, install the production dependencies:

```powershell
composer install --no-dev --no-scripts
```

`minishlink/web-push` is required for browser push notifications. `--no-scripts` avoids the repository's Unix `sed` post-install hook on Windows; it is not needed by the application's runtime code.

If PHP is not found, add the XAMPP PHP folder (normally `C:\xampp\php`) to the Windows PATH, or run `C:\xampp\php\php.exe` explicitly and configure Composer to use that executable.

## 4. Create the local database

1. Open [http://localhost/phpmyadmin](http://localhost/phpmyadmin).
2. Select **Import**.
3. Choose `database/mdrrmo_dulag.sql` from the project folder and import it.
4. Confirm that the `MDRRMO_DULAG` database was created and includes `users` and `water_readings` tables.

This baseline SQL includes the current local schema and example account rows. For an existing production database, back it up first and use the applicable migration files in `database/` against that database. Do not run legacy `ALTER TABLE` migrations on a fresh database created from the current baseline SQL; they may duplicate columns. Some tables are also created automatically as related app features initialize.

The local database connection is configured in `application/config/database.php`. Its checked-in defaults are for XAMPP (`localhost`, `root`, blank password, schema `MDRRMO_DULAG`). Change only the local `default` connection if your MySQL setup differs. Keep the primary local database available even if you enable cloud sync; it serves the app and receives device readings.

## 5. Create private application configuration

The application requires an encryption key of at least 64 characters before it will start. Generate one in PowerShell:

```powershell
$key = php -r "echo bin2hex(random_bytes(32));"
```

Create `application/config/secrets.php` locally with that key:

```php
<?php
return array(
    'encryption_key' => 'PASTE_THE_GENERATED_64_CHARACTER_HEX_KEY_HERE',
    // Optional: set this only when connecting an ESP32 monitor.
    'monitor_api_key' => 'PASTE_A_SEPARATE_RANDOM_INGEST_KEY_HERE',
);
```

Keep `secrets.php` private and out of source control. You can alternatively configure `DAGUITAN_ENCRYPTION_KEY` in the Apache environment. Use the same key for that app installation over time, because changing it can prevent existing encrypted values (such as MFA secrets) from being read.

Create writable session and application cache locations if needed:

```powershell
New-Item -ItemType Directory -Force application\cache\sessions | Out-Null
```

Ensure the Apache account can write to `application/cache`, `application/logs`, and upload/storage directories used by the application.

## 6. Set an administrator password and secure admin login

The baseline SQL inserts an initial admin row. Set a new password for it from the project root before signing in. In PowerShell, set a unique password (15–72 bytes) for this command, then clear the environment variable:

```powershell
$env:DAGUITAN_ADMIN_PASSWORD = 'Choose-a-unique-password-longer-than-15'
php index.php admin_security set_admin_password MDRRMO_DULAG
Remove-Item Env:DAGUITAN_ADMIN_PASSWORD
```

Use a strong private password. For a separately provisioned admin account, the CLI command is `php index.php admin_security provision_admin <username> "<display name>"` with `DAGUITAN_ADMIN_PASSWORD` set first.

Admin sign-in also requires an emailed one-time code for untrusted browsers. To enable this, configure a sending mailbox's Gmail App Password (not its regular password) for Apache using environment variables:

```text
DAGUITAN_SMTP_USER=sender@example.com
DAGUITAN_SMTP_APP_PASSWORD=<Gmail App Password>
```

Defaults are `smtp.gmail.com` and port `587`; optionally set `DAGUITAN_SMTP_HOST` and `DAGUITAN_SMTP_PORT` for another TLS SMTP provider. Restart Apache after changing environment variables. Keep SMTP values outside the repository. See [`ADMIN_EMAIL_LOGIN.md`](ADMIN_EMAIL_LOGIN.md) for details. Resident email verification and password reset use this SMTP configuration too.

## 7. Open the application

Visit:

```text
http://localhost/ONE_DULAG_MDRRMO/
```

Sign in to the admin portal with the admin username, password you just set, and the email code delivered by the configured SMTP account. If the first page fails, check the Apache and MySQL status, database name/credentials, PHP extensions, and `application/logs/`.

## 8. Optional integrations

Set up only the integrations this laptop will use.

### TiDB Cloud sync

Cloud sync sends queued local changes to TiDB and is not required to run the site. From Settings, admins can import missing cloud water-level readings and resident accounts; existing local records are not replaced, and cloud admin accounts are not imported. Imported residents keep their cloud email-verification status. Resident-account changes and deletions continue to sync from this laptop to the cloud. Follow [`CLOUD_DATABASE_SETUP.md`](CLOUD_DATABASE_SETUP.md) to create the TiDB schema/user, configure TLS, and set the `FLOOD_CLOUD_DB_*` environment variables. Configure those variables for both Apache and any scheduled sync process. The sync worker command is:

```powershell
php index.php sync_job run
```

### Browser push notifications

Push requires HTTPS for non-localhost sites, the Composer dependency, OpenSSL, and VAPID public/private keys. Create the ignored `application/config/web_push_keys.php` returning an array with `public_key`, `private_key`, and a `subject` such as `mailto:admin@example.com`, or set `DAGUITAN_VAPID_PUBLIC_KEY`, `DAGUITAN_VAPID_PRIVATE_KEY`, and `DAGUITAN_VAPID_SUBJECT` for Apache. Never share or commit the private key. Follow [`WEB_PUSH.md`](WEB_PUSH.md).

### SMS alerts

SMS sending uses the iProg API. Configure a valid `IPROG_API_TOKEN` for Apache, or create the ignored `application/config/sms_credentials.php` on this laptop with the expected `$config['api_token']` value. The phone must have internet access for the app to reach the SMS provider. Do not commit the token.

### ESP32 water-level monitor

Arduino IDE and the relevant ESP32 board package/libraries are needed only if you will flash the hardware. In `arduino/daguitan_flood_monitor/`, copy `secrets.example.h` to `secrets.h`, then set the Wi-Fi SSID/password and a randomly generated ingest key. Configure the same ingest key in the local app's ignored `application/config/secrets.php` as `monitor_api_key`. Configure the sketch's server URL to the laptop's reachable LAN address and the application's API ingest endpoint; `localhost` on the laptop is not reachable from the ESP32. See the sketch comments and `secrets.example.h` for the hardware-side settings.

For access from another device on the same Wi-Fi, use the laptop's LAN IP, allow Apache through Windows Firewall on the private network, and open `http://<laptop-lan-ip>/ONE_DULAG_MDRRMO/`. HTTPS is required for browser push on LAN hosts and for public deployment.

## 9. Move real data from the old laptop (if needed)

If this is a migration, export the old `MDRRMO_DULAG` database from phpMyAdmin as SQL and import it on the new laptop. Copy user-uploaded files and any other runtime files that are not in Git, preserving their relative paths. Keep a backup until you have confirmed the new laptop has the expected residents, readings, reports, announcements, and images. Avoid importing old machine-specific secrets; configure fresh credentials and confirm integrations individually.

## Quick checklist

- [ ] Apache and MySQL start in XAMPP.
- [ ] PHP 8.0+ and required extensions are enabled.
- [ ] Composer dependencies are installed.
- [ ] `MDRRMO_DULAG` was imported from `database/mdrrmo_dulag.sql`.
- [ ] Local database credentials match `application/config/database.php`.
- [ ] A private `application/config/secrets.php` exists with a persistent encryption key.
- [ ] The initial admin password was replaced and SMTP is configured for email codes.
- [ ] The app opens at `http://localhost/ONE_DULAG_MDRRMO/`.
- [ ] Optional cloud sync, SMS, push, or ESP32 settings are configured only if needed.
