<?php
defined('BASEPATH') OR exit('No direct script access allowed');

#[\AllowDynamicProperties]
class Admin_security extends CI_Controller
{
	public function __construct()
	{
		parent::__construct();
		if ( ! is_cli())
		{
			show_404();
			exit;
		}

		$this->load->model('Auth_model');
		$this->load->library(array('encryption', 'totp'));
	}

	public function set_admin_password($username = '')
	{
		$user = $this->find_admin($username);
		$password = getenv('DAGUITAN_ADMIN_PASSWORD');
		putenv('DAGUITAN_ADMIN_PASSWORD');
		unset($_ENV['DAGUITAN_ADMIN_PASSWORD'], $_SERVER['DAGUITAN_ADMIN_PASSWORD']);
		if ( ! is_string($password) || strlen($password) < 15 || strlen($password) > 72)
		{
			return $this->fail('Set DAGUITAN_ADMIN_PASSWORD to a unique 15–72 byte password before running this command.');
		}
		if ( ! $this->Auth_model->set_admin_password($user['id'], $password))
		{
			return $this->fail('The admin password could not be updated.');
		}

		echo "Admin password updated. Existing admin sessions are invalidated.\n";
	}

	public function provision_admin($username = '', $name = 'MDRRMO Administrator')
	{
		$username = strtolower(trim((string) $username));
		$name = trim((string) $name);
		$password = getenv('DAGUITAN_ADMIN_PASSWORD');
		putenv('DAGUITAN_ADMIN_PASSWORD');
		unset($_ENV['DAGUITAN_ADMIN_PASSWORD'], $_SERVER['DAGUITAN_ADMIN_PASSWORD']);
		if ( ! is_string($password) || strlen($password) < 15 || strlen($password) > 72)
		{
			return $this->fail('Set DAGUITAN_ADMIN_PASSWORD to a unique 15–72 byte password before running this command.');
		}
		if ( ! $this->Auth_model->is_valid_username($username)
			|| ! $this->Auth_model->is_valid_resident_name($name))
		{
			return $this->fail('Provide a valid admin username and display name.');
		}
		if ( ! $this->Auth_model->create_admin_account($username, $name, $password))
		{
			return $this->fail('An admin already exists or the account could not be created.');
		}

		echo "Admin account created. Configure the admin email and SMTP credentials before signing in.\n";
	}

	public function enroll_mfa($username = '')
	{
		$user = $this->find_admin($username);
		if ( ! $this->Auth_model->admin_password_is_initialized($user))
		{
			return $this->fail('Set a new admin password before enrolling MFA.');
		}
		if ( ! empty($user['mfa_secret']))
		{
			return $this->fail('MFA is already enrolled. Run reset_mfa only if the authenticator must be replaced.');
		}

		$secret = $this->totp->generate_secret();
		$encrypted_secret = $this->encryption->encrypt($secret);
		if ( ! is_string($encrypted_secret) || $encrypted_secret === '')
		{
			return $this->fail('The authenticator secret could not be encrypted.');
		}

		$this->db
			->where('id', (int) $user['id'])
			->where('role', 'admin')
			->where('mfa_secret IS NULL', NULL, FALSE)
			->set('admin_auth_version', 'admin_auth_version + 1', FALSE)
			->update('users', array('mfa_secret' => $encrypted_secret, 'mfa_last_counter' => 0));
		if ($this->db->affected_rows() !== 1)
		{
			return $this->fail('The authenticator secret could not be saved.');
		}

		$issuer = 'Daguitan Monitor';
		$label = rawurlencode($issuer . ':' . $user['username']);
		$uri = 'otpauth://totp/' . $label . '?secret=' . $secret
			. '&issuer=' . rawurlencode($issuer) . '&algorithm=SHA1&digits=6&period=30';
		echo "Add this account to an authenticator app now. Keep the secret private.\n";
		echo 'Account: ' . $user['username'] . "\n";
		echo 'Secret: ' . $secret . "\n";
		echo 'OTP URI: ' . $uri . "\n";
	}

	public function reset_mfa($username = '')
	{
		$user = $this->find_admin($username);
		$this->db
			->where('id', (int) $user['id'])
			->where('role', 'admin')
			->set('admin_auth_version', 'admin_auth_version + 1', FALSE)
			->update('users', array('mfa_secret' => NULL, 'mfa_last_counter' => 0));
		if ($this->db->affected_rows() !== 1)
		{
			return $this->fail('The authenticator enrollment could not be reset.');
		}

		echo "MFA reset. Admin sign-in is blocked until enroll_mfa is run again.\n";
	}

	private function find_admin($username)
	{
		$username = strtolower(trim((string) $username));
		if ( ! $this->Auth_model->is_valid_username($username))
		{
			$this->fail('Provide the admin username as a CLI argument.');
		}

		$user = $this->Auth_model->find_by_username($username);
		if ( ! $user || $user['role'] !== 'admin')
		{
			$this->fail('No admin account matches that username.');
		}

		return $user;
	}

	private function fail($message)
	{
		fwrite(STDERR, $message . "\n");
		exit(1);
	}
}
