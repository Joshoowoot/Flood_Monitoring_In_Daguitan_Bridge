<?php
defined('BASEPATH') OR exit('No direct script access allowed');

#[\AllowDynamicProperties]
class Auth extends CI_Controller {

	public function __construct()
	{
		parent::__construct();
		$this->load->model('Auth_model');
		$this->load->helper(array('url', 'form'));
		$this->load->helper('auth_session');
		maintain_admin_session($this);
		maintain_resident_session($this);
	}

	public function login($role = 'user')
	{
		if ($role === 'admin' || $this->input->get('role') === 'admin')
		{
			redirect('admin');
			return;
		}

		if ($this->session->userdata('auth_user'))
		{
			return $this->redirect_for_role($this->session->userdata('auth_role'));
		}

		$error = '';
		$error_field = '';
		$username = '';
		if ($this->input->method(TRUE) === 'POST')
		{
			$username = trim((string) $this->input->post('username'));
			$password = (string) $this->input->post('password');

			if ($username === '' || $password === '')
			{
				$error = 'Enter your username or mobile number and password.';
				$error_field = $username === '' ? 'signin-username' : 'login-password';
			}
			else
			{
				$user = $this->Auth_model->verify($username, $password);
				if ( ! $user)
				{
					$error = 'Sign-in failed. Check that your username or mobile number and password are correct.';
				}
				elseif ($user['role'] !== 'user')
				{
					$error = 'This sign-in page is for residents only.';
					$error_field = 'signin-username';
				}
				elseif (empty($user['email_verified_at']))
				{
					$this->begin_resident_verification($user['id']);
					redirect('verification-pending');
					return;
				}
				else
				{
					$this->Auth_model->record_login($user);
					$this->establish_session($user);
					return $this->redirect_for_role($user['role']);
				}
			}
		}

		$data = $this->shell('Sign in');
		$data['error'] = $error;
		$data['error_field'] = $error_field;
		$data['username'] = $username;
		$data['name'] = '';
		$data['phone'] = '';
		$data['email'] = '';
		$data['barangay'] = '';
		$this->load->model('Hazard_model');
		$data['barangays'] = $this->Hazard_model->barangays();
		$data['auth_mode'] = 'signin';
		$this->load->view('auth/login', $data);
	}

	public function forgot_password()
	{
		$this->output->set_header('Cache-Control: no-store, private');
		if ($this->session->userdata('auth_user'))
		{
			return $this->redirect_for_role($this->session->userdata('auth_role'));
		}

		$email = strtolower(trim((string) $this->input->post('email')));
		$error = '';
		$notice = '';
		if ($this->input->method(TRUE) === 'POST')
		{
			if ( ! $this->Auth_model->is_valid_resident_email($email))
			{
				$error = 'Enter a valid email address.';
			}
			else
			{
				$issued = $this->Auth_model->issue_resident_password_reset_code(
					$email,
					(string) $this->input->ip_address()
				);
				if ( ! empty($issued['code'])
					&& ! $this->send_resident_password_reset_email($issued))
				{
					$this->Auth_model->clear_resident_password_reset_code(
						(int) $issued['user_id'],
						(string) $issued['code']
					);
				}

				$notice = 'If a resident account with that verified email address exists, a sign-in code will be sent if email delivery is available. The code expires in 10 minutes. If no message arrives after a minute, check your spam folder or contact the system administrator.';
			}
		}
		elseif ($this->input->method(TRUE) !== 'GET')
		{
			show_404();
			return;
		}

		$data = $this->shell('Account recovery');
		$data['email'] = $email;
		$data['error'] = $error;
		$data['notice'] = $notice;
		$data['success'] = '';
		$data['reset_code'] = '';
		$data['reset_open'] = ($notice !== '');
		$this->load->view('auth/forgot_password', $data);
	}

