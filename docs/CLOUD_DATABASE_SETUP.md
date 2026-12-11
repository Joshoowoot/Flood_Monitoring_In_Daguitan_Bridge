# TiDB Cloud Starter setup

The application uses local MySQL for normal page requests and device ingestion. TiDB Cloud Starter receives queued resident-account changes and water readings. Admins can manually import missing cloud water-level readings and resident accounts; matching local records are not overwritten. Resident-account changes and removals still sync from local to cloud. This setup uses TiDB's MySQL-compatible endpoint.

## 1. Create the TiDB instance

Create a TiDB Cloud Starter instance with MySQL-compatible mode and enable its public endpoint. Add the XAMPP machine's current public outbound IP address to the instance IP access list. Do not allow connections from all IP addresses. If the machine's public IP changes, update the list. TiDB requires TLS for public endpoint connections.

## 2. Create the cloud schema and sync user

Connect using the endpoint details from TiDB Cloud. The Starter endpoint uses port `4000`; the username must include the instance-specific prefix shown by TiDB.

Run [`../database/hybrid_sync.sql`](../database/hybrid_sync.sql) as an administrator to create the `MDRRMO_DULAG_CLOUD` schema and its `users` and `water_readings` tables. The current `main` branch sync code expects the email and verification columns in `users`, so use this branch's SQL file rather than an older schema from `test1`.

Create a separate sync database user and grant only `SELECT`, `INSERT`, `UPDATE`, and `DELETE` on the synced tables. The application needs `DELETE` to propagate queued resident deletions. Do not use the root credentials in the application. Keep administrator and sync passwords outside the repository and public web folders.

## 3. Configure TLS for PHP on Windows

TiDB public connections require TLS. Download the ISRG Root X1 certificate in PEM format and store it outside the public web root. Set `FLOOD_CLOUD_DB_SSL_CA` to its absolute path. The remote MySQL configuration enables certificate verification and passes this CA file to `mysqli`.

If certificate verification fails, check TiDB's current [TLS connection guidance](https://docs.pingcap.com/tidbcloud/secure-connections-to-serverless/) for the trusted root certificate and connection requirements.

## 4. Configure the application environment

Set these variables for both Apache/PHP and the Windows Task Scheduler process that runs the sync worker:

| Variable | Value |
| --- | --- |
| `FLOOD_CLOUD_DB_HOST` | TiDB endpoint hostname from the console's Connect dialog |
| `FLOOD_CLOUD_DB_PORT` | `4000` |
| `FLOOD_CLOUD_DB_NAME` | `MDRRMO_DULAG_CLOUD` |
| `FLOOD_CLOUD_DB_USERNAME` | Prefixed sync username shown by TiDB |
| `FLOOD_CLOUD_DB_PASSWORD` | Password for the sync user |
| `FLOOD_CLOUD_DB_SSL_CA` | Absolute path to the ISRG Root X1 PEM certificate |

Configure these values outside source control. Apache and Task Scheduler may run under different Windows accounts and may not inherit the same environment. Restart Apache and the scheduled task process after changing environment variables.

## 5. Verify connectivity and sync

From the project root, run the sync job with the same PHP installation and environment as the app:

```text
php index.php sync_job run
```

Confirm the command succeeds, a test reading's `record_uid` appears in TiDB's `water_readings` table, and the local pending queue decreases. Run it again and confirm it does not create a duplicate. Test offline/retry behavior before relying on the sync: local writes should continue if TiDB is unreachable, and queued rows should sync when connectivity returns.

Use Windows Task Scheduler to run `php index.php sync_job run` periodically with the project root as the working directory and the same environment as Apache. Configure retries on failure.

## Scope and limitations

This integration syncs queued `users` and `water_readings` to the cloud and applies queued resident deletions. Settings can import missing cloud water readings and resident accounts into the local database. Imports skip records with an existing `record_uid` or a conflicting local username, email, or phone; they never overwrite local accounts. Only resident accounts are imported, not cloud admins. Email-verification status is preserved, so unverified residents remain unable to sign in until verified. Announcements, reports, notifications, login history, uploaded files, and application configuration are not synchronized. Deletions still sync from local to cloud only. Check TiDB's current plan limits before depending on it for production workloads.

The cloud `users` table contains `password_hash` values. Restrict database access accordingly.
