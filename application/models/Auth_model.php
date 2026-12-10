<?php
defined('BASEPATH') OR exit('No direct script access allowed');

#[\AllowDynamicProperties]
class Auth_model extends CI_Model {

	public function __construct()
	{
		parent::__construct();
		$this->config->load('auth', TRUE);
		$this->load->model('Sync_model');
		$this->load->library('totp');
		$this->ensure_security_schema();
		$this->ensure_seed();
	}

	public function normalize_phone($phone)
	{
		$digits = preg_replace('/\D+/', '', (string) $phone);
		if (strlen($digits) >= 12 && strpos($digits, '63') === 0)
		{
			$digits = '0' . substr($digits, 2);
		}

		return $digits;
	}

	public function is_valid_phone($phone)
	{
		$digits = $this->normalize_phone($phone);
		if ($digits === '')
		{
			return FALSE;
		}

		return (bool) preg_match('/^09\d{9}$/', $digits);
	}

	public function is_valid_resident_email($email)
	{
		$email = strtolower(trim((string) $email));
		return strlen($email) <= 254 && filter_var($email, FILTER_VALIDATE_EMAIL) !== FALSE;
	}

	public function is_valid_resident_name($name)
	{
		$name = preg_replace('/\s+/u', ' ', (string) $name);
		if ($name === NULL)
		{
			return FALSE;
		}

		$name = trim($name);
		$length = mb_strlen($name, 'UTF-8');
		return $length >= 2 && $length <= 120
			&& (bool) preg_match('/^[\p{L}\p{M} .\'’-]+$/u', $name)
			&& (bool) preg_match('/\p{L}/u', $name);
	}

	public function is_valid_username($username)
	{
		return (bool) preg_match('/^[a-z0-9_]{3,32}$/', strtolower(trim((string) $username)));
	}

	public function is_valid_resident_password($password)
	{
		return mb_strlen((string) $password, 'UTF-8') >= 8;
	}

	public function find_by_username($username)
	{
		$username = strtolower(trim((string) $username));
		if ($username === '')
		{
			return NULL;
		}

		$row = $this->db->query(
			'SELECT * FROM `users` WHERE LOWER(`username`) = ? LIMIT 1',
			array($username)
		)->row_array();

		return $row ? $row : NULL;
	}

	public function find_by_phone($phone)
	{
		$digits = $this->normalize_phone($phone);
		if ($digits === '' || ! $this->db->field_exists('phone', 'users'))
		{
			return NULL;
		}

		$row = $this->db->query(
			'SELECT * FROM `users` WHERE `phone` = ? LIMIT 1',
			array($digits)
		)->row_array();

		return $row ? $row : NULL;
	}

	public function find_by_email($email, $exclude_user_id = 0)
	{
		$email = strtolower(trim((string) $email));
		if ($email === '' || ! $this->db->field_exists('email', 'users'))
		{
			return NULL;
		}

		$this->db->where('email', $email);
		if ((int) $exclude_user_id > 0)
		{
			$this->db->where('id !=', (int) $exclude_user_id);
		}

		$row = $this->db->limit(1)->get('users')->row_array();
		return $row ? $row : NULL;
	}

	public function find_resident_by_name($name, $exclude_user_id = 0)
	{
		$name = trim(preg_replace('/\s+/u', ' ', (string) $name));
		if ($name === '' || ! $this->db->field_exists('name', 'users'))
		{
			return NULL;
		}

		$this->db
			->where('role', 'user')
			->where('LOWER(TRIM(`name`)) = LOWER(' . $this->db->escape($name) . ')', NULL, FALSE);
		if ((int) $exclude_user_id > 0)
		{
			$this->db->where('id !=', (int) $exclude_user_id);
		}

		$row = $this->db->limit(1)->get('users')->row_array();
		return $row ? $row : NULL;
	}

	public function find_by_login($login)
	{
		$login = trim((string) $login);
		if ($login === '')
		{
			return NULL;
		}

		$digits = $this->normalize_phone($login);
		if ($digits !== '' && strlen($digits) >= 10)
		{
			$user = $this->find_by_phone($digits);
			if ($user)
			{
				return $user;
			}
		}

		return $this->find_by_username($login);
	}

	public function verify($login, $password)
	{
		$user = $this->find_by_login($login);
		if ( ! $user || empty($user['password_hash']))
		{
			return NULL;
		}
		if ( ! password_verify($password, $user['password_hash']))
		{
			return NULL;
		}
		unset($user['password_hash']);
		return $user;
	}

	public function admin_password_is_initialized($user)
	{
		return is_array($user)
			&& ! empty($user['admin_password_changed_at']);
	}

	public function find_admin_for_email_challenge($user_id)
	{
		$user = $this->db
			->select('id, username, name, role, record_uid, phone, last_login_at, admin_auth_version, admin_password_changed_at')
			->where('id', (int) $user_id)
			->where('role', 'admin')
			->limit(1)
			->get('users')
			->row_array();

		return $user && $this->admin_password_is_initialized($user) ? $user : NULL;
	}

	public function verify_admin_totp($user, $code)
	{
		if ( ! is_array($user) || empty($user['id']) || empty($user['mfa_secret']))
		{
			return FALSE;
		}

		$this->load->library('encryption');
		$secret = $this->encryption->decrypt($user['mfa_secret']);
		if ( ! is_string($secret) || $secret === '')
		{
			log_message('error', 'Administrator MFA secret could not be decrypted.');
			return FALSE;
		}

		$counter = $this->totp->verify($secret, $code);
		if ($counter === FALSE || $counter <= (int) $user['mfa_last_counter'])
		{
			return FALSE;
		}

		$updated = $this->db
			->where('id', (int) $user['id'])
			->where('role', 'admin')
			->where('mfa_last_counter <', (int) $counter)
			->update('users', array('mfa_last_counter' => (int) $counter));
		if ( ! $updated)
		{
			$this->security_storage_error('Could not update the administrator MFA replay counter.');
		}

		return $this->db->affected_rows() === 1;
	}

	public function admin_login_block_seconds($username, $ip_address)
	{
		$now = time();
		$blocked_until = 0;
		foreach ($this->admin_login_throttle_keys($username, $ip_address) as $key)
		{
			$query = $this->db
				->select('blocked_until')
				->where('throttle_key', $key)
				->limit(1)
				->get('auth_login_throttles');
			if ( ! $query)
			{
				$this->security_storage_error('Could not read the administrator login throttle state.');
			}
			$row = $query->row_array();
			if ($row)
			{
				$blocked_until = max($blocked_until, (int) $row['blocked_until']);
			}
		}

		return max(0, $blocked_until - $now);
	}

	public function issue_admin_lockout_restart_token($username, $ip_address)
	{
		if ($this->admin_login_block_seconds($username, $ip_address) <= 0)
		{
			return array('ok' => FALSE, 'issued' => FALSE, 'reason' => 'not_locked');
		}

		$secret = (string) $this->config->item('encryption_key');
		$throttle_keys = $this->admin_login_throttle_keys($username, $ip_address);
		$binding_key = hash_hmac('sha256', 'admin-lockout-restart|' . $throttle_keys[0], $secret);
		$ip_address = trim((string) $ip_address);
		if (filter_var($ip_address, FILTER_VALIDATE_IP) === FALSE)
		{
			$ip_address = 'unknown';
		}
		$ip_request_key = hash_hmac('sha256', 'admin-lockout-email-ip|' . $ip_address, $secret);
		$rate_limits = array(
			array('key' => $binding_key, 'limit' => 5, 'cooldown' => 60),
			array('key' => $ip_request_key, 'limit' => 10, 'cooldown' => 10),
		);
		usort($rate_limits, function ($left, $right) {
			return strcmp($left['key'], $right['key']);
		});
		$now = time();

		if ( ! $this->db->trans_begin())
		{
			$this->security_storage_error('Could not start administrator lockout-restart issuance.');
		}

		$rate_state = array();
		foreach ($rate_limits as $limit)
		{
			$inserted = $this->db->query(
				'INSERT IGNORE INTO `auth_admin_lockout_throttles` (`throttle_key`, `attempt_count`, `window_started_at`, `last_sent_at`) VALUES (?, 0, ?, 0)',
				array($limit['key'], $now)
			);
			if ( ! $inserted)
			{
				$this->admin_lockout_restart_storage_error('Could not initialize an administrator lockout-restart throttle.');
			}

			$query = $this->db->query(
				'SELECT `attempt_count`, `window_started_at`, `last_sent_at` FROM `auth_admin_lockout_throttles` WHERE `throttle_key` = ? FOR UPDATE',
				array($limit['key'])
			);
			if ( ! $query)
			{
				$this->admin_lockout_restart_storage_error('Could not read an administrator lockout-restart throttle.');
			}
			$row = $query->row_array();
			if ( ! $row)
			{
				$this->admin_lockout_restart_storage_error('An administrator lockout-restart throttle record was unavailable.');
			}

			$within_window = ($now - (int) $row['window_started_at']) < 3600;
			$count = $within_window ? (int) $row['attempt_count'] : 0;
			$last_sent_at = $within_window ? (int) $row['last_sent_at'] : 0;
			if ($count >= $limit['limit']
				|| ($last_sent_at > 0 && $now - $last_sent_at < $limit['cooldown']))
			{
				$this->db->trans_rollback();
				return array('ok' => TRUE, 'issued' => FALSE, 'throttled' => TRUE);
			}
			$rate_state[$limit['key']] = array(
				'attempt_count' => $count,
				'window_started_at' => $within_window ? (int) $row['window_started_at'] : $now,
			);
		}

		$token_inserted = $this->db->query(
			'INSERT IGNORE INTO `auth_admin_lockout_restarts` (`binding_key`, `token_hash`, `account_throttle_key`, `ip_throttle_key`, `expires_at`) VALUES (?, NULL, ?, ?, 0)',
			array($binding_key, $throttle_keys[0], $throttle_keys[1])
		);
		if ( ! $token_inserted)
		{
			$this->admin_lockout_restart_storage_error('Could not initialize an administrator lockout-restart token.');
		}
		$token_query = $this->db->query(
			'SELECT `account_throttle_key`, `ip_throttle_key` FROM `auth_admin_lockout_restarts` WHERE `binding_key` = ? FOR UPDATE',
			array($binding_key)
		);
		if ( ! $token_query)
		{
			$this->admin_lockout_restart_storage_error('Could not read an administrator lockout-restart token.');
		}
		if ( ! $token_query->row_array())
		{
			$this->admin_lockout_restart_storage_error('An administrator lockout-restart token record was unavailable.');
		}

		foreach ($rate_limits as $limit)
		{
			$state = $rate_state[$limit['key']];
			$updated = $this->db->where('throttle_key', $limit['key'])->update(
				'auth_admin_lockout_throttles',
				array(
					'attempt_count' => $state['attempt_count'] + 1,
					'window_started_at' => $state['window_started_at'],
					'last_sent_at' => $now,
				)
			);
			if ( ! $updated)
			{
				$this->admin_lockout_restart_storage_error('Could not update an administrator lockout-restart throttle.');
			}
		}

		$token = bin2hex(random_bytes(32));
		$token_hash = hash_hmac('sha256', 'admin-lockout-restart-token|' . $token, $secret);
		$updated = $this->db->where('binding_key', $binding_key)->update('auth_admin_lockout_restarts', array(
			'token_hash' => $token_hash,
			'account_throttle_key' => $throttle_keys[0],
			'ip_throttle_key' => $throttle_keys[1],
			'expires_at' => $now + 600,
		));
		if ( ! $updated)
		{
			$this->admin_lockout_restart_storage_error('Could not save an administrator lockout-restart token.');
		}

		if (($now % 300) < 2)
		{
			$cleaned_tokens = $this->db->query(
				'DELETE FROM `auth_admin_lockout_restarts` WHERE `expires_at` < ?',
				array($now - 86400)
			);
			$cleaned_throttles = $this->db->query(
				'DELETE FROM `auth_admin_lockout_throttles` WHERE `window_started_at` < ?',
				array($now - 86400)
			);
			if ( ! $cleaned_tokens || ! $cleaned_throttles)
			{
				$this->admin_lockout_restart_storage_error('Could not clean expired administrator lockout-restart records.');
			}
		}

		if ( ! $this->db->trans_commit())
		{
			$this->admin_lockout_restart_storage_error('Could not commit administrator lockout-restart issuance.');
		}

		return array('ok' => TRUE, 'issued' => TRUE, 'token' => $token);
	}