	public function reset_password()
	{
		$this->output->set_header('Cache-Control: no-store, private');
		if ($this->input->method(TRUE) !== 'POST')
		{
			redirect('forgot-password');
			return;
		}
		if ($this->session->userdata('auth_user'))
		{
			return $this->redirect_for_role($this->session->userdata('auth_role'));
		}

		$email = strtolower(trim((string) $this->input->post('email')));
		$code = trim((string) $this->input->post('code'));
		$error = '';

		if ( ! $this->Auth_model->is_valid_resident_email($email))
		{
			$error = 'Enter the verified email address where you requested the code.';
		}
		elseif ( ! preg_match('/^\d{6}$/', $code))
		{
			$error = 'Enter the six-digit code sent to your email.';
		}
		else
		{
			$result = $this->Auth_model->consume_resident_password_reset_code($email, $code);
			$status = isset($result['status']) ? $result['status'] : '';
			if ($status === 'authenticated')
			{
				$user = isset($result['user']) ? $result['user'] : NULL;
				if ( ! is_array($user)
					|| empty($user['id'])
					|| ! isset($user['username'], $user['name'], $user['role'])
					|| $user['role'] !== 'user')
				{
					log_message('error', 'A resident recovery code was consumed without a usable resident account record.');
					show_error('The account could not be signed in. Please contact the system administrator.', 500);
					return;
				}

				$this->Auth_model->record_login($user);
				$this->establish_session($user);
				return $this->redirect_for_role($user['role']);
			}

			$messages = array(
				'expired' => 'That code has expired. Request a new sign-in code and try again.',
				'too_many_attempts' => 'Too many incorrect attempts. Request a new sign-in code to continue.',
				'invalid_code' => 'That code could not be verified. Check it and try again, or request a new sign-in code.',
			);
			$error = isset($messages[$status]) ? $messages[$status] : 'Could not verify the sign-in code. Please try again.';
		}

		$data = $this->shell('Account recovery');
		$data['email'] = $email;
		$data['error'] = $error;
		$data['notice'] = '';
		$data['success'] = '';
		$data['reset_code'] = $code;
		$data['reset_open'] = TRUE;
		$this->load->view('auth/forgot_password', $data);
	}

	public function signup()
	{
		if ($this->session->userdata('auth_user'))
		{
			return $this->redirect_for_role($this->session->userdata('auth_role'));
		}

		$this->load->model('Hazard_model');
		$barangays = $this->Hazard_model->barangays();
		$error = '';
		$error_field = '';
		$username = '';
		$name = '';
		$phone = '';
		$email = '';
		$barangay = '';
		if ($this->input->method(TRUE) === 'POST')
		{
			$name = trim((string) $this->input->post('name'));
			$username = strtolower(trim((string) $this->input->post('username')));
			$phone = trim((string) $this->input->post('phone'));
			$email = strtolower(trim((string) $this->input->post('email')));
			$barangay = trim((string) $this->input->post('barangay'));
			$password = (string) $this->input->post('password');
			$confirm = (string) $this->input->post('password_confirm');

			if ( ! $this->Auth_model->is_valid_resident_name($name))
			{
				$error = 'Use 2–120 characters with at least one letter; spaces, apostrophes, periods, and hyphens are allowed.';
				$error_field = 'signup-name';
			}
			elseif ( ! isset($barangays[$barangay]))
			{
				$error = 'Select your barangay from the list.';
				$error_field = 'signup-barangay';
			}
			elseif ( ! $this->Auth_model->is_valid_username($username))
			{
				$error = 'Username must be 3–32 characters using letters, numbers, or underscore.';
				$error_field = 'signup-username';
			}
			elseif ( ! $this->Auth_model->is_valid_resident_password($password))
			{
				$error = 'Password must be at least 8 characters.';
				$error_field = 'signup-password';
			}
			elseif ($password !== $confirm)
			{
				$error = 'Passwords do not match.';
				$error_field = 'signup-password-confirm';
			}
			else
			{
				$result = $this->Auth_model->register_resident($username, $name, $phone, $email, $barangay, $password);
				if (empty($result['ok']))
				{
					$error = isset($result['error']) ? $result['error'] : 'Could not create your account.';
					$error_field = isset($result['field']) ? $result['field'] : '';
				}
				else
				{
					$this->load->model('Notification_model');
					$this->Notification_model->on_resident_signup($result['user']);
					$this->begin_resident_verification($result['user']['id']);
					$delivery = $this->send_resident_verification_email($result['user']['id']);
					$this->session->set_flashdata(
						! empty($delivery['ok']) ? 'verification_notice' : 'verification_error',
						! empty($delivery['ok'])
							? 'We sent a six-digit verification code to your email address. Enter it to activate your account.'
							: 'Your account was created, but the verification email could not be sent. ' . $delivery['error']
					);
					redirect('verification-pending');
					return;
				}
			}
		}

		$data = $this->shell('Sign up');
		$data['error'] = $error;
		$data['error_field'] = $error_field;
		$data['username'] = $username;
		$data['name'] = $name;
		$data['phone'] = $phone;
		$data['email'] = $email;
		$data['barangay'] = $barangay;
		$data['barangays'] = $barangays;
		$data['auth_mode'] = 'signup';
		$this->load->view('auth/login', $data);
	}

