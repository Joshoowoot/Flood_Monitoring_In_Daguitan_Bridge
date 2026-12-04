<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/*
| Arduino / ESP32 ingest settings.
| Set monitor_api_key in the ignored application/config/secrets.php file.
|
| Preferred ESP32 URL (no spaces):
|   http://YOUR_PC_LAN_IP/ONE_DULAG_MDRRMO/daguitan/ingest.php
*/
$config['monitor_api_key'] = '';
$monitor_secrets_file = APPPATH . 'config' . DIRECTORY_SEPARATOR . 'secrets.php';
if (is_file($monitor_secrets_file))
{
	$monitor_secrets = include $monitor_secrets_file;
	if (is_array($monitor_secrets) && isset($monitor_secrets['monitor_api_key']))
	{
		$config['monitor_api_key'] = (string) $monitor_secrets['monitor_api_key'];
	}
}
unset($monitor_secrets_file, $monitor_secrets);

/*
| Vertical calibration reference from the ultrasonic sensor to the surveyed
| zero-water datum beside the riverbank. Validate this against the installed
| color markings before relying on classified readings.
*/
$config['monitor_sensor_height_cm'] = 400;

/* Seconds without a reading before the station is marked offline. */
$config['monitor_offline_after'] = 90;

/* Starting alert thresholds in centimeters; confirm by physical calibration. */
$config['monitor_threshold_white_cm'] = 13.44;
$config['monitor_threshold_green_cm'] = 13.44;
$config['monitor_threshold_yellow_cm'] = 24.12;
$config['monitor_threshold_red_cm'] = 35.26;

$config['monitor_station'] = 'Daguitan Riverbank Monitoring Station';
$config['monitor_location'] = 'Riverbank beside Daguitan Bridge, Dulag, Leyte';
/* OpenStreetMap point for Daguitan Bridge; adjust if the sensor GPS is surveyed. */
$config['monitor_latitude']  = 10.9367438;
$config['monitor_longitude'] = 125.0222287;

/* Open-Meteo (no API key) — Dulag, Leyte area */
$config['weather_latitude']  = 10.9525;
$config['weather_longitude'] = 125.0322;
$config['weather_cache_ttl'] = 300;
