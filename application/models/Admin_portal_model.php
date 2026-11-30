<?php
defined('BASEPATH') OR exit('No direct script access allowed');

#[\AllowDynamicProperties]
class Admin_portal_model extends CI_Model {

	protected $settings_file;
	protected $announcement_upload_dir;

	public function __construct()
	{
		parent::__construct();
		$this->load->model('Monitor_model');
		$this->load->model('Sync_model');
		$this->settings_file = APPPATH . 'data' . DIRECTORY_SEPARATOR . 'admin_settings.json';
		$this->announcement_upload_dir = APPPATH . 'data' . DIRECTORY_SEPARATOR . 'announcement_uploads' . DIRECTORY_SEPARATOR;
		$this->ensure_schema();
	}

	public function settings()
	{
		$defaults = array(
			'monitor_threshold_yellow_m' => (float) $this->Monitor_model_cfg('monitor_threshold_yellow_m', 0.1),
			'monitor_threshold_red_m'    => (float) $this->Monitor_model_cfg('monitor_threshold_red_m', 0.2),
			'monitor_sensor_height_cm'   => (int) $this->Monitor_model_cfg('monitor_sensor_height_cm', 400),
			'monitor_offline_after'      => (int) $this->Monitor_model_cfg('monitor_offline_after', 90),
			'notify_residents_email'     => FALSE,
			'notify_residents_push'      => TRUE,
			'notify_admin_on_red'        => TRUE,
			'notify_admin_on_offline'    => TRUE,
			'notify_residents_sms_auto'  => FALSE,
			'sms_auto_last_result'       => NULL,
		);
		$file = $this->read_settings_file();
		return array_merge($defaults, is_array($file) ? $file : array());
	}

	public function save_settings($input)
	{
		if ( ! is_array($input))
		{
			return array('ok' => FALSE, 'error' => 'Settings form data is invalid.');
		}

		$current = $this->settings();
		$numeric_values = array();
		$numeric_fields = array(
			'monitor_threshold_yellow_m' => 'Yellow advisory threshold',
			'monitor_threshold_red_m' => 'Red critical threshold',
			'monitor_sensor_height_cm' => 'Sensor height',
			'monitor_offline_after' => 'Sensor offline interval',
		);
		foreach ($numeric_fields as $field => $label)
		{
			$value = array_key_exists($field, $input) ? $input[$field] : $current[$field];
			if ( ! is_scalar($value) || ! is_numeric($value) || ! is_finite((float) $value))
			{
				return array('ok' => FALSE, 'error' => $label . ' must be a valid number.');
			}
			$numeric_values[$field] = (float) $value;
		}

		if ($numeric_values['monitor_threshold_yellow_m'] < 0)
		{
			return array('ok' => FALSE, 'error' => 'Yellow advisory threshold must be zero or greater.');
		}
		if ($numeric_values['monitor_threshold_red_m'] <= $numeric_values['monitor_threshold_yellow_m'])
		{
			return array('ok' => FALSE, 'error' => 'Critical threshold must be higher than the advisory threshold.');
		}
		if ($numeric_values['monitor_sensor_height_cm'] < 1
			|| floor($numeric_values['monitor_sensor_height_cm']) !== $numeric_values['monitor_sensor_height_cm'])
		{
			return array('ok' => FALSE, 'error' => 'Sensor height must be a whole number greater than zero.');
		}
		if ($numeric_values['monitor_offline_after'] < 30
			|| floor($numeric_values['monitor_offline_after']) !== $numeric_values['monitor_offline_after'])
		{
			return array('ok' => FALSE, 'error' => 'Sensor offline interval must be a whole number of at least 30 seconds.');
		}

		$next = array(
			'monitor_threshold_yellow_m' => $numeric_values['monitor_threshold_yellow_m'],
			'monitor_threshold_red_m'    => $numeric_values['monitor_threshold_red_m'],
			'monitor_sensor_height_cm'   => (int) $numeric_values['monitor_sensor_height_cm'],
			'monitor_offline_after'      => (int) $numeric_values['monitor_offline_after'],
			'notify_residents_email'     => FALSE,
			'notify_residents_push'      => ! empty($input['notify_residents_push']),
			'notify_admin_on_red'        => ! empty($input['notify_admin_on_red']),
			'notify_admin_on_offline'    => ! empty($input['notify_admin_on_offline']),
			'notify_residents_sms_auto'  => isset($input['notify_residents_sms_auto'])
				? ! empty($input['notify_residents_sms_auto'])
				: ! empty($current['notify_residents_sms_auto']),
			'sms_auto_last_result'       => $current['sms_auto_last_result'],
		);
		if ( ! $this->write_settings_file($next))
		{
			log_message('error', 'Could not save admin settings to ' . $this->settings_file . '.');
			return array('ok' => FALSE, 'error' => 'Could not save settings. Check the admin settings file permissions.');
		}
		return array('ok' => TRUE);
	}

	public function set_sms_auto_enabled($enabled)
	{
		$settings = $this->settings();
		$settings['notify_residents_sms_auto'] = (bool) $enabled;
		if ( ! $this->write_settings_file($settings))
		{
			return array('ok' => FALSE, 'error' => 'Could not save the automatic SMS setting. Check the admin settings file permissions.');
		}

		return array('ok' => TRUE, 'enabled' => (bool) $enabled);
	}