	public function verification_pending()
	{
		$this->output->set_header('Cache-Control: no-store, private');
		$user_id = (int) $this->session->userdata('resident_verification_user_id');
		$user = $user_id > 0 ? $this->Auth_model->pending_resident_by_id($user_id) : NULL;
		if ( ! $user)
		{
			$this->session->unset_userdata('resident_verification_user_id');
			redirect('login');
			return;
		}
		if ( ! empty($user['email_verified_at']))
		{
			return $this->complete_resident_verification($user);
		}

		$data = $this->shell('Verify your email');
		$data['user'] = $user;
		$data['notice'] = $this->session->flashdata('verification_notice');
		$data['error'] = $this->session->flashdata('verification_error');
		$data['email_missing'] = empty($user['email']);
		$this->load->view('auth/verification_pending', $data);
	}

	public function resend_verification()
	{
		$this->output->set_header('Cache-Control: no-store, private');
		if ($this->input->method(TRUE) !== 'POST')
		{
			show_404();
			return;
		}

		$user_id = (int) $this->session->userdata('resident_verification_user_id');
		$user = $user_id > 0 ? $this->Auth_model->pending_resident_by_id($user_id) : NULL;
		if ( ! $user)
		{
			$this->session->unset_userdata('resident_verification_user_id');
			redirect('login');
			return;
		}
		if ( ! empty($user['email_verified_at']))
		{
			return $this->complete_resident_verification($user);
		}

		$email = strtolower(trim((string) $this->input->post('email')));
		if ($email !== '' && $email !== strtolower((string) $user['email']))
		{
			$saved = $this->Auth_model->save_unverified_resident_email($user_id, $email);
			if (empty($saved['ok']))
			{
				$this->session->set_flashdata('verification_error', $saved['error']);
				redirect('verification-pending');
				return;
			}
		}

		$result = $this->send_resident_verification_email($user_id);
		$this->session->set_flashdata(
			! empty($result['ok']) ? 'verification_notice' : 'verification_error',
			! empty($result['ok'])
				? 'A new six-digit verification code has been sent. Codes expire after 10 minutes.'
				: 'Could not send the verification email. ' . $result['error']
		);
		redirect('verification-pending');
	}

	public function verify_email_code()
	{
		$this->output->set_header('Cache-Control: no-store, private');
		if ($this->input->method(TRUE) !== 'POST')
		{
			show_404();
			return;
		}

		$user_id = (int) $this->session->userdata('resident_verification_user_id');
		$user = $user_id > 0 ? $this->Auth_model->pending_resident_by_id($user_id) : NULL;
		if ( ! $user)
		{
			$this->session->unset_userdata('resident_verification_user_id');
			redirect('login');
			return;
		}

		$status = $this->Auth_model->verify_resident_email_code(
			$user_id,
			(string) $this->input->post('code')
		);
		if ($status === 'verified' || $status === 'already_verified')
		{
			$user = $this->Auth_model->pending_resident_by_id($user_id);
			if ($user)
			{
				return $this->complete_resident_verification($user);
			}
			$this->session->unset_userdata('resident_verification_user_id');
			redirect('login');
			return;
		}

		$messages = array(
			'expired' => 'That verification code has expired. Request a new code and try again.',
			'too_many_attempts' => 'Too many incorrect codes. Request a new code to continue.',
			'invalid_code' => 'That code is incorrect or invalid. Check the email and try again.',
		);
		$this->session->set_flashdata(
			'verification_error',
			isset($messages[$status]) ? $messages[$status] : 'Could not verify that code. Please request a new one.'
		);
		redirect('verification-pending');
	}

