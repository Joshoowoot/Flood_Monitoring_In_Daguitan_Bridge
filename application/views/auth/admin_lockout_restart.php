<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
	<?php echo csrf_meta(); ?>
	<meta name="theme-color" content="#9b1224">
	<meta name="robots" content="noindex,nofollow">
	<title>Restart sign-in wait · Daguitan Flood Monitor</title>
	<link rel="icon" type="image/png" href="<?php echo html_escape($asset_url); ?>img/dulag-logo.png">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/landing.css">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/auth.css?v=20261211-admin-lockout-restart-v1">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/admin-login.css?v=20261211-recovery-ui-v2">
</head>
<body class="auth-body auth-body--admin auth-body--admin-recovery">
	<div class="auth-bg" aria-hidden="true"></div>
	<header class="auth-top">
		<a class="auth-top__brand" href="<?php echo site_url('/'); ?>">
			<img class="auth-ph-seal" src="<?php echo html_escape($asset_url); ?>img/dulag-logo.png" alt="" width="48" height="48">
			<div class="auth-top__titles">
				<p>Republic of the Philippines</p>
				<strong>Municipality of Dulag, Leyte</strong>
			</div>
		</a>
		<p class="auth-top__motto">Authorized Operations Access</p>
	</header>

	<main class="auth-shell" id="main">
		<section class="auth-panel auth-recovery-panel" aria-label="Administrator sign-in recovery">
			<section class="auth-card">
				<div class="auth-card__inner">
					<header class="auth-welcome">
						<div class="auth-recovery-mark auth-recovery-mark--<?php echo html_escape($state); ?>" aria-hidden="true">
							<?php if ($state === 'confirm'): ?>
								<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
							<?php elseif ($state === 'restarted'): ?>
								<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 11.2V12a8 8 0 1 1-2.35-5.65"/><path d="M20 4v6h-6"/><path d="m8.5 12 2.2 2.2 4.8-4.8"/></svg>
							<?php else: ?>
								<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v6"/><path d="M12 16.5h.01"/></svg>
							<?php endif; ?>
						</div>
						<p class="auth-admin-badge">
							<svg viewBox="0 0 24 24" width="15" height="15" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 19 6v5c0 4.7-3 8-7 10-4-2-7-5.3-7-10V6l7-3Z"/><path d="m9 12 2 2 4-4"/></svg>
							Administrator account security
						</p>
						<h1><?php echo $state === 'confirm' ? 'Confirm wait restart' : ($state === 'restarted' ? 'Wait restarted' : 'Link unavailable'); ?></h1>
						<p class="auth-lead">
							<?php if ($state === 'confirm'): ?>
								Confirm this request to restart the sign-in wait for your account.
							<?php elseif ($state === 'restarted'): ?>
								Your sign-in wait has restarted. Try again after 15 minutes.
							<?php else: ?>
								This link is invalid, expired, or has already been used.
							<?php endif; ?>
						</p>
					</header>

					<?php if ($state === 'confirm'): ?>
						<div class="auth-recovery-callout auth-recovery-callout--warning" role="note">
							<strong>This will not unlock sign-in immediately.</strong>
							<span>Confirming starts a fresh 15-minute wait. This one-time link expires in 10 minutes. Only confirm if you requested it.</span>
						</div>
						<form method="post" action="<?php echo site_url('admin/restart-login/' . rawurlencode($token)); ?>" class="auth-form">
							<?php echo csrf_field(); ?>
							<button class="btn btn--primary btn--block auth-submit auth-recovery-primary" type="submit">Confirm and restart wait</button>
						</form>
					<?php elseif ($state === 'restarted'): ?>
						<div class="auth-recovery-callout auth-recovery-callout--success" role="status">
							<strong>Cooldown restarted successfully</strong>
							<span>Wait 15 minutes from the confirmation time before trying to sign in.</span>
						</div>
					<?php else: ?>
						<div class="auth-recovery-callout auth-recovery-callout--error" role="alert">
							<strong>This recovery link can no longer be used.</strong>
							<span>It may have expired or already been confirmed. Recovery links work once and expire after 10 minutes.</span>
						</div>
						<p class="auth-recovery-help">Return to administrator sign in. If the account is still locked, request a new link there.</p>
					<?php endif; ?>

					<a class="btn btn--primary btn--block auth-submit auth-recovery-primary" href="<?php echo site_url('admin'); ?>">
						<?php echo $state === 'restarted' ? 'Return to sign in' : 'Administrator sign in'; ?>
						<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
					</a>
					<a class="auth-recovery-secondary" href="<?php echo site_url('/'); ?>">Back to public flood monitor</a>
				</div>
			</section>
		</section>
	</main>
</body>
</html>