	public function admin_lockout_restart_token_is_valid($token)
	{
		if ( ! is_string($token) || ! preg_match('/^[a-f0-9]{64}$/i', $token))
		{
			return FALSE;
		}

		$token_hash = hash_hmac(
			'sha256',
			'admin-lockout-restart-token|' . strtolower($token),
			(string) $this->config->item('encryption_key')
		);
		$query = $this->db
			->where('token_hash', $token_hash)
			->where('expires_at >', time())
			->limit(1)
			->get('auth_admin_lockout_restarts');
		if ( ! $query)
		{
			$this->security_storage_error('Could not validate an administrator lockout-restart token.');
		}

		return (bool) $query->row_array();
	}

	public function consume_admin_lockout_restart_token($token)
	{
		if ( ! is_string($token) || ! preg_match('/^[a-f0-9]{64}$/i', $token))
		{
			return FALSE;
		}

		$token_hash = hash_hmac(
			'sha256',
			'admin-lockout-restart-token|' . strtolower($token),
			(string) $this->config->item('encryption_key')
		);
		$now = time();
		if ( ! $this->db->trans_begin())
		{
			$this->security_storage_error('Could not start administrator lockout-restart confirmation.');
		}

		$query = $this->db->query(
			'SELECT `binding_key`, `account_throttle_key`, `ip_throttle_key` FROM `auth_admin_lockout_restarts` WHERE `token_hash` = ? AND `expires_at` > ? LIMIT 1 FOR UPDATE',
			array($token_hash, $now)
		);
		if ( ! $query)
		{
			$this->admin_lockout_restart_storage_error('Could not read an administrator lockout-restart token.');
		}
		$restart = $query->row_array();
		if ( ! $restart)
		{
			$this->db->trans_rollback();
			return FALSE;
		}

		foreach (array_unique(array($restart['account_throttle_key'], $restart['ip_throttle_key'])) as $throttle_key)
		{
			$updated = $this->db->query(
				'INSERT INTO `auth_login_throttles` (`throttle_key`, `attempt_count`, `window_started_at`, `blocked_until`) VALUES (?, 5, ?, ?) ON DUPLICATE KEY UPDATE `attempt_count` = VALUES(`attempt_count`), `window_started_at` = VALUES(`window_started_at`), `blocked_until` = VALUES(`blocked_until`)',
				array($throttle_key, $now, $now + 900)
			);
			if ( ! $updated)
			{
				$this->admin_lockout_restart_storage_error('Could not restart the administrator sign-in cooldown.');
			}
		}

		$consumed = $this->db
			->where('binding_key', $restart['binding_key'])
			->where('token_hash', $token_hash)
			->update('auth_admin_lockout_restarts', array('token_hash' => NULL, 'expires_at' => 0));
		if ( ! $consumed)
		{
			$this->admin_lockout_restart_storage_error('Could not consume an administrator lockout-restart token.');
		}

		if ( ! $this->db->trans_commit())
		{
			$this->admin_lockout_restart_storage_error('Could not commit administrator lockout-restart confirmation.');
		}

		return TRUE;
	}

	public function revoke_admin_lockout_restart_token($token)
	{
		if ( ! is_string($token) || ! preg_match('/^[a-f0-9]{64}$/i', $token))
		{
			return;
		}

		$token_hash = hash_hmac(
			'sha256',
			'admin-lockout-restart-token|' . strtolower($token),
			(string) $this->config->item('encryption_key')
		);
		$ok = $this->db->where('token_hash', $token_hash)
			->update('auth_admin_lockout_restarts', array('token_hash' => NULL, 'expires_at' => 0));
		if ( ! $ok)
		{
			$this->security_storage_error('Could not revoke an undelivered administrator lockout-restart token.');
		}
	}

	public function record_admin_login_failure($username, $ip_address)
	{
		$now = time();
		foreach ($this->admin_login_throttle_keys($username, $ip_address) as $key)
		{
			$query = $this->db
				->where('throttle_key', $key)
				->limit(1)
				->get('auth_login_throttles');
			if ( ! $query)
			{
				$this->security_storage_error('Could not read the administrator login throttle state.');
			}
			$row = $query->row_array();
			$within_window = $row && ($now - (int) $row['window_started_at']) < 900;
			$attempts = $within_window ? (int) $row['attempt_count'] + 1 : 1;
			$window_started_at = $within_window ? (int) $row['window_started_at'] : $now;
			$blocked_until = $attempts >= 5 ? $now + 900 : 0;
			$data = array(
				'attempt_count' => $attempts,
				'window_started_at' => $window_started_at,
				'blocked_until' => $blocked_until,
			);

			if ($row)
			{
				$ok = $this->db->where('throttle_key', $key)->update('auth_login_throttles', $data);
			}
			else
			{
				$ok = $this->db->insert('auth_login_throttles', array('throttle_key' => $key) + $data);
			}
			if ( ! $ok)
			{
				$this->security_storage_error('Could not record an administrator login failure.');
			}
		}

		if (($now % 300) < 2)
		{
			$ok = $this->db->where('window_started_at <', $now - 86400)->delete('auth_login_throttles');
			if ( ! $ok)
			{
				$this->security_storage_error('Could not clean up expired administrator login throttle records.');
			}
		}

	}

	public function record_admin_password_failure($username, $ip_address)
	{
		$now = time();
		$key = $this->admin_password_failure_key($username, $ip_address);
		$query = $this->db
			->where('throttle_key', $key)
			->limit(1)
			->get('auth_login_throttles');
		if ( ! $query)
		{
			$this->security_storage_error('Could not read the administrator password-failure state.');
		}

		$row = $query->row_array();
		$within_window = $row && ($now - (int) $row['window_started_at']) < 900;
		$attempts = $within_window ? (int) $row['attempt_count'] + 1 : 1;
		$data = array(
			'attempt_count' => $attempts,
			'window_started_at' => $within_window ? (int) $row['window_started_at'] : $now,
			'blocked_until' => 0,
		);
		$ok = $row
			? $this->db->where('throttle_key', $key)->update('auth_login_throttles', $data)
			: $this->db->insert('auth_login_throttles', array('throttle_key' => $key) + $data);
		if ( ! $ok)
		{
			$this->security_storage_error('Could not record an administrator password failure.');
		}

		return $attempts >= 3;
	}

	public function clear_admin_login_failures($username, $ip_address)
	{
		$keys = $this->admin_login_throttle_keys($username, $ip_address);
		$keys[] = $this->admin_password_failure_key($username, $ip_address);
		$ok = $this->db->where_in('throttle_key', $keys)
			->delete('auth_login_throttles');
		if ( ! $ok)
		{
			$this->security_storage_error('Could not clear the administrator login throttle state.');
		}
	}