	public function verify_email($token = '')
	{
		$this->output->set_header('Cache-Control: no-store, private');
		$this->output->set_header('Referrer-Policy: no-referrer');
		$token = strtolower(trim((string) $token));
		if ($this->input->method(TRUE) === 'POST')
		{
			$token = strtolower(trim((string) $this->input->post('token')));
			$status = $this->Auth_model->verify_resident_email($token);
			if ($status === 'verified' || $status === 'already_verified')
			{
				$verification = $this->Auth_model->pending_resident_by_id(
					(int) $this->session->userdata('resident_verification_user_id')
				);
				if ($verification)
				{
					return $this->complete_resident_verification($verification);
				}
			}
			return $this->render_verification_result($status);
		}
		if ($this->input->method(TRUE) !== 'GET')
		{
			show_404();
			return;
		}

		$status = $this->Auth_model->resident_email_verification_status($token);
		if ($status !== 'ready')
		{
			return $this->render_verification_result($status);
		}

		$data = $this->shell('Confirm your email');
		$data['token'] = $token;
		$this->load->view('auth/verification_confirm', $data);
	}

	public function check_username()
	{
		if ($this->input->method(TRUE) !== 'POST')
		{
			return $this->output
				->set_status_header(405)
				->set_content_type('application/json', 'utf-8')
				->set_header('Cache-Control: no-store, private')
				->set_output(json_encode(array('error' => 'Use POST to check username availability.')));
		}

		$username = strtolower(trim((string) $this->input->post('username')));
		if ( ! $this->Auth_model->is_valid_username($username))
		{
			return $this->output
				->set_status_header(422)
				->set_content_type('application/json', 'utf-8')
				->set_header('Cache-Control: no-store, private')
				->set_output(json_encode(array('error' => 'Enter a valid username first.')));
		}

		return $this->output
			->set_status_header(200)
			->set_content_type('application/json', 'utf-8')
			->set_header('Cache-Control: no-store, private')
			->set_output(json_encode(array(
				'available' => ! $this->Auth_model->find_by_username($username),
			)));
	}

	public function logout()
	{
		$this->session->unset_userdata(array('auth_user', 'auth_name', 'auth_role', 'auth_phone', 'auth_barangay', 'auth_uid', 'auth_id'));
		$this->session->sess_destroy();
		redirect('/');
	}

	protected function establish_session($user)
	{
		$this->session->sess_regenerate(TRUE);
		$this->session->set_userdata(array(
			'auth_user'  => $user['username'],
			'auth_name'  => $user['name'],
			'auth_role'  => $user['role'],
			'auth_phone' => isset($user['phone']) ? $user['phone'] : '',
			'auth_barangay' => isset($user['barangay']) ? $user['barangay'] : '',
			'auth_uid'   => isset($user['record_uid']) ? $user['record_uid'] : '',
			'auth_id'    => isset($user['id']) ? (int) $user['id'] : 0,
		));
	}

	protected function begin_resident_verification($user_id)
	{
		$this->session->sess_regenerate(TRUE);
		$this->session->set_userdata('resident_verification_user_id', (int) $user_id);
	}

	protected function complete_resident_verification($user)
	{
		$this->Auth_model->record_login($user);
		$this->establish_session($user);
		$this->session->unset_userdata('resident_verification_user_id');
		redirect('portal');
	}

