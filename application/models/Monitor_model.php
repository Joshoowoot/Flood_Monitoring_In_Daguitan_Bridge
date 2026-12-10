<?php
defined('BASEPATH') OR exit('No direct script access allowed');

#[\AllowDynamicProperties]
class Monitor_model extends CI_Model {

	public function __construct()
	{
		parent::__construct();
		date_default_timezone_set('Asia/Manila');
		$this->config->load('monitor', TRUE);
		$this->load->helper('flood_warning');
		$this->load->model('Sync_model');
		$this->migrate_json_if_needed();
		$this->ensure_announcement_barangay_column();
	}

	protected function ensure_announcement_barangay_column()
	{
		if ($this->db->table_exists('announcements') && ! $this->db->field_exists('barangay', 'announcements'))
		{
			$this->db->query("ALTER TABLE `announcements` ADD COLUMN `barangay` VARCHAR(80) NULL DEFAULT NULL AFTER `level`");
		}
	}

	public function get_status($barangay = NULL, $refresh_weather = FALSE)
	{
		$current = $this->latest_reading();
		$history = $this->recent_history(40);

		$level_cm = $this->reading_level_cm($current);
		$level_m = $level_cm !== NULL ? $level_cm / 100 : NULL;
		$received = isset($current['received_at']) ? (int) $current['received_at'] : 0;
		$offline_after = (int) $this->cfg('monitor_offline_after', 90);
		$has_packet = $received > 0;
		$valid_measurement = $level_cm !== NULL && is_finite((float) $level_cm) && (float) $level_cm >= 0;
		$has_reading = $has_packet && $valid_measurement;
		$age = $has_packet ? (time() - $received) : PHP_INT_MAX;
		$online = $has_packet && $age <= $offline_after;

		$trend = $this->compute_trend($history);
		$thresholds = $this->warning_thresholds_cm();
		$display_thresholds = array(
			'green' => $thresholds['green'],
			'yellow' => $thresholds['yellow'],
			'red' => $thresholds['red'],
		);
		$warning = $has_reading ? $this->classify_warning($level_cm, $thresholds) : array(
			'level' => 'unavailable',
			'label' => 'Alert level unavailable',
			'number' => NULL,
		);

		if ( ! $has_packet)
		{
			$sensor_status = 'waiting';
			$sensor_label = 'Waiting';
		}
		elseif ( ! $valid_measurement)
		{
			$sensor_status = 'invalid';
			$sensor_label = 'Invalid measurement';
		}
		elseif ($online)
		{
			$sensor_status = 'online';
			$sensor_label = 'Online';
		}
		else
		{
			$sensor_status = 'offline';
			$sensor_label = 'Offline';
		}

		$iso = $has_packet
			? date('c', $received)
			: '';
		$display_time = $has_packet
			? date('M j, Y · g:i A', $received)
			: 'No reading received';

		$sensor_height_cm = (int) $this->cfg('monitor_sensor_height_cm', 400);
		$ett = $online && $has_reading
			? $this->estimate_time_to_threshold($level_cm, $trend['rate_cm_min'], $warning['level'], $thresholds['green'], $thresholds['yellow'], $thresholds['red'])
			: array('minutes' => NULL, 'label' => ! $valid_measurement && $has_packet ? 'Invalid sensor measurement' : ($has_reading ? 'Station offline' : 'Waiting for telemetry'));

		$monitor = array(
			'station'          => $this->cfg('monitor_station', 'Daguitan Bridge Monitoring Station'),
			'location'         => $this->cfg('monitor_location', 'Riverbank beside Daguitan Bridge, Dulag, Leyte'),
			'latitude'         => (float) $this->cfg('monitor_latitude', 10.9367438),
			'longitude'        => (float) $this->cfg('monitor_longitude', 125.0222287),
			'water_level_cm'   => $level_cm !== NULL ? round($level_cm, 2) : NULL,
			'water_level_m'    => $level_m !== NULL ? round($level_m, 4) : NULL,
			'trend'            => $trend['trend'],
			'trend_label'      => $trend['trend_label'],
			'rate_cm_min'      => $trend['rate_cm_min'],
			'rate_summary'     => $this->qualitative_rate_summary($trend['rate_cm_min'], $has_reading),
			'sensor_status'    => $sensor_status,
			'sensor_label'     => $sensor_label,
			'ett_minutes'      => $ett['minutes'],
			'ett_label'        => $ett['label'],
			'ett_summary'      => $this->qualitative_time_summary($ett['minutes'], $warning['level'], $online, $has_reading),
			'distance_summary' => $this->qualitative_distance_summary($level_cm, $warning['level'], $thresholds, $online, $has_reading),
			'warning_level'    => $warning['level'],
			'warning_label'    => $warning['label'],
			'alert_level_number' => $warning['number'],
			'thresholds_cm'    => $display_thresholds,
			'threshold_green_cm' => $thresholds['green'],
			'threshold_yellow_cm' => $thresholds['yellow'],
			'threshold_red_cm' => $thresholds['red'],
			'sensor_height_cm'   => $sensor_height_cm,
			'last_updated'     => $display_time,
			'last_updated_iso' => $iso,
			'gauge_pct'        => $has_reading ? (int) min(100, max(4, round(($level_cm / max(50, $thresholds['red'] * 1.2)) * 100))) : 0,
			'source'           => $has_reading ? 'arduino' : 'none',
			'age_seconds'      => $has_packet ? $age : null,
		);

		$announcement = $this->announcement_from($monitor, $online, $has_reading);
		$custom = $this->published_announcement($barangay);
		if ($custom)
		{
			$announcement = $custom;
		}

		return array(
			'monitor'      => $monitor,
			'weather'      => $this->get_weather($refresh_weather),
			'announcement' => $announcement,
		);
	}

	public function station_health()
	{
		$current = $this->latest_reading();
		$received = isset($current['received_at']) ? (int) $current['received_at'] : 0;
		$age = $received > 0 ? time() - $received : PHP_INT_MAX;
		$online = $received > 0 && $age <= (int) $this->cfg('monitor_offline_after', 90);

		if ($online && $this->reading_level_cm($current) !== NULL)
		{
			return array('status' => 'online', 'label' => 'Monitoring station online', 'detail' => 'Latest sensor data is available.');
		}

		if ($received > 0)
		{
			if ($this->reading_level_cm($current) === NULL)
			{
				return array('status' => 'invalid', 'label' => 'Invalid sensor measurement', 'detail' => 'No flood alert classification is available for the latest packet.');
			}
			return array('status' => 'offline', 'label' => 'Monitoring station offline', 'detail' => 'Sign-in is available while the station reconnects.');
		}

		return array('status' => 'waiting', 'label' => 'Monitoring station waiting', 'detail' => 'No sensor reading has been received yet.');
	}

