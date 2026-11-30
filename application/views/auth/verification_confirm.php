<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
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
						<h2>Confirm your email</h2>
						<p class="auth-lead">Select the button below to activate your resident account.</p>
					</header>
					<form method="post" action="<?php echo site_url('verify-email/' . rawurlencode($token)); ?>" class="auth-form">
						<?php echo csrf_field(); ?>
						<input type="hidden" name="token" value="<?php echo html_escape($token); ?>">
						<button class="btn btn--primary btn--block auth-submit" type="submit">Verify email address</button>
					</form>
				</div>
			</section>
		</section>
	</main>
</body>
</html>
