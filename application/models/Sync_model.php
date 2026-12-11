<?php
defined('BASEPATH') OR exit('No direct script access allowed');

#[\AllowDynamicProperties]
class Sync_model extends CI_Model {

	protected $cloud = NULL;
	protected $cloud_connection_error = '';
	protected $probe_file;

	public function __construct()
	{
		parent::__construct();
		$this->config->load('sync', TRUE);
		$this->probe_file = APPPATH . 'data' . DIRECTORY_SEPARATOR . 'sync_probe.json';
		$this->ensure_local_schema();
	}

	public function new_uid()
	{
		$data = random_bytes(16);
		$data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
		$data[8] = chr((ord($data[8]) & 0x3f) | 0x80);
		$hex = bin2hex($data);
		return substr($hex, 0, 8) . '-' . substr($hex, 8, 4) . '-' . substr($hex, 12, 4)
			. '-' . substr($hex, 16, 4) . '-' . substr($hex, 20, 12);
	}

	public function is_online($force = FALSE)
	{
		if ( ! $this->cfg('sync_enabled', TRUE) || $this->cfg('sync_force_offline', FALSE))
		{
			return FALSE;
		}

		$ttl = (int) $this->cfg('sync_probe_ttl', 20);
		if ( ! $force && is_file($this->probe_file))
		{
			$cached = json_decode((string) @file_get_contents($this->probe_file), TRUE);
			if (is_array($cached) && isset($cached['at'], $cached['online']) && (time() - (int) $cached['at']) < $ttl)
			{
				return (bool) $cached['online'];
			}
		}

		$host = (string) $this->cfg('sync_probe_host', '8.8.8.8');
		$port = (int) $this->cfg('sync_probe_port', 53);
		$timeout = (float) $this->cfg('sync_probe_timeout', 2);
		$errno = 0;
		$errstr = '';
		$fp = @fsockopen($host, $port, $errno, $errstr, $timeout);
		$online = is_resource($fp);
		if ($online)
		{
			fclose($fp);
		}

		@file_put_contents($this->probe_file, json_encode(array(
			'at'     => time(),
			'online' => $online,
		)));

		return $online;
	}

	public function status()
	{
		$online = $this->is_online();
		$pending_readings = 0;
		$pending_users = 0;
		$synced_readings = 0;

		if ($this->db->table_exists('water_readings') && $this->has_column('water_readings', 'sync_status'))
		{
			$pending_readings = (int) $this->db->where_in('sync_status', array('pending', 'failed'))->count_all_results('water_readings');
			$synced_readings = (int) $this->db->where('sync_status', 'synced')->count_all_results('water_readings');
		}
		if ($this->db->table_exists('users') && $this->has_column('users', 'sync_status'))
		{
			$this->db->where_in('sync_status', array('pending', 'failed'))
				->where_in('role', array('admin', 'user'));
			$pending_users = (int) $this->db->count_all_results('users');
		}
		if ($this->db->table_exists('resident_deletions'))
		{
			$pending_users += (int) $this->db
				->where_in('sync_status', array('pending', 'failed'))
				->count_all_results('resident_deletions');
		}

		$last = NULL;
		if ($this->db->table_exists('water_readings') && $this->has_column('water_readings', 'synced_at'))
		{
			$row = $this->db->select_max('synced_at')->get('water_readings')->row_array();
			$last = (isset($row['synced_at']) && $row['synced_at']) ? $row['synced_at'] : NULL;
		}
		$cloud_cfg = $this->cloud_config();
		$cloud_host = isset($cloud_cfg['hostname']) ? strtolower((string) $cloud_cfg['hostname']) : 'localhost';
		$local_hosts = array('localhost', '127.0.0.1', '::1');

		return array(
			'enabled'           => (bool) $this->cfg('sync_enabled', TRUE),
			'automatic_enabled' => $this->automatic_sync_enabled(),
			'internet'         => $online,
			'internet_label'   => $online ? 'Online' : 'Offline',
			'cloud_target'     => in_array($cloud_host, $local_hosts, TRUE) ? 'Local development database' : 'Hosted cloud database',
			'cloud_database'   => isset($cloud_cfg['database']) ? $cloud_cfg['database'] : 'MDRRMO_DULAG_CLOUD',
			'pending_readings' => $pending_readings,
			'pending_users'    => $pending_users,
			'synced_readings'  => $synced_readings,
			'pending_total'    => $pending_readings + $pending_users,
			'last_synced_at'   => $last,
		);
	}

	public function try_auto_copy_now($force_probe = FALSE, $limit = NULL, $scope = 'both')
	{
		if ( ! $this->automatic_sync_enabled())
		{
			return array(
				'ok'      => TRUE,
				'online'  => $this->is_online($force_probe),
				'pushed'  => 0,
				'failed'  => 0,
				'skipped' => 0,
				'message' => 'Automatic cloud sync is turned off. Pending data remains local.',
			);
		}

		return $this->try_copy_now($force_probe, $limit, $scope);
	}

