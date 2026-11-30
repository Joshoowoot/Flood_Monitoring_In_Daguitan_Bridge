<?php
defined('BASEPATH') OR exit('No direct script access allowed');

$config['auth_accounts'] = array();

$local_secrets_file = __DIR__ . DIRECTORY_SEPARATOR . 'secrets.php';
$local_secrets = is_file($local_secrets_file) ? require $local_secrets_file : array();
if ( ! is_array($local_secrets))
{
	$local_secrets = array();
}

$smtp_user = getenv('DAGUITAN_SMTP_USER');
$smtp_password = getenv('DAGUITAN_SMTP_APP_PASSWORD');
$smtp_host = getenv('DAGUITAN_SMTP_HOST');
$smtp_port = getenv('DAGUITAN_SMTP_PORT');

$config['admin_mfa_email'] = 'mdrrmodulag2026@gmail.com';
$config['admin_mfa_smtp'] = array(
	'host' => is_string($smtp_host) && $smtp_host !== '' ? $smtp_host : 'smtp.gmail.com',
	'port' => is_string($smtp_port) && ctype_digit($smtp_port) ? (int) $smtp_port : 587,
	'user' => is_string($smtp_user) && $smtp_user !== ''
		? $smtp_user
		: (isset($local_secrets['smtp_user']) ? $local_secrets['smtp_user'] : ''),
	'password' => is_string($smtp_password) && $smtp_password !== ''
		? $smtp_password
		: (isset($local_secrets['smtp_app_password']) ? $local_secrets['smtp_app_password'] : ''),
);