	public function clear_admin_password_failures($username, $ip_address)
	{
		$ok = $this->db
			->where('throttle_key', $this->admin_password_failure_key($username, $ip_address))
			->delete('auth_login_throttles');
		if ( ! $ok)
		{
			$this->security_storage_error('Could not clear the administrator password-failure state.');
		}
	}

	public function admin_password_failures_require_email_code($username, $ip_address)
	{
		$query = $this->db
			->where('throttle_key', $this->admin_password_failure_key($username, $ip_address))
			->limit(1)
			->get('auth_login_throttles');
		if ( ! $query)
		{
			$this->security_storage_error('Could not read the administrator password-failure state.');
		}

		$row = $query->row_array();
		return $row
			&& (time() - (int) $row['window_started_at']) < 900
			&& (int) $row['attempt_count'] >= 3;
	}

	public function revoke_admin_trusted_devices($user_id)
	{
		if ((int) $user_id < 1)
		{
			return;
		}

		$ok = $this->db->where('user_id', (int) $user_id)->delete('admin_trusted_devices');
		if ( ! $ok)
		{
			$this->security_storage_error('Could not revoke administrator trusted devices.');
		}
	}

	public function revoke_admin_trusted_devices_for_username($username)
	{
		$user = $this->find_by_username($username);
		if ($user && $user['role'] === 'admin')
		{
			$this->revoke_admin_trusted_devices($user['id']);
			return TRUE;
		}

		return FALSE;
	}

	public function set_admin_password($user_id, $password)
	{
		$update = array(
			'password_hash' => password_hash($password, PASSWORD_DEFAULT),
			'admin_password_changed_at' => date('Y-m-d H:i:s'),
		);
		$this->mark_user_pending($update);
		$this->db
			->where('id', (int) $user_id)
			->where('role', 'admin')
			->set('admin_auth_version', 'admin_auth_version + 1', FALSE)
			->update('users', $update);

		return $this->db->affected_rows() === 1;
	}

	public function create_admin_account($username, $name, $password)
	{
		if ( ! $this->db->table_exists('users'))
		{
			return FALSE;
		}

		$admin_count = $this->db->where('role', 'admin')->count_all_results('users');
		if ($admin_count > 0 || $this->find_by_username($username))
		{
			return FALSE;
		}

		$data = array(
			'record_uid' => $this->Sync_model->new_uid(),
			'username' => strtolower(trim((string) $username)),
			'name' => trim((string) $name),
			'role' => 'admin',
			'password_hash' => password_hash($password, PASSWORD_DEFAULT),
			'admin_password_changed_at' => date('Y-m-d H:i:s'),
			'admin_auth_version' => 0,
			'sync_status' => 'pending',
		);
		if ($this->db->field_exists('phone', 'users'))
		{
			$data['phone'] = NULL;
		}
		if ($this->db->field_exists('barangay', 'users'))
		{
			$data['barangay'] = NULL;
		}

		return $this->db->insert('users', $data);
	}

	public function record_login($user)
	{
		if ( ! is_array($user) || empty($user['id']))
		{
			return;
		}

		$now = date('Y-m-d H:i:s');
		$update = array('last_login_at' => $now);
		if ($this->db->field_exists('last_login_at', 'users'))
		{
			$this->db->where('id', (int) $user['id'])->update('users', $update);
		}

		if ( ! $this->db->table_exists('user_logins'))
		{
			return;
		}

		$ci = get_instance();
		$ip = $ci->input->ip_address();
		$agent = substr((string) $ci->input->user_agent(), 0, 255);

		$this->db->insert('user_logins', array(
			'user_id'      => (int) $user['id'],
			'record_uid'   => isset($user['record_uid']) ? $user['record_uid'] : NULL,
			'username'     => $user['username'],
			'name'         => $user['name'],
			'phone'        => isset($user['phone']) ? $user['phone'] : NULL,
			'role'         => $user['role'],
			'ip_address'   => $ip !== FALSE ? $ip : NULL,
			'user_agent'   => $agent !== '' ? $agent : NULL,
			'logged_in_at' => $now,
		));

		if ($user['role'] === 'user')
		{
			$this->load->model('Notification_model');
			$this->Notification_model->on_resident_login($user);
		}
	}

	public function register_resident($username, $name, $phone, $email, $barangay, $password)
	{
		$username = strtolower(trim((string) $username));
		$name = trim(preg_replace('/\s+/u', ' ', (string) $name));
		$phone = $this->normalize_phone($phone);
		$email = strtolower(trim((string) $email));
		$barangay = trim((string) $barangay);
		$this->load->model('Hazard_model');
		$barangays = $this->Hazard_model->barangays();

		if ( ! isset($barangays[$barangay]))
		{
			return array('ok' => FALSE, 'error' => 'Select your barangay from the list.', 'field' => 'signup-barangay');
		}
		if ( ! $this->is_valid_resident_name($name))
		{
			return array('ok' => FALSE, 'error' => 'Use 2–120 characters with at least one letter; spaces, apostrophes, periods, and hyphens are allowed.', 'field' => 'signup-name');
		}
		if ( ! $this->is_valid_username($username))
		{
			return array('ok' => FALSE, 'error' => 'Username must be 3–32 characters using letters, numbers, or underscore.', 'field' => 'signup-username');
		}
		if ( ! $this->is_valid_resident_password($password))
		{
			return array('ok' => FALSE, 'error' => 'Password must be at least 8 characters.', 'field' => 'signup-password');
		}
		if ($this->find_by_username($username))
		{
			return array('ok' => FALSE, 'error' => 'That username is already taken.', 'field' => 'signup-username');
		}
		if ($phone !== '' && $this->find_by_phone($phone))
		{
			return array('ok' => FALSE, 'error' => 'That mobile number is already registered.', 'field' => 'signup-phone');
		}
		if ($this->find_resident_by_name($name))
		{
			return array('ok' => FALSE, 'error' => 'A resident account with that full name already exists. Check your name or contact MDRRMO if this is an error.', 'field' => 'signup-name');
		}
		if ( ! $this->is_valid_phone($phone))
		{
			return array('ok' => FALSE, 'error' => 'Enter a valid Philippine mobile number (09XXXXXXXXX).', 'field' => 'signup-phone');
		}
		if ( ! $this->is_valid_resident_email($email))
		{
			return array('ok' => FALSE, 'error' => 'Enter a valid email address.', 'field' => 'signup-email');
		}
		if ($this->find_by_email($email))
		{
			return array('ok' => FALSE, 'error' => 'That email address is already associated with a resident account.', 'field' => 'signup-email');
		}

		$ok = $this->db->insert('users', array(
			'record_uid'    => $this->Sync_model->new_uid(),
			'username'      => $username,
			'name'          => $name,
			'phone'         => $phone,
			'email'         => $email,
			'email_verified_at' => NULL,
			'barangay'      => $barangay,
			'role'          => 'user',
			'password_hash' => password_hash($password, PASSWORD_DEFAULT),
			'sync_status'   => 'pending',
		));

		if ( ! $ok)
		{
			if ($this->find_by_phone($phone))
			{
				return array('ok' => FALSE, 'error' => 'That mobile number is already registered.', 'field' => 'signup-phone');
			}
			if ($this->find_by_username($username))
			{
				return array('ok' => FALSE, 'error' => 'That username is already taken.', 'field' => 'signup-username');
			}
			if ($this->find_by_email($email))
			{
				return array('ok' => FALSE, 'error' => 'That email address is already associated with a resident account.', 'field' => 'signup-email');
			}
			return array('ok' => FALSE, 'error' => 'Could not create your account. Please try again.');
		}

		$user = $this->find_by_username($username);
		if ($user)
		{
			unset($user['password_hash']);
		}

		return array('ok' => TRUE, 'user' => $user);
	}

	public function pending_resident_by_id($user_id)
	{
		$user = $this->db
			->select('id, record_uid, username, name, phone, email, barangay, role, email_verified_at')
			->where('id', (int) $user_id)
			->where('role', 'user')
			->limit(1)
			->get('users')
			->row_array();

		return $user ? $user : NULL;
	}

	public function save_unverified_resident_email($user_id, $email)
	{
		$user_id = (int) $user_id;
		$email = strtolower(trim((string) $email));
		if ($user_id < 1 || ! $this->is_valid_resident_email($email))
		{
			return array('ok' => FALSE, 'error' => 'Enter a valid email address.');
		}
		if ($this->find_by_email($email, $user_id))
		{
			return array('ok' => FALSE, 'error' => 'That email address is already associated with a resident account.');
		}

		$update = array('email' => $email);
		$this->mark_user_pending($update);
		$ok = $this->db
			->where('id', $user_id)
			->where('role', 'user')
			->where('email_verified_at IS NULL', NULL, FALSE)
			->update('users', $update);
		if ( ! $ok)
		{
			return array('ok' => FALSE, 'error' => 'Could not save your email address. Please try again.');
		}

		return array('ok' => TRUE);
	}