	public function send_auto_sms_for_transition($previous_warning_level, $monitor)
	{
		$settings = $this->settings();
		if (empty($settings['notify_residents_sms_auto']))
		{
			return NULL;
		}

		$this->load->library('Sms_service');
		if ( ! $this->sms_service->should_send_automatic_alert($previous_warning_level, $monitor))
		{
			return NULL;
		}

		$recipients = array_values(array_filter($this->list_residents(), function ($resident) {
			return ! empty($resident['phone']);
		}));
		$total = count($recipients);
		$message = $this->sms_service->build_automatic_alert_message($monitor);
		$sent = 0;
		$error = '';
		$ok = FALSE;

		if (empty($message['ok']))
		{
			$error = isset($message['error']) ? $message['error'] : 'Could not build the automatic SMS message.';
		}
		elseif ($total === 0)
		{
			$error = 'No resident phone numbers are available for the automatic SMS alert.';
		}
		else
		{
			$result = $this->sms_service->send_broadcast($recipients, $message['message']);
			$sent = isset($result['sent']) ? (int) $result['sent'] : 0;
			$error = isset($result['error']) ? (string) $result['error'] : '';
			$ok = ! empty($result['ok']);
		}

		$summary = array(
			'timestamp' => time(),
			'level' => isset($monitor['warning_level']) ? (string) $monitor['warning_level'] : '',
			'sent' => $sent,
			'total' => $total,
			'ok' => $ok,
			'error' => $error,
		);
		$settings['sms_auto_last_result'] = $summary;
		$summary['history_saved'] = $this->write_settings_file($settings);
		if ( ! $summary['history_saved'])
		{
			$summary['error'] = trim($summary['error'] . ' The result could not be saved in admin settings.');
		}

		if ( ! $summary['ok'] || ! $summary['history_saved'])
		{
			log_message('error', 'Automatic SMS alert for ' . $summary['level'] . ' status: '
				. $summary['sent'] . ' of ' . $summary['total'] . ' queued. ' . $summary['error']);
		}
		else
		{
			log_message('info', 'Automatic SMS alert for ' . $summary['level'] . ' status: '
				. $summary['sent'] . ' of ' . $summary['total'] . ' queued by iProg.');
		}

		return $summary;
	}

	public function portal_context()
	{
		$live = $this->Monitor_model->get_status();
		$sync = $this->Sync_model->status();
		$settings = $this->settings();
		$monitor = $this->enrich_monitor($live['monitor'], $settings);
		$infra = $this->infrastructure($monitor, $sync);

		return array(
			'monitor'      => $monitor,
			'announcement' => $live['announcement'],
			'weather'      => $live['weather'],
			'sync'         => $sync,
			'settings'     => $settings,
			'infra'        => $infra,
			'thresholds'   => array(
				'yellow' => (float) $settings['monitor_threshold_yellow_m'],
				'red'    => (float) $settings['monitor_threshold_red_m'],
				'height' => (int) $settings['monitor_sensor_height_cm'],
			),
		);
	}

	public function enrich_monitor($monitor, $settings = NULL)
	{
		if ($settings === NULL)
		{
			$settings = $this->settings();
		}
		$level = isset($monitor['water_level_m']) ? (float) $monitor['water_level_m'] : 0.0;
		$rate = isset($monitor['rate_cm_min']) ? (float) $monitor['rate_cm_min'] : 0.0;
		$yellow = (float) $settings['monitor_threshold_yellow_m'];
		$red = (float) $settings['monitor_threshold_red_m'];

		$monitor['threshold_yellow_m'] = $yellow;
		$monitor['threshold_red_m'] = $red;

		return $monitor;
	}

