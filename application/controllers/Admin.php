<?php
defined('BASEPATH') OR exit('No direct script access allowed');

#[\AllowDynamicProperties]
class Admin extends CI_Controller {

	protected const ADMIN_TRUST_COOKIE = 'daguitan_admin_trust';
	protected $nav = array(
		'dashboard'     => array('label' => 'Dashboard', 'href' => 'admin'),
		'live'          => array('label' => 'Live Monitoring', 'href' => 'admin/live'),
		'analytics'     => array('label' => 'Analytics', 'href' => 'admin/analytics'),
		'history'       => array('label' => 'Monitoring History', 'href' => 'admin/history'),
		'alerts'        => array('label' => 'Flood Alerts', 'href' => 'admin/alerts'),
		'sensors'       => array('label' => 'Sensor Status', 'href' => 'admin/sensors'),
		'announcements' => array('label' => 'Announcements', 'href' => 'admin/announcements'),
		'community_reports' => array('label' => 'Community Reports', 'href' => 'admin/community-reports'),
		'evacuation'    => array('label' => 'Evacuation Centers', 'href' => 'admin/evacuation'),
		'hazards'       => array('label' => 'Hazard Map Pins', 'href' => 'admin/hazards'),
		'sms'          => array('label' => 'SMS Broadcast', 'href' => 'admin/sms'),
		'residents'     => array('label' => 'Residents', 'href' => 'admin/residents'),
		'family_plans'  => array('label' => 'Shared Family Plans', 'href' => 'admin/family-plans'),
		'reports'       => array('label' => 'Reports', 'href' => 'admin/reports'),
		'settings'      => array('label' => 'Settings', 'href' => 'admin/settings'),
	);

	public function __construct()
	{
		parent::__construct();
		$this->load->helper(array('url', 'form'));
		$this->load->helper('auth_session');
		maintain_admin_session($this);
		$this->load->model('Auth_model');
	}

	public function index()
	{
		if ($this->session->userdata('auth_role') === 'admin')
		{
			return $this->dashboard();
		}
		return $this->login_form();
	}

	protected function login_form()
	{
		$error = '';
		$notice = '';
		$username = '';
		$login_locked = FALSE;
		$this->load->model('Monitor_model');
		$station_health = $this->Monitor_model->station_health();
		$challenge = $this->session->userdata('admin_email_challenge');
		if ( ! is_array($challenge))
		{
			$challenge = NULL;
		}

		if ($this->input->method(TRUE) === 'POST')
		{
			if ($this->input->post('cancel_email_challenge') !== NULL)
			{
				$this->session->unset_userdata('admin_email_challenge');
				$challenge = NULL;
			}
			elseif ($this->input->post('request_admin_lockout_restart') !== NULL)
			{
				$posted_username = $this->input->post('username');
				$username = is_string($posted_username) ? trim($posted_username) : '';
				$ip_address = $this->input->ip_address();
				$blocked_seconds = $this->Auth_model->admin_login_block_seconds($username, $ip_address);

				if ($blocked_seconds > 0)
				{
					$login_locked = TRUE;
					$this->session->unset_userdata('admin_email_challenge');
					$challenge = NULL;
					$issued = $this->Auth_model->issue_admin_lockout_restart_token($username, $ip_address);
					if ( ! empty($issued['issued']) && ! empty($issued['token']))
					{
						$recipient = $this->config->item('admin_mfa_email', 'auth');
						$smtp = $this->config->item('admin_mfa_smtp', 'auth');
						if ($this->send_admin_lockout_restart_link($recipient, $issued['token'], $smtp))
						{
							$notice = 'A confirmation link was sent to the configured administrator security email. Confirm it to restart the full 15-minute sign-in wait. The link expires in 10 minutes.';
						}
						else
						{
							$this->Auth_model->revoke_admin_lockout_restart_token($issued['token']);
							log_message('error', 'Administrator lockout-restart email could not be sent. Check SMTP configuration.');
							$error = 'The recovery email could not be sent. Please wait for the sign-in lockout to expire or contact the system administrator.';
						}
					}
					elseif ( ! empty($issued['throttled']))
					{
						$error = 'A recovery link was recently requested. Check the configured administrator security email, or wait for the sign-in lockout to expire.';
					}
					else
					{
						$error = 'A recovery link is unavailable right now. Please wait for the sign-in lockout to expire or contact the system administrator.';
					}
				}
				else
				{
					$error = 'The sign-in lockout is no longer active. Try signing in again.';
				}
			}
			elseif ($challenge)
			{
				$ip_address = $this->input->ip_address();
				$login_name = isset($challenge['username']) ? (string) $challenge['username'] : '';
				$blocked_seconds = $this->Auth_model->admin_login_block_seconds($login_name, $ip_address);
				$posted_code = $this->input->post('email_code');
				$email_code = is_string($posted_code) ? trim($posted_code) : '';

				if ($blocked_seconds > 0)
				{
					$login_locked = TRUE;
					$wait_minutes = max(1, (int) ceil($blocked_seconds / 60));
					$error = 'Too many sign-in attempts. Please wait ' . $wait_minutes . ' minute' . ($wait_minutes === 1 ? '' : 's') . ' and try again.';
				}
				else
				{
					$challenge_active = isset($challenge['user_id'], $challenge['code_hash'], $challenge['expires_at'], $challenge['attempts'], $challenge['auth_version'])
						&& (int) $challenge['expires_at'] >= time()
						&& (int) $challenge['attempts'] < 5;
					$user = $challenge_active
						? $this->Auth_model->find_admin_for_email_challenge($challenge['user_id'])
						: NULL;
					$valid_code = $challenge_active
						&& preg_match('/^\d{6}$/', $email_code)
						&& hash_equals(
							(string) $challenge['code_hash'],
							hash_hmac('sha256', $email_code, (string) $this->config->item('encryption_key'))
						);

					if ( ! $challenge_active || ! $user || (int) $user['admin_auth_version'] !== (int) $challenge['auth_version'])
					{
						$this->session->unset_userdata('admin_email_challenge');
						$challenge = NULL;
						$error = 'The verification session expired. Sign in again.';
					}
					elseif ($valid_code)
					{
						$this->session->unset_userdata('admin_email_challenge');
						$this->finish_admin_login($user, $login_name, $ip_address);
						return;
					}
					else
					{
						$challenge['attempts'] = (int) $challenge['attempts'] + 1;
						if ($challenge['attempts'] >= 5)
						{
							$this->session->unset_userdata('admin_email_challenge');
							$challenge = NULL;
						}
						else
						{
							$this->session->set_userdata('admin_email_challenge', $challenge);
						}
						$this->Auth_model->record_admin_login_failure($login_name, $ip_address);
						$error = $challenge
							? 'That code is invalid. Check your email and try again.'
							: 'Too many incorrect codes. Sign in again to request a new code.';
					}
				}
			}
			else
			{
				$posted_username = $this->input->post('username');
				$posted_password = $this->input->post('password');
				$username = is_string($posted_username) ? trim($posted_username) : '';
				$password = is_string($posted_password) ? $posted_password : '';
				$ip_address = $this->input->ip_address();
				$blocked_seconds = $this->Auth_model->admin_login_block_seconds($username, $ip_address);

				if ($blocked_seconds > 0)
				{
					$login_locked = TRUE;
					$wait_minutes = max(1, (int) ceil($blocked_seconds / 60));
					$error = 'Too many sign-in attempts. Please wait ' . $wait_minutes . ' minute' . ($wait_minutes === 1 ? '' : 's') . ' and try again.';
				}
				else
				{
					$user = ($username !== '' && $password !== '' && strlen($username) <= 64 && strlen($password) <= 1024)
						? $this->Auth_model->verify($username, $password)
						: NULL;
					$valid_admin = $user
						&& $user['role'] === 'admin'
						&& $this->Auth_model->admin_password_is_initialized($user);

					if ( ! $valid_admin)
					{
						$this->Auth_model->record_admin_login_failure($username, $ip_address);
						$require_email_code_next_login = $this->Auth_model->record_admin_password_failure($username, $ip_address);
						if ($require_email_code_next_login)
						{
							if ($this->Auth_model->revoke_admin_trusted_devices_for_username($username))
							{
								$this->clear_admin_trusted_device_cookie();
							}
						}
						$error = $require_email_code_next_login
							? 'Unable to sign in. After three incorrect attempts, email verification is required after your next valid password.'
							: 'Unable to sign in. Check your username and password.';
					}
					else
					{
						$require_email_code = $this->Auth_model->admin_password_failures_require_email_code(
							$username,
							$ip_address
						);
						if ( ! $require_email_code)
						{
							$this->finish_admin_login($user, $username, $ip_address);
							return;
						}

						$code = (string) random_int(100000, 999999);
						$mail_config = $this->config->item('admin_mfa_smtp', 'auth');
						$recipient = $this->config->item('admin_mfa_email', 'auth');
						$sent = $this->send_admin_email_code($recipient, $code, $mail_config);
						if ( ! $sent)
						{
							log_message('error', 'Administrator email verification could not be sent. Check SMTP configuration.');
							$error = 'Could not send the verification email. Please contact the system administrator.';
						}
						else
						{
							$challenge = array(
								'user_id' => (int) $user['id'],
								'username' => $user['username'],
								'code_hash' => hash_hmac('sha256', $code, (string) $this->config->item('encryption_key')),
								'expires_at' => time() + 300,
								'attempts' => 0,
								'auth_version' => (int) $user['admin_auth_version'],
							);
							$this->session->set_userdata('admin_email_challenge', $challenge);
							$challenge = $this->session->userdata('admin_email_challenge');
						}
					}
				}
			}
		}

		$base = rtrim(base_url(), '/');
		$this->load->view('auth/admin_login', array(
			'base_url'   => $base . '/',
			'asset_url'  => $base . '/assets/',
			'page_title' => 'Administrator Sign in',
			'error'      => $error,
			'notice'     => $notice,
			'username'   => $username,
			'login_locked' => $login_locked,
			'email_challenge_username' => $challenge && isset($challenge['username']) ? (string) $challenge['username'] : '',
			'email_challenge_active' => (bool) $challenge,
			'station_health' => $station_health,
		));
	}

	public function forgot_password()
	{
		$this->output->set_header('Cache-Control: no-store, private');
		$this->output->set_header('Referrer-Policy: no-referrer');
		if ($this->session->userdata('auth_role') === 'admin')
		{
			redirect('admin');
			return;
		}
		if ( ! in_array($this->input->method(TRUE), array('GET', 'POST'), TRUE))
		{
			show_404();
			return;
		}

		$posted_username = $this->input->post('username');
		$username = is_string($posted_username) ? trim($posted_username) : '';
		$error = '';
		$notice = '';
		if ($this->input->method(TRUE) === 'POST')
		{
			if ($username === '' || strlen($username) > 64)
			{
				$error = 'Enter the administrator username associated with the account.';
			}
			else
			{
				$issued = $this->Auth_model->issue_admin_password_reset_code(
					$username,
					(string) $this->input->ip_address()
				);
				if ( ! empty($issued['issued']) && ! empty($issued['code']))
				{
					$smtp = $this->config->item('admin_mfa_smtp', 'auth');
					$recipient = $this->config->item('admin_mfa_email', 'auth');
					if ( ! $this->send_admin_email_code($recipient, $issued['code'], $smtp, 'password_reset'))
					{
						log_message('error', 'Administrator password-reset email delivery was not confirmed. The code remains available in case the message was delivered.');
					}
				}

				$notice = 'If the username belongs to an administrator account, a six-digit reset code will be sent to the configured administrator security email when delivery is available. It expires in 10 minutes. If you request another code, use the newest one.';
			}
		}

		$this->load->view('auth/admin_password_reset', array(
			'asset_url' => rtrim(base_url(), '/') . '/assets/',
			'username' => $username,
			'code' => '',
			'error' => $error,
			'notice' => $notice,
			'success' => '',
			'show_reset_form' => $notice !== '',
		));
	}

	public function reset_password()
	{
		$this->output->set_header('Cache-Control: no-store, private');
		$this->output->set_header('Referrer-Policy: no-referrer');
		if ($this->input->method(TRUE) !== 'POST')
		{
			redirect('admin/forgot-password');
			return;
		}
		if ($this->session->userdata('auth_role') === 'admin')
		{
			redirect('admin');
			return;
		}

		$posted_username = $this->input->post('username');
		$posted_code = $this->input->post('code');
		$password = $this->input->post('password');
		$confirmation = $this->input->post('confirm_password');
		$username = is_string($posted_username) ? trim($posted_username) : '';
		$code = is_string($posted_code) ? trim($posted_code) : '';
		$error = '';
		$success = '';

		if ($username === '' || strlen($username) > 64)
		{
			$error = 'Enter the administrator username associated with the reset code.';
		}
		elseif ( ! preg_match('/^\d{6}$/', $code))
		{
			$error = 'Enter the six-digit code sent to the administrator security email.';
		}
		elseif ( ! is_string($password) || strlen($password) < 15 || strlen($password) > 72)
		{
			$error = 'The new password must be 15–72 bytes long.';
		}
		elseif ( ! is_string($confirmation) || ! hash_equals($password, $confirmation))
		{
			$error = 'The password confirmation does not match.';
		}
		else
		{
			$result = $this->Auth_model->reset_admin_password_with_code($username, $code, $password);
			$status = isset($result['status']) ? $result['status'] : '';
			if ($status === 'reset')
			{
				$success = 'Your administrator password has been changed. Sign in with your new password.';
			}
			else
			{
				$messages = array(
					'expired' => 'That code has expired. Request a new reset code.',
					'too_many_attempts' => 'Too many incorrect attempts. Request a new reset code.',
					'invalid_code' => 'That username and code could not be verified. Use the administrator sign-in username and the newest code; requesting another code replaces the previous one.',
					'invalid_input' => 'Check the username, code, and password requirements, then try again.',
				);
				$error = isset($messages[$status]) ? $messages[$status] : 'Could not change the password. Please try again.';
			}
		}

		$this->load->view('auth/admin_password_reset', array(
			'asset_url' => rtrim(base_url(), '/') . '/assets/',
			'username' => $username,
			'code' => $code,
			'error' => $error,
			'notice' => '',
			'success' => $success,
			'show_reset_form' => $success === '',
		));
	}

	public function restart_login($token = '')
	{
		$this->output->set_header('Cache-Control: no-store, private');
		$this->output->set_header('Referrer-Policy: no-referrer');
		$token = is_string($token) ? strtolower($token) : '';
		$state = 'invalid';

		if ($this->input->method(TRUE) === 'GET')
		{
			if ($this->Auth_model->admin_lockout_restart_token_is_valid($token))
			{
				$state = 'confirm';
			}
		}
		elseif ($this->input->method(TRUE) === 'POST')
		{
			if ($this->Auth_model->consume_admin_lockout_restart_token($token))
			{
				$state = 'restarted';
			}
		}
		else
		{
			show_404();
			return;
		}

		$this->load->view('auth/admin_lockout_restart', array(
			'asset_url' => rtrim(base_url(), '/') . '/assets/',
			'state' => $state,
			'token' => $state === 'confirm' ? $token : '',
		));
	}

