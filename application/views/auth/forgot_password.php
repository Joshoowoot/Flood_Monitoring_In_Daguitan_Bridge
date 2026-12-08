<?php defined('BASEPATH') OR exit('No direct script access allowed');
$email = isset($email) ? $email : '';
$error = isset($error) ? $error : '';
$notice = isset($notice) ? $notice : '';
$success = isset($success) ? $success : '';
$reset_code = isset($reset_code) ? $reset_code : '';
$reset_open = ! empty($reset_open);
$recovery_heading = 'Sign in with a code';
$recovery_lead = 'Enter your verified email address and we’ll send you a six-digit sign-in code.';
if ($reset_open)
{
	$recovery_heading = 'Enter your sign-in code';
	$recovery_lead = 'Verify the code from your email to sign in. Your password will not be changed.';
}
elseif ($success !== '')
{
	$recovery_heading = 'Code verified';
	$recovery_lead = 'Your account is ready to use.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
	<?php echo csrf_meta(); ?>
	<meta name="theme-color" content="#210d16">
	<meta name="description" content="Recover access to your Daguitan Flood Monitor resident account.">
	<title><?php echo html_escape($page_title); ?> · Daguitan Flood Monitor</title>
	<link rel="icon" type="image/png" href="<?php echo html_escape($asset_url); ?>img/dulag-logo.png">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/landing.css">
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400..900&amp;family=Manrope:wght@400..800&amp;display=optional">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/auth.css?v=20261207-resident-password-recovery-v7">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/system-theme.css?v=20261121-unified-system-v131">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/typography.css?v=20261127-font-pair-v1">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/responsive.css?v=20261207-recovery-full-width-v1">
</head>
<body class="auth-body auth-body--resident auth-body--signin auth-body--recovery">
	<div class="auth-bg" aria-hidden="true"></div>
	<div class="auth-corner auth-corner--tl" aria-hidden="true"></div>
	<div class="auth-corner auth-corner--br" aria-hidden="true"></div>

	<main class="auth-shell" id="main">
		<section class="auth-panel" aria-label="Resident account recovery">
			<aside class="auth-intro">
				<div class="auth-intro__brand">
					<span class="auth-mark" aria-hidden="true">
						<img src="<?php echo html_escape($asset_url); ?>img/dulag-logo.png" alt="" width="64" height="64">
					</span>
					<p class="auth-kicker">Account security</p>
				</div>
				<div class="auth-intro__message">
					<h1>Sign in<span>securely.</span></h1>
					<div class="auth-intro__support">
						<p class="auth-intro__copy">Use a one-time code sent to your verified email. Verifying it signs you in without changing your password.</p>
					</div>
				</div>
				<ol class="auth-recovery-steps" aria-label="Sign-in steps">
					<li><span>1</span><div><strong>Request a code</strong><small>We’ll send it to your verified email.</small></div></li>
					<li><span>2</span><div><strong>Enter your code</strong><small>Use the six digits before they expire.</small></div></li>
					<li><span>3</span><div><strong>You’re signed in</strong><small>Your existing password stays unchanged.</small></div></li>
				</ol>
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

					<header class="auth-welcome">
						<p class="auth-recovery-eyebrow">Resident account recovery</p>
						<h2 id="recovery-heading" tabindex="-1"><?php echo html_escape($recovery_heading); ?></h2>
						<p class="auth-lead" id="recovery-lead"><?php echo html_escape($recovery_lead); ?></p>
					</header>

					<?php if ($error !== ''): ?>
					<div class="auth-error auth-recovery-feedback" role="alert" tabindex="-1">
						<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5m0 4h.01"/></svg>
						<div><strong>Unable to continue</strong><p><?php echo html_escape($error); ?></p></div>
					</div>
					<?php endif; ?>

					<?php if ($notice !== ''): ?>
					<div class="auth-notice auth-recovery-feedback" role="status">
						<svg viewBox="0 0 24 24" width="19" height="19" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 7h.01"/></svg>
						<span><?php echo html_escape($notice); ?></span>
					</div>
					<?php endif; ?>

					<?php if ($success !== ''): ?>
					<div class="auth-success auth-recovery-feedback" role="status">
						<p><?php echo html_escape($success); ?></p>
					</div>
					<?php endif; ?>

					<div class="auth-recovery-request-view" id="auth-recovery-request-view"<?php echo $reset_open ? ' hidden' : ''; ?>>
						<form method="post" action="<?php echo site_url('forgot-password'); ?>" class="auth-form auth-recovery-request">
							<?php echo csrf_field(); ?>
							<label class="auth-field">
								<span class="auth-field__label">Verified email address</span>
								<span class="auth-field__control">
									<input type="email" name="email" required maxlength="254" value="<?php echo html_escape($email); ?>" placeholder="name@example.com" autocomplete="email" inputmode="email" autocapitalize="none" spellcheck="false" aria-describedby="recovery-email-help">
								</span>
								<span class="auth-hint" id="recovery-email-help">Use the address you verified when you registered.</span>
							</label>
							<button class="btn btn--primary btn--block auth-submit" type="submit">
								<span>Email me a sign-in code</span>
								<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 6h16v12H4z"/><path d="m4 7 8 6 8-6"/></svg>
							</button>
						</form>
						<button class="auth-recovery-switch" type="button" data-recovery-mode="code" aria-controls="auth-recovery-code-view">
							<span>Already have a code?</span>
							<strong>Enter it here</strong>
							<svg viewBox="0 0 20 20" width="17" height="17" aria-hidden="true" fill="none"><path d="M4 10h11m-4-4 4 4-4 4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
						</button>
					</div>

					<section class="auth-recovery-code-view" id="auth-recovery-code-view" aria-label="Sign in with a code"<?php echo $reset_open ? '' : ' hidden'; ?>>
						<form method="post" action="<?php echo site_url('reset-password'); ?>" class="auth-form auth-recovery-code-form">
							<?php echo csrf_field(); ?>
							<label class="auth-field">
								<span class="auth-field__label">Verified email address</span>
								<span class="auth-field__control">
									<input type="email" name="email" required maxlength="254" value="<?php echo html_escape($email); ?>" placeholder="name@example.com" autocomplete="email" inputmode="email" autocapitalize="none" spellcheck="false">
								</span>
							</label>
							<label class="auth-field">
								<span class="auth-field__label">Six-digit code</span>
								<span class="auth-field__control">
									<input type="text" name="code" required inputmode="numeric" pattern="[0-9]{6}" minlength="6" maxlength="6" autocomplete="one-time-code" value="<?php echo html_escape($reset_code); ?>" placeholder="000000" aria-describedby="recovery-code-help">
								</span>
								<span class="auth-hint" id="recovery-code-help">The code expires after 10 minutes. Successful verification signs you in.</span>
							</label>
							<button class="btn btn--primary btn--block auth-submit" type="submit">Verify code and sign in</button>
						</form>
						<button class="auth-recovery-switch auth-recovery-switch--back" type="button" data-recovery-mode="request" aria-controls="auth-recovery-request-view">
							<svg viewBox="0 0 20 20" width="17" height="17" aria-hidden="true" fill="none"><path d="M16 10H5m4 4-4-4 4-4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
							<span>Need a new code?</span>
							<strong>Request one</strong>
						</button>
					</section>

					<p class="auth-notice auth-recovery-help">For security, sign-in codes are sent only to verified email addresses. If you no longer have access to yours, contact the system administrator.</p>
				</div>
			</section>
		</section>
	</main>
	<script>
	(function () {
		var requestView = document.getElementById('auth-recovery-request-view');
		var codeView = document.getElementById('auth-recovery-code-view');
		var heading = document.getElementById('recovery-heading');
		var lead = document.getElementById('recovery-lead');
		if (!requestView || !codeView || !heading || !lead) return;

		document.querySelectorAll('[data-recovery-mode]').forEach(function (button) {
			button.addEventListener('click', function () {
				var showCode = button.getAttribute('data-recovery-mode') === 'code';
				requestView.hidden = showCode;
				codeView.hidden = !showCode;
				heading.textContent = showCode ? 'Enter your sign-in code' : 'Sign in with a code';
				lead.textContent = showCode
					? 'Verify the code from your email to sign in. Your password will not be changed.'
					: 'Enter your verified email address and we’ll send you a six-digit sign-in code.';
				heading.focus();
			});
		});
	})();
	</script>
</body>
</html>