	public function issue_resident_email_code($user_id)
	{
		$user = $this->pending_resident_by_id($user_id);
		if ( ! $user || ! empty($user['email_verified_at']))
		{
			return array('ok' => FALSE, 'error' => 'This account does not need email verification.');
		}
		if (empty($user['email']))
		{
			return array('ok' => FALSE, 'error' => 'Add an email address before requesting verification.');
		}

		$now = time();
		$query = $this->db
			->where('user_id', (int) $user_id)
			->limit(1)
			->get('resident_email_verifications');
		if ( ! $query)
		{
			$this->security_storage_error('Could not read the resident email-verification state.');
		}
		$row = $query->row_array();

		if ($row && $now - (int) $row['last_sent_at'] < 60)
		{
			return array(
				'ok' => FALSE,
				'retry_after' => max(1, 60 - ($now - (int) $row['last_sent_at'])),
				'error' => 'Please wait before requesting another verification email.',
			);
		}
		$within_window = $row && ($now - (int) $row['window_started_at']) < 3600;
		$send_count = $within_window ? (int) $row['send_count'] : 0;
		if ($send_count >= 5)
		{
			return array(
				'ok' => FALSE,
				'retry_after' => max(1, 3600 - ($now - (int) $row['window_started_at'])),
				'error' => 'Too many verification emails were requested. Please try again later.',
			);
		}

		$code = sprintf('%06d', random_int(0, 999999));
		$window_started_at = $within_window ? (int) $row['window_started_at'] : $now;
		$data = array(
			'token_hash' => $this->resident_email_code_hash($user_id, $code),
			'expires_at' => $now + 600,
			'last_sent_at' => $now,
			'window_started_at' => $window_started_at,
			'send_count' => $send_count + 1,
			'attempt_count' => 0,
		);
		if ($row)
		{
			$ok = $this->db->where('user_id', (int) $user_id)->update('resident_email_verifications', $data);
		}
		else
		{
			$ok = $this->db->insert(
				'resident_email_verifications',
				array('user_id' => (int) $user_id) + $data
			);
		}
		if ( ! $ok)
		{
			$this->security_storage_error('Could not save the resident email-verification code.');
		}

		return array('ok' => TRUE, 'code' => $code, 'email' => $user['email']);
	}

	public function verify_resident_email_code($user_id, $code)
	{
		$user_id = (int) $user_id;
		$code = trim((string) $code);
		if ($user_id < 1 || ! preg_match('/^\d{6}$/', $code))
		{
			return 'invalid_code';
		}

		$user = $this->pending_resident_by_id($user_id);
		if ( ! $user)
		{
			return 'invalid_code';
		}
		if ( ! empty($user['email_verified_at']))
		{
			return 'already_verified';
		}

		$query = $this->db
			->where('user_id', $user_id)
			->limit(1)
			->get('resident_email_verifications');
		if ( ! $query)
		{
			$this->security_storage_error('Could not read the resident email-verification code.');
		}
		$verification = $query->row_array();
		if ( ! $verification)
		{
			return 'invalid_code';
		}
		if ((int) $verification['expires_at'] < time())
		{
			$deleted = $this->db
				->where('user_id', $user_id)
				->where('token_hash', $verification['token_hash'])
				->delete('resident_email_verifications');
			if ( ! $deleted)
			{
				$this->security_storage_error('Could not remove the expired resident email-verification code.');
			}
			return 'expired';
		}
		if ((int) $verification['attempt_count'] >= 5)
		{
			return 'too_many_attempts';
		}

		$code_hash = $this->resident_email_code_hash($user_id, $code);
		if ( ! hash_equals((string) $verification['token_hash'], $code_hash))
		{
			$updated = $this->db
				->set('attempt_count', 'attempt_count + 1', FALSE)
				->where('user_id', $user_id)
				->where('token_hash', $verification['token_hash'])
				->where('attempt_count <', 5)
				->update('resident_email_verifications');
			if ( ! $updated)
			{
				$this->security_storage_error('Could not record an incorrect resident email-verification code.');
			}
			if ($this->db->affected_rows() !== 1)
			{
				return 'invalid_code';
			}

			return (int) $verification['attempt_count'] + 1 >= 5 ? 'too_many_attempts' : 'invalid_code';
		}

		$update = array('email_verified_at' => date('Y-m-d H:i:s'));
		$this->mark_user_pending($update);
		$ok = $this->db
			->where('id', $user_id)
			->where('role', 'user')
			->where('email_verified_at IS NULL', NULL, FALSE)
			->update('users', $update);
		if ( ! $ok)
		{
			$this->security_storage_error('Could not mark the resident email as verified.');
		}
		if ($this->db->affected_rows() !== 1)
		{
			$user = $this->pending_resident_by_id($user_id);
			$this->db
				->where('user_id', $user_id)
				->where('token_hash', $verification['token_hash'])
				->delete('resident_email_verifications');
			return $user && ! empty($user['email_verified_at']) ? 'already_verified' : 'invalid_code';
		}

		$deleted = $this->db
			->where('user_id', $user_id)
			->where('token_hash', $verification['token_hash'])
			->delete('resident_email_verifications');
		if ( ! $deleted)
		{
			$this->security_storage_error('Could not consume the resident email-verification code.');
		}

		$this->Sync_model->try_auto_copy_now(FALSE);
		return 'verified';
	}

	public function issue_resident_password_reset_code($email, $ip_address)
	{
		$email = strtolower(trim((string) $email));
		if ( ! $this->is_valid_resident_email($email))
		{
			return array('ok' => FALSE, 'issued' => FALSE);
		}

		$throttles = $this->resident_password_reset_throttle_keys($email, $ip_address);
		$now = time();
		if ( ! $this->db->trans_begin())
		{
			$this->security_storage_error('Could not start resident password-reset code issuance.');
		}
		usort($throttles, function ($left, $right) {
			return strcmp($left['key'], $right['key']);
		});

		foreach ($throttles as $throttle)
		{
			$inserted = $this->db->query(
				'INSERT IGNORE INTO `auth_password_reset_throttles` (`throttle_key`, `attempt_count`, `window_started_at`, `last_sent_at`) VALUES (?, 0, ?, 0)',
				array($throttle['key'], $now)
			);
			if ( ! $inserted)
			{
				$this->password_reset_storage_error('Could not initialize a resident password-reset throttle.');
			}

			$query = $this->db->query(
				'SELECT `attempt_count`, `window_started_at`, `last_sent_at` FROM `auth_password_reset_throttles` WHERE `throttle_key` = ? FOR UPDATE',
				array($throttle['key'])
			);
			if ( ! $query)
			{
				$this->password_reset_storage_error('Could not read a resident password-reset throttle.');
			}
			$row = $query->row_array();
			if ( ! $row)
			{
				$this->password_reset_storage_error('A resident password-reset throttle record was unavailable.');
			}

			$within_window = ($now - (int) $row['window_started_at']) < 3600;
			$count = $within_window ? (int) $row['attempt_count'] : 0;
			if ($count >= $throttle['limit']
				|| ((int) $row['last_sent_at'] > 0
					&& $now - (int) $row['last_sent_at'] < $throttle['cooldown']))
			{
				$this->db->trans_rollback();
				return array('ok' => TRUE, 'issued' => FALSE, 'throttled' => TRUE);
			}

			$updated = $this->db
				->where('throttle_key', $throttle['key'])
				->update('auth_password_reset_throttles', array(
					'attempt_count' => $count + 1,
					'window_started_at' => $within_window ? (int) $row['window_started_at'] : $now,
					'last_sent_at' => $now,
				));
			if ( ! $updated)
			{
				$this->password_reset_storage_error('Could not update a resident password-reset throttle.');
			}
		}

		$cleaned_throttles = $this->db->query(
			'DELETE FROM `auth_password_reset_throttles` WHERE `window_started_at` < ?',
			array($now - 86400)
		);
		if ( ! $cleaned_throttles)
		{
			$this->password_reset_storage_error('Could not clean expired password-reset throttle records.');
		}
		$cleaned_codes = $this->db->query(
			'DELETE FROM `auth_resident_password_resets` WHERE `expires_at` < ?',
			array($now)
		);
		if ( ! $cleaned_codes)
		{
			$this->password_reset_storage_error('Could not clean expired resident password-reset codes.');
		}

		$user_query = $this->db->query(
			'SELECT `id`, `email` FROM `users` WHERE LOWER(`email`) = ? AND `role` = ? AND `email_verified_at` IS NOT NULL LIMIT 1 FOR UPDATE',
			array($email, 'user')
		);
		if ( ! $user_query)
		{
			$this->password_reset_storage_error('Could not look up a resident account for password recovery.');
		}
		$user = $user_query->row_array();
		if ( ! $user)
		{
			if ( ! $this->db->trans_commit())
			{
				$this->password_reset_storage_error('Could not complete the non-matching password-reset request.');
			}
			return array('ok' => TRUE, 'issued' => FALSE);
		}

		$code = sprintf('%06d', random_int(0, 999999));
		$code_hash = $this->resident_password_reset_code_hash((int) $user['id'], $code);
		$saved = $this->db->query(
			'INSERT INTO `auth_resident_password_resets` (`user_id`, `code_hash`, `expires_at`, `attempt_count`) VALUES (?, ?, ?, 0) ON DUPLICATE KEY UPDATE `code_hash` = VALUES(`code_hash`), `expires_at` = VALUES(`expires_at`), `attempt_count` = 0',
			array((int) $user['id'], $code_hash, $now + 600)
		);
		if ( ! $saved)
		{
			$this->password_reset_storage_error('Could not store a resident password-reset code.');
		}

		if ( ! $this->db->trans_status())
		{
			$this->password_reset_storage_error('Could not complete resident password-reset code issuance.');
		}
		if ( ! $this->db->trans_commit())
		{
			$this->password_reset_storage_error('Could not commit resident password-reset code issuance.');
		}

		return array(
			'ok' => TRUE,
			'issued' => TRUE,
			'user_id' => (int) $user['id'],
			'email' => $user['email'],
			'code' => $code,
		);
	}

