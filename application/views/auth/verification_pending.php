<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$error = isset($error) ? $error : '';
$notice = isset($notice) ? $notice : '';
$email_missing = ! empty($email_missing);
$email = isset($user['email']) ? (string) $user['email'] : '';
$asset_v = '20261201-resident-email-code-v4';
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
	<?php echo csrf_meta(); ?>
	<meta name="theme-color" content="#210d16">
	<meta name="description" content="Verify your email to access the Daguitan Flood Monitor Resident Portal.">
	<title><?php echo html_escape($page_title); ?> · Daguitan Flood Monitor</title>
	<link rel="icon" type="image/png" href="<?php echo html_escape($asset_url); ?>img/dulag-logo.png">
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400..900&amp;family=Manrope:wght@400..800&amp;display=optional">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/landing.css">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/auth.css?v=<?php echo $asset_v; ?>">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/system-theme.css?v=20261121-unified-system-v131">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/typography.css?v=20261127-font-pair-v1">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/responsive.css?v=20261120-responsive-v3">
</head>
<body class="auth-body auth-body--resident auth-body--verification">
	<div class="auth-bg" aria-hidden="true"></div>
	<div class="auth-corner auth-corner--tl" aria-hidden="true"></div>
	<div class="auth-corner auth-corner--br" aria-hidden="true"></div>

	<main class="auth-shell" id="main">
		<section class="auth-panel" aria-label="Resident email verification">
			<aside class="auth-intro">
				<div class="auth-intro__brand">
					<span class="auth-mark" aria-hidden="true">
						<img src="<?php echo html_escape($asset_url); ?>img/dulag-logo.png" alt="" width="64" height="64">
					</span>
					<p class="auth-kicker">Secure resident access</p>
				</div>
				<div class="auth-intro__message">
					<h2 class="verification-hero-title" aria-hidden="true">Almost there.<span>Stay informed.</span></h2>
					<div class="auth-intro__support">
						<p class="auth-intro__copy">Verify your email address to activate your account and access local flood updates, early warnings, and your Resident Portal.</p>
					</div>
					<ol class="verification-steps" aria-label="Account setup progress">
						<li class="is-complete"><span>01</span><strong>Account details</strong><span class="verification-step-status">Complete</span></li>
						<li class="is-current"><span>02</span><strong>Email verification</strong><span class="verification-step-status">In progress</span></li>
						<li><span>03</span><strong>Resident Portal</strong><span class="verification-step-status">Next</span></li>
					</ol>
				</div>
				<footer class="auth-intro__institution">
					<strong>MDRRMO Dulag</strong>
					<p>Daguitan Flood Monitoring <span aria-hidden="true">•</span> Early Warning</p>
				</footer>
			</aside>

			<section class="auth-card">
				<div class="auth-card__inner">
					<div class="auth-mobile-header">
						<div class="auth-card__brand">
							<img src="<?php echo html_escape($asset_url); ?>img/dulag-logo.png" alt="" width="40" height="40">
							<div>
								<p class="auth-kicker">MDRRMO Dulag</p>
								<strong>Daguitan Flood Monitor</strong>
							</div>
						</div>
						<a class="auth-home-link" href="<?php echo site_url('login'); ?>">
							<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/><path d="M9 12h11"/></svg>
							<span>Sign in</span>
						</a>
					</div>

					<div class="verification-heading">
						<div class="auth-welcome__icon" aria-hidden="true">
							<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
						</div>
						<p class="verification-eyebrow">ACCOUNT SECURITY</p>
						<header class="auth-welcome">
							<h1><?php echo $email_missing ? 'Add your email' : 'Check your inbox'; ?></h1>
							<p class="auth-lead"><?php echo $email_missing ? 'Add an email address to receive your one-time verification code.' : 'Enter your six-digit code. We will verify your email, sign you in, and take you straight to the Resident Portal.'; ?></p>
						</header>
					</div>

					<?php if ($notice !== ''): ?>
						<div class="auth-success verification-message" role="status">
							<svg viewBox="0 0 24 24" width="19" height="19" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 4 4L19 6"/></svg>
							<p><?php echo html_escape($notice); ?></p>
						</div>
					<?php endif; ?>
					<?php if ($error !== ''): ?>
						<div class="auth-error verification-message" role="alert">
							<svg viewBox="0 0 24 24" width="19" height="19" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5m0 4h.01"/></svg>
							<p><?php echo html_escape($error); ?></p>
						</div>
					<?php endif; ?>

					<?php if ($email_missing): ?>
						<form method="post" action="<?php echo site_url('verification/resend'); ?>" class="auth-form verification-form">
							<?php echo csrf_field(); ?>
							<label class="auth-field" for="verification-email">
								<span class="auth-field__label">Email address</span>
								<span class="auth-field__control">
									<svg class="auth-icon" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
									<input id="verification-email" type="email" name="email" required maxlength="254" autocomplete="email" inputmode="email" autocapitalize="none" placeholder="you@example.com">
								</span>
								<span class="auth-hint">Use an inbox you can open now. Your code expires in 10 minutes.</span>
							</label>
							<button class="btn btn--primary btn--block auth-submit" type="submit">
								Send verification code
								<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
							</button>
						</form>
					<?php else: ?>
						<div class="verification-recipient">
							<span class="verification-recipient__icon" aria-hidden="true">
								<svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
							</span>
							<span><small>CODE SENT TO</small><strong><?php echo html_escape($email); ?></strong></span>
							<span class="verification-expiry">
								<svg viewBox="0 0 24 24" width="14" height="14" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
								10 min
							</span>
						</div>
						<form method="post" action="<?php echo site_url('verification/confirm'); ?>" class="auth-form verification-form" id="verification-code-form">
							<?php echo csrf_field(); ?>
							<label class="auth-field" for="verification-code">
								<span class="auth-field__label">6-digit verification code</span>
								<span class="auth-field__control">
									<input class="verification-code-input" id="verification-code" type="text" name="code" required inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" placeholder="000000" aria-label="Six-digit verification code" autofocus>
								</span>
								<span class="auth-hint">Enter or paste all six digits. A valid code submits automatically and signs you in directly.</span>
							</label>
							<button class="btn btn--primary btn--block auth-submit verification-submit" type="submit">
								Continue to Resident Portal
								<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
							</button>
						</form>
						<div class="verification-resend">
							<p>Didn't receive the code? Check your spam folder or</p>
							<form method="post" action="<?php echo site_url('verification/resend'); ?>">
								<?php echo csrf_field(); ?>
								<button class="verification-resend__button" type="submit">Resend code</button>
							</form>
						</div>
					<?php endif; ?>

					<div class="verification-security-note">
						<svg viewBox="0 0 24 24" width="17" height="17" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 19 6v5c0 4.5-3 7.5-7 9-4-1.5-7-4.5-7-9V6l7-3Z"/><path d="m9 12 2 2 4-4"/></svg>
						<span>Never share your verification code with anyone.</span>
					</div>
				</div>
			</section>
		</section>
	</main>
	<?php if ( ! $email_missing): ?>
		<script>
			(function () {
				var input = document.getElementById('verification-code');
				var form = document.getElementById('verification-code-form');
				if (!input || !form) return;
				input.addEventListener('input', function () {
					var code = input.value.replace(/[^0-9]/g, '').slice(0, 6);
					if (input.value !== code) input.value = code;
					if (code.length === 6 && form.dataset.submitting !== 'true') {
						form.dataset.submitting = 'true';
						if (typeof form.requestSubmit === 'function') form.requestSubmit();
						else form.submit();
					}
				});
			})();
		</script>
	<?php endif; ?>
	<script src="<?php echo html_escape(base_url('assets/js/error-feedback-sound.js?v=20261201-error-sound-v1')); ?>"></script>
</body>
</html>