	public function try_copy_now($force_probe = FALSE, $limit = NULL, $scope = 'both')
	{
		if ( ! in_array($scope, array('water_level', 'user_accounts', 'both'), TRUE))
		{
			throw new InvalidArgumentException('The cloud sync scope is not valid.');
		}
		if ($limit === NULL)
		{
			$limit = (int) $this->cfg('sync_batch_size', 40);
		}

		$result = array(
			'ok'       => TRUE,
			'online'   => FALSE,
			'pushed'   => 0,
			'failed'   => 0,
			'skipped'  => 0,
			'message'  => '',
		);

		try
		{
			if ( ! $this->is_online($force_probe))
			{
				$result['ok'] = FALSE;
				$result['message'] = 'No internet. Data stays in local SQL until the connection returns.';
				return $result;
			}

			$result['online'] = TRUE;
			$cloud = $this->cloud_db();
			if ( ! $cloud)
			{
				$result['ok'] = FALSE;
				$result['message'] = $this->cloud_connection_error !== ''
					? $this->cloud_connection_error
					: 'Internet is up, but the cloud database could not be reached.';
				return $result;
			}
		}
		catch (Throwable $e)
		{
			log_message('error', 'Cloud sync could not start: ' . $e->getMessage());
			$result['ok'] = FALSE;
			$result['message'] = 'Local SQL is OK. Cloud copy could not start.';
			return $result;
		}

		try
		{
			if ($scope === 'user_accounts' || $scope === 'both')
			{
				foreach ($this->pending_rows('resident_deletions', $limit) as $deletion)
				{
					if ($this->push_user_deletion($cloud, $deletion))
					{
						$result['pushed']++;
					}
					else
					{
						$result['failed']++;
					}
				}

				foreach ($this->pending_rows('users', $limit) as $user)
				{
					if ($this->push_user($cloud, $user))
					{
						$result['pushed']++;
					}
					else
					{
						$result['failed']++;
					}
				}
			}

			if ($scope === 'water_level' || $scope === 'both')
			{
				foreach ($this->pending_rows('water_readings', $limit) as $reading)
				{
					if ($this->push_reading($cloud, $reading))
					{
						$result['pushed']++;
					}
					else
					{
						$result['failed']++;
					}
				}
			}
		}
		catch (Throwable $e)
		{
			log_message('error', 'Cloud sync stopped after a connection error: ' . $e->getMessage());
			$result['ok'] = FALSE;
			$result['message'] = 'Local SQL is OK. Cloud copy stopped after a connection error.';
			return $result;
		}

		if ($result['pushed'] === 0 && $result['failed'] === 0)
		{
			$result['message'] = $scope === 'water_level'
				? 'Internet is up. Water-level readings are already in sync.'
				: ($scope === 'user_accounts'
					? 'Internet is up. User accounts are already in sync.'
					: 'Internet is up. Everything already on the cloud copy is in sync.');
		}
		elseif ($result['failed'] > 0)
		{
			$result['ok'] = FALSE;
			$result['message'] = 'Copied ' . $result['pushed'] . ' row(s); ' . $result['failed'] . ' failed.';
		}
		else
		{
			$scope_label = $scope === 'water_level'
				? 'water-level'
				: ($scope === 'user_accounts' ? 'user-account' : '');
			$result['message'] = 'Copied ' . $result['pushed'] . ' pending '
				. ($scope_label !== '' ? $scope_label . ' ' : '')
				. 'row(s) to the cloud database.';
		}

		return $result;
	}

	public function flush($limit = NULL, $scope = 'both')
	{
		return $this->try_copy_now(TRUE, $limit, $scope);
	}

	public function delete_pending_readings()
	{
		if ( ! $this->db->table_exists('water_readings') || ! $this->has_column('water_readings', 'sync_status'))
		{
			return array(
				'ok' => FALSE,
				'deleted' => 0,
				'message' => 'The local water-level sync queue is unavailable.',
			);
		}

		$this->db->where_in('sync_status', array('pending', 'failed'));
		if ( ! $this->db->delete('water_readings'))
		{
			return array(
				'ok' => FALSE,
				'deleted' => 0,
				'message' => 'Could not delete the pending water-level readings.',
			);
		}
		$deleted = max(0, (int) $this->db->affected_rows());

		return array(
			'ok' => TRUE,
			'deleted' => $deleted,
			'message' => $deleted > 0
				? 'Deleted ' . number_format($deleted) . ' pending water-level reading(s) from the local database.'
				: 'There are no pending water-level readings to delete.',
		);
	}