	public function clear_resident_password_reset_code($user_id, $code)
	{
		$user_id = (int) $user_id;
		$code_hash = $this->resident_password_reset_code_hash($user_id, (string) $code);
		$deleted = $this->db
			->where('user_id', (int) $user_id)
			->where('code_hash', $code_hash)
			->delete('auth_resident_password_resets');
		if ( ! $deleted)
		{
			$this->security_storage_error('Could not remove an undelivered resident password-reset code.');
		}
	}

	public function reset_resident_password($email, $code, $new_password)
	{
		$result = $this->redeem_resident_password_reset_code($email, $code, $new_password);
		return $result['status'];
	}

	public function consume_resident_password_reset_code($email, $code)
	{
		return $this->redeem_resident_password_reset_code($email, $code, NULL);
	}

	protected function redeem_resident_password_reset_code($email, $code, $new_password)
	{
		$email = strtolower(trim((string) $email));
		$code = trim((string) $code);
		if ( ! $this->is_valid_resident_email($email)
			|| ! preg_match('/^\d{6}$/', $code)
			|| ($new_password !== NULL
				&& ( ! $this->is_valid_resident_password($new_password)
					|| strlen($new_password) > 72)))
		{
			return array('status' => 'invalid_code', 'user' => NULL);
		}

		if ( ! $this->db->trans_begin())
		{
			$this->security_storage_error('Could not start resident password recovery.');
		}
		$user_query = $this->db->query(
			'SELECT * FROM `users` WHERE LOWER(`email`) = ? AND `role` = ? AND `email_verified_at` IS NOT NULL LIMIT 1 FOR UPDATE',
			array($email, 'user')
		);
		if ( ! $user_query)
		{
			$this->password_reset_storage_error('Could not look up a resident account during account recovery.');
		}
		$user = $user_query->row_array();
		if ( ! $user)
		{
			$this->db->trans_rollback();
			return array('status' => 'invalid_code', 'user' => NULL);
		}

		$user_id = (int) $user['id'];
		$reset_query = $this->db->query(
			'SELECT `code_hash`, `expires_at`, `attempt_count` FROM `auth_resident_password_resets` WHERE `user_id` = ? FOR UPDATE',
			array($user_id)
		);
		if ( ! $reset_query)
		{
			$this->password_reset_storage_error('Could not read a resident password-reset code.');
		}
		$reset = $reset_query->row_array();
		if ( ! $reset)
		{
			$this->db->trans_rollback();
			return array('status' => 'invalid_code', 'user' => NULL);
		}

		if ((int) $reset['expires_at'] < time())
		{
			$deleted = $this->db->where('user_id', $user_id)->delete('auth_resident_password_resets');
			if ( ! $deleted)
			{
				$this->password_reset_storage_error('Could not remove an expired resident password-reset code.');
			}
			if ( ! $this->db->trans_commit())
			{
				$this->password_reset_storage_error('Could not record an expired password-reset code.');
			}
			return array('status' => 'expired', 'user' => NULL);
		}
		if ((int) $reset['attempt_count'] >= 5)
		{
			$this->db->trans_rollback();
			return array('status' => 'too_many_attempts', 'user' => NULL);
		}

		$code_hash = $this->resident_password_reset_code_hash($user_id, $code);
		if ( ! hash_equals((string) $reset['code_hash'], $code_hash))
		{
			$updated = $this->db
				->set('attempt_count', 'attempt_count + 1', FALSE)
				->where('user_id', $user_id)
				->where('attempt_count <', 5)
				->update('auth_resident_password_resets');
			if ( ! $updated)
			{
				$this->password_reset_storage_error('Could not record an incorrect resident password-reset code.');
			}
			if ( ! $this->db->trans_commit())
			{
				$this->password_reset_storage_error('Could not record an incorrect password-reset code.');
			}
			return array(
				'status' => (int) $reset['attempt_count'] + 1 >= 5 ? 'too_many_attempts' : 'invalid_code',
				'user' => NULL,
			);
		}

		if ($new_password !== NULL)
		{
			$update = array('password_hash' => password_hash($new_password, PASSWORD_DEFAULT));
			$this->mark_user_pending($update);
			$saved = $this->db
				->where('id', $user_id)
				->where('role', 'user')
				->update('users', $update);
			if ( ! $saved || $this->db->affected_rows() !== 1)
			{
				$this->password_reset_storage_error('Could not update the resident password.');
			}
		}

		$deleted = $this->db->where('user_id', $user_id)->delete('auth_resident_password_resets');
		if ( ! $deleted)
		{
			$this->password_reset_storage_error('Could not consume the resident account-recovery code.');
		}
		if ( ! $this->db->trans_status())
		{
			$this->password_reset_storage_error('Could not complete resident account recovery.');
		}
		if ( ! $this->db->trans_commit())
		{
			$this->password_reset_storage_error('Could not commit resident account recovery.');
		}
		if ($new_password !== NULL)
		{
			$this->Sync_model->try_auto_copy_now(FALSE);
		}

		unset($user['password_hash']);
		return array(
			'status' => $new_password === NULL ? 'authenticated' : 'reset',
			'user' => $user,
		);
	}

	public function resident_email_verification_status($token)
	{
		if ( ! is_string($token) || ! preg_match('/^[a-f0-9]{64}$/', $token))
		{
			return 'invalid';
		}

		$query = $this->db
			->where('token_hash', hash('sha256', $token))
			->limit(1)
			->get('resident_email_verifications');
		if ( ! $query)
		{
			$this->security_storage_error('Could not read the resident email-verification token.');
		}
		$row = $query->row_array();
		if ( ! $row)
		{
			return 'invalid';
		}

		return (int) $row['expires_at'] < time() ? 'expired' : 'ready';
	}

	public function verify_resident_email($token)
	{
		if ( ! is_string($token) || ! preg_match('/^[a-f0-9]{64}$/', $token))
		{
			return 'invalid';
		}

		$token_hash = hash('sha256', $token);
		$query = $this->db
			->where('token_hash', $token_hash)
			->limit(1)
			->get('resident_email_verifications');
		if ( ! $query)
		{
			$this->security_storage_error('Could not read the resident email-verification token.');
		}
		$verification = $query->row_array();
		if ( ! $verification)
		{
			return 'invalid';
		}
		if ((int) $verification['expires_at'] < time())
		{
			$deleted = $this->db->where('user_id', (int) $verification['user_id'])->delete('resident_email_verifications');
			if ( ! $deleted)
			{
				$this->security_storage_error('Could not remove the expired resident email-verification token.');
			}
			return 'expired';
		}

		$update = array('email_verified_at' => date('Y-m-d H:i:s'));
		$this->mark_user_pending($update);
		$ok = $this->db
			->where('id', (int) $verification['user_id'])
			->where('role', 'user')
			->where('email_verified_at IS NULL', NULL, FALSE)
			->update('users', $update);
		if ( ! $ok)
		{
			$this->security_storage_error('Could not mark the resident email as verified.');
		}

		if ($this->db->affected_rows() !== 1)
		{
			$user = $this->pending_resident_by_id($verification['user_id']);
			$this->db->where('user_id', (int) $verification['user_id'])->delete('resident_email_verifications');
			return $user && ! empty($user['email_verified_at']) ? 'already_verified' : 'invalid';
		}

		$deleted = $this->db
			->where('user_id', (int) $verification['user_id'])
			->delete('resident_email_verifications');
		if ( ! $deleted)
		{
			$this->security_storage_error('Could not consume the resident email-verification token.');
		}

		$this->Sync_model->try_auto_copy_now(FALSE);
		return 'verified';
	}

	public function public_user($user)
	{
		if ( ! is_array($user))
		{
			return NULL;
		}
		return array(
			'username' => $user['username'],
			'name'     => isset($user['name']) ? $user['name'] : $user['username'],
			'phone'    => isset($user['phone']) ? $user['phone'] : NULL,
			'barangay' => isset($user['barangay']) ? $user['barangay'] : NULL,
			'role'     => $user['role'],
		);
	}

	public function update_resident_profile($user_id, $name, $phone, $barangay)
	{
		$user_id = (int) $user_id;
		$name = trim(preg_replace('/\s+/u', ' ', (string) $name));
		$phone = $this->normalize_phone($phone);
		$barangay = trim((string) $barangay);

		if ($user_id < 1 || mb_strlen($name, 'UTF-8') < 2 || mb_strlen($name, 'UTF-8') > 120)
		{
			return array('ok' => FALSE, 'error' => 'Enter a name between 2 and 120 characters.');
		}
		if ($this->find_resident_by_name($name, $user_id))
		{
			return array('ok' => FALSE, 'error' => 'A resident account with that full name already exists. Check your name or contact MDRRMO if this is an error.');
		}
		if ( ! $this->is_valid_barangay($barangay))
		{
			return array('ok' => FALSE, 'error' => 'Select a valid barangay from the list.');
		}

		if ($phone !== '' && ! $this->is_valid_phone($phone))
		{
			return array('ok' => FALSE, 'error' => 'Enter a valid Philippine mobile number (09XXXXXXXXX), or leave it blank.');
		}
		if ($phone !== '')
		{
			$existing = $this->db
				->where('phone', $phone)
				->where('id !=', $user_id)
				->limit(1)
				->get('users')
				->row_array();
			if ($existing)
			{
				return array('ok' => FALSE, 'error' => 'That mobile number is already registered to another account.');
			}
		}

		$update = array('name' => $name, 'phone' => $phone !== '' ? $phone : NULL, 'barangay' => $barangay);
		$this->mark_user_pending($update);
		$ok = $this->db->where('id', $user_id)->where('role', 'user')->update('users', $update);
		if ( ! $ok)
		{
			return array('ok' => FALSE, 'error' => 'Could not save your profile. Please try again.');
		}

		return array('ok' => TRUE);
	}