	protected function send_admin_lockout_restart_link($recipient, $token, $smtp)
	{
		if ( ! is_string($recipient) || ! filter_var($recipient, FILTER_VALIDATE_EMAIL)
			|| ! is_string($token) || ! preg_match('/^[a-f0-9]{64}$/', $token)
			|| ! is_array($smtp) || empty($smtp['host']) || empty($smtp['user'])
			|| empty($smtp['password']) || empty($smtp['port']))
		{
			return FALSE;
		}

		$confirmation_url = site_url('admin/restart-login/' . $token);
		$this->load->library('email');
		$this->email->initialize(array(
			'protocol' => 'smtp',
			'smtp_host' => $smtp['host'],
			'smtp_port' => (int) $smtp['port'],
			'smtp_user' => $smtp['user'],
			'smtp_pass' => $smtp['password'],
			'smtp_crypto' => 'tls',
			'smtp_timeout' => 15,
			'mailtype' => 'html',
			'charset' => 'utf-8',
			'newline' => "\r\n",
			'crlf' => "\r\n",
		));
		$this->email->from($smtp['user'], 'Daguitan Flood Monitor');
		$this->email->to($recipient);
		$this->email->subject('Confirm administrator sign-in wait restart');
		$this->email->set_alt_message(
			"A request was made to restart the administrator sign-in wait.\n\n"
			. "Open this link and confirm the request: " . $confirmation_url
			. "\n\nThe confirmation link expires in 10 minutes. Confirming it restarts the full 15-minute wait; it does not unlock sign-in immediately."
			. "\n\nIf you did not request this, ignore this email."
		);
		$this->email->message($this->load->view('emails/admin_lockout_restart', array(
			'confirmation_url' => $confirmation_url,
		), TRUE));

		return $this->email->send();
	}

	protected function send_admin_email_code($recipient, $code, $smtp, $purpose = 'signin')
	{
		if ( ! is_string($recipient) || ! filter_var($recipient, FILTER_VALIDATE_EMAIL)
			|| ! is_array($smtp) || empty($smtp['host']) || empty($smtp['user']) || empty($smtp['password'])
			|| empty($smtp['port']))
		{
			return FALSE;
		}

		$this->load->library('email');
		$this->email->initialize(array(
			'protocol' => 'smtp',
			'smtp_host' => $smtp['host'],
			'smtp_port' => (int) $smtp['port'],
			'smtp_user' => $smtp['user'],
			'smtp_pass' => $smtp['password'],
			'smtp_crypto' => 'tls',
			'smtp_timeout' => 15,
			'mailtype' => 'html',
			'charset' => 'utf-8',
			'newline' => "\r\n",
			'crlf' => "\r\n",
		));
		$this->email->from($smtp['user'], 'Daguitan Flood Monitor');
		$this->email->to($recipient);
		$is_password_reset = $purpose === 'password_reset';
		$expiry_notice = $is_password_reset
			? 'This code expires in 10 minutes.'
			: 'This code expires in 5 minutes.';
		$this->email->subject($is_password_reset
			? 'Your MDRRMO administrator password-reset code'
			: 'Your MDRRMO administrator sign-in code');
		$this->email->set_alt_message(
			"Your administrator " . ($is_password_reset ? 'password-reset' : 'sign-in') . " code is: " . $code
			. "\n\nEnter this code on the administrator " . ($is_password_reset ? 'password reset' : 'sign-in') . " page. "
			. ($is_password_reset ? 'It expires in 10 minutes.' : 'It expires in 5 minutes.')
			. "\n\nNever share this code. If you did not request it, you can ignore this email."
		);
		$this->email->message($this->load->view('emails/security_code', array(
			'eyebrow' => $is_password_reset ? 'Administrator password recovery' : 'Administrator security check',
			'heading' => $is_password_reset ? 'Reset your password' : 'Your sign-in code',
			'intro' => $is_password_reset
				? 'Enter this code on the administrator password-reset page to choose a new password.'
				: 'Enter this code on the administrator sign-in page to continue.',
			'code' => $code,
			'expiry_notice' => $expiry_notice,
			'expiry_detail' => $is_password_reset
				? 'If it expires, return to administrator sign-in and request a new reset code.'
				: 'If it expires, return to sign-in and request a new one.',
			'closing_note' => $is_password_reset
				? 'If you did not request a password change, you can ignore this email. No action is needed.'
				: 'If you did not try to sign in, you can ignore this email. No action is needed.',
		), TRUE));

		return $this->email->send();
	}

	protected function finish_admin_login($user, $username, $ip_address)
	{
		$this->Auth_model->record_login($user);
		$this->Auth_model->clear_admin_login_failures($username, $ip_address);
		$this->session->sess_regenerate(TRUE);
		if ( ! empty($user['last_login_at']))
		{
			$this->session->set_flashdata('admin_login_notice', 'Last successful sign-in: ' . date('M j, Y g:i A', strtotime($user['last_login_at'])));
		}
		$this->session->set_userdata(array(
			'auth_user'  => $user['username'],
			'auth_name'  => $user['name'],
			'auth_role'  => $user['role'],
			'auth_phone' => isset($user['phone']) ? $user['phone'] : '',
			'auth_uid'   => isset($user['record_uid']) ? $user['record_uid'] : '',
			'auth_id'    => isset($user['id']) ? (int) $user['id'] : 0,
			'admin_auth_version' => (int) $user['admin_auth_version'],
			'auth_last_activity' => time(),
		));
		redirect('admin');
	}

	protected function clear_admin_trusted_device_cookie()
	{
		setcookie(self::ADMIN_TRUST_COOKIE, '', $this->admin_trusted_cookie_options(time() - 3600));
		unset($_COOKIE[self::ADMIN_TRUST_COOKIE]);
	}

	protected function admin_trusted_cookie_options($expires)
	{
		$path = parse_url(base_url(), PHP_URL_PATH);
		$path = is_string($path) && $path !== '' ? rtrim($path, '/') : '';
		$path = $path === '' ? '/' : $path . '/';

		return array(
			'expires' => (int) $expires,
			'path' => $path,
			'secure' => (bool) $this->config->item('cookie_secure'),
			'httponly' => TRUE,
			'samesite' => 'Lax',
		);
	}

	public function dashboard()
	{
		$this->require_admin();
		$this->load->model('Admin_portal_model');
		$ctx = $this->Admin_portal_model->portal_context();
		$this->Admin_portal_model->sync_alerts_from_monitor($ctx['monitor'], $this->session->userdata('auth_user'));
		$analytics_view = $this->dashboard_analytics_data($ctx);

		$this->render('dashboard', array(
			'page_title'   => 'Admin Dashboard',
			'page_heading' => 'Operations overview',
			'page_lede'    => 'Real-time Daguitan Bridge telemetry, threshold-based warnings, and station health for MDRRMO Dulag.',
			'chart'        => $this->Admin_portal_model->chart_series(80),
			'history'      => $this->Admin_portal_model->history_table(5),
			'snapshot'     => $this->Admin_portal_model->dashboard_snapshot(),
			'recent_logins'=> $this->Admin_portal_model->list_recent_logins(5),
			'sync_notice'  => $this->session->flashdata('sync_notice'),
		) + $analytics_view + $ctx);
	}

	public function live()
	{
		$this->require_admin();
		$this->load->model('Admin_portal_model');
		$ctx = $this->Admin_portal_model->portal_context();
		$now = time();
		$chart = $this->Admin_portal_model->live_chart_series($now - 86400, $now, 1440);
		$chart['start_ts'] = $now - 86400;
		$chart['end_ts'] = $now;
		$chart['max_points'] = 2000;
		$live_summaries = array();
		$periods = array(
			'15m' => array('seconds' => 900, 'label' => 'Last 15 minutes'),
			'30m' => array('seconds' => 1800, 'label' => 'Last 30 minutes'),
			'60m' => array('seconds' => 3600, 'label' => 'Last 60 minutes'),
			'24h' => array('seconds' => 86400, 'label' => 'Last 24 hours'),
		);
		foreach ($periods as $key => $period)
		{
			$period_start = $now - $period['seconds'];
			$summary = $this->Admin_portal_model->analytics_summary($period_start, $now);
			$previous = NULL;
			$rates = array();
			foreach ($chart['points'] as $point)
			{
				if ((int) $point['ts'] < $period_start)
				{
					continue;
				}
				if ($previous !== NULL)
				{
					$elapsed = (int) $point['ts'] - (int) $previous['ts'];
					if ($elapsed > 0 && $elapsed <= max(120, (int) $chart['step_seconds'] * 2))
					{
						$rates[] = max(0, (((float) $point['water_level_cm'] - (float) $previous['water_level_cm'])) / ($elapsed / 60));
					}
				}
				$previous = $point;
			}
			$summary['peak_rise_cm_min'] = empty($rates) ? NULL : round(max($rates), 2);
			$summary['label'] = $period['label'];
			$live_summaries[$key] = $summary;
		}
		$this->render('live', array(
			'page_title'   => 'Live Flood Monitoring',
			'page_heading' => 'Live Flood Monitoring',
			'page_lede'    => 'Real-time water-level monitoring and flood condition assessment at Daguitan Bridge, Dulag, Leyte.',
			'chart'        => $chart,
			'live_summaries' => $live_summaries,
			'live_periods' => $periods,
		) + $ctx);
	}

	public function history()
	{
		$this->require_admin();
		$this->load->model('Admin_portal_model');
		$ctx = $this->Admin_portal_model->portal_context();
		$filters = array(
			'warning'   => trim((string) $this->input->get('warning')),
			'date_from' => $this->input->get('date_from') ? strtotime($this->input->get('date_from')) : NULL,
			'date_to'   => $this->input->get('date_to') ? strtotime($this->input->get('date_to') . ' 23:59:59') : NULL,
		);
		$history_rows = $this->Admin_portal_model->history_table(500, $filters);
		$this->render('history', array(
			'page_title'   => 'Monitoring History',
			'page_heading' => 'Monitoring history',
			'page_lede'    => 'Stored ultrasonic readings with trend, rate of rise, and threshold classification.',
			'history_rows' => $history_rows,
			'history_count'=> count($history_rows),
			'history_chart'=> $this->Admin_portal_model->history_chart_series(),
			'filters'      => $filters,
			'filter_date_from' => $this->input->get('date_from'),
			'filter_date_to'   => $this->input->get('date_to'),
		) + $ctx);
	}

	public function alerts()
	{
		$this->require_admin();
		$this->load->model('Admin_portal_model');
		$ctx = $this->Admin_portal_model->portal_context();
		$this->Admin_portal_model->sync_alerts_from_monitor($ctx['monitor'], $this->session->userdata('auth_user'));
		$this->render('alerts', array(
			'page_title'   => 'Flood Alerts',
			'page_heading' => 'Flood alerts',
			'page_lede'    => 'Threshold-based warnings (not AI predictions). Acknowledge alerts after MDRRMO review.',
			'alerts'       => $this->Admin_portal_model->list_alerts(),
			'sync_notice'  => $this->session->flashdata('sync_notice'),
		) + $ctx);
	}

	public function alert_acknowledge($id = 0)
	{
		$this->require_admin();
		$this->load->model('Admin_portal_model');
		$this->Admin_portal_model->acknowledge_alert((int) $id, (string) $this->session->userdata('auth_user'));
		$this->set_admin_notice('Alert acknowledged.', 'success');
		redirect('admin/alerts');
	}

	public function alert_acknowledge_all()
	{
		$this->require_admin();
		if ($this->input->method(TRUE) !== 'POST')
		{
			redirect('admin/alerts');
			return;
		}
		$this->load->model('Admin_portal_model');
		$n = $this->Admin_portal_model->acknowledge_all_alerts((string) $this->session->userdata('auth_user'));
		$this->set_admin_notice(
			$n > 0 ? $n . ' alert(s) acknowledged.' : 'No active alerts to acknowledge.',
			$n > 0 ? 'success' : 'info'
		);
		redirect('admin/alerts');
	}

	public function analytics()
	{
		$this->require_admin();
		$this->load->model('Admin_portal_model');
		$ctx = $this->Admin_portal_model->portal_context();

		$this->render('analytics', array(
			'page_title'   => 'Admin Analytics',
			'page_heading' => 'Analytics',
			'page_lede'    => '',
		) + $this->dashboard_analytics_data($ctx) + $ctx);
	}

	public function analytics_chart_export()
	{
		$this->require_admin();
		$chart_raw = $this->input->get('chart', TRUE);
		$format_raw = $this->input->get('format', TRUE);
		$chart = is_scalar($chart_raw) ? trim((string) $chart_raw) : '';
		$format = is_scalar($format_raw) ? trim((string) $format_raw) : '';
		if ( ! in_array($chart, array('water', 'rainfall', 'trend', 'alerts', 'sensor', 'reports'), TRUE)
			|| ! in_array($format, array('csv', 'pdf'), TRUE))
		{
			show_error('Choose a valid analytics chart export format.', 400);
			return;
		}

		$this->load->model('Admin_portal_model');
		$ctx = $this->Admin_portal_model->portal_context();
		$export = $this->dashboard_analytics_data($ctx, $chart === 'rainfall');
		$definition = $this->analytics_chart_export_definition($chart, $export['analytics_data']);
		$period = $export['analytics_range_label'] . ' (' . $export['analytics_range_from'] . ' through ' . $export['analytics_range_to'] . ')';
		$options = $this->report_options('ANALYTICS-CHART', $period, 'Chart: ' . $definition['title']);

		if ($format === 'csv')
		{
			$metadata_columns = array('report_reference', 'generated_at', 'generated_by', 'reporting_period');
			$columns = array_merge($metadata_columns, array_keys($definition['csv_fields']));
			$csv_rows = array();
			foreach ($definition['rows'] as $row)
			{
				$csv_rows[] = $this->report_csv_row($columns, array(
					'report_reference' => $options['reference'],
					'generated_at' => $options['generated_at'],
					'generated_by' => $options['generated_by'],
					'reporting_period' => $period,
				), array_intersect_key($row, $definition['csv_fields']));
			}
			$filename = 'dulag-analytics-' . $chart . '-' . $export['analytics_range'] . '-generated-' . date('Y-m-d') . '.csv';
			$this->report_csv_download($filename, $columns, $csv_rows);
			return;
		}

		$options['green_threshold'] = $export['analytics_data']['thresholds']['green'];
		$options['yellow_threshold'] = $export['analytics_data']['thresholds']['yellow'];
		$options['red_threshold'] = $export['analytics_data']['thresholds']['red'];
		$this->load->library('Analytics_chart_report_pdf');
		$pdf = $this->analytics_chart_report_pdf->render($definition, $options);
		$filename = 'dulag-analytics-' . $chart . '-' . $export['analytics_range'] . '-generated-' . date('Y-m-d') . '.pdf';
		$this->output
			->set_header('Content-Type: application/pdf')
			->set_header('Content-Disposition: attachment; filename="' . $filename . '"')
			->set_header('Cache-Control: private, no-store, max-age=0')
			->set_header('X-Content-Type-Options: nosniff')
			->set_output($pdf);
	}