	public function pull_cloud_readings()
	{
		if ( ! $this->db->table_exists('water_readings') || ! $this->has_column('water_readings', 'sync_status'))
		{
			return array('ok' => FALSE, 'imported' => 0, 'skipped' => 0, 'message' => 'The local water-level table is unavailable.');
		}

		try
		{
			if ( ! $this->is_online(TRUE))
			{
				return array('ok' => FALSE, 'imported' => 0, 'skipped' => 0, 'message' => 'No internet connection. Cloud readings could not be downloaded.');
			}

			$cloud = $this->cloud_db();
			if ( ! $cloud)
			{
				return array(
					'ok' => FALSE,
					'imported' => 0,
					'skipped' => 0,
					'message' => $this->cloud_connection_error !== '' ? $this->cloud_connection_error : 'The cloud database could not be reached.',
				);
			}

			$cursor_key = 'cloud_water_readings_cursor';
			$cursor_row = $this->db->get_where('sync_state', array('state_key' => $cursor_key))->row_array();
			$cursor = isset($cursor_row['state_value']) && ctype_digit((string) $cursor_row['state_value'])
				? (int) $cursor_row['state_value']
				: 0;
			$cloud_max_row = $cloud->select_max('id', 'max_id')->get('water_readings')->row_array();
			$cloud_max_id = isset($cloud_max_row['max_id']) ? (int) $cloud_max_row['max_id'] : 0;
			if ($cloud_max_id < $cursor)
			{
				$cursor = 0;
			}
			$batch_size = max(1, (int) $this->cfg('sync_batch_size', 100));
			$local_has_water_level_cm = $this->has_column('water_readings', 'water_level_cm');
			$local_has_distance_cm = $this->has_column('water_readings', 'distance_cm');
			$local_has_sensor_height = $this->has_column('water_readings', 'sensor_height_cm');
			$imported = 0;
			$skipped = 0;

			while (TRUE)
			{
				$query = $cloud->select('id, record_uid, water_level_m, water_level_cm, distance_cm, sensor_height_cm, received_at')
					->where('id >', $cursor)
					->where('id <=', $cloud_max_id)
					->order_by('id', 'ASC')
					->limit($batch_size)
					->get('water_readings');
				if ( ! $query)
				{
					return array('ok' => FALSE, 'imported' => $imported, 'skipped' => $skipped, 'message' => 'Could not read water-level readings from the cloud database.');
				}

				$rows = $query->result_array();
				if (empty($rows))
				{
					break;
				}

				$uids = array();
				foreach ($rows as $row)
				{
					$uid = isset($row['record_uid']) ? trim((string) $row['record_uid']) : '';
					if ($uid !== '')
					{
						$uids[] = $uid;
					}
				}
				$local_uid_set = array();
				if ( ! empty($uids))
				{
					$local_uids = $this->db->select('record_uid')
						->where_in('record_uid', array_values(array_unique($uids)))
						->get('water_readings')->result_array();
					foreach ($local_uids as $local_uid)
					{
						$local_uid_set[(string) $local_uid['record_uid']] = TRUE;
					}
				}

				$batch_cursor = $cursor;
				foreach ($rows as $row)
				{
					$cloud_id = isset($row['id']) ? (int) $row['id'] : 0;
					$uid = isset($row['record_uid']) ? trim((string) $row['record_uid']) : '';
					if ($cloud_id <= $batch_cursor)
					{
						continue;
					}
					if ($uid === '' || ! isset($row['water_level_m'], $row['received_at'])
						|| ! is_numeric($row['water_level_m']) || ! is_numeric($row['received_at']))
					{
						$skipped++;
						$batch_cursor = $cloud_id;
						continue;
					}

					if (isset($local_uid_set[$uid]))
					{
						$skipped++;
						$batch_cursor = $cloud_id;
						continue;
					}

					$local_row = array(
						'record_uid' => $uid,
						'water_level_m' => (float) $row['water_level_m'],
						'received_at' => (int) $row['received_at'],
						'sync_status' => 'synced',
						'synced_at' => date('Y-m-d H:i:s'),
						'sync_error' => NULL,
					);
					if ($local_has_water_level_cm)
					{
						$local_row['water_level_cm'] = isset($row['water_level_cm']) ? $row['water_level_cm'] : NULL;
					}
					if ($local_has_distance_cm)
					{
						$local_row['distance_cm'] = isset($row['distance_cm']) ? $row['distance_cm'] : NULL;
					}
					if ($local_has_sensor_height)
					{
						$local_row['sensor_height_cm'] = isset($row['sensor_height_cm']) ? $row['sensor_height_cm'] : NULL;
					}
					if ( ! $this->db->insert('water_readings', $local_row))
					{
						log_message('error', 'Could not import cloud water-level reading UID ' . $uid . ' into the local database.');
						return array('ok' => FALSE, 'imported' => $imported, 'skipped' => $skipped, 'message' => 'Cloud import stopped because a reading could not be saved locally. Run the import again to continue.');
					}

					$imported++;
					$local_uid_set[$uid] = TRUE;
					$batch_cursor = $cloud_id;
				}

				$cursor_saved = $this->db->query(
					'INSERT INTO `sync_state` (`state_key`, `state_value`, `updated_at`) VALUES (?, ?, ?) '
					. 'ON DUPLICATE KEY UPDATE `state_value` = VALUES(`state_value`), `updated_at` = VALUES(`updated_at`)',
					array($cursor_key, (string) $batch_cursor, date('Y-m-d H:i:s'))
				);
				if ( ! $cursor_saved)
				{
					return array('ok' => FALSE, 'imported' => $imported, 'skipped' => $skipped, 'message' => 'Imported readings, but could not save the cloud import position. Run the import again safely.');
				}

				$cursor = $batch_cursor;
				if (count($rows) < $batch_size)
				{
					break;
				}
			}

			return array(
				'ok' => TRUE,
				'imported' => $imported,
				'skipped' => $skipped,
				'message' => $imported > 0
					? 'Imported ' . number_format($imported) . ' cloud water-level reading(s). ' . number_format($skipped) . ' existing or invalid row(s) were skipped.'
					: 'No new cloud water-level readings were found. ' . number_format($skipped) . ' existing or invalid row(s) were skipped.',
			);
		}
		catch (Throwable $e)
		{
			log_message('error', 'Cloud water-level import failed: ' . $e->getMessage());
			return array('ok' => FALSE, 'imported' => 0, 'skipped' => 0, 'message' => 'Cloud import failed. Check the cloud database connection and try again.');
		}
	}

