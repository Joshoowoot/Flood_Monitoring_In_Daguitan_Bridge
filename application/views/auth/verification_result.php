<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$status = isset($status) ? $status : 'invalid';
$messages = array(
	'verified' => array('Email verified', 'Your resident account is now active. You can sign in to the Resident Portal.', 'login'),
	'already_verified' => array('Email already verified', 'This resident account is active. You can sign in to the Resident Portal.', 'login'),
	'expired' => array('Verification link expired', 'This link has expired. Sign in with your account to request a new verification email.', 'login'),
	'invalid' => array('Verification link not valid', 'This link may have already been used or is invalid. Sign in to request a new verification email.', 'login'),
);
$message = isset($messages[$status]) ? $messages[$status] : $messages['invalid'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php echo csrf_meta(); ?>
	<title><?php echo html_escape($page_title); ?> · Daguitan Flood Monitor</title>
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/auth.css">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/system-theme.css">
</head>
<body class="auth-body auth-body--resident auth-body--verification">
	<main class="auth-shell" id="main">
		<section class="auth-panel">
			<section class="auth-card">
				<div class="auth-card__inner">
					<header class="auth-welcome">
						<h2><?php echo html_escape($message[0]); ?></h2>
						<p class="auth-lead"><?php echo html_escape($message[1]); ?></p>
					</header>
					<a class="btn btn--primary btn--block" href="<?php echo site_url($message[2]); ?>">Continue to sign in</a>
				</div>
			</section>
		</section>
	</main>
</body>
</html>