	public function resident_profile_image($user_id)
	{
		$user = $this->db
			->select('profile_image')
			->where('id', (int) $user_id)
			->where('role', 'user')
			->limit(1)
			->get('users')
			->row_array();

		return $user && isset($user['profile_image']) ? $user['profile_image'] : NULL;
	}

	public function resident_profile_avatars()
	{
		return array(
			'avatar_mosaic' => array('label' => 'Mosaic', 'file' => 'resident-avatar-mosaic.svg'),
			'avatar_sunrise' => array('label' => 'Sunrise', 'file' => 'resident-avatar-sunrise.svg'),
			'avatar_river' => array('label' => 'River', 'file' => 'resident-avatar-river.svg'),
			'avatar_forest' => array('label' => 'Forest', 'file' => 'resident-avatar-forest.svg'),
			'avatar_orchid' => array('label' => 'Orchid', 'file' => 'resident-avatar-orchid.svg'),
			'avatar_aurora' => array('label' => 'Aurora', 'file' => 'resident-avatar-aurora.svg'),
		);
	}

	public function save_resident_profile_avatar($user_id, $avatar)
	{
		$avatars = $this->resident_profile_avatars();
		if ((int) $user_id < 1 || ! is_string($avatar) || ! isset($avatars[$avatar]))
		{
			return array('ok' => FALSE, 'error' => 'Choose one of the available profile avatars.');
		}

		$ok = $this->db
			->where('id', (int) $user_id)
			->where('role', 'user')
			->update('users', array('profile_image' => $avatar));
		if ( ! $ok)
		{
			$error = $this->db->error();
			log_message('error', 'Could not save resident profile avatar: ' . (isset($error['message']) ? $error['message'] : 'database update failed'));
			return array('ok' => FALSE, 'error' => 'Could not save your profile avatar. Please try again.');
		}

		return array('ok' => TRUE);
	}

	public function save_resident_profile_photo($user_id, $filename)
	{
		if ((int) $user_id < 1 || ! is_string($filename)
			|| ! preg_match('/^[a-f0-9]{32}\.(jpg|jpeg|png|webp)$/', $filename))
		{
			return array('ok' => FALSE, 'error' => 'Choose a valid profile photo and try again.');
		}

		$ok = $this->db
			->where('id', (int) $user_id)
			->where('role', 'user')
			->update('users', array('profile_image' => $filename));
		if ( ! $ok)
		{
			$error = $this->db->error();
			log_message('error', 'Could not save resident profile photo: ' . (isset($error['message']) ? $error['message'] : 'database update failed'));
			return array('ok' => FALSE, 'error' => 'Could not save your profile photo. Please try again.');
		}

		return array('ok' => TRUE);
	}

	public function is_valid_barangay($barangay)
	{
		$this->load->model('Hazard_model');
		$barangays = $this->Hazard_model->barangays();
		return isset($barangays[trim((string) $barangay)]);
	}

	public function change_resident_password($user_id, $current_password, $new_password)
	{
		$user_id = (int) $user_id;
		$user = $this->db
			->select('id, password_hash')
			->where('id', $user_id)
			->where('role', 'user')
			->limit(1)
			->get('users')
			->row_array();

		if ( ! $user || empty($user['password_hash']) || ! password_verify($current_password, $user['password_hash']))
		{
			return array('ok' => FALSE, 'error' => 'Your current password is incorrect.');
		}
		if (strlen($new_password) < 8 || strlen($new_password) > 4096)
		{
			return array('ok' => FALSE, 'error' => 'Your new password must be at least 8 characters.');
		}

		$update = array('password_hash' => password_hash($new_password, PASSWORD_DEFAULT));
		$this->mark_user_pending($update);
		$ok = $this->db->where('id', $user_id)->where('role', 'user')->update('users', $update);
		if ( ! $ok)
		{
			return array('ok' => FALSE, 'error' => 'Could not update your password. Please try again.');
		}

		return array('ok' => TRUE);
	}

	protected function mark_user_pending(&$update)
	{
		if ($this->db->field_exists('sync_status', 'users'))
		{
			$update['sync_status'] = 'pending';
		}
		if ($this->db->field_exists('sync_error', 'users'))
		{
			$update['sync_error'] = NULL;
		}
	}

	protected function resident_email_code_hash($user_id, $code)
	{
		$key = (string) $this->config->item('encryption_key');
		if (strlen($key) < 32)
		{
			$this->security_storage_error('The application encryption key is not configured strongly enough for resident verification codes.');
		}

		return hash_hmac('sha256', 'resident-email-code|' . (int) $user_id . '|' . $code, $key);
	}

	protected function resident_password_reset_code_hash($user_id, $code)
	{
		$key = (string) $this->config->item('encryption_key');
		if (strlen($key) < 32)
		{
			$this->password_reset_storage_error('The application encryption key is not configured strongly enough for resident password-reset codes.');
		}

		return hash_hmac('sha256', 'resident-password-reset|' . (int) $user_id . '|' . $code, $key);
	}

	protected function resident_password_reset_throttle_keys($email, $ip_address)
	{
		$key = (string) $this->config->item('encryption_key');
		if (strlen($key) < 32)
		{
			$this->security_storage_error('The application encryption key is not configured strongly enough for password-reset throttling.');
		}
		$ip_address = trim((string) $ip_address);
		if (filter_var($ip_address, FILTER_VALIDATE_IP) === FALSE)
		{
			$ip_address = 'unknown';
		}

		return array(
			array(
				'key' => hash_hmac('sha256', 'resident-password-reset-email|' . strtolower(trim((string) $email)), $key),
				'limit' => 5,
				'cooldown' => 60,
			),
			array(
				'key' => hash_hmac('sha256', 'resident-password-reset-ip|' . $ip_address, $key),
				'limit' => 20,
				'cooldown' => 10,
			),
		);
	}

	protected function password_reset_storage_error($detail)
	{
		$this->db->trans_rollback();
		$this->security_storage_error($detail);
	}

	protected function ensure_seed()
	{
		if ( ! $this->db->table_exists('users'))
		{
			return;
		}
		if ($this->db->limit(1)->get('users')->num_rows() > 0)
		{
			return;
		}

		$seed = $this->config->item('auth_accounts', 'auth');
		if ( ! is_array($seed))
		{
			return;
		}

		foreach ($seed as $row)
		{
			if ($this->find_by_username($row['username']))
			{
				continue;
			}

			$phone = isset($row['phone']) ? $this->normalize_phone($row['phone']) : NULL;
			if ($phone === '')
			{
				$phone = NULL;
			}

			$this->db->insert('users', array(
				'record_uid'    => $this->Sync_model->new_uid(),
				'username'      => $row['username'],
				'name'          => $row['name'],
				'phone'         => $phone,
				'role'          => $row['role'],
				'password_hash' => password_hash($row['password'], PASSWORD_DEFAULT),
				'sync_status'   => 'pending',
			));
		}
	}

	protected function ensure_security_schema()
	{
		$database_identity = (string) $this->db->hostname . ':' . (string) $this->db->database;
		// Bump the marker version whenever authentication schema requirements change.
		$marker = APPPATH . 'cache' . DIRECTORY_SEPARATOR . 'auth_security_schema_v5_'
			. substr(hash('sha256', $database_identity), 0, 12) . '.ready';
		if (is_file($marker))
		{
			return;
		}

		$lock = @fopen($marker . '.lock', 'c');
		if ($lock === FALSE || ! flock($lock, LOCK_EX))
		{
			if (is_resource($lock))
			{
				fclose($lock);
			}
			log_message('error', 'Could not lock authentication schema initialization; running compatibility checks without a cache lock.');
			$this->apply_security_schema();
			return;
		}

		try
		{
			if (is_file($marker))
			{
				return;
			}

			$this->apply_security_schema();
			if (file_put_contents($marker, 'ready', LOCK_EX) === FALSE)
			{
				log_message('error', 'Could not cache authentication schema initialization; compatibility checks will run again.');
			}
		}
		finally
		{
			flock($lock, LOCK_UN);
			fclose($lock);
		}
	}