	public function pull_cloud_users()
	{
		if ( ! $this->db->table_exists('users') || ! $this->has_column('users', 'record_uid')
			|| ! $this->has_column('users', 'sync_status'))
		{
			return array('ok' => FALSE, 'imported' => 0, 'skipped' => 0, 'failed' => 0, 'message' => 'The local user table is unavailable.');
		}

		$imported = 0;
		$skipped = 0;
		$failed = 0;
		try
		{
			if ( ! $this->is_online(TRUE))
			{
				return array('ok' => FALSE, 'imported' => 0, 'skipped' => 0, 'failed' => 0, 'message' => 'No internet connection. Cloud resident accounts could not be downloaded.');
			}

			$cloud = $this->cloud_db();
			if ( ! $cloud)
			{
				return array(
					'ok' => FALSE,
					'imported' => 0,
					'skipped' => 0,
					'failed' => 0,
					'message' => $this->cloud_connection_error !== '' ? $this->cloud_connection_error : 'The cloud database could not be reached.',
				);
			}

			$query = $cloud->select('record_uid, username, name, phone, email, email_verified_at, barangay, role, password_hash')
				->where('role', 'user')
				->order_by('id', 'ASC')
				->get('users');
			if ( ! $query)
			{
				return array('ok' => FALSE, 'imported' => 0, 'skipped' => 0, 'failed' => 0, 'message' => 'Could not read resident accounts from the cloud database.');
			}

			foreach ($query->result_array() as $row)
			{
				$uid = isset($row['record_uid']) ? trim((string) $row['record_uid']) : '';
				$username = isset($row['username']) ? trim((string) $row['username']) : '';
				if ($uid === '' || $username === '' || empty($row['name']) || empty($row['password_hash']))
				{
					$skipped++;
					continue;
				}

				$local_uid = $this->db->select('id')->where('record_uid', $uid)->limit(1)->get('users')->row_array();
				if ($local_uid)
				{
					$skipped++;
					continue;
				}

				$email = isset($row['email']) && trim((string) $row['email']) !== '' ? trim((string) $row['email']) : NULL;
				$phone = isset($row['phone']) && trim((string) $row['phone']) !== '' ? trim((string) $row['phone']) : NULL;
				$conflict_query = $this->db->select('id')->group_start()->where('username', $username);
				if ($email !== NULL)
				{
					$conflict_query->or_where('email', $email);
				}
				if ($phone !== NULL)
				{
					$conflict_query->or_where('phone', $phone);
				}
				$conflict = $conflict_query->group_end()->limit(1)->get('users')->row_array();
				if ($conflict)
				{
					$skipped++;
					continue;
				}

				$local_row = array(
					'record_uid' => $uid,
					'username' => $username,
					'name' => (string) $row['name'],
					'phone' => $phone,
					'email' => $email,
					'email_verified_at' => isset($row['email_verified_at']) ? $row['email_verified_at'] : NULL,
					'barangay' => isset($row['barangay']) ? $row['barangay'] : NULL,
					'role' => 'user',
					'password_hash' => (string) $row['password_hash'],
					'sync_status' => 'synced',
					'synced_at' => date('Y-m-d H:i:s'),
					'sync_error' => NULL,
				);
				if ( ! $this->db->insert('users', $local_row))
				{
					$failed++;
					log_message('error', 'Could not import cloud resident account UID ' . $uid . ' into the local database.');
					continue;
				}

				$imported++;
			}

			if ($failed > 0)
			{
				return array(
					'ok' => FALSE,
					'imported' => $imported,
					'skipped' => $skipped,
					'failed' => $failed,
					'message' => 'Imported ' . number_format($imported) . ' cloud resident account(s); ' . number_format($failed) . ' could not be saved locally.',
				);
			}

			return array(
				'ok' => TRUE,
				'imported' => $imported,
				'skipped' => $skipped,
				'failed' => 0,
				'message' => $imported > 0
					? 'Imported ' . number_format($imported) . ' cloud resident account(s). ' . number_format($skipped) . ' existing, conflicting, or invalid account(s) were skipped.'
					: ($skipped > 0
						? 'No missing cloud resident accounts were imported. ' . number_format($skipped) . ' existing, conflicting, or invalid account(s) were skipped.'
						: 'No cloud resident accounts are available to import.'),
			);
		}
		catch (Throwable $e)
		{
			log_message('error', 'Cloud resident-account import failed: ' . $e->getMessage());
			return array(
				'ok' => FALSE,
				'imported' => $imported,
				'skipped' => $skipped,
				'failed' => $failed,
				'message' => 'Cloud resident-account import failed after importing ' . number_format($imported) . ' account(s). Check the cloud database connection and try again.',
			);
		}
	}

