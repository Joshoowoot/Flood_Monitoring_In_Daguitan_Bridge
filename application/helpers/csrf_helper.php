<?php defined('BASEPATH') OR exit('No direct script access allowed');

if ( ! function_exists('csrf_field'))
{
	function csrf_field()
	{
		$ci =& get_instance();
		if ($ci->config->item('csrf_protection') !== TRUE)
		{
			return '';
		}

		return '<input type="hidden" name="' . html_escape($ci->security->get_csrf_token_name())
			. '" value="' . html_escape($ci->security->get_csrf_hash()) . '">';
	}
}

if ( ! function_exists('csrf_meta'))
{
	function csrf_meta()
	{
		$ci =& get_instance();
		if ($ci->config->item('csrf_protection') !== TRUE)
		{
			return '';
		}

		return '<meta name="csrf-token-name" content="' . html_escape($ci->security->get_csrf_token_name())
			. '">' . "\n\t" . '<meta name="csrf-token" content="' . html_escape($ci->security->get_csrf_hash()) . '">';
	}
}