	public function auto_sms_enabled()
	{
		return ! empty($this->cfg('notify_residents_sms_auto', FALSE));
	}

	public function get_weather($refresh = FALSE)
	{
		$cached = $this->read_weather_cache();
		$ttl = (int) $this->cfg('weather_cache_ttl', 1800);
		$cached_wx = ($cached !== NULL) ? $cached['weather'] : NULL;
		$fresh = $cached !== NULL && (time() - (int) $cached['fetched_at']) < $ttl;
		$has_forecast = is_array($cached_wx) && ! empty($cached_wx['forecast']);
		if ($fresh && $has_forecast && ! $refresh)
		{
			return $this->weather_with_freshness($cached_wx, $cached['fetched_at']);
		}

		$last_attempt = ($cached !== NULL) ? (int) $cached['attempted_at'] : 0;
		if ($refresh && ($last_attempt <= 0 || time() - $last_attempt >= 300))
		{
			$live = $this->fetch_open_meteo_weather();
			if ($live !== NULL)
			{
				$this->write_weather_cache($live);
				return $this->weather_with_freshness($live, time());
			}

			$this->record_weather_refresh_attempt(time());
			log_message('error', 'Open-Meteo weather refresh failed; cached weather will be used until the next retry.');
		}

		if ($cached_wx !== NULL)
		{
			return $this->weather_with_freshness($cached_wx, $cached['fetched_at']);
		}

		return $this->weather_with_freshness($this->default_weather(), 0);
	}

	public function historical_rainfall_series($start_ts, $end_ts)
	{
		$start_ts = (int) $start_ts;
		$end_ts = min((int) $end_ts, time());
		$timezone = new DateTimeZone('Asia/Manila');
		$today = new DateTimeImmutable('today', $timezone);
		$recent_cutoff = $today->modify('-92 days')->getTimestamp();
		$latitude = (float) $this->cfg('weather_latitude', 10.9525);
		$longitude = (float) $this->cfg('weather_longitude', 125.0322);
		$daily = array();
		$errors = array();

		$archive_end = min($end_ts, $recent_cutoff - 1);
		if ($archive_end >= $start_ts)
		{
			$query = http_build_query(array(
				'latitude' => $latitude,
				'longitude' => $longitude,
				'start_date' => (new DateTimeImmutable('@' . $start_ts))->setTimezone($timezone)->format('Y-m-d'),
				'end_date' => (new DateTimeImmutable('@' . $archive_end))->setTimezone($timezone)->format('Y-m-d'),
				'daily' => 'precipitation_sum',
				'timezone' => 'Asia/Manila',
			), '', '&', PHP_QUERY_RFC3986);
			$json = $this->fetch_open_meteo_json('https://archive-api.open-meteo.com/v1/archive?' . $query);
			if ($json === NULL || empty($json['daily']['time']) || ! isset($json['daily']['precipitation_sum']))
			{
				$errors[] = 'Historical Open-Meteo rainfall is unavailable for part of this range.';
			}
			else
			{
				foreach ($json['daily']['time'] as $index => $day)
				{
					$value = isset($json['daily']['precipitation_sum'][$index]) ? $json['daily']['precipitation_sum'][$index] : NULL;
					if (is_numeric($value))
					{
						$daily[(string) $day] = (float) $value;
					}
				}
			}
		}

		$recent_start = max($start_ts, $recent_cutoff);
		if ($recent_start <= $end_ts)
		{
			$past_days = max(1, min(92, (int) ceil(($today->getTimestamp() - $recent_start) / 86400)));
			$query = http_build_query(array(
				'latitude' => $latitude,
				'longitude' => $longitude,
				'hourly' => 'precipitation',
				'past_days' => $past_days,
				'forecast_days' => 1,
				'timezone' => 'Asia/Manila',
			), '', '&', PHP_QUERY_RFC3986);
			$json = $this->fetch_open_meteo_json('https://api.open-meteo.com/v1/forecast?' . $query);
			if ($json === NULL || empty($json['hourly']['time']) || ! isset($json['hourly']['precipitation']))
			{
				$errors[] = 'Recent Open-Meteo rainfall is unavailable for part of this range.';
			}
			else
			{
				$count = min(count($json['hourly']['time']), count($json['hourly']['precipitation']));
				$cutoff_ts = max($recent_start, $start_ts);
				for ($index = 0; $index < $count; $index++)
				{
					$time = DateTimeImmutable::createFromFormat('Y-m-d\TH:i', (string) $json['hourly']['time'][$index], $timezone);
					$value = $json['hourly']['precipitation'][$index];
					if ($time === FALSE || ! is_numeric($value))
					{
						continue;
					}
					$ts = $time->getTimestamp();
					if ($ts < $cutoff_ts || $ts < $start_ts || $ts > $end_ts)
					{
						continue;
					}
					$day = $time->format('Y-m-d');
					if ( ! isset($daily[$day]))
					{
						$daily[$day] = 0.0;
					}
					$daily[$day] += (float) $value;
				}
			}
		}

		ksort($daily);
		$points = array();
		foreach ($daily as $day => $value)
		{
			$date = DateTimeImmutable::createFromFormat('!Y-m-d', $day, $timezone);
			if ($date !== FALSE)
			{
				$points[] = array(
					'ts' => $date->getTimestamp(),
					'date' => $day,
					'precipitation_mm' => round($value, 1),
				);
			}
		}

		return array(
			'available' => ! empty($points),
			'points' => $points,
			'source' => 'Open-Meteo',
			'current_day_partial' => isset($daily[$today->format('Y-m-d')]) && $end_ts >= $today->getTimestamp(),
			'partial' => ! empty($errors) && ! empty($points),
			'message' => ! empty($errors) ? implode(' ', $errors)
				: (empty($points) ? 'No Open-Meteo precipitation data is available for this period.' : ''),
		);
	}

	public function get_weather_for_location($latitude, $longitude)
	{
		$weather = $this->fetch_open_meteo_weather((float) $latitude, (float) $longitude);
		return ($weather !== NULL) ? $this->weather_with_freshness($weather, time()) : NULL;
	}

	protected function weather_with_freshness(array $weather, $fetched_at)
	{
		$fetched_at = (int) $fetched_at;
		$weather['retrieved_at_iso'] = $fetched_at > 0 ? date('c', $fetched_at) : '';
		$weather['retrieved_at'] = $fetched_at > 0
			? date('M j, Y · g:i A', $fetched_at)
			: 'Update time unavailable';
		return $weather;
	}