	protected function analytics_chart_export_definition($chart, $analytics_data)
	{
		$definitions = array(
			'water' => array(
				'title' => 'Water level history and thresholds',
				'description' => 'Bucket-average water levels from the sensor database. Threshold guides use configured levels.',
				'unit' => 'cm', 'plot_type' => 'line', 'data_key' => 'water',
				'csv_fields' => array('timestamp' => TRUE, 'average_level_cm' => TRUE, 'minimum_level_cm' => TRUE, 'maximum_level_cm' => TRUE, 'readings' => TRUE),
				'columns' => array(
					array('field' => 'timestamp', 'label' => 'Date and time', 'width' => 145),
					array('field' => 'average_level_cm', 'label' => 'Average (cm)', 'width' => 120),
					array('field' => 'minimum_level_cm', 'label' => 'Minimum (cm)', 'width' => 120),
					array('field' => 'maximum_level_cm', 'label' => 'Maximum (cm)', 'width' => 120),
					array('field' => 'readings', 'label' => 'Readings', 'width' => 90),
				),
			),
			'rainfall' => array(
				'title' => 'Rainfall monitoring',
				'description' => 'Daily precipitation totals from Open-Meteo, separate from river sensor readings.',
				'unit' => 'mm', 'plot_type' => 'bar', 'data_key' => 'rainfall',
				'csv_fields' => array('date' => TRUE, 'precipitation_mm' => TRUE),
				'columns' => array(
					array('field' => 'date', 'label' => 'Date', 'width' => 150),
					array('field' => 'precipitation_mm', 'label' => 'Precipitation (mm)', 'width' => 160),
				),
			),
			'trend' => array(
				'title' => 'Water level change between intervals',
				'description' => 'Rate derived from consecutive bucket-average readings; positive values indicate rising levels.',
				'unit' => 'cm/min', 'plot_type' => 'diverging', 'data_key' => 'trend',
				'csv_fields' => array('timestamp' => TRUE, 'rate_cm_min' => TRUE),
				'columns' => array(
					array('field' => 'timestamp', 'label' => 'Date and time', 'width' => 180),
					array('field' => 'rate_cm_min', 'label' => 'Rate (cm/min)', 'width' => 150),
				),
			),
			'alerts' => array(
				'title' => 'Flood alert distribution',
				'description' => 'Stored flood alerts grouped by warning severity during the selected reporting period.',
				'unit' => 'alerts', 'plot_type' => 'distribution', 'data_key' => 'alerts',
				'csv_fields' => array('warning_level' => TRUE, 'alert_count' => TRUE),
				'columns' => array(
					array('field' => 'warning_level', 'label' => 'Warning level', 'width' => 240),
					array('field' => 'alert_count', 'label' => 'Alerts', 'width' => 120),
				),
			),
			'sensor' => array(
				'title' => 'Sensor readings received per interval',
				'description' => 'Stored sensor packets received in each bucket; this is not an estimate of network uptime.',
				'unit' => 'readings', 'plot_type' => 'bar', 'data_key' => 'sensor',
				'csv_fields' => array('timestamp' => TRUE, 'readings' => TRUE),
				'columns' => array(
					array('field' => 'timestamp', 'label' => 'Date and time', 'width' => 180),
					array('field' => 'readings', 'label' => 'Sensor readings', 'width' => 150),
				),
			),
			'reports' => array(
				'title' => 'Community report status',
				'description' => 'Resident-submitted reports grouped by their current stored status.',
				'unit' => 'reports', 'plot_type' => 'distribution', 'data_key' => 'reports',
				'csv_fields' => array('status' => TRUE, 'report_count' => TRUE),
				'columns' => array(
					array('field' => 'status', 'label' => 'Report status', 'width' => 240),
					array('field' => 'report_count', 'label' => 'Reports', 'width' => 120),
				),
			),
		);
		$definition = $definitions[$chart];
		$data_key = $definition['data_key'];
		$series = isset($analytics_data[$data_key]) && is_array($analytics_data[$data_key])
			? $analytics_data[$data_key]
			: array();
		$definition['rows'] = array();
		if (empty($series['available']))
		{
			$definition['empty_message'] = 'Data is unavailable for this chart.';
			return $definition;
		}

		if ($chart === 'alerts' || $chart === 'reports')
		{
			$counts = isset($series['counts']) && is_array($series['counts']) ? $series['counts'] : array();
			$labels = $chart === 'alerts'
				? array('green' => 'ALERT LEVEL 1', 'yellow' => 'Alert Level 2', 'red' => 'Alert Level 3')
				: array('received' => 'Received', 'reviewing' => 'Reviewing', 'action_taken' => 'Action taken', 'resolved' => 'Resolved');
			$value_field = $chart === 'alerts' ? 'alert_count' : 'report_count';
			$label_field = $chart === 'alerts' ? 'warning_level' : 'status';
			foreach ($labels as $key => $label)
			{
				$count = isset($counts[$key]) && is_numeric($counts[$key]) ? (int) $counts[$key] : 0;
				$definition['rows'][] = array('label' => $label, 'value' => $count, $label_field => $label, $value_field => $count);
			}
			$definition['empty_message'] = 'No distribution records are available for this period.';
			return $definition;
		}

		$points = isset($series['points']) && is_array($series['points']) ? $series['points'] : array();
		$timezone = new DateTimeZone('Asia/Manila');
		foreach ($points as $point)
		{
			if ( ! is_array($point) || ! isset($point['ts']) || ! is_numeric($point['ts']))
			{
				continue;
			}
			$date = (new DateTimeImmutable('@' . (int) $point['ts']))->setTimezone($timezone);
			$timestamp = $date->format($chart === 'rainfall' ? 'Y-m-d' : 'Y-m-d H:i:s');
			if ($chart === 'water' && isset($point['avg_level_cm']) && is_numeric($point['avg_level_cm']))
			{
				$average = (float) $point['avg_level_cm'];
				$definition['rows'][] = array(
					'label' => $timestamp, 'value' => $average, 'timestamp' => $timestamp,
					'average_level_cm' => number_format($average, 2, '.', ''),
					'minimum_level_cm' => isset($point['min_level_cm']) ? number_format((float) $point['min_level_cm'], 2, '.', '') : '',
					'maximum_level_cm' => isset($point['max_level_cm']) ? number_format((float) $point['max_level_cm'], 2, '.', '') : '',
					'readings' => isset($point['readings']) ? (int) $point['readings'] : 0,
				);
			}
			elseif ($chart === 'rainfall' && isset($point['precipitation_mm']) && is_numeric($point['precipitation_mm']))
			{
				$value = (float) $point['precipitation_mm'];
				$definition['rows'][] = array('label' => $timestamp, 'value' => $value, 'date' => $timestamp, 'precipitation_mm' => number_format($value, 1, '.', ''));
			}
			elseif ($chart === 'trend')
			{
				$rate = isset($point['rate_cm_min']) && is_numeric($point['rate_cm_min']) ? (float) $point['rate_cm_min'] : NULL;
				$definition['rows'][] = array('label' => $timestamp, 'value' => $rate, 'timestamp' => $timestamp, 'rate_cm_min' => $rate === NULL ? '' : number_format($rate, 3, '.', ''));
			}
			elseif ($chart === 'sensor' && isset($point['readings']) && is_numeric($point['readings']))
			{
				$count = (int) $point['readings'];
				$definition['rows'][] = array('label' => $timestamp, 'value' => $count, 'timestamp' => $timestamp, 'readings' => $count);
			}
		}
		$definition['empty_message'] = 'No records are available for this period.';
		return $definition;
	}

	protected function dashboard_analytics_data($ctx, $include_rainfall = TRUE)
	{
		$this->load->model('Monitor_model');
		$timezone = new DateTimeZone('Asia/Manila');
		$today = new DateTimeImmutable('today', $timezone);
		$now = time();
		$range = (string) $this->input->get('range', TRUE);
		if ( ! in_array($range, array('today', '7d', '30d', 'custom'), TRUE))
		{
			$range = '7d';
		}
		$range_error = '';
		$range_start = $today->modify('-6 days');
		$range_end = $today;
		$range_from_value = $range_start->format('Y-m-d');
		$range_to_value = $range_end->format('Y-m-d');

		if ($range === 'today')
		{
			$range_start = $today;
			$range_from_value = $today->format('Y-m-d');
			$range_to_value = $today->format('Y-m-d');
		}
		elseif ($range === '30d')
		{
			$range_start = $today->modify('-29 days');
			$range_from_value = $range_start->format('Y-m-d');
		}
		elseif ($range === 'custom')
		{
			$requested_from = trim((string) $this->input->get('from', TRUE));
			$requested_to = trim((string) $this->input->get('to', TRUE));
			$parse_date = function ($value) use ($timezone) {
				if ( ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value))
				{
					return NULL;
				}
				$date = DateTimeImmutable::createFromFormat('!Y-m-d', $value, $timezone);
				$errors = DateTimeImmutable::getLastErrors();
				if ($date === FALSE || ($errors !== FALSE && ($errors['warning_count'] > 0 || $errors['error_count'] > 0)) || $date->format('Y-m-d') !== $value)
				{
					return NULL;
				}
				return $date;
			};
			$custom_start = $parse_date($requested_from);
			$custom_end = $parse_date($requested_to);
			$range_from_value = $requested_from;
			$range_to_value = $requested_to;

			if ($custom_start === NULL || $custom_end === NULL)
			{
				$range_error = 'Choose a valid start and end date for the custom range.';
			}
			elseif ($custom_end < $custom_start)
			{
				$range_error = 'The end date must be on or after the start date.';
			}
			elseif ($custom_end > $today)
			{
				$range_error = 'Future dates are not available.';
			}
			elseif ($custom_start->diff($custom_end)->days > 365)
			{
				$range_error = 'Custom ranges are limited to 366 calendar days.';
			}
			else
			{
				$range_start = $custom_start;
				$range_end = $custom_end;
			}

			if ($range_error !== '')
			{
				$range = '7d';
				$range_start = $today->modify('-6 days');
				$range_end = $today;
				$range_from_value = $range_start->format('Y-m-d');
				$range_to_value = $range_end->format('Y-m-d');
			}
		}

		$start_ts = $range_start->getTimestamp();
		$end_ts = ($range_end->format('Y-m-d') === $today->format('Y-m-d'))
			? $now
			: $range_end->setTime(23, 59, 59)->getTimestamp();
		$end_ts = max($start_ts, min($end_ts, $now));
		$range_label = $range === 'today' ? 'Today'
			: ($range === '7d' ? 'Last 7 days'
			: ($range === '30d' ? 'Last 30 days' : 'Custom range'));
		$analytics_data = $this->Admin_portal_model->analytics_chart_data($start_ts, $end_ts);
		if ($include_rainfall)
		{
			$analytics_data['rainfall'] = $this->Monitor_model->historical_rainfall_series($start_ts, $end_ts);
		}
		$analytics_data['current'] = array(
			'sensor_status' => isset($ctx['monitor']['sensor_status']) ? $ctx['monitor']['sensor_status'] : 'unavailable',
			'internet_online' => ! empty($ctx['sync']['internet']),
		);