	protected function pending_rows($table, $limit)
	{
		if ( ! $this->db->table_exists($table) || ! $this->has_column($table, 'sync_status'))
		{
			return array();
		}

		$query = $this->db
			->where_in('sync_status', array('pending', 'failed'))
			->order_by('id', 'ASC')
			->limit((int) $limit)
			->from($table);
		if ($table === 'users')
		{
			$query->where_in('role', array('admin', 'user'));
		}

		return $query->get()->result_array();
	}

	protected function push_reading($cloud, $row)
	{
		$uid = ! empty($row['record_uid']) ? $row['record_uid'] : $this->new_uid();
		$sql = 'INSERT INTO `water_readings`
			(`record_uid`, `water_level_m`, `water_level_cm`, `distance_cm`, `sensor_height_cm`, `received_at`)
			VALUES (?, ?, ?, ?, ?, ?)
			ON DUPLICATE KEY UPDATE
				`water_level_m` = VALUES(`water_level_m`),
				`water_level_cm` = VALUES(`water_level_cm`),
				`distance_cm` = VALUES(`distance_cm`),
				`sensor_height_cm` = VALUES(`sensor_height_cm`),
				`received_at` = VALUES(`received_at`)';

		$ok = $cloud->query($sql, array(
			$uid,
			$row['water_level_m'],
			isset($row['water_level_cm']) ? $row['water_level_cm'] : NULL,
			$row['distance_cm'],
			$row['sensor_height_cm'],
			$row['received_at'],
		));

		return $this->mark_local('water_readings', (int) $row['id'], $uid, $ok, $cloud);
	}

	protected function push_user($cloud, $row)
	{
		$uid = ! empty($row['record_uid']) ? $row['record_uid'] : $this->new_uid();
		$sql = 'INSERT INTO `users`
			(`record_uid`, `username`, `name`, `phone`, `email`, `email_verified_at`, `barangay`, `role`, `password_hash`)
			VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
			ON DUPLICATE KEY UPDATE
				`name` = VALUES(`name`),
				`phone` = VALUES(`phone`),
				`email` = VALUES(`email`),
				`email_verified_at` = VALUES(`email_verified_at`),
				`barangay` = VALUES(`barangay`),
				`role` = VALUES(`role`),
				`password_hash` = VALUES(`password_hash`),
				`record_uid` = VALUES(`record_uid`)';

		$ok = $cloud->query($sql, array(
			$uid,
			$row['username'],
			$row['name'],
			isset($row['phone']) ? $row['phone'] : NULL,
			isset($row['email']) ? $row['email'] : NULL,
			isset($row['email_verified_at']) ? $row['email_verified_at'] : NULL,
			isset($row['barangay']) ? $row['barangay'] : NULL,
			$row['role'],
			$row['password_hash'],
		));

		return $this->mark_local('users', (int) $row['id'], $uid, $ok, $cloud);
	}

	protected function push_user_deletion($cloud, $row)
	{
		$ok = $cloud->query('DELETE FROM `users` WHERE `record_uid` = ?', array($row['record_uid']));
		$error = '';
		if ( ! $ok)
		{
			$err = $cloud->error();
			$error = isset($err['message']) ? substr($err['message'], 0, 250) : 'cloud_delete_failed';
		}

		$local_ok = $this->db->where('id', (int) $row['id'])->update('resident_deletions', array(
			'sync_status' => $ok ? 'synced' : 'failed',
			'sync_error' => $ok ? NULL : $error,
			'synced_at' => $ok ? date('Y-m-d H:i:s') : NULL,
		));
		if ( ! $local_ok)
		{
			log_message('error', 'Could not update sync status for resident deletion queue ID ' . (int) $row['id'] . '.');
		}

		return (bool) $ok && (bool) $local_ok;
	}

	protected function mark_local($table, $id, $uid, $ok, $cloud)
	{
		$error = '';
		if ( ! $ok)
		{
			$err = $cloud->error();
			$error = isset($err['message']) ? substr($err['message'], 0, 250) : 'cloud_write_failed';
		}

		$this->db->where('id', $id)->update($table, array(
			'record_uid'  => $uid,
			'sync_status' => $ok ? 'synced' : 'failed',
			'synced_at'   => $ok ? date('Y-m-d H:i:s') : NULL,
			'sync_error'  => $ok ? NULL : $error,
		));

		return (bool) $ok;
	}