	protected function read_weather_cache()
	{
		$file = APPPATH . 'data' . DIRECTORY_SEPARATOR . 'weather_cache.json';
		if ( ! is_file($file))
		{
			return NULL;
		}
		$data = json_decode((string) @file_get_contents($file), TRUE);
		if ( ! is_array($data))
		{
			return NULL;
		}
		$weather = ! empty($data['weather'])
			? $this->normalize_weather_row($data['weather'])
			: NULL;
		$attempted_at = isset($data['attempted_at']) ? (int) $data['attempted_at'] : 0;
		if ($weather === NULL && $attempted_at <= 0)
		{
			return NULL;
		}
		return array(
			'fetched_at' => isset($data['fetched_at']) ? (int) $data['fetched_at'] : 0,
			'attempted_at' => $attempted_at,
			'weather'    => $weather,
		);
	}

	protected function write_weather_cache(array $weather)
	{
		$file = APPPATH . 'data' . DIRECTORY_SEPARATOR . 'weather_cache.json';
		$now = time();
		$contents = json_encode(array(
			'fetched_at' => $now,
			'attempted_at' => $now,
			'weather'    => $weather,
		), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
		if ($contents === FALSE || @file_put_contents($file, $contents, LOCK_EX) === FALSE)
		{
			log_message('error', 'Could not write the Open-Meteo weather cache.');
		}
	}

	protected function record_weather_refresh_attempt($attempted_at)
	{
		$file = APPPATH . 'data' . DIRECTORY_SEPARATOR . 'weather_cache.json';
		$data = array();
		if (is_file($file))
		{
			$contents = @file_get_contents($file);
			$data = ($contents !== FALSE) ? json_decode($contents, TRUE) : NULL;
			if ( ! is_array($data))
			{
				log_message('error', 'Could not record the Open-Meteo retry time because the weather cache is unreadable.');
				return;
			}
		}

		$data['attempted_at'] = (int) $attempted_at;
		$contents = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
		if ($contents === FALSE || @file_put_contents($file, $contents, LOCK_EX) === FALSE)
		{
			log_message('error', 'Could not record the Open-Meteo weather retry time.');
		}
	}

	protected function fetch_open_meteo_weather($latitude = NULL, $longitude = NULL)
	{
		$location_based = ($latitude !== NULL && $longitude !== NULL);
		$lat = $location_based ? (float) $latitude : (float) $this->cfg('weather_latitude', 10.9525);
		$lon = $location_based ? (float) $longitude : (float) $this->cfg('weather_longitude', 125.0322);
		$url = 'https://api.open-meteo.com/v1/forecast?latitude=' . rawurlencode((string) $lat)
			. '&longitude=' . rawurlencode((string) $lon)
			. '&current=temperature_2m,relative_humidity_2m,apparent_temperature,precipitation,weather_code,cloud_cover,surface_pressure,wind_speed_10m,wind_direction_10m'
			. '&hourly=temperature_2m,precipitation_probability,weather_code,wind_speed_10m'
			. '&daily=weather_code,temperature_2m_max,temperature_2m_min,precipitation_sum,precipitation_probability_max,wind_speed_10m_max'
			. '&forecast_days=7'
			. '&forecast_hours=24'
			. '&timezone=' . ($location_based ? 'auto' : 'Asia%2FManila');

		$ctx = stream_context_create(array(
			'http' => array(
				'timeout' => 6,
				'header'  => "User-Agent: DaguitanFloodMonitor/1.0\r\n",
			),
			'ssl' => array(
				'verify_peer'      => TRUE,
				'verify_peer_name' => TRUE,
			),
		));

		$raw = @file_get_contents($url, FALSE, $ctx);
		if ($raw === FALSE)
		{
			return NULL;
		}
		$json = json_decode($raw, TRUE);
		if ( ! is_array($json) || empty($json['current']))
		{
			return NULL;
		}
		$c = $json['current'];
		$code = isset($c['weather_code']) ? (int) $c['weather_code'] : 3;
		$theme = $this->weather_theme_from_code($code);
		$wind = isset($c['wind_speed_10m']) ? (float) $c['wind_speed_10m'] : 0.0;
		$dir = isset($c['wind_direction_10m']) ? (float) $c['wind_direction_10m'] : 0.0;
		$forecast = $this->forecast_from_open_meteo(isset($json['daily']) ? $json['daily'] : array());
		$hourly_forecast = $this->hourly_forecast_from_open_meteo(isset($json['hourly']) ? $json['hourly'] : array());
		$rain_chance = 0;
		if ( ! empty($forecast[0]['rain_chance']))
		{
			$rain_chance = (int) $forecast[0]['rain_chance'];
		}

		return $this->normalize_weather_row(array(
			'temp_c'        => isset($c['temperature_2m']) ? round((float) $c['temperature_2m']) : 29,
			'feels_like_c'  => isset($c['apparent_temperature']) ? round((float) $c['apparent_temperature']) : (isset($c['temperature_2m']) ? round((float) $c['temperature_2m']) : 29),
			'condition'     => $this->weather_condition_from_code($code),
			'theme'         => $theme,
			'humidity'      => isset($c['relative_humidity_2m']) ? (int) $c['relative_humidity_2m'] : 0,
			'rainfall_mm'   => isset($c['precipitation']) ? round((float) $c['precipitation'], 1) : 0.0,
			'rain_chance'   => $rain_chance,
			'cloud_pct'     => isset($c['cloud_cover']) ? (int) $c['cloud_cover'] : 0,
			'pressure_hpa'  => isset($c['surface_pressure']) ? (int) round((float) $c['surface_pressure']) : 1013,
			'wind_kmh'      => (int) round($wind),
			'wind_dir'      => $this->wind_dir_from_deg($dir),
			'weather_code'  => $code,
			'source'        => $location_based ? 'Open-Meteo · nearby location' : 'Open-Meteo · Dulag area',
			'forecast'      => $forecast,
			'hourly_forecast' => $hourly_forecast,
		));
	}

	protected function fetch_open_meteo_json($url)
	{
		$ctx = stream_context_create(array(
			'http' => array(
				'timeout' => 8,
				'header' => "User-Agent: DaguitanFloodMonitor/1.0\r\n",
			),
			'ssl' => array(
				'verify_peer' => TRUE,
				'verify_peer_name' => TRUE,
			),
		));
		$raw = @file_get_contents($url, FALSE, $ctx);
		if ($raw === FALSE)
		{
			log_message('error', 'Open-Meteo historical rainfall request failed.');
			return NULL;
		}
		$json = json_decode($raw, TRUE);
		if ( ! is_array($json) || ! empty($json['error']))
		{
			log_message('error', 'Open-Meteo returned an invalid historical rainfall response.');
			return NULL;
		}
		return $json;
	}

	protected function forecast_from_open_meteo($daily)
	{
		if ( ! is_array($daily) || empty($daily['time']) || ! is_array($daily['time']))
		{
			return array();
		}

		$out = array();
		$count = min(7, count($daily['time']));
		for ($i = 0; $i < $count; $i++)
		{
			$code = isset($daily['weather_code'][$i]) ? (int) $daily['weather_code'][$i] : 3;
			$date = (string) $daily['time'][$i];
			$stamp = strtotime($date . ' 12:00:00');
			$out[] = array(
				'date'        => $date,
				'label'       => ($i === 0) ? 'Today' : date('D', $stamp ? $stamp : time()),
				'temp_max'    => isset($daily['temperature_2m_max'][$i]) ? (int) round((float) $daily['temperature_2m_max'][$i]) : 0,
				'temp_min'    => isset($daily['temperature_2m_min'][$i]) ? (int) round((float) $daily['temperature_2m_min'][$i]) : 0,
				'rain_mm'     => isset($daily['precipitation_sum'][$i]) ? round((float) $daily['precipitation_sum'][$i], 1) : 0.0,
				'rain_chance' => isset($daily['precipitation_probability_max'][$i]) ? (int) $daily['precipitation_probability_max'][$i] : 0,
				'wind_kmh'    => isset($daily['wind_speed_10m_max'][$i]) ? (int) round((float) $daily['wind_speed_10m_max'][$i]) : 0,
				'condition'   => $this->weather_condition_from_code($code),
				'theme'       => $this->weather_theme_from_code($code),
				'weather_code'=> $code,
			);
		}

		return $out;
	}

	protected function hourly_forecast_from_open_meteo($hourly)
	{
		if ( ! is_array($hourly) || empty($hourly['time']) || ! is_array($hourly['time']))
		{
			return array();
		}

		$out = array();
		$count = min(count($hourly['time']), isset($hourly['temperature_2m']) && is_array($hourly['temperature_2m']) ? count($hourly['temperature_2m']) : 0);
		for ($i = 0; $i < $count && count($out) < 8; $i += 3)
		{
			$code = isset($hourly['weather_code'][$i]) ? (int) $hourly['weather_code'][$i] : 3;
			$time = (string) $hourly['time'][$i];
			$out[] = array(
				'time'        => $time,
				'label'       => ($i === 0) ? 'Now' : (preg_match('/T(\d{2}:\d{2})/', $time, $match) ? $match[1] : ''),
				'temp_c'      => (int) round((float) $hourly['temperature_2m'][$i]),
				'rain_chance' => isset($hourly['precipitation_probability'][$i]) ? (int) $hourly['precipitation_probability'][$i] : 0,
				'wind_kmh'    => isset($hourly['wind_speed_10m'][$i]) ? (int) round((float) $hourly['wind_speed_10m'][$i]) : 0,
				'condition'   => $this->weather_condition_from_code($code),
				'theme'       => $this->weather_theme_from_code($code),
			);
		}

		return $out;
	}

	protected function wind_dir_from_deg($deg)
	{
		$dirs = array('N', 'NNE', 'NE', 'ENE', 'E', 'ESE', 'SE', 'SSE', 'S', 'SSW', 'SW', 'WSW', 'W', 'WNW', 'NW', 'NNW');
		$index = (int) round(fmod((float) $deg, 360.0) / 22.5) % 16;
		if ($index < 0)
		{
			$index += 16;
		}
		return $dirs[$index];
	}

	protected function normalize_forecast($rows)
	{
		if ( ! is_array($rows))
		{
			return array();
		}

		$out = array();
		foreach ($rows as $i => $day)
		{
			if ( ! is_array($day) || count($out) >= 7)
			{
				continue;
			}
			$code = isset($day['weather_code']) ? (int) $day['weather_code'] : 3;
			$out[] = array(
				'date'         => isset($day['date']) ? (string) $day['date'] : '',
				'label'        => isset($day['label']) ? (string) $day['label'] : (($i === 0) ? 'Today' : 'Day'),
				'temp_max'     => isset($day['temp_max']) ? (int) $day['temp_max'] : 0,
				'temp_min'     => isset($day['temp_min']) ? (int) $day['temp_min'] : 0,
				'rain_mm'      => isset($day['rain_mm']) ? (float) $day['rain_mm'] : 0.0,
				'rain_chance'  => isset($day['rain_chance']) ? (int) $day['rain_chance'] : 0,
				'wind_kmh'     => isset($day['wind_kmh']) ? (int) $day['wind_kmh'] : 0,
				'condition'    => isset($day['condition']) ? (string) $day['condition'] : $this->weather_condition_from_code($code),
				'theme'        => isset($day['theme']) ? (string) $day['theme'] : $this->weather_theme_from_code($code),
				'weather_code' => $code,
			);
		}

		return $out;
	}

	protected function normalize_hourly_forecast($rows)
	{
		if ( ! is_array($rows))
		{
			return array();
		}

		$out = array();
		foreach ($rows as $row)
		{
			if ( ! is_array($row) || count($out) >= 8)
			{
				continue;
			}
			$code = isset($row['weather_code']) ? (int) $row['weather_code'] : 3;
			$condition = isset($row['condition']) ? (string) $row['condition'] : $this->weather_condition_from_code($code);
			$out[] = array(
				'time'        => isset($row['time']) ? (string) $row['time'] : '',
				'label'       => isset($row['label']) ? (string) $row['label'] : '',
				'temp_c'      => isset($row['temp_c']) ? (int) $row['temp_c'] : 0,
				'rain_chance' => isset($row['rain_chance']) ? (int) max(0, min(100, $row['rain_chance'])) : 0,
				'wind_kmh'    => isset($row['wind_kmh']) ? (int) max(0, $row['wind_kmh']) : 0,
				'condition'   => $condition,
				'theme'       => isset($row['theme']) ? (string) $row['theme'] : $this->weather_theme_from_code($code),
			);
		}

		return $out;
	}

	protected function normalize_weather_row($row)
	{
		if ( ! is_array($row))
		{
			return $this->default_weather();
		}
		$code = isset($row['weather_code']) ? (int) $row['weather_code'] : 3;
		$theme = isset($row['theme']) ? (string) $row['theme'] : $this->weather_theme_from_code($code);
		$temp = isset($row['temp_c']) ? (int) $row['temp_c'] : 29;
		return array(
			'temp_c'       => $temp,
			'feels_like_c' => isset($row['feels_like_c']) ? (int) $row['feels_like_c'] : $temp,
			'condition'    => isset($row['condition']) ? (string) $row['condition'] : $this->weather_condition_from_code($code),
			'theme'        => $theme,
			'humidity'     => isset($row['humidity']) ? (int) $row['humidity'] : 0,
			'rainfall_mm'  => isset($row['rainfall_mm']) ? (float) $row['rainfall_mm'] : 0.0,
			'rain_chance'  => isset($row['rain_chance']) ? (int) $row['rain_chance'] : 0,
			'cloud_pct'    => isset($row['cloud_pct']) ? (int) $row['cloud_pct'] : 0,
			'pressure_hpa' => isset($row['pressure_hpa']) ? (int) $row['pressure_hpa'] : 1013,
			'wind_kmh'     => isset($row['wind_kmh']) ? (int) $row['wind_kmh'] : 0,
			'wind_dir'     => isset($row['wind_dir']) ? (string) $row['wind_dir'] : 'N',
			'weather_code' => $code,
			'source'       => isset($row['source']) ? (string) $row['source'] : 'Weather data',
			'forecast'     => $this->normalize_forecast(isset($row['forecast']) ? $row['forecast'] : array()),
			'hourly_forecast' => $this->normalize_hourly_forecast(isset($row['hourly_forecast']) ? $row['hourly_forecast'] : array()),
		);
	}

	protected function weather_theme_from_code($code)
	{
		$code = (int) $code;
		if ($code === 0)
		{
			return 'sunny';
		}
		if (in_array($code, array(1, 2), TRUE))
		{
			return 'partly-cloudy';
		}
		if ($code === 3)
		{
			return 'cloudy';
		}
		if (in_array($code, array(45, 48), TRUE))
		{
			return 'fog';
		}
		if ($code >= 51 && $code <= 57)
		{
			return 'drizzle';
		}
		if (in_array($code, array(65, 67, 82), TRUE))
		{
			return 'heavy-rain';
		}
		if (($code >= 61 && $code <= 64) || $code === 66 || in_array($code, array(80, 81), TRUE))
		{
			return 'rainy';
		}
		if ($code >= 95)
		{
			return 'storm';
		}
		return 'cloudy';
	}

	protected function weather_condition_from_code($code)
	{
		$labels = array(
			0  => 'Clear sky',
			1  => 'Mainly clear',
			2  => 'Partly cloudy',
			3  => 'Overcast',
			45 => 'Fog',
			48 => 'Depositing rime fog',
			51 => 'Light drizzle',
			53 => 'Drizzle',
			55 => 'Dense drizzle',
			56 => 'Freezing drizzle',
			57 => 'Freezing drizzle',
			61 => 'Slight rain',
			63 => 'Rain',
			65 => 'Heavy rain',
			66 => 'Freezing rain',
			67 => 'Freezing rain',
			71 => 'Snow fall',
			80 => 'Rain showers',
			81 => 'Rain showers',
			82 => 'Violent rain showers',
			95 => 'Thunderstorm',
			96 => 'Thunderstorm with hail',
			99 => 'Thunderstorm with hail',
		);
		return isset($labels[$code]) ? $labels[$code] : 'Cloudy';
	}

	protected function published_announcement($barangay = NULL)
	{
		if ( ! $this->db->table_exists('announcements'))
		{
			return NULL;
		}

		$rows = $this->list_published_announcements($barangay);
		$row = ! empty($rows) ? $rows[0] : NULL;

		if ( ! $row)
		{
			return NULL;
		}

		$level = ($row['level'] === 'info') ? NULL : $row['level'];

		return array(
			'active' => TRUE,
			'level'  => $level,
			'title'  => $row['title'],
			'body'   => $row['body'],
			'barangay' => isset($row['barangay']) ? $row['barangay'] : NULL,
			'images' => isset($row['images']) ? $row['images'] : array(),
			'issuer' => 'MDRRMO Dulag',
		);
	}

	public function list_published_announcements($barangay = NULL)
	{
		if ( ! $this->db->table_exists('announcements'))
		{
			return array();
		}

		$rows = $this->db
			->where('is_published', 1)
			->order_by('updated_at', 'DESC')
			->get('announcements')
			->result_array();

		$barangay = is_string($barangay) ? trim($barangay) : '';
		$rows = array_values(array_filter($rows, function ($row) use ($barangay) {
			$target = isset($row['barangay']) ? trim((string) $row['barangay']) : '';
			return $target === '' || ($barangay !== '' && $target === $barangay);
		}));

		usort($rows, function ($left, $right) use ($barangay) {
			$left_target = isset($left['barangay']) ? trim((string) $left['barangay']) : '';
			$right_target = isset($right['barangay']) ? trim((string) $right['barangay']) : '';
			$left_relevance = ($barangay !== '' && $left_target === $barangay) ? 0 : 1;
			$right_relevance = ($barangay !== '' && $right_target === $barangay) ? 0 : 1;
			if ($left_relevance !== $right_relevance)
			{
				return $left_relevance - $right_relevance;
			}

			$severity = array('red' => 0, 'yellow' => 1, 'info' => 2);
			$left_level = isset($severity[$left['level']]) ? $severity[$left['level']] : 2;
			$right_level = isset($severity[$right['level']]) ? $severity[$right['level']] : 2;
			if ($left_level !== $right_level)
			{
				return $left_level - $right_level;
			}
			return strcmp(
				isset($right['updated_at']) ? $right['updated_at'] : '',
				isset($left['updated_at']) ? $left['updated_at'] : ''
			);
		});

		$this->attach_announcement_images($rows);
		return $rows;
	}

	protected function attach_announcement_images(&$rows)
	{
		if (empty($rows) || ! $this->db->table_exists('announcement_images'))
		{
			foreach ($rows as &$row)
			{
				$row['images'] = array();
			}
			unset($row);
			return;
		}

		$ids = array();
		foreach ($rows as $row)
		{
			$ids[] = (int) $row['id'];
		}
		$image_rows = $this->db
			->where_in('announcement_id', $ids)
			->order_by('position', 'ASC')
			->order_by('id', 'ASC')
			->get('announcement_images')
			->result_array();
		$images = array();
		foreach ($image_rows as $image)
		{
			$id = (int) $image['announcement_id'];
			if ( ! isset($images[$id]))
			{
				$images[$id] = array();
			}
			$images[$id][] = $image['image_name'];
		}
		foreach ($rows as &$row)
		{
			$row['images'] = isset($images[(int) $row['id']]) ? $images[(int) $row['id']] : array();
		}
		unset($row);
	}

	public function ingest($input)
	{
		$key_ok = $this->cfg('monitor_api_key', '');
		$provided = '';
		if (isset($input['api_key']))
		{
			$provided = (string) $input['api_key'];
		}
		elseif (isset($_SERVER['HTTP_X_API_KEY']))
		{
			$provided = (string) $_SERVER['HTTP_X_API_KEY'];
		}

		if ($key_ok === '' || ! hash_equals($key_ok, $provided))
		{
			return array('ok' => FALSE, 'error' => 'unauthorized', 'code' => 401);
		}

		$sensor_height_cm = isset($input['sensor_height_cm']) && $input['sensor_height_cm'] !== ''
			? $input['sensor_height_cm']
			: $this->cfg('monitor_sensor_height_cm', 400);
		if ( ! is_numeric($sensor_height_cm) || ! is_finite((float) $sensor_height_cm) || (float) $sensor_height_cm <= 0 || (float) $sensor_height_cm > 2000)
		{
			return array('ok' => FALSE, 'error' => 'invalid_sensor_height', 'code' => 400);
		}
		$sensor_height_cm = (float) $sensor_height_cm;

		$distance_cm = NULL;
		if (isset($input['distance_cm']) && $input['distance_cm'] !== '')
		{
			if ( ! is_numeric($input['distance_cm']) || ! is_finite((float) $input['distance_cm']) || (float) $input['distance_cm'] < 0 || (float) $input['distance_cm'] > 2000)
			{
				return array('ok' => FALSE, 'error' => 'invalid_distance', 'code' => 400);
			}
			$distance_cm = (float) $input['distance_cm'];
		}

		$level_cm = NULL;
		// Prefer an explicit water level when the device supplies one. The ESP32
		// sends its validated/calibrated level alongside raw distance; deriving
		// it again here can disagree with that validated value.
		if (isset($input['water_level_cm']) && $input['water_level_cm'] !== '')
		{
			if ( ! is_numeric($input['water_level_cm']) || ! is_finite((float) $input['water_level_cm']))
			{
				return array('ok' => FALSE, 'error' => 'invalid_water_level', 'code' => 400);
			}
			$level_cm = (float) $input['water_level_cm'];
		}
		elseif (isset($input['water_level_m']) && $input['water_level_m'] !== '')
		{
			if ( ! is_numeric($input['water_level_m']) || ! is_finite((float) $input['water_level_m']))
			{
				return array('ok' => FALSE, 'error' => 'invalid_water_level', 'code' => 400);
			}
			$level_cm = (float) $input['water_level_m'] * 100;
		}
		elseif ($distance_cm !== NULL)
		{
			$level_cm = $sensor_height_cm - $distance_cm;
		}
		else
		{
			return array('ok' => FALSE, 'error' => 'missing_reading', 'code' => 400);
		}

		if ( ! is_finite($level_cm) || $level_cm < 0 || $level_cm > 2000)
		{
			return array('ok' => FALSE, 'error' => 'invalid_water_level', 'code' => 400);
		}
		$now = time();
		$received_at = $now;
		if (isset($input['reading_age_seconds']) && $input['reading_age_seconds'] !== '')
		{
			$reading_age = (string) $input['reading_age_seconds'];
			if ( ! preg_match('/^\d{1,10}$/', $reading_age) || (int) $reading_age > $now)
			{
				return array('ok' => FALSE, 'error' => 'invalid_reading_age', 'code' => 400);
			}
			$received_at = $now - (int) $reading_age;
		}

		$uid = isset($input['record_uid']) ? trim((string) $input['record_uid']) : '';
		if ( ! preg_match('/^[a-zA-Z0-9._-]{8,36}$/', $uid))
		{
			return array('ok' => FALSE, 'error' => 'invalid_record_uid', 'code' => 400);
		}

		$existing = $this->db->where('record_uid', $uid)->get('water_readings')->row_array();
		if ($existing)
		{
			return $this->duplicate_reading_response($uid);
		}

		$previous_reading = $this->latest_reading();
		$previous_warning_level = $previous_reading
			? $this->classify_warning($this->reading_level_cm($previous_reading))['level']
			: 'unknown';

		$reading_data = array(
			'record_uid'       => $uid,
			'water_level_m'    => round($level_cm / 100, 3),
			'distance_cm'      => $distance_cm,
			'sensor_height_cm' => $sensor_height_cm,
			'received_at'      => $received_at,
			'sync_status'      => 'pending',
		);
		if ($this->db->field_exists('water_level_cm', 'water_readings'))
		{
			$reading_data['water_level_cm'] = round($level_cm, 2);
		}
		$ok = $this->db->insert('water_readings', $reading_data);

		if ( ! $ok)
		{
			$db_error = $this->db->error();
			if (isset($db_error['code']) && (int) $db_error['code'] === 1062)
			{
				$existing = $this->db->where('record_uid', $uid)->get('water_readings')->row_array();
				if ($existing)
				{
					return $this->duplicate_reading_response($uid);
				}
			}
			return array('ok' => FALSE, 'error' => 'write_failed', 'code' => 500);
		}

		$sync = $this->Sync_model->try_auto_copy_now(FALSE);
		$status = $this->get_status();
		return array(
			'ok'         => TRUE,
			'code'       => 200,
			'record_uid' => $uid,
			'stored'     => 'local',
			'previous_warning_level' => $previous_warning_level,
			'monitor'    => $status['monitor'],
			'sync'       => array(
				'internet' => ! empty($sync['online']),
				'message'  => $sync['message'],
			),
		);
	}

	protected function duplicate_reading_response($uid)
	{
		$sync = $this->Sync_model->try_auto_copy_now(FALSE);
		$status = $this->get_status();
		return array(
			'ok' => TRUE,
			'code' => 200,
			'duplicate' => TRUE,
			'record_uid' => $uid,
			'monitor' => $status['monitor'],
			'sync' => array(
				'internet' => ! empty($sync['online']),
				'message' => $sync['message'],
			),
		);
	}

	public function get_history($limit = 200)
	{
		if ( ! $this->db->table_exists('water_readings'))
		{
			return array();
		}

		$this->db
			->order_by('received_at', 'DESC')
			->order_by('id', 'DESC');
		if ((int) $limit > 0)
		{
			$this->db->limit((int) $limit);
		}
		$rows = $this->db->get('water_readings')->result_array();

		$history = array();
		foreach ($rows as $row)
		{
			$history[] = array(
				'ts'            => (int) $row['received_at'],
				'water_level_m' => (float) $row['water_level_m'],
				'water_level_cm' => $this->reading_level_cm($row),
				'sync_status'   => isset($row['sync_status']) ? $row['sync_status'] : 'pending',
			);
		}

		return $history;
	}

	protected function latest_reading()
	{
		if ( ! $this->db->table_exists('water_readings'))
		{
			return array();
		}

		$row = $this->db
			->order_by('received_at', 'DESC')
			->order_by('id', 'DESC')
			->limit(1)
			->get('water_readings')
			->row_array();

		return $row ? $row : array();
	}

	protected function recent_history($limit)
	{
		$newest_first = $this->get_history($limit);
		return array_reverse($newest_first);
	}

	protected function classify_warning($level_cm, $thresholds = NULL)
	{
		return flood_warning_classify_cm($level_cm, $thresholds === NULL ? $this->warning_thresholds_cm() : $thresholds);
	}

	public function estimate_time_to_threshold($level_cm, $rate_cm_min, $warning_level, $green, $yellow, $red)
	{
		$rate_cm_min = (float) $rate_cm_min;
		if ( ! is_finite($rate_cm_min) || $rate_cm_min <= 0.01)
		{
			return array('minutes' => NULL, 'label' => 'No rising trend');
		}
		$target = ($warning_level === 'normal') ? $green : (($warning_level === 'green') ? $yellow : (($warning_level === 'yellow') ? $red : NULL));
		if ($target === NULL)
		{
			return array('minutes' => NULL, 'label' => 'At or above Alert Level 3');
		}
		$gap_cm = $target - $level_cm;
		if ($gap_cm <= 0)
		{
			return array('minutes' => 0, 'label' => 'Threshold reached');
		}
		$minutes = $gap_cm / $rate_cm_min;
		if ($minutes > 24 * 60)
		{
			return array('minutes' => $minutes, 'label' => '> 24 hours');
		}
		if ($minutes >= 60)
		{
			return array('minutes' => $minutes, 'label' => round($minutes / 60, 1) . ' hr');
		}
		return array('minutes' => $minutes, 'label' => round($minutes) . ' min');
	}

	protected function qualitative_rate_summary($rate_cm_min, $has_reading)
	{
		if ( ! $has_reading || ! is_numeric($rate_cm_min) || ! is_finite((float) $rate_cm_min))
		{
			return 'Unavailable';
		}

		$rate = (float) $rate_cm_min;
		if (abs($rate) <= 0.01)
		{
			return 'Stable';
		}

		$pace = abs($rate) >= 0.1 ? 'quickly' : 'gradually';
		return ($rate > 0 ? 'Rising ' : 'Falling ') . $pace;
	}

	protected function qualitative_time_summary($minutes, $warning_level, $online, $has_reading)
	{
		if ( ! $online || ! $has_reading)
		{
			return 'Unavailable';
		}
		if ($warning_level === 'red')
		{
			return 'No higher alert';
		}
		if ( ! is_numeric($minutes) || ! is_finite((float) $minutes))
		{
			return 'No rising trend';
		}
		if ((float) $minutes <= 0)
		{
			return 'Threshold reached';
		}
		if ((float) $minutes <= 60)
		{
			return 'Soon';
		}
		if ((float) $minutes <= 360)
		{
			return 'Within hours';
		}
		return 'Not imminent';
	}

	protected function qualitative_distance_summary($level_cm, $warning_level, $thresholds, $online, $has_reading)
	{
		if ( ! $online || ! $has_reading || ! is_numeric($level_cm) || ! is_finite((float) $level_cm))
		{
			return 'Unavailable';
		}
		if ($warning_level === 'red')
		{
			return 'Highest level reached';
		}

		if ($warning_level === 'normal')
		{
			$base = 0;
			$target = (float) $thresholds['green'];
		}
		elseif ($warning_level === 'green')
		{
			$base = (float) $thresholds['green'];
			$target = (float) $thresholds['yellow'];
		}
		elseif ($warning_level === 'yellow')
		{
			$base = (float) $thresholds['yellow'];
			$target = (float) $thresholds['red'];
		}
		else
		{
			return 'Unavailable';
		}

		$span = $target - $base;
		if ($span <= 0)
		{
			return 'Unavailable';
		}

		$progress = ((float) $level_cm - $base) / $span;
		if ($progress >= 0.75)
		{
			return 'Close to next level';
		}
		if ($progress >= 0.35)
		{
			return 'Moving toward next level';
		}
		return 'Further from next level';
	}

	public function warning_thresholds_cm()
	{
		$values = array(
			'monitor_threshold_white_cm' => $this->cfg('monitor_threshold_white_cm', 13.44),
			'monitor_threshold_green_cm' => $this->cfg('monitor_threshold_green_cm', 13.44),
			'monitor_threshold_yellow_cm' => $this->cfg('monitor_threshold_yellow_cm', 24.12),
			'monitor_threshold_red_cm' => $this->cfg('monitor_threshold_red_cm', 35.26),
		);
		$settings_file = APPPATH . 'data' . DIRECTORY_SEPARATOR . 'admin_settings.json';
		if (is_file($settings_file))
		{
			$contents = @file_get_contents($settings_file);
			$stored = ($contents !== FALSE) ? json_decode($contents, TRUE) : NULL;
			if (is_array($stored))
			{
				foreach (array('green', 'yellow', 'red') as $level)
				{
					$key = 'monitor_threshold_' . $level . '_cm';
					if (isset($stored[$key]) && is_numeric($stored[$key]) && is_finite((float) $stored[$key]))
					{
						$values[$key] = (float) $stored[$key];
					}
				}
			}
			else
			{
				log_message('error', 'Admin monitoring thresholds are unreadable; configured defaults are being used.');
			}
		}

		return flood_warning_thresholds_cm(array(
			'monitor_threshold_white_cm' => $values['monitor_threshold_white_cm'],
			'monitor_threshold_green_cm' => $values['monitor_threshold_green_cm'],
			'monitor_threshold_yellow_cm' => $values['monitor_threshold_yellow_cm'],
			'monitor_threshold_red_cm' => $values['monitor_threshold_red_cm'],
		));
	}

	protected function reading_level_cm($row)
	{
		if (isset($row['water_level_cm']) && $row['water_level_cm'] !== NULL && $row['water_level_cm'] !== '')
		{
			return is_numeric($row['water_level_cm']) && is_finite((float) $row['water_level_cm'])
				&& (float) $row['water_level_cm'] >= 0
				? (float) $row['water_level_cm']
				: NULL;
		}
		if (isset($row['water_level_m']) && is_numeric($row['water_level_m']) && is_finite((float) $row['water_level_m']) && (float) $row['water_level_m'] >= 0)
		{
			return (float) $row['water_level_m'] * 100;
		}
		return NULL;
	}

	protected function compute_trend($history)
	{
		$history = array_values(array_filter($history, function ($row) {
			return isset($row['water_level_cm'])
				&& is_numeric($row['water_level_cm'])
				&& is_finite((float) $row['water_level_cm'])
				&& (float) $row['water_level_cm'] >= 0;
		}));
		$rate = 0.0;
		if (count($history) >= 2)
		{
			$latest = $history[count($history) - 1];
			$prev = $history[0];
			foreach (array_reverse($history) as $row)
			{
				if (($latest['ts'] - $row['ts']) >= 60) //Change to 60 seconds for trend calculation demo
				{
					$prev = $row;
					break;
				}
			}
			$minutes = max(0.2, ($latest['ts'] - $prev['ts']) / 60);
			$rate = ($latest['water_level_cm'] - $prev['water_level_cm']) / $minutes;
		}

		$rate = round($rate, 4);
		if ($rate > 0.01)
		{
			return array('trend' => 'rising', 'trend_label' => 'Rising', 'rate_cm_min' => $rate);
		}
		if ($rate < -0.01)
		{
			return array('trend' => 'falling', 'trend_label' => 'Falling', 'rate_cm_min' => $rate);
		}
		return array('trend' => 'steady', 'trend_label' => 'Steady', 'rate_cm_min' => $rate);
	}

	protected function announcement_from($monitor, $online, $has_reading)
	{
		if ( ! $has_reading)
		{
			return array(
				'active' => FALSE,
				'level'  => NULL,
				'title'  => 'Waiting for Arduino',
				'body'   => 'The monitoring station has not sent a reading yet. Power the ESP32 and confirm Wi-Fi and the ingest URL.',
				'issuer' => 'MDRRMO Dulag',
			);
		}

		if ( ! $online)
		{
			return array(
				'active' => TRUE,
				'level'  => 'info',
				'title'  => 'Sensor Offline',
				'body'   => 'No recent reading is available from the riverbank station. Any displayed measurement and alert level are historical and may not reflect current river conditions. Follow current MDRRMO and barangay guidance.',
				'issuer' => 'MDRRMO Dulag',
			);
		}

		if ($monitor['warning_level'] === 'red')
		{
			return array(
				'active' => TRUE,
				'level'  => 'red',
				'title'  => 'Alert Level 3',
				'body'   => 'Forced evacuation is under the direction of authorized local authorities. Follow official instructions and stay away from floodwater.',
				'issuer' => 'MDRRMO Dulag',
			);
		}

		if ($monitor['warning_level'] === 'yellow')
		{
			return array(
				'active' => TRUE,
				'level'  => 'yellow',
				'title'  => 'Alert Level 2',
				'body'   => 'Pre-emptive evacuation is required for households in flood-prone areas. Barangay announcements should be made through loudspeakers. Follow authorized local guidance.',
				'issuer' => 'MDRRMO Dulag',
			);
		}

		if ($monitor['warning_level'] === 'green')
		{
			return array(
				'active' => TRUE,
				'level'  => 'green',
				'title'  => 'ALERT LEVEL 1',
				'body'   => 'Preparedness and monitoring are required. Barangay announcements should be made through loudspeakers. Follow official MDRRMO guidance.',
				'issuer' => 'MDRRMO Dulag',
			);
		}

		return array(
			'active' => FALSE,
			'level'  => NULL,
			'title'  => 'No Active Emergency Announcement',
			'body'   => 'There is currently no emergency announcement for residents near Daguitan Bridge. Continue to monitor water levels during heavy rainfall.',
			'issuer' => 'MDRRMO Dulag',
		);
	}

	protected function default_weather()
	{
		return array(
			'temp_c'       => 29,
			'feels_like_c' => 32,
			'condition'    => 'Cloudy',
			'theme'        => 'cloudy',
			'humidity'     => 82,
			'rainfall_mm'  => 0.0,
			'rain_chance'  => 20,
			'cloud_pct'    => 70,
			'pressure_hpa' => 1010,
			'wind_kmh'     => 12,
			'wind_dir'     => 'NE',
			'weather_code' => 3,
			'source'       => 'Supplementary weather information',
			'forecast'     => array(),
			'hourly_forecast' => array(),
		);
	}

	protected function cfg($key, $default = NULL)
	{
		static $overrides = NULL;
		if ($overrides === NULL)
		{
			$file = APPPATH . 'data' . DIRECTORY_SEPARATOR . 'admin_settings.json';
			$overrides = is_file($file)
				? json_decode((string) @file_get_contents($file), TRUE)
				: array();
			if ( ! is_array($overrides))
			{
				$overrides = array();
			}
		}
		if (array_key_exists($key, $overrides))
		{
			return $overrides[$key];
		}
		$val = $this->config->item($key, 'monitor');
		return ($val === NULL) ? $default : $val;
	}

	protected function migrate_json_if_needed()
	{
		$file = APPPATH . 'data' . DIRECTORY_SEPARATOR . 'monitor.json';
		if ( ! is_file($file))
		{
			return;
		}

		if ( ! $this->db->table_exists('water_readings'))
		{
			return;
		}

		if ($this->db->select('id')->limit(1)->get('water_readings')->num_rows() > 0)
		{
			return;
		}

		$data = json_decode((string) @file_get_contents($file), TRUE);
		if ( ! is_array($data) || empty($data['history']) || ! is_array($data['history']))
		{
			return;
		}

		$current = isset($data['current']) && is_array($data['current']) ? $data['current'] : array();
		foreach ($data['history'] as $row)
		{
			if ( ! isset($row['ts'], $row['water_level_m']))
			{
				continue;
			}
			$this->db->insert('water_readings', array(
				'record_uid'       => $this->Sync_model->new_uid(),
				'water_level_m'    => round((float) $row['water_level_m'], 3),
				'distance_cm'      => isset($current['distance_cm']) ? $current['distance_cm'] : NULL,
				'sensor_height_cm' => isset($current['sensor_height_cm']) ? $current['sensor_height_cm'] : $this->cfg('monitor_sensor_height_cm', 400),
				'received_at'      => (int) $row['ts'],
				'sync_status'      => 'pending',
			));
		}
	}
}
