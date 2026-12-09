<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/*
| Local MySQL is the primary database for app requests and device ingestion.
| Pending local rows are copied to the cloud. An admin can also import missing
| cloud water readings locally; existing local rows and account data are untouched.
|
| The default cloud target is a second MySQL schema on this XAMPP server
| (MDRRMO_DULAG_CLOUD). Point hostname at a remote MySQL host in production.
*/
$config['sync_enabled'] = TRUE;
/* Set TRUE only to simulate no internet without unplugging the cable. */
$config['sync_force_offline'] = FALSE;
$config['sync_probe_host'] = '8.8.8.8';
$config['sync_probe_port'] = 53;
$config['sync_probe_timeout'] = 1.5;
$config['sync_batch_size'] = 100;
$config['sync_probe_ttl'] = 20;