	protected function cloud_db()
	{
		$this->cloud_connection_error = '';
		if ($this->cloud && $this->cloud->conn_id)
		{
			return $this->cloud;
		}

		$this->ensure_cloud_schema_exists();

		$previous = error_reporting();
		error_reporting($previous & ~E_WARNING);
		try
		{
			$cloud = @$this->load->database($this->cloud_config(), TRUE);
		}
		finally
		{
			error_reporting($previous);
		}

		if ( ! $cloud || empty($cloud->conn_id))
		{
			$connection_errno = function_exists('mysqli_connect_errno')
				? (int) mysqli_connect_errno()
				: 0;
			$connection_error = function_exists('mysqli_connect_error')
				? mysqli_connect_error()
				: '';
			if ($cloud && is_object($cloud))
			{
				try
				{
					$mysqli_property = new ReflectionProperty(get_class($cloud), '_mysqli');
					$mysqli_property->setAccessible(TRUE);
					$mysqli_connection = $mysqli_property->getValue($cloud);
					if ($mysqli_connection instanceof mysqli && $mysqli_connection->connect_errno > 0)
					{
						$connection_errno = (int) $mysqli_connection->connect_errno;
						$connection_error = (string) $mysqli_connection->connect_error;
					}
				}
				catch (Throwable $e)
				{
					// Use the native MySQLi connection error when the CI driver keeps it private.
				}
			}
			if ($connection_errno > 0)
			{
				$this->cloud_connection_error = 'Cloud database connection failed (MySQLi error ' . $connection_errno . ').';
				log_message('error', $this->cloud_connection_error);
			}
			elseif (is_string($connection_error) && trim($connection_error) !== '')
			{
				$this->cloud_connection_error = 'Cloud database connection failed: ' . $connection_error;
				log_message('error', $this->cloud_connection_error);
			}
			else
			{
				$cloud_cfg = $this->cloud_config();
				$host = isset($cloud_cfg['hostname']) ? strtolower((string) $cloud_cfg['hostname']) : '';
				$is_local_host = in_array($host, array('localhost', '127.0.0.1', '::1'), TRUE);
				$ssl = isset($cloud_cfg['encrypt']) && is_array($cloud_cfg['encrypt']) ? $cloud_cfg['encrypt'] : array();
				$ca = isset($ssl['ssl_ca']) ? (string) $ssl['ssl_ca'] : '';
				$this->cloud_connection_error = 'CodeIgniter could not open the cloud DB connection (target=' . ($is_local_host ? 'local' : 'remote')
					. ', port=' . (isset($cloud_cfg['port']) ? (int) $cloud_cfg['port'] : 0)
					. ', username=' . (! empty($cloud_cfg['username']) ? 'set' : 'missing')
					. ', password=' . (! empty($cloud_cfg['password']) ? 'set' : 'missing')
					. ', CA=' . ($ca !== '' && is_file($ca) ? 'readable' : 'missing') . ').';
			}
			return NULL;
		}

		$cloud_cfg = $this->cloud_config();
		if ( ! $this->is_local_development_cloud($cloud_cfg))
		{
			$required_columns = array(
				'users' => array('record_uid', 'username', 'name', 'phone', 'email', 'email_verified_at', 'barangay', 'role', 'password_hash'),
				'water_readings' => array('record_uid', 'water_level_m', 'water_level_cm', 'distance_cm', 'sensor_height_cm', 'received_at'),
			);
			foreach ($required_columns as $table => $columns)
			{
				if ( ! $cloud->table_exists($table))
				{
					$this->cloud_connection_error = 'Cloud schema is missing required table "' . $table . '".';
					log_message('error', $this->cloud_connection_error);
					$cloud->close();
					return NULL;
				}
				foreach ($columns as $column)
				{
					if ( ! $cloud->field_exists($column, $table))
					{
						$this->cloud_connection_error = 'Cloud schema is missing required column "' . $table . '.' . $column . '".';
						log_message('error', $this->cloud_connection_error);
						$cloud->close();
						return NULL;
					}
				}
			}

			$this->cloud = $cloud;
			return $cloud;
		}

		$cloud->query("CREATE TABLE IF NOT EXISTS `users` (
			`id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
			`record_uid` CHAR(36) NOT NULL,
			`username` VARCHAR(64) NOT NULL,
			`name` VARCHAR(120) NOT NULL,
			`phone` VARCHAR(20) NULL,
			`email` VARCHAR(254) NULL,
			`email_verified_at` DATETIME NULL,
			`barangay` VARCHAR(80) NULL,
			`role` ENUM('admin','user') NOT NULL,
			`password_hash` VARCHAR(255) NOT NULL,
			`last_login_at` DATETIME NULL,
			`created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
			`updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			PRIMARY KEY (`id`),
			UNIQUE KEY `uk_users_username` (`username`),
			UNIQUE KEY `uk_users_uid` (`record_uid`),
			UNIQUE KEY `uk_users_phone` (`phone`),
			UNIQUE KEY `uk_users_email` (`email`)
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

		$cloud->query("CREATE TABLE IF NOT EXISTS `water_readings` (
			`id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			`record_uid` CHAR(36) NOT NULL,
			`water_level_m` DECIMAL(6,3) NOT NULL,
			`water_level_cm` DECIMAL(8,2) NULL,
			`distance_cm` DECIMAL(8,2) DEFAULT NULL,
			`sensor_height_cm` DECIMAL(8,2) DEFAULT NULL,
			`received_at` INT UNSIGNED NOT NULL,
			`created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY (`id`),
			UNIQUE KEY `uk_water_readings_uid` (`record_uid`),
			KEY `idx_water_readings_received_at` (`received_at`)
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

		if ( ! $cloud->field_exists('phone', 'users'))
		{
			$cloud->query("ALTER TABLE `users` ADD COLUMN `phone` VARCHAR(20) NULL AFTER `name`");
		}
		if ( ! $cloud->field_exists('barangay', 'users'))
		{
			$cloud->query("ALTER TABLE `users` ADD COLUMN `barangay` VARCHAR(80) NULL AFTER `phone`");
		}
		if ( ! $cloud->field_exists('email', 'users'))
		{
			$cloud->query("ALTER TABLE `users` ADD COLUMN `email` VARCHAR(254) NULL AFTER `phone`");
		}
		if ( ! $cloud->field_exists('email_verified_at', 'users'))
		{
			$cloud->query("ALTER TABLE `users` ADD COLUMN `email_verified_at` DATETIME NULL AFTER `email`");
		}
		$email_index = $cloud->query("SHOW INDEX FROM `users` WHERE Key_name = 'uk_users_email'");
		if ($email_index && $email_index->num_rows() === 0)
		{
			$cloud->query("ALTER TABLE `users` ADD UNIQUE KEY `uk_users_email` (`email`)");
		}

		$this->cloud = $cloud;
		return $cloud;
	}

	protected function ensure_cloud_schema_exists()
	{
		$cloud_cfg = $this->cloud_config();
		if ( ! $this->is_local_development_cloud($cloud_cfg))
		{
			return;
		}

		$schema = isset($cloud_cfg['database']) ? $cloud_cfg['database'] : 'MDRRMO_DULAG_CLOUD';
		$this->db->query('CREATE DATABASE IF NOT EXISTS `' . str_replace('`', '', $schema) . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
	}

	protected function is_local_development_cloud($cloud_cfg)
	{
		$host = isset($cloud_cfg['hostname']) ? strtolower((string) $cloud_cfg['hostname']) : 'localhost';
		$local_hosts = array('localhost', '127.0.0.1', '::1');
		$configured_host = getenv('FLOOD_CLOUD_DB_HOST');
		$host_was_configured = $configured_host !== FALSE && trim($configured_host) !== '';
		return in_array($host, $local_hosts, TRUE) && ! $host_was_configured;
	}

	protected function cloud_config()
	{
		$db = array();
		include APPPATH . 'config/database.php';
		return isset($db['cloud']) ? $db['cloud'] : array();
	}

	protected function ensure_local_schema()
	{
		$database_identity = (string) $this->db->hostname . ':' . (string) $this->db->database;
		// Bump the marker version whenever local schema requirements change.
		$marker = APPPATH . 'cache' . DIRECTORY_SEPARATOR . 'sync_local_schema_v2_'
			. substr(hash('sha256', $database_identity), 0, 12) . '.ready';
		if (is_file($marker))
		{
			return;
		}

		$lock = @fopen($marker . '.lock', 'c');
		if ($lock === FALSE)
		{
			log_message('error', 'Could not lock local schema initialization; running compatibility checks without a cache lock.');
			$this->apply_local_schema();
			return;
		}
		if ( ! flock($lock, LOCK_EX))
		{
			fclose($lock);
			log_message('error', 'Could not lock local schema initialization; running compatibility checks without a cache lock.');
			$this->apply_local_schema();
			return;
		}

		try
		{
			if (is_file($marker))
			{
				return;
			}

			$this->apply_local_schema();
			if (file_put_contents($marker, 'ready', LOCK_EX) === FALSE)
			{
				log_message('error', 'Could not cache local schema initialization; compatibility checks will run again.');
			}
		}
		finally
		{
			flock($lock, LOCK_UN);
			fclose($lock);
		}
	}

	protected function apply_local_schema()
	{
		$this->db->query("CREATE TABLE IF NOT EXISTS `sync_state` (
			`state_key` VARCHAR(64) NOT NULL,
			`state_value` VARCHAR(255) NOT NULL,
			`updated_at` DATETIME NOT NULL,
			PRIMARY KEY (`state_key`)
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

		$this->db->query("CREATE TABLE IF NOT EXISTS `resident_deletions` (
			`id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			`record_uid` CHAR(36) NOT NULL,
			`sync_status` ENUM('pending','synced','failed') NOT NULL DEFAULT 'pending',
			`sync_error` VARCHAR(255) NULL,
			`created_at` DATETIME NOT NULL,
			`synced_at` DATETIME NULL,
			PRIMARY KEY (`id`),
			UNIQUE KEY `uk_resident_deletions_uid` (`record_uid`),
			KEY `idx_resident_deletions_status` (`sync_status`, `id`)
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

		if ($this->db->table_exists('water_readings'))
		{
			$this->add_column('water_readings', 'record_uid', "CHAR(36) NULL AFTER `id`");
			$this->add_column('water_readings', 'sync_status', "ENUM('pending','synced','failed') NOT NULL DEFAULT 'pending' AFTER `received_at`");
			$this->add_column('water_readings', 'synced_at', "DATETIME NULL AFTER `sync_status`");
			$this->add_column('water_readings', 'sync_error', "VARCHAR(255) NULL AFTER `synced_at`");
			$this->backfill_uids('water_readings');
			$this->add_unique('water_readings', 'uk_water_readings_uid', 'record_uid');
		}

		if ($this->db->table_exists('users'))
		{
			$this->add_column('users', 'record_uid', "CHAR(36) NULL AFTER `id`");
			$this->add_column('users', 'phone', "VARCHAR(20) NULL AFTER `name`");
			$this->add_column('users', 'email', "VARCHAR(254) NULL AFTER `phone`");
			$this->add_column('users', 'email_verified_at', "DATETIME NULL AFTER `email`");
			$this->add_column('users', 'barangay', "VARCHAR(80) NULL AFTER `phone`");
			$this->add_column('users', 'last_login_at', "DATETIME NULL AFTER `password_hash`");
			$this->add_column('users', 'sync_status', "ENUM('pending','synced','failed') NOT NULL DEFAULT 'pending' AFTER `password_hash`");
			$this->add_column('users', 'synced_at', "DATETIME NULL AFTER `sync_status`");
			$this->add_column('users', 'sync_error', "VARCHAR(255) NULL AFTER `synced_at`");
			$this->backfill_uids('users');
			$this->add_unique('users', 'uk_users_uid', 'record_uid');
			$this->add_unique('users', 'uk_users_phone', 'phone');
			$this->add_unique('users', 'uk_users_email', 'email');
		}

		if ( ! $this->db->table_exists('user_logins'))
		{
			$this->db->query("CREATE TABLE IF NOT EXISTS `user_logins` (
				`id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
				`user_id` INT UNSIGNED NOT NULL,
				`record_uid` CHAR(36) NULL,
				`username` VARCHAR(64) NOT NULL,
				`name` VARCHAR(120) NOT NULL,
				`phone` VARCHAR(20) NULL,
				`role` ENUM('admin','user') NOT NULL,
				`ip_address` VARCHAR(45) NULL,
				`user_agent` VARCHAR(255) NULL,
				`logged_in_at` DATETIME NOT NULL,
				PRIMARY KEY (`id`),
				KEY `idx_user_logins_user_id` (`user_id`),
				KEY `idx_user_logins_logged_in_at` (`logged_in_at`)
			) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
		}
	}

	protected function has_column($table, $column)
	{
		$query = $this->db->query('SHOW COLUMNS FROM `' . $table . '` LIKE ' . $this->db->escape($column));
		return $query && $query->num_rows() > 0;
	}

	protected function add_column($table, $column, $definition)
	{
		if ($this->has_column($table, $column))
		{
			return;
		}
		$this->db->query('ALTER TABLE `' . $table . '` ADD COLUMN `' . $column . '` ' . $definition);
	}

	protected function add_unique($table, $index, $column)
	{
		$found = $this->db->query('SHOW INDEX FROM `' . $table . '` WHERE Key_name = ' . $this->db->escape($index));
		if ($found && $found->num_rows() > 0)
		{
			return;
		}

		if ($table === 'water_readings' && $column === 'record_uid')
		{
			$duplicates = $this->db->query(
				'SELECT `record_uid`, COUNT(*) AS `copies` FROM `water_readings` '
				. 'WHERE `record_uid` IS NOT NULL AND `record_uid` <> \'\' '
				. 'GROUP BY `record_uid` HAVING COUNT(*) > 1 LIMIT 1'
			);
			if ($duplicates && $duplicates->num_rows() > 0)
			{
				log_message(
					'error',
					'Unique reading IDs contain historical duplicates; existing readings were preserved and the unique index was not added.'
				);
				return;
			}
		}

		$this->db->query('ALTER TABLE `' . $table . '` ADD UNIQUE KEY `' . $index . '` (`' . $column . '`)');
	}

	protected function backfill_uids($table)
	{
		$rows = $this->db->group_start()
			->where('record_uid', NULL)
			->or_where('record_uid', '')
			->group_end()
			->get($table)
			->result_array();

		foreach ($rows as $row)
		{
			$this->db->where('id', $row['id'])->update($table, array('record_uid' => $this->new_uid()));
		}
	}

	protected function cfg($key, $default = NULL)
	{
		$val = $this->config->item($key, 'sync');
		return ($val === NULL) ? $default : $val;
	}

	protected function automatic_sync_enabled()
	{
		$path = APPPATH . 'data' . DIRECTORY_SEPARATOR . 'admin_settings.json';
		if ( ! is_file($path))
		{
			return TRUE;
		}

		$contents = @file_get_contents($path);
		if ($contents === FALSE)
		{
			log_message('error', 'Could not read the automatic cloud sync setting from ' . $path . '.');
			return FALSE;
		}
		$settings = json_decode($contents, TRUE);
		if ( ! is_array($settings))
		{
			log_message('error', 'The admin settings file is invalid; automatic cloud sync is disabled.');
			return FALSE;
		}

		return array_key_exists('sync_auto_enabled', $settings)
			? (bool) $settings['sync_auto_enabled']
			: TRUE;
	}
}