	public function estimate_time_to_threshold($level, $rate_cm_min, $warning_level, $yellow, $red)
	{
		if ($rate_cm_min <= 0.03)
		{
			return array('minutes' => NULL, 'label' => 'Not rising');
		}
		$target = ($warning_level === 'green') ? $yellow : (($warning_level === 'yellow') ? $red : NULL);
		if ($target === NULL)
		{
			return array('minutes' => NULL, 'label' => 'At or above critical band');
		}
		$gap_cm = ($target - $level) * 100;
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

	public function infrastructure($monitor, $sync)
	{
		$online = isset($monitor['sensor_status']) && $monitor['sensor_status'] === 'online';
		$internet = ! empty($sync['internet']);

		return array(
			'esp32' => array(
				'label'  => 'ESP32 controller',
				'status' => $online ? 'online' : (($monitor['sensor_status'] === 'waiting') ? 'warning' : 'offline'),
				'detail' => $online ? 'Receiving packets' : 'No recent telemetry',
			),
			'ultrasonic' => array(
				'label'  => 'JSN-SR04T ultrasonic',
				'status' => $online ? 'online' : 'offline',
				'detail' => $online ? 'Distance readings OK' : 'Check sensor wiring & face',
			),
			'internet' => array(
				'label'  => 'Internet / cloud sync',
				'status' => $internet ? 'online' : 'offline',
				'detail' => isset($sync['internet_label']) ? $sync['internet_label'] : ($internet ? 'Online' : 'Offline'),
			),
			'power' => array(
				'label'  => 'Power supply',
				'status' => $online ? 'online' : 'offline',
				'detail' => $online ? 'Telemetry connected; source not reported' : 'No telemetry available',
			),
			'solar' => array(
				'label'  => 'Solar panel',
				'status' => 'warning',
				'detail' => 'Telemetry unavailable',
			),
			'battery' => array(
				'label'  => 'Battery',
				'status' => 'warning',
				'detail' => 'Telemetry unavailable',
			),
			'last_reading' => isset($monitor['last_updated']) ? $monitor['last_updated'] : '—',
			'last_error'   => ($monitor['sensor_status'] === 'offline') ? 'No packet within offline window' : NULL,
		);
	}

	public function chart_series($limit = 80, $since_ts = NULL)
	{
		$rows = array_reverse($this->Monitor_model->get_history($limit));
		$settings = $this->settings();
		$out = array();
		foreach ($rows as $row)
		{
			if ($since_ts !== NULL && (int) $row['ts'] < (int) $since_ts)
			{
				continue;
			}
			$out[] = array(
				'ts'            => (int) $row['ts'],
				'water_level_m' => (float) $row['water_level_m'],
			);
		}
		return array(
			'points' => $out,
			'yellow' => (float) $settings['monitor_threshold_yellow_m'],
			'red'    => (float) $settings['monitor_threshold_red_m'],
		);
	}

	public function live_chart_series($start_ts, $end_ts, $max_points = 1440)
	{
		$start_ts = (int) $start_ts;
		$end_ts = max($start_ts, (int) $end_ts);
		$settings = $this->settings();
		$max_points = max(120, min(2000, (int) $max_points));
		$step = max(1, (int) ceil(max(1, $end_ts - $start_ts) / $max_points));
		$available = $this->db->table_exists('water_readings');
		$points = array();
		$latest_ts = NULL;

		if ($available)
		{
			$query = $this->db->query(
				'SELECT FLOOR((received_at - ?) / ?) AS bucket, '
				. 'AVG(water_level_m) AS avg_level_m, MIN(water_level_m) AS min_level_m, '
				. 'MAX(water_level_m) AS max_level_m, COUNT(*) AS readings, MAX(received_at) AS latest_ts '
				. 'FROM water_readings WHERE received_at >= ? AND received_at <= ? '
				. 'GROUP BY bucket ORDER BY bucket ASC',
				array($start_ts, $step, $start_ts, $end_ts)
			);
			foreach ($query->result_array() as $row)
			{
				$average = (float) $row['avg_level_m'];
				$latest_ts = (int) $row['latest_ts'];
				$points[] = array(
					'ts' => $start_ts + ((int) $row['bucket'] * $step),
					'water_level_m' => $average,
					'avg_level_m' => $average,
					'min_level_m' => (float) $row['min_level_m'],
					'max_level_m' => (float) $row['max_level_m'],
					'readings' => (int) $row['readings'],
				);
			}
		}

		return array(
			'available' => $available,
			'step_seconds' => $step,
			'latest_ts' => $latest_ts,
			'points' => $points,
			'yellow' => (float) $settings['monitor_threshold_yellow_m'],
			'red' => (float) $settings['monitor_threshold_red_m'],
		);
	}

	public function analytics_chart_data($start_ts, $end_ts)
	{
		$start_ts = (int) $start_ts;
		$end_ts = max($start_ts, (int) $end_ts);
		$settings = $this->settings();
		$step = max(3600, (int) ceil(($end_ts - $start_ts) / 180));
		$water_points = array();
		$trend_points = array();
		$sensor_points = array();
		$water_available = $this->db->table_exists('water_readings');

		if ($water_available)
		{
			$query = $this->db->query(
				'SELECT FLOOR((received_at - ?) / ?) AS bucket, '
				. 'AVG(water_level_m) AS avg_level_m, MIN(water_level_m) AS min_level_m, '
				. 'MAX(water_level_m) AS max_level_m, COUNT(*) AS readings '
				. 'FROM water_readings WHERE received_at >= ? AND received_at <= ? '
				. 'GROUP BY bucket ORDER BY bucket ASC',
				array($start_ts, $step, $start_ts, $end_ts)
			);
			$previous = NULL;
			foreach ($query->result_array() as $row)
			{
				$ts = $start_ts + ((int) $row['bucket'] * $step);
				$average = (float) $row['avg_level_m'];
				$count = (int) $row['readings'];
				$water_points[] = array(
					'ts' => $ts,
					'avg_level_m' => $average,
					'min_level_m' => (float) $row['min_level_m'],
					'max_level_m' => (float) $row['max_level_m'],
					'readings' => $count,
				);
				$sensor_points[] = array('ts' => $ts, 'readings' => $count);

				$rate = NULL;
				if ($previous !== NULL)
				{
					$minutes = max(1, ($ts - $previous['ts']) / 60);
					$rate = round((($average - $previous['avg_level_m']) * 100) / $minutes, 3);
				}
				$trend_points[] = array('ts' => $ts, 'rate_cm_min' => $rate);
				$previous = array('ts' => $ts, 'avg_level_m' => $average);
			}
		}

		$alerts = array(
			'available' => $this->db->table_exists('flood_alerts'),
			'total' => 0,
			'counts' => array('green' => 0, 'yellow' => 0, 'red' => 0),
		);
		if ($alerts['available'])
		{
			$timezone = new DateTimeZone('Asia/Manila');
			$from = (new DateTimeImmutable('@' . $start_ts))->setTimezone($timezone)->format('Y-m-d H:i:s');
			$to = (new DateTimeImmutable('@' . $end_ts))->setTimezone($timezone)->format('Y-m-d H:i:s');
			$query = $this->db->query(
				'SELECT warning_level, COUNT(*) AS total FROM flood_alerts '
				. 'WHERE triggered_at >= ? AND triggered_at <= ? GROUP BY warning_level',
				array($from, $to)
			);
			foreach ($query->result_array() as $row)
			{
				$level = (string) $row['warning_level'];
				$count = (int) $row['total'];
				if (isset($alerts['counts'][$level]))
				{
					$alerts['counts'][$level] = $count;
					$alerts['total'] += $count;
				}
			}
		}

		$reports = array(
			'available' => $this->db->table_exists('community_reports'),
			'total' => 0,
			'counts' => array('received' => 0, 'reviewing' => 0, 'action_taken' => 0, 'resolved' => 0),
			'response_time_available' => FALSE,
		);
		if ($reports['available'])
		{
			$timezone = new DateTimeZone('Asia/Manila');
			$from = (new DateTimeImmutable('@' . $start_ts))->setTimezone($timezone)->format('Y-m-d H:i:s');
			$to = (new DateTimeImmutable('@' . $end_ts))->setTimezone($timezone)->format('Y-m-d H:i:s');
			$query = $this->db->query(
				'SELECT status, COUNT(*) AS total FROM community_reports '
				. 'WHERE created_at >= ? AND created_at <= ? GROUP BY status',
				array($from, $to)
			);
			foreach ($query->result_array() as $row)
			{
				$status = (string) $row['status'];
				$count = (int) $row['total'];
				if (isset($reports['counts'][$status]))
				{
					$reports['counts'][$status] = $count;
					$reports['total'] += $count;
				}
			}
		}

		return array(
			'step_seconds' => $step,
			'thresholds' => array(
				'yellow' => (float) $settings['monitor_threshold_yellow_m'],
				'red' => (float) $settings['monitor_threshold_red_m'],
			),
			'water' => array('available' => $water_available, 'points' => $water_points),
			'trend' => array('available' => $water_available, 'points' => $trend_points),
			'sensor' => array('available' => $water_available, 'points' => $sensor_points),
			'alerts' => $alerts,
			'reports' => $reports,
		);
	}

	public function history_chart_series()
	{
		$settings = $this->settings();
		$periods = array(
			'week' => array('range' => 7 * 86400, 'step' => 3600, 'label' => 'Past 7 days'),
			'month' => array('range' => 30 * 86400, 'step' => 86400, 'label' => 'Past 30 days'),
			'year' => array('range' => 365 * 86400, 'step' => 2629800, 'label' => 'Past 12 months'),
		);
		$series = array();

		if ( ! $this->db->table_exists('water_readings'))
		{
			foreach ($periods as $key => $period)
			{
				$end = time();
				$series[$key] = array(
					'label' => $period['label'],
					'start' => $end - $period['range'],
					'end' => $end,
					'points' => array(),
				);
			}
			return array(
				'periods' => $series,
				'yellow' => (float) $settings['monitor_threshold_yellow_m'],
				'red'    => (float) $settings['monitor_threshold_red_m'],
			);
		}

		$now = time();
		foreach ($periods as $key => $period)
		{
			$start = $now - $period['range'];
			$sql = 'SELECT FLOOR((received_at - ?) / ?) AS bucket, '
				. 'AVG(CASE WHEN water_level_m < ? THEN water_level_m END) AS green, '
				. 'AVG(CASE WHEN water_level_m >= ? AND water_level_m < ? THEN water_level_m END) AS yellow, '
				. 'AVG(CASE WHEN water_level_m >= ? THEN water_level_m END) AS red '
				. 'FROM water_readings WHERE received_at >= ? AND received_at <= ? '
				. 'GROUP BY bucket ORDER BY bucket ASC';
			$query = $this->db->query($sql, array(
				$start,
				$period['step'],
				$settings['monitor_threshold_yellow_m'],
				$settings['monitor_threshold_yellow_m'],
				$settings['monitor_threshold_red_m'],
				$settings['monitor_threshold_red_m'],
				$start,
				$now,
			));
			$bucket_rows = array();
			foreach ($query->result_array() as $row)
			{
				$bucket_rows[(int) $row['bucket']] = $row;
			}
			$points = array();
			if ($bucket_rows)
			{
				$bucket_count = (int) ceil($period['range'] / $period['step']);
				for ($bucket_index = 0; $bucket_index < $bucket_count; $bucket_index++)
				{
					$row = isset($bucket_rows[$bucket_index]) ? $bucket_rows[$bucket_index] : array();
					$bucket_start = $start + ($bucket_index * $period['step']);
					$points[] = array(
						'ts'     => $bucket_start,
						'label'  => date($key === 'week' ? 'D g A' : ($key === 'month' ? 'M j' : 'M Y'), $bucket_start),
						'green'  => isset($row['green']) && $row['green'] !== NULL ? (float) $row['green'] : NULL,
						'yellow' => isset($row['yellow']) && $row['yellow'] !== NULL ? (float) $row['yellow'] : NULL,
						'red'    => isset($row['red']) && $row['red'] !== NULL ? (float) $row['red'] : NULL,
					);
				}
			}
			$series[$key] = array(
				'label' => $period['label'],
				'start' => $start,
				'end' => $now,
				'points' => $points,
			);
		}

		return array(
			'periods' => $series,
			'yellow' => (float) $settings['monitor_threshold_yellow_m'],
			'red'    => (float) $settings['monitor_threshold_red_m'],
		);
	}

	public function history_table($limit = 200, $filters = array())
	{
		if ( ! empty($filters['since_ts']))
		{
			$limit = max($limit, 2000);
		}

		$rows = $this->Monitor_model->get_history($limit);
		$settings = $this->settings();
		$offline_after = (int) $settings['monitor_offline_after'];
		$table = array();

		foreach ($rows as $idx => $row)
		{
			$level = (float) $row['water_level_m'];
			$warning = $this->classify($level, $settings);
			$prev = isset($rows[$idx + 1]) ? $rows[$idx + 1] : NULL;
			$trend = $this->row_trend($row, $prev);
			$ett = $this->estimate_time_to_threshold($level, $trend['rate_cm_min'], $warning['level'], $settings['monitor_threshold_yellow_m'], $settings['monitor_threshold_red_m']);
			$ts = (int) $row['ts'];
			$age = time() - $ts;
			$sensor_status = ($idx === 0 && $age <= $offline_after) ? 'online' : (($age <= $offline_after) ? 'online' : 'offline');

			if ( ! empty($filters['warning']) && $filters['warning'] !== $warning['level'])
			{
				continue;
			}
			if ( ! empty($filters['since_ts']) && $ts < (int) $filters['since_ts'])
			{
				continue;
			}
			if ( ! empty($filters['date_from']) && $ts < (int) $filters['date_from'])
			{
				continue;
			}
			if ( ! empty($filters['date_to']) && $ts > (int) $filters['date_to'])
			{
				continue;
			}

			$table[] = array(
				'ts'              => $ts,
				'water_level_m'   => $level,
				'trend_label'     => $trend['trend_label'],
				'rate_cm_min'     => $trend['rate_cm_min'],
				'ett_label'       => $ett['label'],
				'warning_level'   => $warning['level'],
				'warning_label'   => $warning['label'],
				'sensor_status'   => $sensor_status,
				'sensor_label'    => $sensor_status === 'online' ? 'Online' : 'Offline',
				'sync_status'     => isset($row['sync_status']) ? $row['sync_status'] : 'pending',
			);
		}

		return $table;
	}

	public function history_since($days)
	{
		if ($days <= 0)
		{
			return NULL;
		}
		return time() - ((int) $days * 86400);
	}

	public function count_active_alerts()
	{
		if ( ! $this->db->table_exists('flood_alerts'))
		{
			return 0;
		}
		return (int) $this->db->where('status', 'active')->count_all_results('flood_alerts');
	}

	public function count_residents()
	{
		if ( ! $this->db->table_exists('users'))
		{
			return 0;
		}
		return (int) $this->db->where('role', 'user')->count_all_results('users');
	}

	public function get_announcement($id)
	{
		if ( ! $this->db->table_exists('announcements') || (int) $id <= 0)
		{
			return NULL;
		}
		$row = $this->db->where('id', (int) $id)->get('announcements')->row_array();
		if ($row)
		{
			$rows = array($row);
			$this->attach_announcement_images($rows);
			$row = $rows[0];
		}
		return $row ? $row : NULL;
	}

	public function acknowledge_all_alerts($admin_username)
	{
		if ( ! $this->db->table_exists('flood_alerts'))
		{
			return 0;
		}
		$this->db->where('status', 'active')->update('flood_alerts', array(
			'status'          => 'acknowledged',
			'acknowledged_at' => date('Y-m-d H:i:s'),
			'acknowledged_by' => $admin_username,
		));
		return (int) $this->db->affected_rows();
	}

	public function sync_alerts_from_monitor($monitor, $admin_user = NULL)
	{
		if ( ! $this->db->table_exists('flood_alerts'))
		{
			return;
		}

		if ($monitor['sensor_status'] === 'offline')
		{
			$this->insert_alert_if_new('yellow', $monitor['water_level_m'], 'Sensor offline', 'No recent packet from Daguitan Bridge station.', 7200);
		}

		if ($monitor['warning_level'] === 'green')
		{
			return;
		}

		$title = $monitor['warning_level'] === 'red' ? 'Critical flood threshold' : 'Flood advisory threshold';
		$body = 'Automated alert from threshold classification at Daguitan Bridge.';
		$this->insert_alert_if_new($monitor['warning_level'], $monitor['water_level_m'], $title, $body, 3600);
	}

	protected function insert_alert_if_new($level, $water_level_m, $title, $body, $window_seconds)
	{
		$since = time() - (int) $window_seconds;
		$exists = $this->db
			->where('title', $title)
			->where('status', 'active')
			->where('triggered_at >=', date('Y-m-d H:i:s', $since))
			->count_all_results('flood_alerts');
		if ($exists > 0)
		{
			return;
		}
		$this->db->insert('flood_alerts', array(
			'water_level_m' => $water_level_m,
			'warning_level' => in_array($level, array('green', 'yellow', 'red'), TRUE) ? $level : 'yellow',
			'title'         => $title,
			'body'          => $body,
			'triggered_at'  => date('Y-m-d H:i:s'),
			'status'        => 'active',
		));
		$alert_id = (int) $this->db->insert_id();
		if ($alert_id > 0)
		{
			$this->load->model('Notification_model');
			$settings = $this->settings();
			if ($title === 'Sensor offline')
			{
				if ( ! empty($settings['notify_admin_on_offline']))
				{
					$this->Notification_model->notify_admins(
						'admin_sensor_offline',
						$title,
						$body,
						site_url('admin/alerts'),
						$alert_id
					);
				}
				return;
			}
			if (in_array($level, array('yellow', 'red'), TRUE))
			{
				$notify_admin = ($level !== 'red' || ! empty($settings['notify_admin_on_red']));
				$this->Notification_model->on_flood_alert($level, $title, $alert_id, $notify_admin);
			}
		}
	}

	public function list_alerts($limit = 100)
	{
		if ( ! $this->db->table_exists('flood_alerts'))
		{
			return array('active' => array(), 'history' => array(), 'all' => array());
		}
		$rows = $this->db->order_by('triggered_at', 'DESC')->limit($limit)->get('flood_alerts')->result_array();
		$active = array();
		$history = array();
		foreach ($rows as $row)
		{
			if ($row['status'] === 'active')
			{
				$active[] = $row;
			}
			else
			{
				$history[] = $row;
			}
		}
		return array('active' => $active, 'history' => $history, 'all' => $rows);
	}

	public function acknowledge_alert($id, $admin_username)
	{
		if ( ! $this->db->table_exists('flood_alerts'))
		{
			return FALSE;
		}
		return $this->db->where('id', (int) $id)->update('flood_alerts', array(
			'status'          => 'acknowledged',
			'acknowledged_at' => date('Y-m-d H:i:s'),
			'acknowledged_by' => $admin_username,
		));
	}

	public function list_announcements()
	{
		if ( ! $this->db->table_exists('announcements'))
		{
			return array();
		}
		$rows = $this->db->order_by('updated_at', 'DESC')->get('announcements')->result_array();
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

	public function save_announcement($id, $data, $image_names = array())
	{
		$barangay = isset($data['barangay']) ? trim((string) $data['barangay']) : '';
		$this->load->model('Hazard_model');
		$barangays = $this->Hazard_model->barangays();
		if ($barangay !== '' && ! isset($barangays[$barangay]))
		{
			return array('ok' => FALSE, 'error' => 'Choose a valid barangay or Municipality-wide.');
		}
		$row = array(
			'title'        => trim((string) $data['title']),
			'body'         => trim((string) $data['body']),
			'level'         => isset($data['level']) && in_array($data['level'], array('info', 'yellow', 'red'), TRUE) ? $data['level'] : 'info',
			'barangay'      => $barangay !== '' ? $barangay : NULL,
			'is_published' => ! empty($data['is_published']) ? 1 : 0,
		);
		if ($row['title'] === '' || $row['body'] === '')
		{
			return array('ok' => FALSE, 'error' => 'Title and message are required.');
		}
		$image_names = is_array($image_names) ? array_values($image_names) : array();
		foreach ($image_names as $image_name)
		{
			if ( ! is_string($image_name) || ! preg_match('/^[a-f0-9]{32}\.(jpg|jpeg|png|webp)$/', $image_name))
			{
				return array('ok' => FALSE, 'error' => 'An uploaded image did not pass file validation.');
			}
		}

		$existing = (int) $id > 0 ? $this->get_announcement((int) $id) : NULL;
		if ((int) $id > 0 && ! $existing)
		{
			return array('ok' => FALSE, 'error' => 'That announcement could not be found.');
		}
		$existing_images = $existing && isset($existing['images']) ? $existing['images'] : array();
		if (count($existing_images) + count($image_names) > 5)
		{
			return array('ok' => FALSE, 'error' => 'An announcement can have up to 5 images in total.');
		}

		$this->db->trans_begin();
		if ((int) $id > 0)
		{
			$saved_id = (int) $id;
			$ok = $this->db->where('id', $saved_id)->update('announcements', $row);
		}
		else
		{
			$ok = $this->db->insert('announcements', $row);
			$saved_id = (int) $this->db->insert_id();
		}
		if ( ! $ok || $saved_id < 1)
		{
			$this->db->trans_rollback();
			return array('ok' => FALSE, 'error' => 'The announcement could not be saved.');
		}
		foreach ($image_names as $position => $image_name)
		{
			$inserted = $this->db->insert('announcement_images', array(
				'announcement_id' => $saved_id,
				'image_name' => $image_name,
				'position' => count($existing_images) + $position,
			));
			if ( ! $inserted)
			{
				$this->db->trans_rollback();
				return array('ok' => FALSE, 'error' => 'The announcement images could not be saved.');
			}
		}
		if ( ! $this->db->trans_status())
		{
			$this->db->trans_rollback();
			return array('ok' => FALSE, 'error' => 'The announcement could not be saved.');
		}
		$this->db->trans_commit();

		if ( ! empty($row['is_published']))
		{
			$saved = $this->get_announcement($saved_id);
			if ($saved)
			{
				$this->load->model('Notification_model');
				$this->Notification_model->on_announcement_published($saved, FALSE);
			}
		}
		return array('ok' => TRUE, 'id' => $saved_id);
	}

	public function delete_announcement($id)
	{
		if ( ! $this->db->table_exists('announcements'))
		{
			return FALSE;
		}
		$images = $this->get_announcement((int) $id);
		if ( ! $images)
		{
			return FALSE;
		}
		$image_names = isset($images['images']) ? $images['images'] : array();
		$this->db->trans_begin();
		$this->db->where('announcement_id', (int) $id)->delete('announcement_images');
		$deleted = $this->db->where('id', (int) $id)->delete('announcements');
		if ( ! $deleted || ! $this->db->trans_status())
		{
			$this->db->trans_rollback();
			return FALSE;
		}
		$this->db->trans_commit();
		foreach ($image_names as $image_name)
		{
			if (preg_match('/^[a-f0-9]{32}\.(jpg|jpeg|png|webp)$/', $image_name))
			{
				$path = $this->announcement_upload_dir . $image_name;
				if (is_file($path) && ! unlink($path))
				{
					log_message('error', 'Could not remove deleted announcement image ' . $image_name . '.');
				}
			}
		}
		return TRUE;
	}

	public function toggle_announcement_publish($id, $publish, $send_push = FALSE)
	{
		if ( ! $this->db->table_exists('announcements'))
		{
			return FALSE;
		}
		$existing = $this->get_announcement((int) $id);
		if ( ! $existing)
		{
			return FALSE;
		}
		$should_send_push = $publish && $send_push && empty($existing['push_sent']);
		$update = array('is_published' => $publish ? 1 : 0);
		$ok = $this->db->where('id', (int) $id)->update('announcements', $update);
		if ($ok && $publish)
		{
			$row = $this->get_announcement((int) $id);
			if ($row)
			{
				$this->load->model('Notification_model');
				$delivered = $this->Notification_model->on_announcement_published($row, $should_send_push);
				if ($should_send_push && $delivered)
				{
					$flagged = $this->db->where('id', (int) $id)->update('announcements', array('push_sent' => 1));
					if ( ! $flagged)
					{
						log_message('error', 'Could not record push delivery for announcement ' . (int) $id . '.');
					}
				}
			}
		}
		return $ok;
	}

	public function list_residents($search = '', $status = '', $barangay = '')
	{
		if ( ! $this->db->table_exists('users'))
		{
			return array();
		}
		$this->db->where('role', 'user');
		if ($barangay === '__none__')
		{
			$this->db->group_start()
				->where('barangay', NULL)
				->or_where('barangay', '')
				->group_end();
		}
		elseif ($barangay !== '')
		{
			$this->db->where('barangay', $barangay);
		}
		if ($search !== '')
		{
			$q = $this->db->escape_like_str($search);
			$this->db->group_start()
				->like('name', $q)
				->or_like('username', $q)
				->or_like('phone', $q)
				->or_like('barangay', $q)
				->group_end();
		}
		$rows = $this->db->order_by('created_at', 'DESC')->get('users')->result_array();
		$login_stats = array();
		if ($this->db->table_exists('user_logins'))
		{
			$stats_rows = $this->db
				->select('user_id, COUNT(*) AS login_count, MAX(logged_in_at) AS last_login_at')
				->group_by('user_id')
				->get('user_logins')
				->result_array();
			foreach ($stats_rows as $stat)
			{
				$login_stats[(int) $stat['user_id']] = $stat;
			}
		}
		$out = array();
		foreach ($rows as $row)
		{
			$row['login_count'] = 0;
			$row['last_login_at_display'] = '—';
			$uid = (int) $row['id'];
			if (isset($login_stats[$uid]))
			{
				$row['login_count'] = (int) $login_stats[$uid]['login_count'];
				if ( ! empty($login_stats[$uid]['last_login_at']))
				{
					$row['last_login_at_display'] = $login_stats[$uid]['last_login_at'];
				}
			}
			elseif ( ! empty($row['last_login_at']))
			{
				$row['last_login_at_display'] = $row['last_login_at'];
			}
			$row['notify_status'] = ! empty($row['phone']) ? 'Ready' : 'No phone';
			if ($status === 'active' && $row['login_count'] < 1)
			{
				continue;
			}
			if ($status === 'no_phone' && ! empty($row['phone']))
			{
				continue;
			}
			$out[] = $row;
		}
		return $out;
	}

	public function resident_barangay_counts()
	{
		if ( ! $this->db->table_exists('users') || ! $this->db->field_exists('barangay', 'users'))
		{
			return array();
		}

		$rows = $this->db
			->select('barangay, COUNT(*) AS resident_count')
			->where('role', 'user')
			->group_by('barangay')
			->order_by('resident_count', 'DESC')
			->order_by('barangay', 'ASC')
			->get('users')
			->result_array();

		$this->load->model('Hazard_model');
		$barangays = $this->Hazard_model->barangays();
		foreach ($rows as &$row)
		{
			$row['barangay'] = isset($row['barangay']) ? trim((string) $row['barangay']) : '';
			$row['barangay_label'] = $row['barangay'] === ''
				? 'Not specified'
				: (isset($barangays[$row['barangay']]) ? $barangays[$row['barangay']] : $row['barangay']);
			$row['resident_count'] = (int) $row['resident_count'];
		}
		unset($row);

		return $rows;
	}

	public function list_recent_logins($limit = 12)
	{
		if ( ! $this->db->table_exists('user_logins'))
		{
			return array();
		}
		return $this->db
			->order_by('logged_in_at', 'DESC')
			->limit(max(1, (int) $limit))
			->get('user_logins')
			->result_array();
	}

	public function delete_resident($id)
	{
		$id = (int) $id;
		if ($id <= 0 || ! $this->db->table_exists('users'))
		{
			return FALSE;
		}

		$resident = $this->db
			->select('id, record_uid')
			->where('id', $id)
			->where('role', 'user')
			->get('users')
			->row_array();
		if ( ! $resident)
		{
			return FALSE;
		}

		if ( ! $this->db->trans_begin())
		{
			log_message('error', 'Could not start transaction when deleting resident account ID ' . $id . '.');
			return FALSE;
		}
		$record_uid = ! empty($resident['record_uid']) ? (string) $resident['record_uid'] : $this->Sync_model->new_uid();
		if (empty($resident['record_uid']))
		{
			$this->db->where('id', $id)->where('role', 'user')->update('users', array('record_uid' => $record_uid));
		}
		$this->db->insert('resident_deletions', array(
			'record_uid' => $record_uid,
			'sync_status' => 'pending',
			'created_at' => date('Y-m-d H:i:s'),
		));
		if ($this->db->table_exists('user_logins'))
		{
			$this->db->where('user_id', $id)->delete('user_logins');
		}
		if ($this->db->table_exists('notification_reads'))
		{
			$this->db->where('user_id', $id)->delete('notification_reads');
		}
		if ($this->db->table_exists('notifications'))
		{
			$this->db->where('recipient_user_id', $id)->delete('notifications');
		}
		if ($this->db->table_exists('family_evacuation_plans'))
		{
			$this->db->where('user_id', $id)->delete('family_evacuation_plans');
		}
		$this->db->where('id', $id)->where('role', 'user')->delete('users');
		$deleted = $this->db->affected_rows() > 0;
		$transaction_ok = $this->db->trans_status();

		if ( ! $deleted || ! $transaction_ok)
		{
			$this->db->trans_rollback();
			if ( ! $transaction_ok)
			{
				log_message('error', 'Could not delete all associated data for resident account ID ' . $id . '.');
			}
			return FALSE;
		}

		$committed = $this->db->trans_commit();
		if ( ! $committed)
		{
			log_message('error', 'Could not commit deletion of resident account ID ' . $id . '.');
		}
		return $committed;
	}

	public function get_sms_recipient($id)
	{
		$id = (int) $id;
		if ($id <= 0 || ! $this->db->table_exists('users') || ! $this->db->field_exists('phone', 'users'))
		{
			return NULL;
		}

		$recipient = $this->db
			->select('id, name, phone')
			->where('id', $id)
			->where('role', 'user')
			->get('users')
			->row_array();
		return $recipient ? $recipient : NULL;
	}

	public function clear_resident_phone($id)
	{
		$id = (int) $id;
		if ($id <= 0 || ! $this->db->table_exists('users') || ! $this->db->field_exists('phone', 'users'))
		{
			return FALSE;
		}

		$this->db->where('id', $id)->where('role', 'user');
		$update = array('phone' => NULL);
		if ($this->db->field_exists('sync_status', 'users'))
		{
			$update['sync_status'] = 'pending';
			if ($this->db->field_exists('synced_at', 'users'))
			{
				$update['synced_at'] = NULL;
			}
		}
		if ( ! $this->db->update('users', $update))
		{
			log_message('error', 'Could not remove mobile number for resident account ID ' . $id . '.');
			return FALSE;
		}
		return $this->db->affected_rows() > 0;
	}

	public function dashboard_snapshot()
	{
		$ctx = $this->portal_context();
		return array(
			'monitor'       => $ctx['monitor'],
			'active_alerts' => $this->count_active_alerts(),
			'residents'     => $this->count_residents(),
			'pending_sync'  => isset($ctx['sync']['pending_total']) ? (int) $ctx['sync']['pending_total'] : 0,
			'published_announcements' => $this->count_published_announcements(),
		);
	}

	public function count_published_announcements()
	{
		if ( ! $this->db->table_exists('announcements'))
		{
			return 0;
		}
		return (int) $this->db->where('is_published', 1)->count_all_results('announcements');
	}

	public function analytics_summary($since_ts = NULL, $until_ts = NULL)
	{
		$available = $this->db->table_exists('water_readings');
		if ( ! $available)
		{
			return array(
				'available' => FALSE,
				'max_level' => 0,
				'min_level' => 0,
				'avg_level' => 0,
				'readings' => 0,
				'warning_counts' => array('green' => 0, 'yellow' => 0, 'red' => 0),
			);
		}

		$settings = $this->settings();
		$sql = 'SELECT COUNT(*) AS readings, MIN(water_level_m) AS min_level, '
			. 'MAX(water_level_m) AS max_level, AVG(water_level_m) AS avg_level, '
			. 'SUM(CASE WHEN water_level_m < ? THEN 1 ELSE 0 END) AS green_count, '
			. 'SUM(CASE WHEN water_level_m >= ? AND water_level_m < ? THEN 1 ELSE 0 END) AS yellow_count, '
			. 'SUM(CASE WHEN water_level_m >= ? THEN 1 ELSE 0 END) AS red_count '
			. 'FROM water_readings WHERE 1 = 1';
		$binds = array(
			$settings['monitor_threshold_yellow_m'],
			$settings['monitor_threshold_yellow_m'],
			$settings['monitor_threshold_red_m'],
			$settings['monitor_threshold_red_m'],
		);
		if ($since_ts !== NULL)
		{
			$sql .= ' AND received_at >= ?';
			$binds[] = (int) $since_ts;
		}
		if ($until_ts !== NULL)
		{
			$sql .= ' AND received_at <= ?';
			$binds[] = (int) $until_ts;
		}
		$row = $this->db->query($sql, $binds)->row_array();
		$readings = isset($row['readings']) ? (int) $row['readings'] : 0;
		return array(
			'available' => TRUE,
			'max_level' => $readings > 0 ? (float) $row['max_level'] : 0,
			'min_level' => $readings > 0 ? (float) $row['min_level'] : 0,
			'avg_level' => $readings > 0 ? (float) $row['avg_level'] : 0,
			'readings' => $readings,
			'warning_counts' => array(
				'green' => isset($row['green_count']) ? (int) $row['green_count'] : 0,
				'yellow' => isset($row['yellow_count']) ? (int) $row['yellow_count'] : 0,
				'red' => isset($row['red_count']) ? (int) $row['red_count'] : 0,
			),
		);
	}

	protected function row_trend($row, $prev)
	{
		if ( ! $prev)
		{
			return array('trend_label' => '—', 'rate_cm_min' => 0.0);
		}
		$minutes = max(0.2, ($row['ts'] - $prev['ts']) / 60);
		$rate = (($row['water_level_m'] - $prev['water_level_m']) * 100) / $minutes;
		$rate = round($rate, 2);
		if ($rate > 0.03)
		{
			return array('trend_label' => 'Rising', 'rate_cm_min' => $rate);
		}
		if ($rate < -0.03)
		{
			return array('trend_label' => 'Falling', 'rate_cm_min' => $rate);
		}
		return array('trend_label' => 'Stable', 'rate_cm_min' => $rate);
	}

	protected function classify($level, $settings)
	{
		$red = (float) $settings['monitor_threshold_red_m'];
		$yellow = (float) $settings['monitor_threshold_yellow_m'];
		if ($level >= $red)
		{
			return array('level' => 'red', 'label' => 'Critical');
		}
		if ($level >= $yellow)
		{
			return array('level' => 'yellow', 'label' => 'Monitor');
		}
		return array('level' => 'green', 'label' => 'Safe');
	}

	protected function Monitor_model_cfg($key, $default)
	{
		$this->config->load('monitor', TRUE);
		$val = $this->config->item($key, 'monitor');
		return ($val === NULL) ? $default : $val;
	}

	protected function read_settings_file()
	{
		if ( ! is_file($this->settings_file))
		{
			return array();
		}
		$data = json_decode((string) @file_get_contents($this->settings_file), TRUE);
		return is_array($data) ? $data : array();
	}

	protected function write_settings_file($settings)
	{
		$json = json_encode($settings, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
		return $json !== FALSE
			&& file_put_contents($this->settings_file, $json, LOCK_EX) !== FALSE;
	}

	protected function ensure_schema()
	{
		if ( ! $this->db->table_exists('flood_alerts'))
		{
			$this->db->query("CREATE TABLE IF NOT EXISTS `flood_alerts` (
				`id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
				`water_level_m` DECIMAL(6,3) NOT NULL,
				`warning_level` ENUM('green','yellow','red') NOT NULL,
				`title` VARCHAR(120) NOT NULL,
				`body` TEXT NULL,
				`triggered_at` DATETIME NOT NULL,
				`acknowledged_at` DATETIME NULL,
				`acknowledged_by` VARCHAR(64) NULL,
				`status` ENUM('active','acknowledged') NOT NULL DEFAULT 'active',
				PRIMARY KEY (`id`),
				KEY `idx_flood_alerts_triggered` (`triggered_at`),
				KEY `idx_flood_alerts_status` (`status`)
			) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
		}
		if ( ! $this->db->table_exists('announcements'))
		{
			$this->db->query("CREATE TABLE IF NOT EXISTS `announcements` (
				`id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
				`title` VARCHAR(160) NOT NULL,
				`body` TEXT NOT NULL,
				`level` ENUM('info','yellow','red') NOT NULL DEFAULT 'info',
				`barangay` VARCHAR(80) NULL DEFAULT NULL,
				`is_published` TINYINT(1) NOT NULL DEFAULT 0,
				`push_sent` TINYINT(1) NOT NULL DEFAULT 0,
				`created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
				`updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
				PRIMARY KEY (`id`)
			) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
		}
		if ($this->db->table_exists('announcements') && ! $this->db->table_exists('announcement_images'))
		{
			$this->db->query("CREATE TABLE IF NOT EXISTS `announcement_images` (
				`id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
				`announcement_id` INT UNSIGNED NOT NULL,
				`image_name` VARCHAR(64) NOT NULL,
				`position` TINYINT UNSIGNED NOT NULL DEFAULT 0,
				PRIMARY KEY (`id`),
				UNIQUE KEY `uq_announcement_images_name` (`image_name`),
				KEY `idx_announcement_images_parent` (`announcement_id`, `position`)
			) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
		}
	}
}