		return array(
			'summary'      => $this->Admin_portal_model->analytics_summary($start_ts, $end_ts),
			'analytics_data' => $analytics_data,
			'analytics_range' => $range,
			'analytics_range_label' => $range_label,
			'analytics_range_from' => $range_from_value,
			'analytics_range_to' => $range_to_value,
			'analytics_today' => $today->format('Y-m-d'),
			'analytics_range_error' => $range_error,
		);
	}

	public function sensors()
	{
		$this->require_admin();
		$this->load->model('Admin_portal_model');
		$ctx = $this->Admin_portal_model->portal_context();
		$this->render('sensors', array(
			'page_title'   => 'Sensor Status',
			'page_heading' => 'Sensor & connectivity',
			'page_lede'    => 'Live device health, telemetry freshness, network status, and cloud upload queue for the bridge station.',
		) + $ctx);
	}

	public function announcements()
	{
		$this->require_admin();
		$this->load->model('Admin_portal_model');
		$this->load->model('Hazard_model');
		$ctx = $this->Admin_portal_model->portal_context();

		if ($this->input->method(TRUE) === 'POST')
		{
			$action = (string) $this->input->post('action');
			if ($action === 'delete')
			{
				$deleted = $this->Admin_portal_model->delete_announcement((int) $this->input->post('id'));
				$this->set_admin_notice(
					$deleted ? 'Announcement deleted.' : 'The announcement could not be deleted. It may already be gone or local storage may be unavailable.',
					$deleted ? 'success' : 'error'
				);
			}
			elseif ($action === 'publish' || $action === 'unpublish')
			{
				$send_push = ! empty($this->input->post('send_push'));
				$updated = $this->Admin_portal_model->toggle_announcement_publish(
					(int) $this->input->post('id'),
					$action === 'publish',
					$send_push
				);
				if ( ! $updated)
				{
					$msg = 'The announcement could not be updated. It may already be gone or local storage may be unavailable.';
				}
				else
				{
					$msg = ($action === 'publish')
						? 'Announcement published. Warning-level advisories are sent to subscribed devices automatically.'
						: 'Announcement unpublished.';
					if ($send_push)
					{
						$msg .= ' Browser push goes to subscribed devices when configured; the in-app advisory remains available to everyone.';
					}
				}
				$this->set_admin_notice($msg, $updated ? 'success' : 'error');
			}
			else
			{
				$announcement_id = (int) $this->input->post('id');
				$existing = $announcement_id > 0
					? $this->Admin_portal_model->get_announcement($announcement_id)
					: NULL;
				if ($announcement_id > 0 && ! $existing)
				{
					$this->set_admin_notice('That announcement could not be found.', 'error');
					redirect('admin/announcements');
					return;
				}

				$upload = $this->upload_announcement_images(
					is_array($existing) && isset($existing['images']) ? count($existing['images']) : 0
				);
				if ( ! empty($upload['error']))
				{
					$this->set_admin_notice($upload['error'], 'error');
					redirect('admin/announcements' . ($announcement_id > 0 ? '?edit=' . $announcement_id : ''));
					return;
				}

				$result = $this->Admin_portal_model->save_announcement($announcement_id, array(
					'title'         => $this->input->post('title'),
					'body'          => $this->input->post('body'),
					'level'         => $this->input->post('level'),
					'barangay'      => $this->input->post('barangay'),
					'is_published'  => $this->input->post('is_published'),
					'send_push'     => $this->input->post('send_push'),
				), $upload['images']);
				if (empty($result['ok']))
				{
					$this->remove_announcement_uploads($upload['images']);
				}
				$this->set_admin_notice(
					empty($result['ok'])
						? (isset($result['error']) ? $result['error'] : 'Could not save.')
						: 'Announcement saved.',
					empty($result['ok']) ? 'error' : 'success'
				);
			}
			redirect('admin/announcements');
			return;
		}

		$edit_id = (int) $this->input->get('edit');
		$this->render('announcements', array(
			'page_title'    => 'Announcements',
			'page_heading'  => 'Announcements',
			'page_lede'     => 'Create and publish MDRRMO advisories for the resident portal and public site.',
			'announcements' => $this->Admin_portal_model->list_announcements(),
			'edit_row'      => $this->Admin_portal_model->get_announcement($edit_id),
			'barangays'     => $this->Hazard_model->barangays(),
			'sync_notice'   => $this->session->flashdata('sync_notice'),
		) + $ctx);
	}

	protected function upload_announcement_images($existing_count)
	{
		$uploaded = array();
		if ( ! isset($_FILES['announcement_images']) || ! is_array($_FILES['announcement_images']['name'])
			|| ! is_array($_FILES['announcement_images']['error'])
			|| ! is_array($_FILES['announcement_images']['tmp_name'])
			|| ! is_array($_FILES['announcement_images']['type'])
			|| ! is_array($_FILES['announcement_images']['size']))
		{
			return array('images' => $uploaded, 'error' => '');
		}

		$files = $_FILES['announcement_images'];
		$selected = array();
		foreach ($files['name'] as $index => $name)
		{
			$error = isset($files['error'][$index]) ? (int) $files['error'][$index] : UPLOAD_ERR_NO_FILE;
			if ($error === UPLOAD_ERR_NO_FILE)
			{
				continue;
			}
			$selected[] = $index;
		}

		if ((int) $existing_count + count($selected) > 5)
		{
			return array('images' => array(), 'error' => 'An announcement can have up to 5 images in total.');
		}
		if (empty($selected))
		{
			return array('images' => $uploaded, 'error' => '');
		}

		$upload_dir = APPPATH . 'data' . DIRECTORY_SEPARATOR . 'announcement_uploads' . DIRECTORY_SEPARATOR;
		if ( ! is_dir($upload_dir) && ! mkdir($upload_dir, 0750, TRUE) && ! is_dir($upload_dir))
		{
			log_message('error', 'Could not create announcement image storage directory.');
			return array('images' => array(), 'error' => 'Image storage is unavailable. Please try again later.');
		}

		$this->load->library('upload');
		$config = array(
			'upload_path' => $upload_dir,
			'allowed_types' => 'jpg|jpeg|png|webp',
			'max_size' => 5121,
			'max_width' => 6000,
			'max_height' => 6000,
			'encrypt_name' => TRUE,
			'remove_spaces' => TRUE,
			'file_ext_tolower' => TRUE,
			'detect_mime' => TRUE,
			'mod_mime_fix' => TRUE,
		);
		foreach ($selected as $index)
		{
			if (isset($files['size'][$index]) && (int) $files['size'][$index] > 5 * 1024 * 1024)
			{
				$this->remove_announcement_uploads($uploaded);
				return array('images' => array(), 'error' => 'Each announcement photo must be 5 MB or smaller. Please choose a smaller image.');
			}
			if ((int) $files['error'][$index] !== UPLOAD_ERR_OK)
			{
				$this->remove_announcement_uploads($uploaded);
				return array('images' => array(), 'error' => 'One of the selected images could not be uploaded. Please check the file size and try again.');
			}

			$_FILES['announcement_image'] = array(
				'name' => $files['name'][$index],
				'type' => $files['type'][$index],
				'tmp_name' => $files['tmp_name'][$index],
				'error' => $files['error'][$index],
				'size' => $files['size'][$index],
			);
			$this->upload->initialize($config, TRUE);
			if ( ! $this->upload->do_upload('announcement_image'))
			{
				$error = trim(strip_tags($this->upload->display_errors('', ' ')));
				unset($_FILES['announcement_image']);
				$this->remove_announcement_uploads($uploaded);
				return array('images' => array(), 'error' => 'Image upload failed: ' . $error);
			}

			$image = $this->upload->data();
			unset($_FILES['announcement_image']);
			if (empty($image['file_name']) || ! preg_match('/^[a-f0-9]{32}\.(jpg|jpeg|png|webp)$/', $image['file_name']))
			{
				if ( ! empty($image['full_path']) && is_file($image['full_path']) && ! unlink($image['full_path']))
				{
					log_message('error', 'Could not remove an invalid uploaded announcement image.');
				}
				$this->remove_announcement_uploads($uploaded);
				return array('images' => array(), 'error' => 'An uploaded image did not pass file validation.');
			}
			$uploaded[] = $image['file_name'];
		}

		return array('images' => $uploaded, 'error' => '');
	}

	protected function remove_announcement_uploads($images)
	{
		$upload_dir = APPPATH . 'data' . DIRECTORY_SEPARATOR . 'announcement_uploads' . DIRECTORY_SEPARATOR;
		foreach ($images as $image)
		{
			if (preg_match('/^[a-f0-9]{32}\.(jpg|jpeg|png|webp)$/', $image))
			{
				$path = $upload_dir . $image;
				if (is_file($path) && ! unlink($path))
				{
					log_message('error', 'Could not remove unused announcement image ' . $image . '.');
				}
			}
		}
	}

	public function community_reports()
	{
		$this->require_admin();
		$this->load->model('Community_report_model');
		$this->load->model('Hazard_model');
		$error = '';
		if ( ! $this->session->userdata('community_report_admin_token'))
		{
			$this->session->set_userdata('community_report_admin_token', bin2hex(random_bytes(32)));
		}

		if ($this->input->method(TRUE) === 'POST')
		{
			$posted_token = (string) $this->input->post('report_admin_token');
			$session_token = (string) $this->session->userdata('community_report_admin_token');
			if ($session_token === '' || ! hash_equals($session_token, $posted_token))
			{
				$error = 'This form has expired. Refresh the page and try again.';
			}
			else
			{
				$result = $this->Community_report_model->update_review(
					(int) $this->input->post('report_id'),
					(string) $this->input->post('status'),
					(string) $this->input->post('admin_note', TRUE),
					(string) $this->session->userdata('auth_name')
				);
				if ( ! empty($result['ok']))
				{
					if ( ! empty($result['changed']) && ! empty($result['report']['user_id']))
					{
						$this->load->model('Notification_model');
						$this->Notification_model->on_community_report_updated(
							(int) $result['report']['id'],
							(int) $result['report']['user_id'],
							$result['status'],
							$result['admin_note']
						);
					}
					$this->set_admin_notice('Community report updated.', 'success');
					redirect('admin/community-reports');
					return;
				}
				$error = isset($result['error']) ? $result['error'] : 'Could not update report.';
			}
		}

		$status_filter = (string) $this->input->get('status');
		$barangay_filter = (string) $this->input->get('barangay');
		$statuses = $this->Community_report_model->statuses();
		$barangays = $this->Hazard_model->barangays();
		if ( ! isset($statuses[$status_filter]))
		{
			$status_filter = '';
		}
		if ( ! isset($barangays[$barangay_filter]))
		{
			$barangay_filter = '';
		}
		$report_filters = array(
			'status' => $status_filter,
			'barangay' => $barangay_filter,
		);
		$report_trend = $this->Community_report_model->report_trend($report_filters);

		$this->render('community_reports', array(
			'page_title' => 'Community Reports',
			'page_heading' => 'Community reports',
			'page_lede' => 'Review resident-submitted flood and hazard reports, update their status, and share follow-up information.',
			'reports' => $this->Community_report_model->list_all($report_filters),
			'report_trend' => $report_trend,
			'report_trend_error' => $report_trend === FALSE ? 'Report trends could not be loaded. Please check the database log and try again.' : '',
			'report_statuses' => $statuses,
			'report_token' => $this->session->userdata('community_report_admin_token'),
			'report_error' => $error,
			'report_photo_base' => site_url('admin/community-report-photo'),
			'barangays' => $barangays,
			'status_filter' => $status_filter,
			'barangay_filter' => $barangay_filter,
			'sync_notice' => $this->session->flashdata('sync_notice'),
		));
	}

	public function community_reports_export_pdf()
	{
		$this->require_admin();
		$this->load->model('Community_report_model');
		$this->load->model('Hazard_model');

		$status = trim((string) $this->input->get('status'));
		$barangay = trim((string) $this->input->get('barangay'));
		$statuses = $this->Community_report_model->statuses();
		$barangays = $this->Hazard_model->barangays();
		if ( ! isset($statuses[$status]))
		{
			$status = '';
		}
		if ( ! isset($barangays[$barangay]))
		{
			$barangay = '';
		}

		$rows = $this->Community_report_model->list_all(array(
			'status' => $status,
			'barangay' => $barangay,
			'limit' => 0,
		));
		$filter_parts = array(
			'Status: ' . ($status !== '' ? $statuses[$status] : 'All statuses'),
			'Barangay: ' . ($barangay !== '' ? $barangays[$barangay] : 'All barangays'),
		);
		$options = $this->report_options('COMMUNITY', 'All matching reports through ' . date('Y-m-d'), implode(' | ', $filter_parts));
		$this->load->library('Residents_report_pdf');
		$this->load->library('Community_reports_report_pdf');
		$pdf = $this->community_reports_report_pdf->render($rows, $options);

		$this->output
			->set_header('Content-Type: application/pdf')
			->set_header('Content-Disposition: attachment; filename=dulag-community-reports-all-matching-generated-' . date('Y-m-d') . '.pdf')
			->set_header('Cache-Control: private, no-store, max-age=0')
			->set_output($pdf);
	}

	public function community_reports_export()
	{
		$this->require_admin();
		$this->load->model('Community_report_model');
		$this->load->model('Hazard_model');

		$status = trim((string) $this->input->get('status'));
		$barangay = trim((string) $this->input->get('barangay'));
		$statuses = $this->Community_report_model->statuses();
		$barangays = $this->Hazard_model->barangays();
		if ( ! isset($statuses[$status]))
		{
			$status = '';
		}
		if ( ! isset($barangays[$barangay]))
		{
			$barangay = '';
		}

		$rows = $this->Community_report_model->list_all(array(
			'status' => $status,
			'barangay' => $barangay,
			'limit' => 0,
		));
		$columns = array(
			'report_reference', 'generated_at', 'generated_by', 'reporting_period',
			'report_id', 'submitted_at', 'report_type', 'status', 'barangay',
			'landmark', 'description', 'reporter_name', 'reporter_username',
			'photo_attached', 'admin_note', 'reviewed_by', 'updated_at',
		);
		$filters = array(
			'Status: ' . ($status !== '' ? $statuses[$status] : 'All statuses'),
			'Barangay: ' . ($barangay !== '' ? $barangays[$barangay] : 'All barangays'),
		);
		$period = 'All matching reports through ' . date('Y-m-d');
		$options = $this->report_options('COMMUNITY', $period, implode(' | ', $filters));
		$csv_rows = array();
		foreach ($rows as $row)
		{
			$csv_rows[] = $this->report_csv_row($columns, array(
				'report_reference' => $options['reference'],
				'generated_at' => $options['generated_at'],
				'generated_by' => $options['generated_by'],
				'reporting_period' => $period,
			), array(
				'report_id' => isset($row['id']) ? (int) $row['id'] : '',
				'submitted_at' => $this->export_datetime(isset($row['created_at']) ? $row['created_at'] : ''),
				'report_type' => isset($row['type_label']) ? $row['type_label'] : '',
				'status' => isset($row['status_label']) ? $row['status_label'] : '',
				'barangay' => isset($row['barangay']) ? $row['barangay'] : '',
				'landmark' => isset($row['landmark']) ? $row['landmark'] : '',
				'description' => isset($row['description']) ? $row['description'] : '',
				'reporter_name' => isset($row['reporter_name']) ? $row['reporter_name'] : '',
				'reporter_username' => isset($row['reporter_username']) ? $row['reporter_username'] : '',
				'photo_attached' => ! empty($row['has_photo']) ? 'Yes' : 'No',
				'admin_note' => isset($row['admin_note']) ? $row['admin_note'] : '',
				'reviewed_by' => isset($row['reviewed_by']) ? $row['reviewed_by'] : '',
				'updated_at' => $this->export_datetime(isset($row['updated_at']) ? $row['updated_at'] : ''),
			));
		}
		$filename = 'dulag-community-reports-all-matching-generated-' . date('Y-m-d') . '.csv';
		$this->report_csv_download($filename, $columns, $csv_rows);
	}

	public function community_report_photo($id = 0)
	{
		$this->require_admin();
		$this->load->model('Community_report_model');
		$path = $this->Community_report_model->photo_path((int) $id, NULL, TRUE);
		$mime = $path !== NULL ? $this->Community_report_model->photo_mime($path) : NULL;
		if ($path === NULL || $mime === NULL)
		{
			show_404();
			return;
		}
		$this->output
			->set_header('X-Content-Type-Options: nosniff')
			->set_header('Cache-Control: private, no-store')
			->set_content_type($mime)
			->set_output(file_get_contents($path));
	}

	public function sms()
	{
		$this->require_admin();
		$this->load->model('Admin_portal_model');
		$this->load->library('Sms_service');
		$sender_name_configured = $this->sms_service->has_sender_name_configured();
		if ( ! $this->session->userdata('sms_admin_token'))
		{
			$this->session->set_userdata('sms_admin_token', bin2hex(random_bytes(32)));
		}
		$residents = $this->Admin_portal_model->list_residents();
		$recipients = array_values(array_filter($residents, function ($resident) {
			return ! empty($resident['phone']);
		}));
		$error = '';
		$success = '';
		$sms_results = array();

		if ($this->input->method(TRUE) === 'POST')
		{
			$posted_token = (string) $this->input->post('sms_admin_token');
			$session_token = (string) $this->session->userdata('sms_admin_token');
			$action = (string) $this->input->post('action');
			$recipient_id = (int) $this->input->post('recipient_id');
			if ($session_token === '' || ! hash_equals($session_token, $posted_token))
			{
				$error = 'This SMS form has expired. Refresh the page and try again.';
			}
			elseif ($action === 'test_connection')
			{
				$connection = $this->sms_service->check_connection();
				if ( ! empty($connection['ok']))
				{
					$balance = isset($connection['balance']) ? (float) $connection['balance'] : 0;
					$success = 'iProg API connection verified. Available SMS credits: ' . number_format($balance, 2) . '. No SMS was sent.';
				}
				else
				{
					$error = isset($connection['error']) ? $connection['error'] : 'Could not verify the iProg API connection.';
				}
			}
			elseif ($action === 'set_auto_sms')
			{
				$enabled_value = (string) $this->input->post('enabled');
				if ( ! in_array($enabled_value, array('0', '1'), TRUE))
				{
					$error = 'Invalid automatic SMS setting. Refresh the page and try again.';
				}
				else
				{
					$setting_result = $this->Admin_portal_model->set_sms_auto_enabled($enabled_value === '1');
					if ( ! empty($setting_result['ok']))
					{
						$success = $enabled_value === '1'
							? 'Automatic SMS alerts are on for future transitions into Yellow or Red. No message was sent by enabling this setting.'
							: 'Automatic SMS alerts are off. Manual SMS broadcasts are still available.';
					}
					else
					{
						$error = isset($setting_result['error']) ? $setting_result['error'] : 'Could not save the automatic SMS setting.';
					}
				}
			}
			elseif ($action === 'remove_phone')
			{
				$recipient = $this->Admin_portal_model->get_sms_recipient($recipient_id);
				if ( ! $recipient || empty($recipient['phone']))
				{
					$error = 'That resident no longer has a mobile number to remove.';
				}
				elseif ($this->Admin_portal_model->clear_resident_phone($recipient_id))
				{
					$success = 'Mobile number removed. The resident account was kept.';
					$residents = $this->Admin_portal_model->list_residents();
					$recipients = array_values(array_filter($residents, function ($resident) {
						return ! empty($resident['phone']);
					}));
				}
				else
				{
					$error = 'Could not remove the mobile number. Check the database log and try again.';
				}
			}
			elseif ($action === 'bulk_remove_phones')
			{
				$posted_recipient_ids = $this->input->post('recipient_ids');
				if ( ! is_array($posted_recipient_ids) || empty($posted_recipient_ids))
				{
					$error = 'Select at least one resident before removing mobile numbers.';
				}
				else
				{
					$selected_ids = array();
					foreach ($posted_recipient_ids as $posted_id)
					{
						$validated_id = is_scalar($posted_id) ? filter_var($posted_id, FILTER_VALIDATE_INT) : FALSE;
						if ($validated_id === FALSE || (int) $validated_id < 1)
						{
							$error = 'The selected resident list is invalid. Refresh the page and try again.';
							break;
						}
						$selected_ids[] = (int) $validated_id;
					}

					$selected_ids = array_values(array_unique($selected_ids));
					if ($error === '' && empty($selected_ids))
					{
						$error = 'Select at least one resident before removing mobile numbers.';
					}
					if ($error === '')
					{
						$removed_count = 0;
						$failed_count = 0;
						foreach ($selected_ids as $selected_id)
						{
							$recipient = $this->Admin_portal_model->get_sms_recipient($selected_id);
							if ( ! $recipient || empty($recipient['phone'])
								|| ! $this->Admin_portal_model->clear_resident_phone($selected_id))
							{
								$failed_count++;
								continue;
							}
							$removed_count++;
						}

						if ($removed_count > 0)
						{
							$success = $removed_count . ' mobile number(s) removed. Resident accounts were kept.';
						}
						if ($failed_count > 0)
						{
							$error = $failed_count . ' selected number(s) could not be removed because they were missing or could not be saved.';
						}
					}
				}

				$residents = $this->Admin_portal_model->list_residents();
				$recipients = array_values(array_filter($residents, function ($resident) {
					return ! empty($resident['phone']);
				}));
			}
			elseif ($action === 'check_delivery_status')
			{
				$posted_message_id = $this->input->post('message_id');
				$message_id = is_string($posted_message_id) ? trim($posted_message_id) : '';
				$status_result = $this->sms_service->check_delivery_status($message_id);
				if ( ! empty($status_result['ok']))
				{
					$sms_results[] = array(
						'name' => '',
						'phone' => '',
						'ok' => TRUE,
						'message_id' => $status_result['message_id'],
						'delivery_status' => $status_result['delivery_status'],
						'raw_status' => $status_result['message_status'],
						'provider_detail' => $status_result['provider_detail'],
						'error' => '',
					);
				}
				else
				{
					$error = isset($status_result['error']) ? $status_result['error'] : 'Could not check the iProg message status.';
				}
			}
			elseif ($action === 'send_one' || $action === 'broadcast')
			{
				$message = trim((string) $this->input->post('message'));
				if ($message === '')
				{
					$error = 'Write a message before sending.';
				}
				elseif (($message_length = preg_match_all('/./us', $message, $message_characters)) === FALSE)
				{
					$error = 'The message contains invalid text encoding.';
				}
				elseif ($message_length > 320)
				{
					$error = 'The message cannot exceed 320 characters.';
				}
				else
				{
					if ($action === 'send_one')
					{
						$recipient = $this->Admin_portal_model->get_sms_recipient($recipient_id);
						$send_recipients = $recipient && ! empty($recipient['phone']) ? array($recipient) : array();
						if (empty($send_recipients))
						{
							$error = 'That resident no longer has a mobile number.';
						}
					}
					else
					{
						$send_recipients = $recipients;
						if (empty($send_recipients))
						{
							$error = 'No resident phone numbers are available.';
						}
					}

					if ($error === '')
					{
						$result = $this->sms_service->send_broadcast($send_recipients, $message);
						$sms_results = isset($result['results']) ? $result['results'] : array();
						if ((int) $result['queued'] > 0)
						{
							$success = $action === 'send_one'
								? 'SMS queued for ' . $recipient['name'] . '.'
								: (int) $result['queued'] . ' of ' . (int) $result['total'] . ' SMS messages queued.';
						}
						if ( ! $result['ok'])
						{
							$error = $result['error'];
						}
					}
				}
			}
			else
			{
				$error = 'Invalid SMS action. Refresh the page and try again.';
			}
		}

		$sms_settings = $this->Admin_portal_model->settings();
		$this->render('sms', array(
			'page_title' => 'SMS Broadcast',
			'page_heading' => 'SMS broadcast',
			'page_lede' => 'Broadcast a reviewed alert to residents with mobile numbers on file, or manage automatic status alerts.',
			'recipients' => $recipients,
			'sms_admin_token' => $this->session->userdata('sms_admin_token'),
			'sms_error' => $error,
			'sms_success' => $success,
			'sms_results' => $sms_results,
			'sms_sender_name_configured' => $sender_name_configured,
			'sms_auto_enabled' => ! empty($sms_settings['notify_residents_sms_auto']),
			'sms_auto_last_result' => isset($sms_settings['sms_auto_last_result']) ? $sms_settings['sms_auto_last_result'] : NULL,
		));
	}

	public function residents()
	{
		$this->require_admin();
		$this->load->model('Admin_portal_model');
		if ( ! $this->session->userdata('resident_delete_token'))
		{
			$this->session->set_userdata('resident_delete_token', bin2hex(random_bytes(32)));
		}

		if ($this->input->method(TRUE) === 'POST' && (string) $this->input->post('action') === 'delete')
		{
			$posted_token = (string) $this->input->post('resident_delete_token');
			$session_token = (string) $this->session->userdata('resident_delete_token');
			if ($session_token === '' || ! hash_equals($session_token, $posted_token))
			{
				$this->set_admin_notice('The delete form expired. Refresh the page and try again.', 'error');
			}
			elseif ($this->Admin_portal_model->delete_resident((int) $this->input->post('id')))
			{
				$this->set_admin_notice(
					'Resident account deleted from the local database. Cloud deletion is queued for the next sync.',
					'success'
				);
			}
			else
			{
				$this->set_admin_notice('Resident account could not be deleted. Check the database log and try again.', 'error');
			}
			$query = array_filter(array(
				'q'      => trim((string) $this->input->get('q')),
				'status' => trim((string) $this->input->get('status')),
				'barangay' => trim((string) $this->input->get('barangay')),
			), function ($value) {
				return $value !== '';
			});
			redirect('admin/residents' . ($query ? '?' . http_build_query($query) : ''));
			return;
		}

		$ctx = $this->Admin_portal_model->portal_context();
		$search = trim((string) $this->input->get('q'));
		$status = trim((string) $this->input->get('status'));
		$barangay = trim((string) $this->input->get('barangay'));
		$this->load->model('Hazard_model');
		$barangays = $this->Hazard_model->barangays();
		$barangay_counts = $this->Admin_portal_model->resident_barangay_counts();
		$valid_barangay_filters = array_fill_keys(array_keys($barangays), TRUE);
		foreach ($barangay_counts as $count)
		{
			if (isset($count['barangay']) && $count['barangay'] !== '')
			{
				$valid_barangay_filters[$count['barangay']] = TRUE;
			}
		}
		if ($barangay !== '' && $barangay !== '__none__' && ! isset($valid_barangay_filters[$barangay]))
		{
			$barangay = '';
		}
		$residents = $this->Admin_portal_model->list_residents($search, $status, $barangay);
		$this->render('residents', array(
			'page_title'   => 'Residents',
			'page_heading' => 'Resident accounts',
			'page_lede'    => 'Registered community members with contact details and account status.',
			'residents'    => $residents,
			'resident_count' => count($residents),
			'barangay_counts' => $barangay_counts,
			'barangays' => $barangays,
			'recent_logins'=> $this->Admin_portal_model->list_recent_logins(15),
			'resident_delete_token' => $this->session->userdata('resident_delete_token'),
			'search'       => $search,
			'status_filter'=> $status,
			'barangay_filter' => $barangay,
			'sync_notice'  => $this->session->flashdata('sync_notice'),
		) + $ctx);
	}

	public function resident_profile_image($user_id = 0)
	{
		$this->require_admin();
		$user_id = (int) $user_id;
		if ($user_id < 1)
		{
			show_404();
			return;
		}

		release_auth_session_lock();
		$filename = $this->Auth_model->resident_profile_image($user_id);
		$avatars = $this->Auth_model->resident_profile_avatars();
		$avatar_keys = array_keys($avatars);
		if (empty($avatar_keys) || ! isset($avatars[$avatar_keys[0]]['file']))
		{
			log_message('error', 'No resident profile avatar is available as an image fallback.');
			show_error('The profile avatar is temporarily unavailable.', 500);
			return;
		}
		$default_avatar_file = $avatars[$avatar_keys[0]]['file'];

		if (isset($avatars[$filename]))
		{
			$filename = $avatars[$filename]['file'];
			$path = FCPATH . 'assets' . DIRECTORY_SEPARATOR . 'img' . DIRECTORY_SEPARATOR
				. 'resident-avatars' . DIRECTORY_SEPARATOR . $filename;
			$mime = 'image/svg+xml';
		}
		elseif (is_string($filename) && preg_match('/^[a-f0-9]{32}\.(jpg|jpeg|png|webp)$/', $filename))
		{
			$path = APPPATH . 'data' . DIRECTORY_SEPARATOR . 'profile_uploads' . DIRECTORY_SEPARATOR . $filename;
			$image_info = is_file($path) ? @getimagesize($path) : FALSE;
			$allowed_mimes = array('image/jpeg', 'image/png', 'image/webp');
			if ($image_info === FALSE || ! isset($image_info['mime']) || ! in_array($image_info['mime'], $allowed_mimes, TRUE))
			{
				log_message('error', 'A resident profile picture is missing or invalid; using the default avatar.');
				$path = FCPATH . 'assets' . DIRECTORY_SEPARATOR . 'img' . DIRECTORY_SEPARATOR
					. 'resident-avatars' . DIRECTORY_SEPARATOR . $default_avatar_file;
				$mime = 'image/svg+xml';
			}
			else
			{
				$mime = $image_info['mime'];
			}
		}
		else
		{
			$path = FCPATH . 'assets' . DIRECTORY_SEPARATOR . 'img' . DIRECTORY_SEPARATOR
				. 'resident-avatars' . DIRECTORY_SEPARATOR . $default_avatar_file;
			$mime = 'image/svg+xml';
		}

		if ( ! is_file($path))
		{
			log_message('error', 'A resident profile image is missing from storage.');
			show_error('The profile picture is temporarily unavailable.', 500);
			return;
		}

		$image = file_get_contents($path);
		if ($image === FALSE)
		{
			log_message('error', 'Could not read a resident profile image from storage.');
			show_error('The profile picture is temporarily unavailable.', 500);
			return;
		}

		$this->output
			->set_header('X-Content-Type-Options: nosniff')
			->set_header('Cache-Control: private, no-store, max-age=0')
			->set_content_type($mime)
			->set_output($image);
	}

	public function family_plans()
	{
		$this->require_admin();
		$this->load->model('Family_evacuation_plan_model');
		$this->load->model('Hazard_model');
		$search = trim((string) $this->input->get('q'));
		$barangay = trim((string) $this->input->get('barangay'));
		$barangays = $this->Hazard_model->barangays();
		if ($barangay !== '' && ! isset($barangays[$barangay]))
		{
			$barangay = '';
		}
		$plans = $this->Family_evacuation_plan_model->all_shared($search, $barangay);
		$this->render('family_plans', array(
			'page_title' => 'Shared Family Plans',
			'page_heading' => 'Shared family evacuation plans',
			'page_lede' => 'View plans residents have deliberately shared with MDRRMO to support evacuation coordination.',
			'family_plans' => is_array($plans) ? $plans : array(),
			'family_plans_error' => $plans === FALSE ? 'Shared plans could not be loaded. Please check the database log and try again.' : '',
			'family_plans_search' => $search,
			'family_plans_barangay' => $barangay,
			'family_plans_barangays' => $barangays,
		));
	}

	public function reports()
	{
		$this->require_admin();
		$this->load->model('Admin_portal_model');
		$ctx = $this->Admin_portal_model->portal_context();
		$since_30 = $this->Admin_portal_model->history_since(30);
		$this->render('reports', array(
			'page_title'   => 'Reports',
			'page_heading' => 'Reports',
			'page_lede'    => 'Summary snapshot for briefings and documentation.',
			'summary'      => $this->Admin_portal_model->analytics_summary($since_30),
			'summary_label'=> 'Last 30 days',
			'history_rows' => $this->Admin_portal_model->history_table(30, array('since_ts' => $since_30)),
			'alerts'       => $this->Admin_portal_model->list_alerts(20),
		) + $ctx);
	}

	public function evacuation()
	{
		$this->require_admin();
		$this->load->model('Evacuation_center_model');
		if ($this->input->method(TRUE) === 'POST')
		{
			if ((string) $this->input->post('action') === 'delete')
			{
				$delete_id = $this->input->post('id');
				$existing_center = $this->Evacuation_center_model->find(is_scalar($delete_id) ? (int) $delete_id : 0);
				$deleted = $this->Evacuation_center_model->delete(is_scalar($delete_id) ? (int) $delete_id : 0);
				$photo_warning = FALSE;
				$notice = $deleted
					? 'Evacuation pin deleted.'
					: 'The evacuation center could not be deleted. Refresh and try again.';
				if ($deleted && $existing_center && ! empty($existing_center['image'])
					&& ! $this->remove_evacuation_center_image($existing_center['image']))
				{
					$photo_warning = TRUE;
					$notice = 'Evacuation pin deleted, but its photo could not be removed. Please contact the system administrator.';
				}
				$this->set_admin_notice($notice, ! $deleted ? 'error' : ($photo_warning ? 'warning' : 'success'));
			}
			else
			{
				$id_value = $this->input->post('id');
				$id = is_scalar($id_value) ? (int) $id_value : 0;
				$existing_center = $id > 0 ? $this->Evacuation_center_model->find($id) : NULL;
				$form_values = $this->input->post();
				foreach (array('name', 'barangay', 'address', 'latitude', 'longitude', 'capacity', 'phone', 'active') as $field)
				{
					if (isset($form_values[$field]) && ! is_scalar($form_values[$field]))
					{
						$form_values[$field] = '';
					}
				}
				$name = trim((string) (isset($form_values['name']) ? $form_values['name'] : ''));
				$barangay = trim((string) (isset($form_values['barangay']) ? $form_values['barangay'] : ''));
				$address = trim((string) (isset($form_values['address']) ? $form_values['address'] : ''));
				$latitude = isset($form_values['latitude']) ? trim((string) $form_values['latitude']) : '';
				$longitude = isset($form_values['longitude']) ? trim((string) $form_values['longitude']) : '';
				$capacity = isset($form_values['capacity']) ? trim((string) $form_values['capacity']) : '';
				$phone = isset($form_values['phone']) ? trim((string) $form_values['phone']) : '';
				$error = '';

				if ($name === '' || strlen($name) > 160
					|| $barangay === '' || strlen($barangay) > 80
					|| $address === '' || strlen($address) > 220)
				{
					$error = 'Enter a center name, barangay, and street address or landmark within the indicated length limits.';
				}
				elseif ( ! is_numeric($latitude) || (float) $latitude < 9 || (float) $latitude > 12
					|| ! is_numeric($longitude) || (float) $longitude < 123 || (float) $longitude > 127)
				{
					$error = 'Place the pin on the map or enter a valid latitude (9–12) and longitude (123–127) for Dulag.';
				}
				elseif (strlen($capacity) > 120 || strlen($phone) > 30)
				{
					$error = 'Capacity information must be 120 characters or fewer and the contact number 30 characters or fewer.';
				}
				elseif ($id > 0 && ! $this->Evacuation_center_model->find($id))
				{
					$error = 'This evacuation center could not be found. Refresh the directory and try again.';
				}

				$image = NULL;
				if ($error === '' && isset($_FILES['image']['error'])
					&& (int) $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE)
				{
					$upload_directory = APPPATH . 'data' . DIRECTORY_SEPARATOR . 'evacuation_center_uploads';
					if ( ! is_dir($upload_directory) && ! @mkdir($upload_directory, 0750, TRUE) && ! is_dir($upload_directory))
					{
						log_message('error', 'Evacuation center photo upload directory could not be created.');
						$error = 'The photo storage folder is unavailable. Please contact the system administrator.';
					}
					else
					{
						$this->load->library('upload');
						$this->upload->initialize(array(
							'upload_path' => $upload_directory . DIRECTORY_SEPARATOR,
							'allowed_types' => 'jpg|jpeg|png|webp',
							'max_size' => 3072,
							'file_name' => bin2hex(random_bytes(16)),
							'overwrite' => FALSE,
							'detect_mime' => TRUE,
						));
						if ( ! $this->upload->do_upload('image'))
						{
							$error = 'Photo upload failed: ' . trim(strip_tags($this->upload->display_errors('', '')));
						}
						else
						{
							$upload_data = $this->upload->data();
							$image = isset($upload_data['file_name']) ? $upload_data['file_name'] : '';
							$uploaded_image_path = isset($upload_data['full_path']) ? $upload_data['full_path'] : NULL;
							$image_info = ($uploaded_image_path && is_file($uploaded_image_path))
								? @getimagesize($uploaded_image_path)
								: FALSE;
							if ( ! is_string($image) || ! preg_match('/^[a-f0-9]{32}\.(jpg|jpeg|png|webp)$/', $image)
								|| ! is_array($image_info) || empty($image_info['mime'])
								|| ! in_array($image_info['mime'], array('image/jpeg', 'image/png', 'image/webp'), TRUE))
							{
								if ($uploaded_image_path && is_file($uploaded_image_path) && ! @unlink($uploaded_image_path))
								{
									log_message('error', 'Could not remove rejected evacuation center photo upload.');
								}
								log_message('error', 'Uploaded evacuation center photo failed image validation.');
								$image = NULL;
								$error = 'Choose a valid JPG, PNG, or WebP photo.';
							}
						}
					}
				}

				if ($error === '')
				{
					if ($image !== NULL)
					{
						$form_values['image'] = $image;
					}
					$saved = $this->Evacuation_center_model->save($form_values, $id);
					if ( ! $saved)
					{
						log_message('error', 'Evacuation center could not be saved to the directory data file.');
						$error = 'The center could not be saved. Check the directory storage and try again.';
						if ($image !== NULL && ! $this->remove_evacuation_center_image($image))
						{
							$error .= ' The new photo could not be removed; contact the system administrator.';
						}
					}
					else
					{
						$notice = $id > 0 ? 'Evacuation pin updated.' : 'Evacuation pin saved.';
						$notice_type = 'success';
						if ($image !== NULL && $existing_center && ! empty($existing_center['image'])
							&& ! $this->remove_evacuation_center_image($existing_center['image']))
						{
							$notice .= ' The previous photo could not be removed; contact the system administrator.';
							$notice_type = 'warning';
						}
						$this->set_admin_notice($notice, $notice_type);
					}
				}

				if ($error !== '')
				{
					if ($existing_center && ! empty($existing_center['image']))
					{
						$form_values['image'] = $existing_center['image'];
					}
					else
					{
						unset($form_values['image']);
					}
					unset($form_values[$this->security->get_csrf_token_name()]);
					$this->session->set_flashdata('evacuation_error', $error);
					$this->session->set_flashdata('evacuation_form_values', $form_values);
					redirect('admin/evacuation' . ($id > 0 ? '?edit=' . $id : ''));
					return;
				}
			}
			redirect('admin/evacuation');
			return;
		}
		$edit = $this->input->get('edit') ? $this->Evacuation_center_model->find((int) $this->input->get('edit')) : NULL;
		$this->render('evacuation', array(
			'page_title'   => 'Evacuation Centers',
			'page_heading' => 'Evacuation centers',
			'page_lede'    => 'Pin official evacuation locations by barangay for resident directions and emergency planning.',
			'centers'      => $this->Evacuation_center_model->all(),
			'edit_row'     => $edit,
			'form_values'  => $this->session->flashdata('evacuation_form_values'),
			'evacuation_error' => $this->session->flashdata('evacuation_error'),
			'sync_notice'  => $this->session->flashdata('sync_notice'),
		));
	}

	protected function remove_evacuation_center_image($name)
	{
		if ( ! is_string($name) || ! preg_match('/^[a-f0-9]{32}\.(jpg|jpeg|png|webp)$/', $name))
		{
			return FALSE;
		}
		$path = APPPATH . 'data' . DIRECTORY_SEPARATOR . 'evacuation_center_uploads' . DIRECTORY_SEPARATOR . $name;
		if ( ! is_file($path))
		{
			return TRUE;
		}
		if ( ! @unlink($path))
		{
			log_message('error', 'Could not remove evacuation center photo ' . $name . '.');
			return FALSE;
		}
		return TRUE;
	}

	public function hazards()
	{
		$this->require_admin();
		$this->load->model('Hazard_model');
		$notice = '';

		if ($this->input->method(TRUE) === 'POST')
		{
			if ((string) $this->input->post('action') === 'delete')
			{
				$existing = $this->Hazard_model->find((int) $this->input->post('id'));
				$result = $this->Hazard_model->delete((int) $this->input->post('id'));
				$notice = $result
					? 'Hazard pin deleted.'
					: 'Could not delete this hazard pin. Please refresh and try again.';
				if ($result && $existing && ! empty($existing['image'])
					&& ! $this->remove_hazard_image($existing['image']))
				{
					$notice = 'Hazard pin deleted, but its photo could not be removed. Please contact the system administrator.';
				}
			}
			else
			{
				$id = (int) $this->input->post('id');
				$existing = $id > 0 ? $this->Hazard_model->find($id) : NULL;
				$image = NULL;
				$uploaded_image_path = NULL;
				$upload_error = '';
				if (isset($_FILES['image']) && isset($_FILES['image']['error'])
					&& (int) $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE)
				{
					$upload_directory = APPPATH . 'data' . DIRECTORY_SEPARATOR . 'hazard_uploads';
					if ( ! is_dir($upload_directory) && ! @mkdir($upload_directory, 0750, TRUE) && ! is_dir($upload_directory))
					{
						log_message('error', 'Hazard photo upload directory could not be created.');
						$upload_error = 'The photo storage folder is unavailable. Please contact the system administrator.';
					}
					else
					{
						$this->load->library('upload');
						$this->upload->initialize(array(
							'upload_path' => $upload_directory . DIRECTORY_SEPARATOR,
							'allowed_types' => 'jpg|jpeg|png|webp',
							'max_size' => 3072,
							'file_name' => bin2hex(random_bytes(16)),
							'overwrite' => FALSE,
							'detect_mime' => TRUE,
						));
						if ( ! $this->upload->do_upload('image'))
						{
							$upload_error = trim(strip_tags($this->upload->display_errors('', '')));
						}
						else
						{
							$upload_data = $this->upload->data();
							$image = isset($upload_data['file_name']) ? $upload_data['file_name'] : '';
							$uploaded_image_path = isset($upload_data['full_path']) ? $upload_data['full_path'] : NULL;
							$image_info = ($uploaded_image_path && is_file($uploaded_image_path))
								? @getimagesize($uploaded_image_path)
								: FALSE;
							if ( ! is_string($image) || ! preg_match('/^[a-f0-9]{32}\.(jpg|jpeg|png|webp)$/', $image)
								|| ! is_array($image_info) || empty($image_info['mime'])
								|| ! in_array($image_info['mime'], array('image/jpeg', 'image/png', 'image/webp'), TRUE))
							{
								if ($uploaded_image_path && is_file($uploaded_image_path) && ! @unlink($uploaded_image_path))
								{
									log_message('error', 'Could not remove rejected hazard photo upload.');
								}
								log_message('error', 'Uploaded hazard photo failed image validation.');
								$image = NULL;
								$uploaded_image_path = NULL;
								$upload_error = 'Choose a valid JPG, PNG, or WebP photo.';
							}
						}
					}
				}
				$notice_type = 'success';
				if ($upload_error !== '')
				{
					$notice = 'Photo upload failed: ' . $upload_error;
					$notice_type = 'error';
				}
				else
				{
					$result = $this->Hazard_model->save($this->input->post(), $id, $image);
					$notice = $result['ok']
						? ($id > 0 ? 'Hazard pin updated.' : 'Hazard pin saved.')
						: $result['error'];
					$notice_type = $result['ok'] ? 'success' : 'error';
					if ( ! $result['ok'] && $image !== NULL && ! $this->remove_hazard_image($image))
					{
						$notice .= ' The uploaded photo could not be removed; contact the system administrator.';
					}
					elseif ($result['ok'] && $image !== NULL && $existing && ! empty($existing['image'])
						&& ! $this->remove_hazard_image($existing['image']))
					{
						$notice .= ' The previous photo could not be removed; contact the system administrator.';
						$notice_type = 'warning';
					}
				}
			}
			$this->set_admin_notice($notice, $notice_type);
			redirect('admin/hazards');
			return;
		}

		$edit = $this->input->get('edit')
			? $this->Hazard_model->find((int) $this->input->get('edit'))
			: NULL;
		$this->render('hazards', array(
			'page_title'   => 'Hazard Map Pins',
			'page_heading' => 'Hazard map pins',
			'page_lede'    => 'Mark hazard locations on the resident map. Marker colors identify the hazard type.',
			'hazards'      => $this->Hazard_model->all(),
			'hazard_types' => $this->Hazard_model->types(),
			'barangays'    => $this->Hazard_model->barangays(),
			'edit_row'     => $edit,
			'sync_notice'  => $this->session->flashdata('sync_notice'),
		));
	}

	protected function remove_hazard_image($name)
	{
		if ( ! is_string($name) || ! preg_match('/^[a-f0-9]{32}\.(jpg|jpeg|png|webp)$/', $name))
		{
			return FALSE;
		}
		$path = APPPATH . 'data' . DIRECTORY_SEPARATOR . 'hazard_uploads' . DIRECTORY_SEPARATOR . $name;
		if ( ! is_file($path))
		{
			return TRUE;
		}
		if ( ! @unlink($path))
		{
			log_message('error', 'Could not remove hazard photo ' . $name . '.');
			return FALSE;
		}
		return TRUE;
	}

	protected function set_admin_notice($message, $type = 'info')
	{
		if ( ! in_array($type, array('success', 'error', 'warning', 'info'), TRUE))
		{
			throw new InvalidArgumentException('The admin notice type is not valid.');
		}

		$this->session->set_flashdata('sync_notice', $message);
		$this->session->set_flashdata('sync_notice_type', $type);
	}

	protected function redirect_with_admin_notice($url, $message, $type)
	{
		$separator = strpos($url, '?') === FALSE ? '?' : '&';
		redirect($url . $separator . 'cloud_notice=' . rawurlencode((string) $message)
			. '&cloud_notice_type=' . rawurlencode((string) $type));
	}

	public function settings()
	{
		$this->require_admin();
		$this->load->model('Admin_portal_model');
		$ctx = $this->Admin_portal_model->portal_context();

		if ($this->input->method(TRUE) === 'POST')
		{
			$result = $this->Admin_portal_model->save_settings($this->input->post());
			$this->set_admin_notice(
				empty($result['ok'])
					? (isset($result['error']) ? $result['error'] : 'Could not save settings.')
					: 'Settings saved.',
				empty($result['ok']) ? 'error' : 'success'
			);
			redirect('admin/settings');
			return;
		}

		$this->load->library('web_push_service');
		$push_delivery = $this->web_push_service->client_config();
		$this->render('settings', array(
			'page_title'   => 'Settings',
			'page_heading' => 'Settings',
			'page_lede'    => 'Flood thresholds, monitoring windows, and notification preferences.',
			'sync_notice'  => $this->session->flashdata('sync_notice'),
			'ingest_url'   => rtrim(base_url(), '/') . '/index.php/api/ingest',
			'push_delivery_configured' => ! empty($push_delivery['configured']),
			'published_announcements' => $this->Admin_portal_model->count_published_announcements(),
		) + $ctx);
	}

	public function sync()
	{
		$this->require_admin();
		if ($this->input->method(TRUE) !== 'POST')
		{
			show_error('Cloud synchronization must be submitted from the Settings page.', 405);
			return;
		}
		$scope_raw = $this->input->post('sync_scope', TRUE);
		$scope = is_scalar($scope_raw) && trim((string) $scope_raw) !== ''
			? trim((string) $scope_raw)
			: 'both';
		if ( ! in_array($scope, array('water_level', 'user_accounts', 'both'), TRUE))
		{
			$message = 'Choose water level, user accounts, or both before syncing.';
			$this->set_admin_notice($message, 'error');
			$this->redirect_with_admin_notice(site_url('admin/settings'), $message, 'error');
			return;
		}
		$this->load->model('Sync_model');
		$result = $this->Sync_model->flush(NULL, $scope);
		$sync_ok = ! empty($result['ok']);
		$sync_changed = ! empty($result['pushed']);
		$sync_partial = ! $sync_ok && $sync_changed;
		$notice_type = $sync_partial ? 'warning' : ($sync_ok ? ($sync_changed ? 'success' : 'info') : 'error');
		$this->set_admin_notice(
			($sync_partial ? 'Sync partially completed. ' : ($sync_ok ? 'Sync complete. ' : 'Sync not successful. ')) . $result['message'],
			$notice_type
		);
		$return = trim((string) $this->input->post('return_to'));
		if ($return !== '' && $this->is_safe_admin_return($return))
		{
			$this->redirect_with_admin_notice($return, $result['message'], $notice_type);
			return;
		}
		$this->redirect_with_admin_notice(site_url('admin/settings'), $result['message'], $notice_type);
	}

	public function delete_pending_readings()
	{
		$this->require_admin();
		if ($this->input->method(TRUE) !== 'POST')
		{
			show_error('Pending water-level readings must be deleted from the Settings page.', 405);
			return;
		}

		$this->load->model('Sync_model');
		$result = $this->Sync_model->delete_pending_readings();
		$notice_type = empty($result['ok'])
			? 'error'
			: ((int) $result['deleted'] > 0 ? 'success' : 'info');
		$this->set_admin_notice($result['message'], $notice_type);
		$this->redirect_with_admin_notice(site_url('admin/settings'), $result['message'], $notice_type);
	}

	public function pull_cloud_readings()
	{
		$this->require_admin();
		if ($this->input->method(TRUE) !== 'POST')
		{
			show_error('Cloud readings must be imported from the Settings page.', 405);
			return;
		}

		$this->load->model('Sync_model');
		$result = $this->Sync_model->pull_cloud_readings();
		$notice_type = empty($result['ok'])
			? (! empty($result['imported']) ? 'warning' : 'error')
			: ((int) $result['imported'] > 0 ? 'success' : 'info');
		$this->set_admin_notice($result['message'], $notice_type);
		$this->redirect_with_admin_notice(site_url('admin/settings'), $result['message'], $notice_type);
	}

	public function pull_cloud_users()
	{
		$this->require_admin();
		if ($this->input->method(TRUE) !== 'POST')
		{
			show_error('Cloud resident accounts must be imported from the Settings page.', 405);
			return;
		}

		$this->load->model('Sync_model');
		$result = $this->Sync_model->pull_cloud_users();
		$notice_type = empty($result['ok'])
			? (! empty($result['imported']) ? 'warning' : 'error')
			: ((int) $result['imported'] > 0 ? 'success' : 'info');
		$this->set_admin_notice($result['message'], $notice_type);
		$this->redirect_with_admin_notice(site_url('admin/settings'), $result['message'], $notice_type);
	}

	public function auto_sync()
	{
		$this->require_admin();
		if ($this->input->method(TRUE) !== 'POST')
		{
			show_error('Automatic cloud sync must be changed from the Settings page.', 405);
			return;
		}

		$value = $this->input->post('sync_auto_enabled', TRUE);
		if ($value !== '1' && $value !== '0')
		{
			$this->set_admin_notice('Choose whether automatic cloud sync should be on or off.', 'error');
			redirect('admin/settings');
			return;
		}

		$this->load->model('Admin_portal_model');
		$result = $this->Admin_portal_model->set_sync_auto_enabled($value === '1');
		if (empty($result['ok']))
		{
			$this->set_admin_notice(
				isset($result['error']) ? $result['error'] : 'Could not save the automatic cloud sync setting.',
				'error'
			);
		}
		else
		{
			$this->set_admin_notice(
				$value === '1'
					? 'Automatic cloud sync is on. Pending data will be sent during normal background sync.'
					: 'Automatic cloud sync is off. Pending data stays local; manual sync remains available.',
				'success'
			);
		}
		redirect('admin/settings');
	}

	public function residents_export()
	{
		$this->require_admin();
		$this->load->model('Admin_portal_model');
		$search = trim((string) $this->input->get('q'));
		$status = trim((string) $this->input->get('status'));
		$barangay = trim((string) $this->input->get('barangay'));
		$rows = $this->Admin_portal_model->list_residents($search, $status, $barangay);
		$filters = array();
		if ($search !== '')
		{
			$filters[] = 'Search: ' . $search;
		}
		if ($status !== '')
		{
			$filters[] = 'Account activity: ' . $status;
		}
		if ($barangay !== '')
		{
			$filters[] = 'Barangay: ' . $barangay;
		}
		$period = 'Resident accounts as of ' . date('Y-m-d');
		$options = $this->report_options('RESIDENTS', $period, implode(' | ', $filters));
		$columns = array(
			'report_reference', 'generated_at', 'generated_by', 'reporting_period',
			'name', 'mobile_number', 'barangay', 'username', 'registered_at',
			'last_sign_in_at', 'sign_in_count', 'sms_contact_status',
		);
		$csv_rows = array();
		foreach ($rows as $row)
		{
			$csv_rows[] = $this->report_csv_row($columns, array(
				'report_reference' => $options['reference'],
				'generated_at' => $options['generated_at'],
				'generated_by' => $options['generated_by'],
				'reporting_period' => $period,
			), array(
				'name' => isset($row['name']) ? $row['name'] : '',
				'mobile_number' => isset($row['phone']) ? $row['phone'] : '',
				'barangay' => isset($row['barangay']) ? $row['barangay'] : '',
				'username' => isset($row['username']) ? $row['username'] : '',
				'registered_at' => $this->export_datetime(isset($row['created_at']) ? $row['created_at'] : ''),
				'last_sign_in_at' => $this->export_datetime(isset($row['last_login_at_display']) ? $row['last_login_at_display'] : ''),
				'sign_in_count' => isset($row['login_count']) ? (int) $row['login_count'] : 0,
				'sms_contact_status' => isset($row['notify_status']) ? $row['notify_status'] : (! empty($row['phone']) ? 'Ready' : 'No phone'),
			));
		}
		$filename = 'dulag-resident-directory-as-of-' . date('Y-m-d') . '.csv';
		$this->report_csv_download($filename, $columns, $csv_rows);
	}

	public function residents_export_pdf()
	{
		$this->require_admin();
		$this->load->model('Admin_portal_model');
		$this->load->model('Hazard_model');
		$search = trim((string) $this->input->get('q'));
		$status = trim((string) $this->input->get('status'));
		$barangay = trim((string) $this->input->get('barangay'));
		$rows = $this->Admin_portal_model->list_residents($search, $status, $barangay);
		$barangays = $this->Hazard_model->barangays();
		$barangay_label = $barangay === '__none__'
			? 'Not specified'
			: ($barangay !== '' && isset($barangays[$barangay]) ? $barangays[$barangay] : ($barangay !== '' ? $barangay : 'All barangays'));
		$status_labels = array(
			'' => 'All account activity',
			'active' => 'Signed in at least once',
			'no_phone' => 'Missing mobile number',
		);
		$filter_parts = array();
		if ($search !== '')
		{
			$filter_parts[] = 'Search: ' . $search;
		}
		if ($barangay !== '')
		{
			$filter_parts[] = 'Barangay: ' . $barangay_label;
		}
		$filter_parts[] = isset($status_labels[$status]) ? $status_labels[$status] : 'All account activity';

		$period = 'Resident accounts as of ' . date('Y-m-d');
		$options = $this->report_options('RESIDENTS', $period, implode(' | ', $filter_parts));
		$options['record_count'] = count($rows);
		$this->load->library('Residents_report_pdf');
		$pdf = $this->residents_report_pdf->render($rows, $options);

		$this->output
			->set_header('Content-Type: application/pdf')
			->set_header('Content-Disposition: attachment; filename=dulag-resident-directory-as-of-' . date('Y-m-d') . '.pdf')
			->set_header('Cache-Control: private, no-store, max-age=0')
			->set_header('X-Content-Type-Options: nosniff')
			->set_output($pdf);
	}

	protected function is_safe_admin_return($url)
	{
		if ($url === '')
		{
			return FALSE;
		}
		$base = rtrim(base_url(), '/');
		if (strpos($url, $base) === 0)
		{
			$path = substr($url, strlen($base));
		}
		else
		{
			$path = $url;
		}
		if ($path === '' || $path[0] !== '/')
		{
			return FALSE;
		}
		return (bool) preg_match('#/(admin|index\.php/admin)(/|$)#', $path);
	}

	public function history_export()
	{
		$this->require_admin();
		$this->load->model('Admin_portal_model');
		$date_from_raw = $this->input->get('date_from');
		$date_to_raw = $this->input->get('date_to');
		$date_from_ts = $this->parse_report_date($date_from_raw);
		$date_to_date = $this->parse_report_date($date_to_raw);
		if (($date_from_raw !== NULL && $date_from_raw !== '' && $date_from_ts === NULL)
			|| ($date_to_raw !== NULL && $date_to_raw !== '' && $date_to_date === NULL))
		{
			show_error('Please provide dates in YYYY-MM-DD format.', 400);
			return;
		}
		$date_to_ts = $date_to_date !== NULL ? strtotime('+1 day', $date_to_date) - 1 : NULL;
		if ($date_from_ts !== NULL && $date_to_ts !== NULL && $date_from_ts > $date_to_ts)
		{
			show_error('The start date must not be later than the end date.', 400);
			return;
		}
		$warning_raw = $this->input->get('warning');
		if ($warning_raw !== NULL && ! is_scalar($warning_raw))
		{
			show_error('The selected warning filter is not valid.', 400);
			return;
		}
		$warning = is_scalar($warning_raw) ? trim((string) $warning_raw) : '';
		$warning_levels = array('', 'green', 'yellow', 'red', 'below_alert_1');
		if ( ! in_array($warning, $warning_levels, TRUE))
		{
			show_error('The selected warning filter is not valid.', 400);
			return;
		}
		$filters = array(
			'warning'   => $warning,
			'date_from' => $date_from_ts,
			'date_to'   => $date_to_ts,
		);
		$rows = $this->Admin_portal_model->history_table(0, $filters);
		$period = $this->report_period_label($date_from_ts, $date_to_date);
		$filter_parts = array();
		if ($warning !== '')
		{
			$filter_parts[] = 'Warning: ' . $this->report_warning_label($warning);
		}
		$options = $this->report_options('HISTORY', $period, implode(' | ', $filter_parts));
		$columns = array(
			'report_reference', 'generated_at', 'generated_by', 'reporting_period',
			'datetime', 'water_level_cm', 'trend', 'rate_cm_min',
			'estimated_time_to_next_alert_level', 'warning_level', 'warning_level_basis', 'sensor_status_at_export',
			'sensor_status_basis', 'sync_status',
		);
		$csv_rows = array();
		foreach ($rows as $row)
		{
			$csv_rows[] = $this->report_csv_row($columns, array(
				'report_reference' => $options['reference'],
				'generated_at' => $options['generated_at'],
				'generated_by' => $options['generated_by'],
				'reporting_period' => $period,
			), array(
				'datetime' => $this->export_datetime(isset($row['ts']) ? $row['ts'] : NULL),
				'water_level_cm' => $this->export_number(isset($row['water_level_cm']) ? $row['water_level_cm'] : NULL, 2, TRUE),
				'trend' => isset($row['trend_label']) ? $row['trend_label'] : '',
				'rate_cm_min' => $this->export_number(isset($row['rate_cm_min']) ? $row['rate_cm_min'] : NULL),
				'estimated_time_to_next_alert_level' => isset($row['ett_label']) ? $row['ett_label'] : '',
				'warning_level' => isset($row['warning_label']) ? $row['warning_label'] : 'Warning level unavailable',
				'warning_level_basis' => 'Retrospective classification using current configured thresholds; calibration requires field validation',
				'sensor_status_at_export' => isset($row['sensor_label']) ? $row['sensor_label'] : 'Unavailable',
				'sensor_status_basis' => 'Derived from reading age at export; not stored per reading',
				'sync_status' => isset($row['sync_status']) ? $row['sync_status'] : 'Unavailable',
			));
		}
		$filename = 'dulag-water-level-history-' . $this->report_period_slug($date_from_ts, $date_to_date)
			. '-generated-' . date('Y-m-d') . '.csv';
		$this->report_csv_download($filename, $columns, $csv_rows);
	}

	public function history_export_pdf()
	{
		$this->require_admin();
		$this->load->model('Admin_portal_model');
		$date_from_raw = $this->input->get('date_from');
		$date_to_raw = $this->input->get('date_to');
		$date_from_ts = $this->parse_report_date($date_from_raw);
		$date_to_date = $this->parse_report_date($date_to_raw);
		if (($date_from_raw !== NULL && $date_from_raw !== '' && $date_from_ts === NULL)
			|| ($date_to_raw !== NULL && $date_to_raw !== '' && $date_to_date === NULL))
		{
			show_error('Please provide dates in YYYY-MM-DD format.', 400);
			return;
		}
		$date_to_ts = $date_to_date !== NULL ? strtotime('+1 day', $date_to_date) - 1 : NULL;
		if ($date_from_ts !== NULL && $date_to_ts !== NULL && $date_from_ts > $date_to_ts)
		{
			show_error('The start date must not be later than the end date.', 400);
			return;
		}
		$warning_raw = $this->input->get('warning');
		if ($warning_raw !== NULL && ! is_scalar($warning_raw))
		{
			show_error('The selected warning filter is not valid.', 400);
			return;
		}
		$warning = is_scalar($warning_raw) ? trim((string) $warning_raw) : '';
		if ( ! in_array($warning, array('', 'green', 'yellow', 'red', 'below_alert_1'), TRUE))
		{
			show_error('The selected warning filter is not valid.', 400);
			return;
		}
		$filters = array(
			'warning'   => $warning,
			'date_from' => $date_from_ts,
			'date_to'   => $date_to_ts,
		);
		$rows = $this->Admin_portal_model->history_table(0, $filters);
		$history_chart = $this->Admin_portal_model->history_chart_series();
		$chart_period_raw = $this->input->get('period');
		$chart_period = is_scalar($chart_period_raw) ? trim((string) $chart_period_raw) : '';
		if ( ! isset($history_chart['periods'][$chart_period]))
		{
			$chart_period = 'week';
		}
		$period = $this->report_period_label($date_from_ts, $date_to_date);
		$filter_parts = array();
		if ($warning !== '')
		{
			$filter_parts[] = 'Warning: ' . $this->report_warning_label($warning);
		}
		$options = $this->report_options('HISTORY', $period, implode(' | ', $filter_parts));
		$options['date_from'] = $date_from_ts !== NULL ? date('F j, Y', $date_from_ts) : 'All available dates';
		$options['date_to'] = $date_to_date !== NULL ? date('F j, Y', $date_to_date) : 'Present';
		$options['warning'] = $warning;
		$options['record_count'] = count($rows);
		$options['chart'] = $history_chart['periods'][$chart_period];
		$options['chart_label'] = $history_chart['periods'][$chart_period]['label'];
		$options['green_threshold'] = $history_chart['green'];
		$options['yellow_threshold'] = $history_chart['yellow'];
		$options['red_threshold'] = $history_chart['red'];
		$this->load->library('History_report_pdf');
		$pdf = $this->history_report_pdf->render($rows, $options);

		$this->output
			->set_header('Content-Type: application/pdf')
			->set_header('Content-Disposition: attachment; filename=dulag-water-level-history-' . $this->report_period_slug($date_from_ts, $date_to_date) . '-generated-' . date('Y-m-d') . '.pdf')
			->set_header('Cache-Control: private, no-store, max-age=0')
			->set_header('X-Content-Type-Options: nosniff')
			->set_output($pdf);
	}

	public function reports_export()
	{
		$this->require_admin();
		$this->load->model('Admin_portal_model');
		$ctx = $this->Admin_portal_model->portal_context();
		$since_30 = $this->Admin_portal_model->history_since(30);
		$summary = $this->Admin_portal_model->analytics_summary($since_30);
		$history_rows = $this->Admin_portal_model->history_table(0, array('since_ts' => $since_30));
		$alerts = $this->Admin_portal_model->list_alerts(20);
		$period = 'Last 30 days through ' . date('Y-m-d');
		$options = $this->report_options('OPERATIONS', $period, 'Reading detail: all stored readings in period; alert detail: latest 20 records across all dates');
		$has_readings = ! empty($summary['available']) && (int) $summary['readings'] > 0;
		$columns = array(
			'report_reference', 'generated_at', 'generated_by', 'reporting_period',
			'record_type', 'record_datetime', 'metric', 'value', 'unit', 'notes',
			'water_level_cm', 'trend', 'rate_cm_min', 'estimated_time_to_next_alert_level',
			'warning_level', 'warning_level_basis', 'sensor_status_at_export', 'sensor_status_basis', 'sync_status',
			'alert_title', 'alert_status',
			'acknowledged_at', 'acknowledged_by',
		);
		$csv_rows = array();
		$metadata = array(
			'report_reference' => $options['reference'],
			'generated_at' => $options['generated_at'],
			'generated_by' => $options['generated_by'],
			'reporting_period' => $period,
		);
		$add_row = function ($record_type, $values = array()) use (&$csv_rows, $columns, $metadata) {
			$csv_rows[] = $this->report_csv_row($columns, $metadata, array_merge(array('record_type' => $record_type), $values));
		};
		$current_level = $this->export_number(isset($ctx['monitor']['water_level_cm']) ? $ctx['monitor']['water_level_cm'] : NULL, 2, TRUE);
		$monitor_online = isset($ctx['monitor']['sensor_status']) && $ctx['monitor']['sensor_status'] === 'online';
		$add_row('summary', array(
			'metric' => 'Current water level',
			'value' => $current_level,
			'unit' => 'cm',
			'notes' => $current_level === ''
				? 'Unavailable; no valid level is available'
				: ($monitor_online ? 'Live station reading' : 'Last recorded reading; not live'),
		));
		$add_row('summary', array(
			'metric' => 'Warning status',
			'value' => $this->report_warning_label(isset($ctx['monitor']['warning_level']) ? $ctx['monitor']['warning_level'] : 'unavailable'),
			'notes' => 'Classified using configured thresholds; starting calibration is provisional',
		));
		$current_rate = $this->export_number(isset($ctx['monitor']['rate_cm_min']) ? $ctx['monitor']['rate_cm_min'] : NULL);
		$add_row('summary', array(
			'metric' => 'Rate of change',
			'value' => $current_rate,
			'unit' => 'cm/min',
			'notes' => isset($ctx['monitor']['trend_label']) ? $ctx['monitor']['trend_label'] : 'Latest station trend',
		));
		$add_row('summary', array(
			'metric' => 'Estimated time to next alert level',
			'value' => isset($ctx['monitor']['ett_label']) ? $ctx['monitor']['ett_label'] : 'Unavailable',
			'notes' => 'Estimate based on the latest trend',
		));
		$summary_metrics = array(
			array('Stored readings', (int) $summary['readings'], 'records'),
			array('Maximum water level', $has_readings ? number_format((float) $summary['max_level'], 2, '.', '') : '', 'cm'),
			array('Minimum water level', $has_readings ? number_format((float) $summary['min_level'], 2, '.', '') : '', 'cm'),
			array('Average water level', $has_readings ? number_format((float) $summary['avg_level'], 2, '.', '') : '', 'cm'),
			array('Alert Level 1 readings', (int) $summary['warning_counts']['green'], 'records'),
			array('Alert Level 2 readings', (int) $summary['warning_counts']['yellow'], 'records'),
			array('Alert Level 3 readings', (int) $summary['warning_counts']['red'], 'records'),
			array('Active alerts in recent log', count($alerts['active']), 'alerts'),
			array('Alert events in recent log', count($alerts['all']), 'alerts'),
		);
		foreach ($summary_metrics as $metric)
		{
			$add_row('summary', array(
				'metric' => $metric[0],
				'value' => $metric[1],
				'unit' => $metric[2],
				'notes' => $metric[0] === 'Stored readings' || strpos($metric[0], 'water level') !== FALSE
					? ($has_readings ? 'Last 30 days' : 'No stored readings in this period')
					: 'Last 30 days; alert detail below covers latest 20 records across all dates',
			));
		}
		foreach ($history_rows as $row)
		{
			$add_row('water_level_reading', array(
				'record_datetime' => $this->export_datetime(isset($row['ts']) ? $row['ts'] : NULL),
				'water_level_cm' => $this->export_number(isset($row['water_level_cm']) ? $row['water_level_cm'] : NULL, 2, TRUE),
				'trend' => isset($row['trend_label']) ? $row['trend_label'] : 'Unavailable',
				'rate_cm_min' => $this->export_number(isset($row['rate_cm_min']) ? $row['rate_cm_min'] : NULL),
				'estimated_time_to_next_alert_level' => isset($row['ett_label']) ? $row['ett_label'] : 'Unavailable',
				'warning_level' => isset($row['warning_label']) ? $row['warning_label'] : 'Warning level unavailable',
				'warning_level_basis' => 'Retrospective classification using current configured thresholds; calibration requires field validation',
				'sensor_status_at_export' => isset($row['sensor_label']) ? $row['sensor_label'] : 'Unavailable',
				'sensor_status_basis' => 'Derived from reading age at export; not stored per reading',
				'sync_status' => isset($row['sync_status']) ? $row['sync_status'] : 'Unavailable',
			));
		}
		foreach ($alerts['all'] as $alert)
		{
			$add_row('flood_alert', array(
				'record_datetime' => $this->export_datetime(isset($alert['triggered_at']) ? $alert['triggered_at'] : ''),
				'water_level_cm' => $this->export_number(isset($alert['water_level_cm']) ? $alert['water_level_cm'] : NULL, 2, TRUE),
				'warning_level' => $this->report_warning_label(isset($alert['warning_level']) ? $alert['warning_level'] : 'unavailable'),
				'warning_level_basis' => 'Stored flood alert event classification',
				'alert_title' => isset($alert['title']) ? $alert['title'] : '',
				'alert_status' => isset($alert['status']) ? ucfirst($alert['status']) : 'Unavailable',
				'acknowledged_at' => $this->export_datetime(isset($alert['acknowledged_at']) ? $alert['acknowledged_at'] : ''),
				'acknowledged_by' => isset($alert['acknowledged_by']) ? $alert['acknowledged_by'] : '',
			));
		}
		$filename = 'dulag-operations-report-last-30-days-generated-' . date('Y-m-d') . '.csv';
		$this->report_csv_download($filename, $columns, $csv_rows);
	}

	public function reports_export_pdf()
	{
		$this->require_admin();
		$this->load->model('Admin_portal_model');
		$ctx = $this->Admin_portal_model->portal_context();
		$since_30 = $this->Admin_portal_model->history_since(30);
		$summary = $this->Admin_portal_model->analytics_summary($since_30);
		$history_rows = $this->Admin_portal_model->history_table(0, array('since_ts' => $since_30));
		$alerts = $this->Admin_portal_model->list_alerts(20);
		$period = 'Last 30 days through ' . date('Y-m-d');
		$options = $this->report_options('OPERATIONS', $period, 'All stored readings in period; latest 20 alert events across all dates');
		$options['threshold_note'] = 'Configured starting thresholds are provisional and require field validation.';
		$this->load->library('Analytics_report_pdf');
		$pdf = $this->analytics_report_pdf->render($summary, $ctx['monitor'], $history_rows, $alerts, $options);
		$this->output
			->set_header('Content-Type: application/pdf')
			->set_header('Content-Disposition: attachment; filename=dulag-flood-monitoring-operations-last-30-days-generated-' . date('Y-m-d') . '.pdf')
			->set_header('Cache-Control: private, no-store, max-age=0')
			->set_header('X-Content-Type-Options: nosniff')
			->set_output($pdf);
	}

	public function alerts_export()
	{
		$this->require_admin();
		$this->load->model('Admin_portal_model');
		$alerts = $this->Admin_portal_model->list_alerts(0);
		$rows = $alerts['all'];
		$timestamps = array();
		foreach ($rows as $row)
		{
			$timestamp = isset($row['triggered_at']) ? strtotime($row['triggered_at']) : FALSE;
			if ($timestamp !== FALSE)
			{
				$timestamps[] = $timestamp;
			}
		}
		$period = empty($timestamps)
			? 'No stored alert events'
			: date('Y-m-d', min($timestamps)) . ' through ' . date('Y-m-d', max($timestamps));
		$options = $this->report_options('ALERTS', $period, 'All stored alert events');
		$columns = array(
			'report_reference', 'generated_at', 'generated_by', 'reporting_period',
			'alert_id', 'triggered_at', 'warning_level', 'water_level_cm',
			'title', 'description', 'status', 'acknowledged_at', 'acknowledged_by',
		);
		$csv_rows = array();
		foreach ($rows as $row)
		{
			$csv_rows[] = $this->report_csv_row($columns, array(
				'report_reference' => $options['reference'],
				'generated_at' => $options['generated_at'],
				'generated_by' => $options['generated_by'],
				'reporting_period' => $period,
			), array(
				'alert_id' => isset($row['id']) ? (int) $row['id'] : '',
				'triggered_at' => $this->export_datetime(isset($row['triggered_at']) ? $row['triggered_at'] : ''),
				'warning_level' => $this->report_warning_label(isset($row['warning_level']) ? $row['warning_level'] : 'unavailable'),
				'water_level_cm' => $this->export_number(isset($row['water_level_cm']) ? $row['water_level_cm'] : NULL, 2, TRUE),
				'title' => isset($row['title']) ? $row['title'] : '',
				'description' => isset($row['body']) ? $row['body'] : '',
				'status' => isset($row['status']) ? ucfirst($row['status']) : 'Unavailable',
				'acknowledged_at' => $this->export_datetime(isset($row['acknowledged_at']) ? $row['acknowledged_at'] : ''),
				'acknowledged_by' => isset($row['acknowledged_by']) ? $row['acknowledged_by'] : '',
			));
		}
		$period_slug = empty($timestamps)
			? 'no-records'
			: $this->report_period_slug(min($timestamps), max($timestamps));
		$filename = 'dulag-flood-alert-history-' . $period_slug . '-generated-' . date('Y-m-d') . '.csv';
		$this->report_csv_download($filename, $columns, $csv_rows);
	}

	protected function report_csv_download($filename, $columns, $rows)
	{
		if ( ! preg_match('/^[a-z0-9][a-z0-9._-]*\.csv$/', $filename))
		{
			throw new InvalidArgumentException('The report filename is not valid.');
		}
		$stream = fopen('php://temp/maxmemory:1048576', 'w+b');
		if ($stream === FALSE)
		{
			throw new RuntimeException('The CSV report could not be opened for writing.');
		}
		$this->write_report_csv_row($stream, $columns);
		foreach ($rows as $row)
		{
			$this->write_report_csv_row($stream, $row);
		}
		rewind($stream);
		$csv = stream_get_contents($stream);
		fclose($stream);
		if ($csv === FALSE)
		{
			throw new RuntimeException('The CSV report could not be read after generation.');
		}

		$this->output
			->set_header('Content-Type: text/csv; charset=utf-8')
			->set_header('Content-Disposition: attachment; filename="' . $filename . '"')
			->set_header('Cache-Control: private, no-store, max-age=0')
			->set_header('X-Content-Type-Options: nosniff')
			->set_output($csv);
	}

	protected function write_report_csv_row($stream, $values)
	{
		foreach ($values as $value)
		{
			if ($value !== NULL && ! is_scalar($value))
			{
				throw new InvalidArgumentException('CSV report values must be scalar or null.');
			}
		}
		if (fputcsv($stream, $values, ',', '"', '') === FALSE)
		{
			throw new RuntimeException('A CSV report row could not be written.');
		}
	}

	protected function parse_report_date($value)
	{
		if ( ! is_scalar($value))
		{
			return NULL;
		}
		$value = trim((string) $value);
		if ($value === '')
		{
			return NULL;
		}
		$date = DateTime::createFromFormat('!Y-m-d', $value);
		$errors = DateTime::getLastErrors();
		if ($date === FALSE
			|| $date->format('Y-m-d') !== $value
			|| (is_array($errors) && ($errors['warning_count'] > 0 || $errors['error_count'] > 0)))
		{
			return NULL;
		}
		return $date->getTimestamp();
	}

	protected function report_period_label($date_from, $date_to)
	{
		$from = $date_from !== NULL ? date('Y-m-d', $date_from) : NULL;
		$to = $date_to !== NULL ? date('Y-m-d', $date_to) : NULL;
		if ($from !== NULL && $to !== NULL)
		{
			return $from . ' through ' . $to;
		}
		if ($from !== NULL)
		{
			return 'From ' . $from . ' onward';
		}
		if ($to !== NULL)
		{
			return 'Through ' . $to;
		}
		return 'All available stored dates';
	}

	protected function report_period_slug($date_from, $date_to)
	{
		$from = $date_from !== NULL ? date('Y-m-d', $date_from) : 'all-dates';
		$to = $date_to !== NULL ? date('Y-m-d', $date_to) : 'present';
		return $from . '-to-' . $to;
	}

	protected function export_datetime($value)
	{
		if ($value === NULL || $value === '' || $value === '—')
		{
			return '';
		}
		$timestamp = is_numeric($value) ? (int) $value : strtotime((string) $value);
		return $timestamp === FALSE ? '' : date(DATE_ATOM, $timestamp);
	}

	protected function export_number($value, $precision = 2, $nonnegative = FALSE)
	{
		if ( ! is_numeric($value) || ! is_finite((float) $value) || ($nonnegative && (float) $value < 0))
		{
			return '';
		}
		return number_format((float) $value, (int) $precision, '.', '');
	}

	protected function report_options($prefix, $period, $filters = '')
	{
		$generated_timestamp = time();
		$generated_by = $this->session->userdata('auth_name');
		$generated_by = is_scalar($generated_by) && trim((string) $generated_by) !== ''
			? trim((string) $generated_by)
			: 'Not recorded';
		return array(
			'generated' => date('Y-m-d H:i:s T', $generated_timestamp),
			'generated_at' => date(DATE_ATOM, $generated_timestamp),
			'generated_by' => $generated_by,
			'reference' => 'DUL-FM-' . strtoupper($prefix) . '-' . date('Ymd-His', $generated_timestamp)
				. '-' . strtoupper(bin2hex(random_bytes(3))),
			'reporting_period' => $period,
			'filters' => $filters,
		);
	}

	protected function report_csv_row($columns, $metadata, $values)
	{
		$row = array_fill_keys($columns, '');
		foreach (array_merge($metadata, $values) as $key => $value)
		{
			if ( ! array_key_exists($key, $row))
			{
				throw new InvalidArgumentException('An export field is not defined in its CSV schema.');
			}
			$row[$key] = $value;
		}
		return array_values($row);
	}

	protected function report_warning_label($level)
	{
		$labels = array(
			'green' => 'Alert Level 1',
			'yellow' => 'Alert Level 2',
			'red' => 'Alert Level 3',
			'below_alert_1' => 'Below Alert Level 1',
			'unavailable' => 'Unavailable',
		);
		return isset($labels[$level]) ? $labels[$level] : 'Warning level unavailable';
	}

	protected function require_admin()
	{
		if ($this->session->userdata('auth_role') !== 'admin')
		{
			redirect('admin');
			exit;
		}
	}

	protected function render($section, $data)
	{
		$base = rtrim(base_url(), '/');
		$this->load->model('Notification_model');
		$notify_uid = $this->Notification_model->resolve_user_id_from_session();
		$data['notify_audience'] = 'admin';
		$data['notify_unread'] = ($notify_uid > 0)
			? $this->Notification_model->count_unread($notify_uid, 'admin')
			: 0;
		$data['notify_config'] = array(
			'listUrl'    => $base . '/index.php/api/notifications',
			'readUrl'    => $base . '/index.php/api/notifications/read',
			'readAllUrl' => $base . '/index.php/api/notifications/read_all',
			'pushStatusUrl' => $base . '/index.php/api/notifications/push_status',
			'pushSubscriptionUrl' => $base . '/index.php/api/notifications/push_subscription',
			'pushTestUrl' => $base . '/index.php/api/notifications/push_test',
			'serviceWorkerUrl' => $base . '/sw.js',
			'pollMs'     => 10000,
		);
		if ( ! isset($data['portal_stats']))
		{
			$this->load->model('Admin_portal_model');
			$this->load->model('Sync_model');
			$sync = $this->Sync_model->status();
			$data['portal_stats'] = array(
				'active_alerts' => $this->Admin_portal_model->count_active_alerts(),
				'residents'     => $this->Admin_portal_model->count_residents(),
				'pending_sync'  => isset($sync['pending_total']) ? (int) $sync['pending_total'] : 0,
				'sensor_online' => isset($data['monitor']['sensor_status']) && $data['monitor']['sensor_status'] === 'online',
			);
		}
		$payload = array_merge(array(
			'base_url'      => $base . '/',
			'asset_url'     => $base . '/assets/',
			'auth_name'     => $this->session->userdata('auth_name'),
			'auth_user'     => $this->session->userdata('auth_user'),
			'admin_section' => $section,
			'admin_nav'     => $this->nav,
			'status_url'    => $base . '/index.php/api/status',
			'logout_url'    => site_url('auth/logout'),
			'public_url'    => site_url('/'),
		), $data);

		$this->load->view('dash/admin/layout', $payload);
	}
}