	protected function send_resident_verification_email($user_id)
	{
		$issued = $this->Auth_model->issue_resident_email_code($user_id);
		if (empty($issued['ok']))
		{
			$error = isset($issued['error']) ? $issued['error'] : 'Please try again later.';
			if (isset($issued['retry_after']))
			{
				$error .= ' Try again in ' . (int) $issued['retry_after'] . ' seconds.';
			}
			return array('ok' => FALSE, 'error' => $error);
		}

		$smtp = $this->config->item('admin_mfa_smtp', 'auth');
		$sender = 'mdrrmodulag2026@gmail.com';
		if ( ! is_array($smtp) || empty($smtp['host']) || empty($smtp['user'])
			|| empty($smtp['password']) || empty($smtp['port']))
		{
			log_message('error', 'Resident verification email is not configured with SMTP credentials.');
			return array('ok' => FALSE, 'error' => 'Email delivery is not configured. Contact the system administrator.');
		}

		$this->load->library('email');
		$this->email->clear(TRUE);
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
		$this->email->from($sender, 'Daguitan Flood Monitor');
		$this->email->to($issued['email']);
		$this->email->subject('Your Daguitan Flood Monitor verification code');
		$this->email->set_alt_message(
			"Your resident account verification code is: " . $issued['code']
			. "\n\nEnter this code on the resident verification page to activate your account."
			. "\n\nThis code expires in 10 minutes. Never share it with anyone."
			. "\n\nIf you did not start account verification, you can ignore this email."
		);
		$this->email->message($this->load->view('emails/security_code', array(
			'eyebrow' => 'Resident account verification',
			'heading' => 'Verify your email address',
			'intro' => 'Enter this code on the resident verification page to activate your account.',
			'code' => $issued['code'],
			'expiry_notice' => 'This code expires in 10 minutes.',
			'expiry_detail' => 'If it expires, request a new code from the verification page.',
			'closing_note' => 'If you did not start resident account verification, you can ignore this email. No action is needed.',
		), TRUE));
		$sent = $this->email->send();
		if ( ! $sent)
		{
			log_message('error', 'The resident verification email could not be delivered.');
			return array('ok' => FALSE, 'error' => 'Check the email address and SMTP settings, then try again after the resend cooldown.');
		}
		return array('ok' => TRUE);
	}

	protected function send_resident_password_reset_email($issued)
	{
		$smtp = $this->config->item('admin_mfa_smtp', 'auth');
		if ( ! is_array($smtp) || empty($smtp['host']) || empty($smtp['user'])
			|| empty($smtp['password']) || empty($smtp['port']))
		{
			log_message('error', 'Resident password-reset email is not configured with SMTP credentials.');
			return FALSE;
		}

		$this->load->library('email');
		$this->email->clear(TRUE);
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
		$this->email->to($issued['email']);
		$this->email->subject('Your Daguitan Flood Monitor sign-in code');
		$this->email->set_alt_message(
			"Your resident account sign-in code is: " . $issued['code']
			. "\n\nEnter this code on the account recovery page to sign in securely."
			. "\n\nThis code expires in 10 minutes. Never share it with anyone."
			. "\n\nIf you did not request a sign-in code, you can ignore this email."
		);
		$this->email->message($this->load->view('emails/security_code', array(
			'eyebrow' => 'Resident account security',
			'heading' => 'Sign in to your account',
			'intro' => 'Enter this code on the account recovery page to sign in securely.',
			'code' => $issued['code'],
			'expiry_notice' => 'This code expires in 10 minutes.',
			'expiry_detail' => 'If it expires, request a new code from the account recovery page.',
			'closing_note' => 'If you did not request a sign-in code, you can ignore this email. No action is needed.',
		), TRUE));
		if ( ! $this->email->send())
		{
			log_message('error', 'The resident sign-in-code email could not be delivered.');
			return FALSE;
		}

		return TRUE;
	}

	protected function render_verification_result($status)
	{
		$data = $this->shell('Email verification');
		$data['status'] = $status;
		$this->load->view('auth/verification_result', $data);
	}

	protected function redirect_for_role($role)
	{
		if ($role === 'admin')
		{
			redirect('admin');
			return;
		}
		redirect('portal');
	}

	protected function shell($title)
	{
		$base = rtrim(base_url(), '/');
		return array(
			'base_url'   => $base . '/',
			'asset_url'  => $base . '/assets/',
			'page_title' => $title,
		);
	}
}
