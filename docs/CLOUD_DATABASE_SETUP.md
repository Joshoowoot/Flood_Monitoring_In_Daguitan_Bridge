# TiDB Cloud Starter setup

The application keeps local MySQL as its source of truth. TiDB Cloud Starter receives queued resident-account changes and water readings; it does not serve normal page requests. Sync is one-way from local to cloud. TiDB Cloud Starter's MySQL-compatible mode is used for this setup.

The current app configuration already supports a hosted MySQL-protocol database, a custom port, and verified TLS with a CA certificate file. TiDB Starter uses port `4000`, requires TLS, and requires the instance-specific username prefix.

## 1. Create the TiDB Cloud Starter instance

In TiDB Cloud, create a **Starter** instance and choose **MySQL Compatible** mode. Select a region near the XAMPP host. Keep the monthly spending limit at `0` to stay within the free quota; adding a paid spending limit can require a credit card. The documented free quota is 5 GiB row storage, 5 GiB columnar stor   age, and 50 million request units per month. When the quota is reached, new connections are denied until usage resets or the quota is increased.

Enable the public endpoint and add the XAMPP computer's public outbound IP address to the IP access list. Do not allow connections from all IP addresses. If the XAMPP host's public IP changes, update the access list. TiDB requires TLS for public connections.

## 2. Create the cloud schema and sync user

Use the connection details shown in the TiDB Cloud console and connect with the MySQL-compatible CLI or a MySQL GUI client. TiDB Starter uses port `4000`. The username must include the instance prefix, for example `<instance-prefix>.root`.

As the instance's root user, run [`../database/hybrid_sync.sql`](../database/hybrid_sync.sql) to create the `MDRRMO_DULAG_CLOUD` database and its `users` and `water_readings` tables. The application checks that the hosted schema exists; it does not create or alter hosted tables.

Create a separate sync database user with the instance prefix and grant only the permissions needed on the two synced tables: `SELECT`, `INSERT`, `UPDATE`, and `DELETE`. `DELETE` is needed to propagate queued resident deletions. Do not use the root credentials in the application. Keep root and sync passwords outside the repository and public web folders.

## 3. Configure TLS for PHP on Windows

TiDB Cloud Starter uses Let's Encrypt certificates and requires TLS. On Windows, download the ISRG Root X1 certificate as PEM and store it outside the public web root. Set `FLOOD_CLOUD_DB_SSL_CA` to its absolute path. The project's remote MySQL configuration enables certificate verification and passes this CA path to `mysqli`.

TiDB rotates its server certificates automatically. If certificate verification later fails, use TiDB's current [TLS connection guidance](https://docs.pingcap.com/tidbcloud/secure-connections-to-serverless/) to confirm the trusted root certificate and connection settings.

## 4. Configure the application environment

Set these environment variables for both Apache/PHP and the Windows Task Scheduler process that runs the sync worker:

| Variable | Value |
| --- | --- |
| `FLOOD_CLOUD_DB_HOST` | TiDB endpoint hostname from the console's Connect dialog |
| `FLOOD_CLOUD_DB_PORT` | `4000` |
| `FLOOD_CLOUD_DB_NAME` | `MDRRMO_DULAG_CLOUD` |
| `FLOOD_CLOUD_DB_USERNAME` | Prefixed sync username, such as `<instance-prefix>.sync_user` |
| `FLOOD_CLOUD_DB_PASSWORD` | Password for the prefixed sync user |
| `FLOOD_CLOUD_DB_SSL_CA` | Absolute path to the ISRG Root X1 PEM certificate |

Configure these values outside source control. Apache and Task Scheduler may run under different Windows accounts and may not inherit the same environment. Restart Apache and the scheduled task process after changing environment variables.

## 5. Verify sync

From the project root, run the sync job with the same PHP installation and environment as the app:

```text
php index.php sync_job run
```

Confirm the command succeeds, a test reading's `record_uid` appears in TiDB's `water_readings` table, and the local pending queue decreases. Run it again and confirm it does not create a duplicate. Test offline/retry behavior before the presentation: local writes should continue if TiDB is unreachable, and queued rows should sync when connectivity returns.

Use Windows Task Scheduler to run `php index.php sync_job run` periodically with the project root as the working directory and the same environment as Apache. Configure retries on failure.

## Scope and limitations

This integration mirrors only `users` and `water_readings` and applies queued resident deletions. It does not back up announcements, reports, notifications, login history, uploaded files, or application configuration. TiDB Starter's free quota can stop new connections when exhausted; it is suitable for a capstone demo within its quota, not a failover/production availability plan.

TiDB is highly compatible with common MySQL 5.7/8.0 protocol features but is not an identical MySQL server. The sync tables and current synchronization statements use common features; still, verify schema creation and an end-to-end sync against the actual Starter instance before the presentation. See TiDB's [MySQL compatibility notes](https://docs.pingcap.com/tidbcloud/mysql-compatibility/?compatibility=mysql&plan=starter).

The cloud `users` table contains `password_hash` values. Restrict database access accordingly.

## TiDB references

- [Create a TiDB Cloud Starter instance](https://docs.pingcap.com/tidbcloud/create-tidb-cluster-serverless/?plan=starter)
- [Connect to TiDB Cloud Starter](https://docs.pingcap.com/tidbcloud/connect-to-tidb-cluster-serverless/?plan=starter)
- [TLS for TiDB Cloud Starter](https://docs.pingcap.com/tidbcloud/secure-connections-to-serverless/)
- [Starter limitations and free quotas](https://docs.pingcap.com/tidbcloud/serverless-limitations/)