		public function issue_admin_password_reset_code($username, $ip_address)
		{
			$username = strtolower(trim(substr((string) $username, 0, 64)));
			if ($username === '')
			{
				return array('ok' => TRUE, 'issued' => FALSE);
			}

			$throttles = $this->admin_password_reset_throttle_keys($username, $ip_address);
			$login_throttle_keys = $this->admin_login_throttle_keys($username, $ip_address);
			$password_throttle_key = $this->admin_password_failure_key($username, $ip_address);
			$now = time();
			if ( ! $this->db->trans_begin())
			{
				$this->security_storage_error('Could not start administrator password-reset code issuance.');
			}
			usort($throttles, function ($left, $right) {
				return strcmp($left['key'], $right['key']);
			});

			foreach ($throttles as $throttle)
			{
				$inserted = $this->db->query(
					'INSERT IGNORE INTO `auth_password_reset_throttles` (`throttle_key`, `attempt_count`, `window_started_at`, `last_sent_at`) VALUES (?, 0, ?, 0)',
					array($throttle['key'], $now)
				);
				if ( ! $inserted)
				{
					$this->password_reset_storage_error('Could not initialize an administrator password-reset throttle.');
				}

				$query = $this->db->query(
					'SELECT `attempt_count`, `window_started_at`, `last_sent_at` FROM `auth_password_reset_throttles` WHERE `throttle_key` = ? FOR UPDATE',
					array($throttle['key'])
				);
				if ( ! $query)
				{
					$this->password_reset_storage_error('Could not read an administrator password-reset throttle.');
				}
				$row = $query->row_array();
				if ( ! $row)
				{
					$this->password_reset_storage_error('An administrator password-reset throttle record was unavailable.');
				}

				$within_window = ($now - (int) $row['window_started_at']) < 3600;
				$count = $within_window ? (int) $row['attempt_count'] : 0;
				if ($count >= $throttle['limit']
					|| ((int) $row['last_sent_at'] > 0
						&& $now - (int) $row['last_sent_at'] < $throttle['cooldown']))
				{
					$this->db->trans_rollback();
					return array('ok' => TRUE, 'issued' => FALSE, 'throttled' => TRUE);
				}

				$updated = $this->db
					->where('throttle_key', $throttle['key'])
					->update('auth_password_reset_throttles', array(
						'attempt_count' => $count + 1,
						'window_started_at' => $within_window ? (int) $row['window_started_at'] : $now,
						'last_sent_at' => $now,
					));
				if ( ! $updated)
				{
					$this->password_reset_storage_error('Could not update an administrator password-reset throttle.');
				}
			}

			$cleaned = $this->db->query(
				'DELETE FROM `auth_admin_password_resets` WHERE `expires_at` < ?',
				array($now)
			);
			if ( ! $cleaned)
			{
				$this->password_reset_storage_error('Could not clean expired administrator password-reset codes.');
			}
			$cleaned_throttles = $this->db->query(
				'DELETE FROM `auth_password_reset_throttles` WHERE `window_started_at` < ?',
				array($now - 86400)
			);
			if ( ! $cleaned_throttles)
			{
				$this->password_reset_storage_error('Could not clean expired administrator password-reset throttles.');
			}

			$user_query = $this->db->query(
				'SELECT `id`, `username` FROM `users` WHERE LOWER(`username`) = ? AND `role` = ? LIMIT 1 FOR UPDATE',
				array($username, 'admin')
			);
			if ( ! $user_query)
			{
				$this->password_reset_storage_error('Could not look up an administrator account for password recovery.');
			}
			$user = $user_query->row_array();
			if ( ! $user)
			{
				if ( ! $this->db->trans_commit())
				{
					$this->password_reset_storage_error('Could not complete the non-matching administrator password-reset request.');
				}
				return array('ok' => TRUE, 'issued' => FALSE);
			}

			$code = sprintf('%06d', random_int(0, 999999));
			$code_hash = $this->admin_password_reset_code_hash((int) $user['id'], $code);
			$saved = $this->db->query(
				'INSERT INTO `auth_admin_password_resets` (`user_id`, `code_hash`, `expires_at`, `attempt_count`, `account_throttle_key`, `ip_throttle_key`, `password_throttle_key`) VALUES (?, ?, ?, 0, ?, ?, ?) ON DUPLICATE KEY UPDATE `code_hash` = VALUES(`code_hash`), `expires_at` = VALUES(`expires_at`), `attempt_count` = 0, `account_throttle_key` = VALUES(`account_throttle_key`), `ip_throttle_key` = VALUES(`ip_throttle_key`), `password_throttle_key` = VALUES(`password_throttle_key`)',
				array(
					(int) $user['id'],
					$code_hash,
					$now + 600,
					$login_throttle_keys[0],
					$login_throttle_keys[1],
					$password_throttle_key,
				)
			);
			if ( ! $saved)
			{
				$this->password_reset_storage_error('Could not store an administrator password-reset code.');
			}
			if ( ! $this->db->trans_status())
			{
				$this->password_reset_storage_error('Could not complete administrator password-reset code issuance.');
			}
			if ( ! $this->db->trans_commit())
			{
				$this->password_reset_storage_error('Could not commit administrator password-reset code issuance.');
			}

			return array(
				'ok' => TRUE,
				'issued' => TRUE,
				'user_id' => (int) $user['id'],
				'code' => $code,
			);
		}

