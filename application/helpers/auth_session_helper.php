<?php
defined('BASEPATH') OR exit('No direct script access allowed');

if ( ! function_exists('maintain_admin_session'))
{
	function maintain_admin_session($ci)
	{
		if ($ci->session->userdata('auth_role') !== 'admin')
		{
			return;
		}

		$admin_id = (int) $ci->session->userdata('auth_id');
		$session_version = $ci->session->userdata('admin_auth_version');
		if ($admin_id < 1 || $session_version === FALSE || ! $ci->db->field_exists('admin_auth_version', 'users'))
		{
			$ci->session->sess_destroy();
			return;
		}

		$admin = $admin_id > 0
			? $ci->db->select('admin_auth_version')
				->where('id', $admin_id)
				->where('role', 'admin')
				->limit(1)
				->get('users')
				->row_array()
			: NULL;
		if ( ! $admin || (int) $session_version !== (int) $admin['admin_auth_version'])
		{
			$ci->session->sess_destroy();
			return;
		}

		$last_activity = (int) $ci->session->userdata('auth_last_activity');
		if ($last_activity < 1 || $last_activity < time() - 7200)
		{
			$ci->session->sess_destroy();
			return;
		}

		$ci->session->set_userdata('auth_last_activity', time());
	}
}

if ( ! function_exists('maintain_resident_session'))
{
	function maintain_resident_session($ci)
	{
		if ($ci->session->userdata('auth_role') !== 'user')
		{
			return TRUE;
		}

		$user_id = (int) $ci->session->userdata('auth_id');
		if ($user_id < 1 || ! $ci->db->field_exists('email_verified_at', 'users'))
		{
			$ci->session->sess_destroy();
			return FALSE;
		}

		$query = $ci->db
			->select('email_verified_at')
			->where('id', $user_id)
			->where('role', 'user')
			->limit(1)
			->get('users');
		if ( ! $query)
		{
			log_message('error', 'Could not validate resident email verification for the active session.');
			show_error('The authentication service is temporarily unavailable.', 500);
		}

		$user = $query->row_array();
		if ( ! $user || empty($user['email_verified_at']))
		{
			$ci->session->sess_destroy();
			return FALSE;
		}

		return TRUE;
	}
}

if ( ! function_exists('release_auth_session_lock'))
{
	function release_auth_session_lock()
	{
		if (session_status() === PHP_SESSION_ACTIVE)
		{
			session_write_close();
		}
	}
}
