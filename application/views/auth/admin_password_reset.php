<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<?php
$username = isset($username) ? (string) $username : '';
$code = isset($code) ? (string) $code : '';
$error = isset($error) ? (string) $error : '';
$notice = isset($notice) ? (string) $notice : '';
$success = isset($success) ? (string) $success : '';
$show_reset_form = ! empty($show_reset_form);
$heading = $success !== '' ? 'Password updated' : ($show_reset_form ? 'Enter your reset code' : 'Reset administrator password');
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
	<?php echo csrf_meta(); ?>
	<meta name="theme-color" content="#9b1224">
	<meta name="robots" content="noindex,nofollow">
	<meta name="description" content="Reset the MDRRMO administrator password.">
	<title>Administrator password recovery · Daguitan Flood Monitor</title>
	<link rel="icon" type="image/png" href="<?php echo html_escape($asset_url); ?>img/dulag-logo.png">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/landing.css">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/auth.css?v=20261211-admin-password-reset-v1">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/admin-login.css?v=20261211-recovery-ui-v3">
</head>
<body class="auth-body auth-body--admin auth-body--admin-recovery auth-password-reset-page">
	<div class="auth-bg" aria-hidden="true"></div>
	<header class="auth-top">
		<a class="auth-top__brand" href="<?php echo site_url('/'); ?>">
			<img class="auth-ph-seal" src="<?php echo html_escape($asset_url); ?>img/dulag-logo.png" alt="" width="48" height="48">
			<div class="auth-top__titles">
				<p>Republic of the Philippines</p>
				<strong>Municipality of Dulag, Leyte</strong>
			</div>
		</a>
		<p class="auth-top__motto">Administrator account security</p>
	</header>

	<main class="auth-shell" id="main">
		<section class="auth-panel auth-recovery-panel" aria-label="Administrator password recovery">
			<section class="auth-card">
				<div class="auth-card__inner">
					<header class="auth-welcome">
						<div class="auth-recovery-mark auth-recovery-mark--<?php echo $success !== '' ? 'restarted' : 'confirm'; ?>" aria-hidden="true">
							<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="10" width="14" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/><path d="M12 14v2"/></svg>
						</div>
						<p class="auth-admin-badge">
							<svg viewBox="0 0 24 24" width="15" height="15" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 19 6v5c0 4.7-3 8-7 10-4-2-7-5.3-7-10V6l7-3Z"/><path d="m9 12 2 2 4-4"/></svg>
							Secure account recovery
						</p>
						<?php if ($success === ''): ?>
							<ol class="auth-reset-steps" aria-label="Password reset steps">
								<li class="<?php echo $show_reset_form ? 'is-complete' : 'is-current'; ?>">
									<span class="auth-reset-steps__number"><?php echo $show_reset_form ? '✓' : '1'; ?></span>
									<span>Request code</span>
								</li>
								<li class="auth-reset-steps__connector" aria-hidden="true"></li>
								<li class="<?php echo $show_reset_form ? 'is-current' : ''; ?>">
									<span class="auth-reset-steps__number">2</span>
									<span>Set password</span>
								</li>
							</ol>
						<?php endif; ?>
						<h1><?php echo html_escape($heading); ?></h1>
						<p class="auth-lead">
							<?php if ($success !== ''): ?>
								Your password is changed. Use the new password the next time you sign in.
							<?php elseif ($show_reset_form): ?>
								Enter the six-digit email code and choose a new password.
							<?php else: ?>
								Request a six-digit code sent to the configured administrator security email.
							<?php endif; ?>
						</p>
					</header>

					<?php if ($error !== ''): ?>
						<div class="auth-recovery-callout auth-recovery-callout--error" role="alert">
							<strong>Unable to continue</strong>
							<span><?php echo html_escape($error); ?></span>
						</div>
					<?php endif; ?>
					<?php if ($notice !== ''): ?>
						<div class="auth-recovery-callout auth-recovery-callout--warning" role="status">
							<strong>Check your administrator email</strong>
							<span><?php echo html_escape($notice); ?></span>
						</div>
					<?php endif; ?>
					<?php if ($success !== ''): ?>
						<div class="auth-recovery-callout auth-recovery-callout--success" role="status">
							<strong>Password reset complete</strong>
							<span><?php echo html_escape($success); ?></span>
						</div>
					<?php endif; ?>

					<?php if ($success === ''): ?>
						<form method="post" action="<?php echo site_url($show_reset_form ? 'admin/reset-password' : 'admin/forgot-password'); ?>" class="auth-form">
							<?php echo csrf_field(); ?>
							<label class="auth-field">
								<span class="auth-field__label">Administrator username</span>
								<span class="auth-field__control">
									<input type="text" name="username" required maxlength="64" value="<?php echo html_escape($username); ?>" placeholder="Enter your username" autocomplete="username">
								</span>
							</label>

							<?php if ($show_reset_form): ?>
								<label class="auth-field">
									<span class="auth-field__label">Six-digit email code</span>
									<span class="auth-field__control">
										<input class="auth-code-input" type="text" name="code" required pattern="[0-9]{6}" minlength="6" maxlength="6" inputmode="numeric" autocomplete="one-time-code" value="<?php echo html_escape($code); ?>" placeholder="000000">
									</span>
									<small class="auth-field__hint">The code expires in 10 minutes and can be used once.</small>
								</label>
								<label class="auth-field">
									<span class="auth-field__label">New password</span>
									<span class="auth-field__control">
										<input type="password" name="password" required minlength="15" maxlength="72" autocomplete="new-password" placeholder="Choose a new password">
									</span>
									<small class="auth-field__hint">Use a unique password between 15 and 72 bytes.</small>
								</label>
								<label class="auth-field">
									<span class="auth-field__label">Confirm new password</span>
									<span class="auth-field__control">
										<input type="password" name="confirm_password" required minlength="15" maxlength="72" autocomplete="new-password" placeholder="Re-enter the new password">
									</span>
								</label>
								<button class="btn btn--primary btn--block auth-submit auth-recovery-primary" type="submit">
									<span>Change administrator password</span>
									<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 7 10 17l-5-5"/><path d="M12 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/></svg>
								</button>
							<?php else: ?>
								<button class="btn btn--primary btn--block auth-submit auth-recovery-primary" type="submit">
									<span>Email me a reset code</span>
									<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
								</button>
							<?php endif; ?>
						</form>
					<?php endif; ?>

					<?php if ($success !== ''): ?>
						<a class="btn btn--primary btn--block auth-submit auth-recovery-primary" href="<?php echo site_url('admin'); ?>">
							<span>Return to administrator sign in</span>
							<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
						</a>
					<?php endif; ?>
					<nav class="auth-recovery-footer" aria-label="Recovery navigation">
						<?php if ($show_reset_form && $success === ''): ?>
							<a href="<?php echo site_url('admin/forgot-password'); ?>">Request another code</a>
						<?php endif; ?>
						<?php if ($success === ''): ?>
							<a href="<?php echo site_url('admin'); ?>">Administrator sign in</a>
						<?php endif; ?>
						<a href="<?php echo site_url('/'); ?>">Public flood monitor</a>
					</nav>
				</div>
			</section>
		</section>
	</main>
	<script>
	(function () {
		var code = document.querySelector('input[name="code"]');
		if (!code) return;
		code.addEventListener('input', function () {
			code.value = code.value.replace(/\D/g, '').slice(0, 6);
		});
	})();
	</script>
</body>
</html>