		public function reset_admin_password_with_code($username, $code, $new_password)
		{
			$username = strtolower(trim((string) $username));
			if ($username === '' || strlen($username) > 64
				|| ! preg_match('/^\d{6}$/', (string) $code)
				|| strlen((string) $new_password) < 15
				|| strlen((string) $new_password) > 72)
			{
				return array('status' => 'invalid_input');
			}

			if ( ! $this->db->trans_begin())
			{
				$this->security_storage_error('Could not start administrator password recovery.');
			}
			$user_query = $this->db->query(
				'SELECT `id`, `username` FROM `users` WHERE LOWER(`username`) = ? AND `role` = ? LIMIT 1 FOR UPDATE',
				array($username, 'admin')
			);
			if ( ! $user_query)
			{
				$this->password_reset_storage_error('Could not look up an administrator account during password recovery.');
			}
			$user = $user_query->row_array();
			if ( ! $user)
			{
				$this->db->trans_rollback();
				return array('status' => 'invalid_code');
			}

			$user_id = (int) $user['id'];
			$reset_query = $this->db->query(
				'SELECT `code_hash`, `expires_at`, `attempt_count`, `account_throttle_key`, `ip_throttle_key`, `password_throttle_key` FROM `auth_admin_password_resets` WHERE `user_id` = ? FOR UPDATE',
				array($user_id)
			);
			if ( ! $reset_query)
			{
				$this->password_reset_storage_error('Could not read an administrator password-reset code.');
			}
			$reset = $reset_query->row_array();
			if ( ! $reset)
			{
				$this->db->trans_rollback();
				return array('status' => 'invalid_code');
			}

			if ((int) $reset['expires_at'] < time())
			{
				$deleted = $this->db->where('user_id', $user_id)->delete('auth_admin_password_resets');
				if ( ! $deleted)
				{
					$this->password_reset_storage_error('Could not remove an expired administrator password-reset code.');
				}
				if ( ! $this->db->trans_commit())
				{
					$this->password_reset_storage_error('Could not record an expired administrator password-reset code.');
				}
				return array('status' => 'expired');
			}
			if ((int) $reset['attempt_count'] >= 5)
			{
				$this->db->trans_rollback();
				return array('status' => 'too_many_attempts');
			}

			$code_hash = $this->admin_password_reset_code_hash($user_id, (string) $code);
			if ( ! hash_equals((string) $reset['code_hash'], $code_hash))
			{
				$updated = $this->db
					->set('attempt_count', 'attempt_count + 1', FALSE)
					->where('user_id', $user_id)
					->where('attempt_count <', 5)
					->update('auth_admin_password_resets');
				if ( ! $updated)
				{
					$this->password_reset_storage_error('Could not record an incorrect administrator password-reset code.');
				}
				if ( ! $this->db->trans_commit())
				{
					$this->password_reset_storage_error('Could not save an incorrect administrator password-reset attempt.');
				}
				return array(
					'status' => (int) $reset['attempt_count'] + 1 >= 5 ? 'too_many_attempts' : 'invalid_code',
				);
			}

			$update = array(
				'password_hash' => password_hash((string) $new_password, PASSWORD_DEFAULT),
				'admin_password_changed_at' => date('Y-m-d H:i:s'),
			);
			$this->mark_user_pending($update);
			$saved = $this->db
				->where('id', $user_id)
				->where('role', 'admin')
				->set('admin_auth_version', 'admin_auth_version + 1', FALSE)
				->update('users', $update);
			if ( ! $saved || $this->db->affected_rows() !== 1)
			{
				$this->password_reset_storage_error('Could not update the administrator password.');
			}

			$devices_deleted = $this->db->where('user_id', $user_id)->delete('admin_trusted_devices');
			if ( ! $devices_deleted)
			{
				$this->password_reset_storage_error('Could not revoke trusted administrator devices after password recovery.');
			}

			$login_keys = array_unique(array(
				$reset['account_throttle_key'],
				$reset['ip_throttle_key'],
				$reset['password_throttle_key'],
			));
			$throttles_deleted = $this->db->where_in('throttle_key', $login_keys)->delete('auth_login_throttles');
			if ( ! $throttles_deleted)
			{
				$this->password_reset_storage_error('Could not clear the administrator sign-in lockout after password recovery.');
			}

			$reset_deleted = $this->db->where('user_id', $user_id)->delete('auth_admin_password_resets');
			if ( ! $reset_deleted)
			{
				$this->password_reset_storage_error('Could not consume the administrator password-reset code.');
			}
			if ( ! $this->db->trans_status())
			{
				$this->password_reset_storage_error('Could not complete administrator password recovery.');
			}
			if ( ! $this->db->trans_commit())
			{
				$this->password_reset_storage_error('Could not commit administrator password recovery.');
			}

			return array('status' => 'reset');
		}
	protected function apply_security_schema()
	{
		if ($this->db->table_exists('users'))
		{
			$user_columns = array(
				'profile_image' => 'VARCHAR(64) NULL AFTER `name`',
				'mfa_secret' => 'TEXT NULL',
				'mfa_last_counter' => 'BIGINT NOT NULL DEFAULT 0',
				'admin_password_changed_at' => 'DATETIME NULL',
				'admin_auth_version' => 'INTEGER NOT NULL DEFAULT 0',
			);
			foreach ($user_columns as $column => $definition)
			{
				if ( ! $this->db->field_exists($column, 'users'))
				{
					$ok = $this->db->query('ALTER TABLE `users` ADD COLUMN `' . $column . '` ' . $definition);
					if ( ! $ok && ! $this->db->field_exists($column, 'users'))
					{
						log_message('error', 'Could not add the ' . $column . ' security field to the users table.');
						show_error('The authentication security schema could not be updated.', 500);
					}
				}
			}
		}

		if ( ! $this->db->table_exists('auth_login_throttles'))
		{
			$ok = $this->db->query("CREATE TABLE IF NOT EXISTS `auth_login_throttles` (
				`throttle_key` VARCHAR(64) NOT NULL PRIMARY KEY,
				`attempt_count` INTEGER NOT NULL,
				`window_started_at` INTEGER NOT NULL,
				`blocked_until` INTEGER NOT NULL
			)");
			if ( ! $ok && ! $this->db->table_exists('auth_login_throttles'))
			{
				log_message('error', 'Could not create the administrator login throttle table.');
				show_error('The authentication security schema could not be updated.', 500);
			}
		}

		if ( ! $this->db->table_exists('auth_admin_lockout_throttles'))
		{
			$ok = $this->db->query("CREATE TABLE IF NOT EXISTS `auth_admin_lockout_throttles` (
				`throttle_key` CHAR(64) NOT NULL PRIMARY KEY,
				`attempt_count` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
				`window_started_at` INTEGER UNSIGNED NOT NULL,
				`last_sent_at` INTEGER UNSIGNED NOT NULL DEFAULT 0
			) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
			if ( ! $ok && ! $this->db->table_exists('auth_admin_lockout_throttles'))
			{
				log_message('error', 'Could not create the administrator lockout-restart throttle table.');
				show_error('The authentication security schema could not be updated.', 500);
			}
		}

		if ( ! $this->db->table_exists('auth_admin_lockout_restarts'))
		{
			$ok = $this->db->query("CREATE TABLE IF NOT EXISTS `auth_admin_lockout_restarts` (
				`binding_key` CHAR(64) NOT NULL PRIMARY KEY,
				`token_hash` CHAR(64) NULL DEFAULT NULL,
				`account_throttle_key` CHAR(64) NOT NULL,
				`ip_throttle_key` CHAR(64) NOT NULL,
				`expires_at` INTEGER UNSIGNED NOT NULL DEFAULT 0,
				UNIQUE KEY `idx_admin_lockout_restart_token` (`token_hash`),
				KEY `idx_admin_lockout_restart_expiry` (`expires_at`)
			) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
			if ( ! $ok && ! $this->db->table_exists('auth_admin_lockout_restarts'))
			{
				log_message('error', 'Could not create the administrator lockout-restart token table.');
				show_error('The authentication security schema could not be updated.', 500);
			}
		}

		if ( ! $this->db->table_exists('admin_trusted_devices'))
		{
			$ok = $this->db->query("CREATE TABLE IF NOT EXISTS `admin_trusted_devices` (
				`token_hash` CHAR(64) NOT NULL PRIMARY KEY,
				`user_id` INT UNSIGNED NOT NULL,
				`auth_version` INTEGER NOT NULL,
				`expires_at` INTEGER UNSIGNED NOT NULL,
				KEY `idx_admin_trusted_user` (`user_id`, `expires_at`)
			) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
			if ( ! $ok && ! $this->db->table_exists('admin_trusted_devices'))
			{
				log_message('error', 'Could not create the administrator trusted-device table.');
				show_error('The authentication security schema could not be updated.', 500);
			}
		}

		if ( ! $this->db->table_exists('resident_email_verifications'))
		{
			$ok = $this->db->query("CREATE TABLE IF NOT EXISTS `resident_email_verifications` (
				`user_id` INT UNSIGNED NOT NULL PRIMARY KEY,
				`token_hash` CHAR(64) NOT NULL UNIQUE,
				`expires_at` INTEGER UNSIGNED NOT NULL,
				`last_sent_at` INTEGER UNSIGNED NOT NULL,
				`window_started_at` INTEGER UNSIGNED NOT NULL,
				`send_count` TINYINT UNSIGNED NOT NULL DEFAULT 1,
				`attempt_count` TINYINT UNSIGNED NOT NULL DEFAULT 0,
				KEY `idx_resident_email_verification_expiry` (`expires_at`)
			) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
			if ( ! $ok && ! $this->db->table_exists('resident_email_verifications'))
			{
				log_message('error', 'Could not create the resident email-verification table.');
				show_error('The authentication security schema could not be updated.', 500);
			}
		}
		elseif ( ! $this->db->field_exists('attempt_count', 'resident_email_verifications'))
		{
			$ok = $this->db->query("ALTER TABLE `resident_email_verifications` ADD COLUMN `attempt_count` TINYINT UNSIGNED NOT NULL DEFAULT 0");
			if ( ! $ok && ! $this->db->field_exists('attempt_count', 'resident_email_verifications'))
			{
				log_message('error', 'Could not add the verification attempt counter to the resident email-verification table.');
				show_error('The authentication security schema could not be updated.', 500);
			}
		}

		if ( ! $this->db->table_exists('auth_resident_password_resets'))
		{
			$ok = $this->db->query("CREATE TABLE IF NOT EXISTS `auth_resident_password_resets` (
				`user_id` INT UNSIGNED NOT NULL PRIMARY KEY,
				`code_hash` CHAR(64) NOT NULL,
				`expires_at` INTEGER UNSIGNED NOT NULL,
				`attempt_count` TINYINT UNSIGNED NOT NULL DEFAULT 0,
				KEY `idx_resident_password_reset_expiry` (`expires_at`)
			) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
			if ( ! $ok && ! $this->db->table_exists('auth_resident_password_resets'))
			{
				log_message('error', 'Could not create the resident password-reset table.');
				show_error('The authentication security schema could not be updated.', 500);
			}
		}

		if ( ! $this->db->table_exists('auth_password_reset_throttles'))
		{
			$ok = $this->db->query("CREATE TABLE IF NOT EXISTS `auth_password_reset_throttles` (
				`throttle_key` CHAR(64) NOT NULL PRIMARY KEY,
				`attempt_count` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
				`window_started_at` INTEGER UNSIGNED NOT NULL,
				`last_sent_at` INTEGER UNSIGNED NOT NULL DEFAULT 0
			) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
			if ( ! $ok && ! $this->db->table_exists('auth_password_reset_throttles'))
			{
				log_message('error', 'Could not create the password-reset throttle table.');
				show_error('The authentication security schema could not be updated.', 500);
			}
		}

		if ( ! $this->db->table_exists('auth_admin_password_resets'))
		{
			$ok = $this->db->query("CREATE TABLE IF NOT EXISTS `auth_admin_password_resets` (
				`user_id` INT UNSIGNED NOT NULL PRIMARY KEY,
				`code_hash` CHAR(64) NOT NULL,
				`expires_at` INTEGER UNSIGNED NOT NULL,
				`attempt_count` TINYINT UNSIGNED NOT NULL DEFAULT 0,
				`account_throttle_key` CHAR(64) NOT NULL,
				`ip_throttle_key` CHAR(64) NOT NULL,
				`password_throttle_key` CHAR(64) NOT NULL,
				KEY `idx_admin_password_reset_expiry` (`expires_at`)
			) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
			if ( ! $ok && ! $this->db->table_exists('auth_admin_password_resets'))
			{
				log_message('error', 'Could not create the administrator password-reset table.');
				show_error('The authentication security schema could not be updated.', 500);
			}
		}
	}

	protected function admin_login_throttle_keys($username, $ip_address)
	{
		$key = (string) $this->config->item('encryption_key');
		$username = strtolower(trim(substr((string) $username, 0, 128)));
		$ip_address = trim((string) $ip_address);
		if (filter_var($ip_address, FILTER_VALIDATE_IP) === FALSE)
		{
			$ip_address = 'unknown';
		}

		return array(
			hash_hmac('sha256', 'account|' . $username . '|' . $ip_address, $key),
			hash_hmac('sha256', 'ip|' . $ip_address, $key),
		);
	}

	protected function admin_password_failure_key($username, $ip_address)
	{
		$key = (string) $this->config->item('encryption_key');
		$username = strtolower(trim(substr((string) $username, 0, 128)));
		$ip_address = trim((string) $ip_address);
		if (filter_var($ip_address, FILTER_VALIDATE_IP) === FALSE)
		{
			$ip_address = 'unknown';
		}

		return hash_hmac('sha256', 'password|' . $username . '|' . $ip_address, $key);
	}

	protected function admin_password_reset_code_hash($user_id, $code)
	{
		$key = (string) $this->config->item('encryption_key');
		if (strlen($key) < 32)
		{
			$this->password_reset_storage_error('The application encryption key is not configured strongly enough for administrator password-reset codes.');
		}

		return hash_hmac('sha256', 'admin-password-reset|' . (int) $user_id . '|' . $code, $key);
	}

	protected function admin_password_reset_throttle_keys($username, $ip_address)
	{
		$key = (string) $this->config->item('encryption_key');
		if (strlen($key) < 32)
		{
			$this->security_storage_error('The application encryption key is not configured strongly enough for administrator password-reset throttling.');
		}
		$username = strtolower(trim(substr((string) $username, 0, 64)));
		$ip_address = trim((string) $ip_address);
		if (filter_var($ip_address, FILTER_VALIDATE_IP) === FALSE)
		{
			$ip_address = 'unknown';
		}

		return array(
			array(
				'key' => hash_hmac('sha256', 'admin-password-reset-account|' . $username, $key),
				'limit' => 5,
				'cooldown' => 60,
			),
			array(
				'key' => hash_hmac('sha256', 'admin-password-reset-ip|' . $ip_address, $key),
				'limit' => 20,
				'cooldown' => 10,
			),
		);
	}

	protected function security_storage_error($detail)
	{
		log_message('error', $detail);
		show_error('The authentication security service is temporarily unavailable.', 500);
	}

	protected function admin_lockout_restart_storage_error($detail)
	{
		$this->db->trans_rollback();
		$this->security_storage_error($detail);
	}
}
