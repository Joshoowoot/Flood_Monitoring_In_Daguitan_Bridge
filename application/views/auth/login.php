<?php defined('BASEPATH') OR exit('No direct script access allowed');
$username = isset($username) ? $username : '';
$name = isset($name) ? $name : '';
$phone = isset($phone) ? $phone : '';
$email = isset($email) ? $email : '';
$barangay = isset($barangay) ? $barangay : '';
$barangays = isset($barangays) && is_array($barangays) ? $barangays : array();
$error = isset($error) ? $error : '';
$auth_mode = (isset($auth_mode) && $auth_mode === 'signup') ? 'signup' : 'signin';
$is_signup = ($auth_mode === 'signup');
$asset_v = '20261207-resident-password-recovery-v1';
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
	<?php echo csrf_meta(); ?>
	<meta name="theme-color" content="#210d16">
	<meta name="description" content="Sign in or create a resident account for the Daguitan Flood Monitor.">
	<title><?php echo html_escape($page_title); ?> · Daguitan Flood Monitor</title>
	<link rel="icon" type="image/png" href="<?php echo html_escape($asset_url); ?>img/dulag-logo.png">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/landing.css">
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400..900&amp;family=Manrope:wght@400..800&amp;display=optional">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/auth.css?v=<?php echo $asset_v; ?>">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/system-theme.css?v=20261121-unified-system-v131">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/typography.css?v=20261127-font-pair-v1">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/responsive.css?v=20261120-responsive-v3">
</head>
<body class="auth-body auth-body--resident auth-body--<?php echo $is_signup ? 'signup' : 'signin'; ?>" data-auth-mode="<?php echo $auth_mode; ?>">
	<div class="auth-bg" aria-hidden="true"></div>
	<div class="auth-corner auth-corner--tl" aria-hidden="true"></div>
	<div class="auth-corner auth-corner--br" aria-hidden="true"></div>

	<main class="auth-shell" id="main">
		<section class="auth-panel" aria-label="Resident account">
			<aside class="auth-intro">
				<div class="auth-intro__brand">
					<span class="auth-mark" aria-hidden="true">
						<img src="<?php echo html_escape($asset_url); ?>img/dulag-logo.png" alt="" width="64" height="64">
					</span>
					<p class="auth-kicker" data-auth-kicker-signin="Resident access" data-auth-kicker-signup="New resident">
						<?php echo $is_signup ? 'New resident' : 'Resident access'; ?>
					</p>
				</div>
				<div class="auth-intro__message">
					<h1>Stay Informed.<span>Stay Safe.</span></h1>
					<div class="auth-intro__support">
						<p class="auth-intro__copy" data-auth-copy-signin="Real-time flood monitoring and early warnings for Daguitan Bridge." data-auth-copy-signup="Real-time flood monitoring and early warnings for Daguitan Bridge.">Real-time flood monitoring and early warnings for Daguitan Bridge.</p>
					</div>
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
						<a class="auth-home-link" href="<?php echo site_url('/'); ?>">
							<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/><path d="M9 12h11"/></svg>
							<span>Back</span>
						</a>
					</div>

					<nav class="auth-tabs" role="tablist" aria-label="Sign in or sign up">
						<button class="auth-tab<?php echo $is_signup ? '' : ' is-active'; ?>" type="button" role="tab" data-auth-mode="signin" aria-controls="panel-signin" id="tab-signin"<?php echo $is_signup ? ' aria-selected="false"' : ' aria-selected="true" aria-current="page"'; ?>>Sign in</button>
						<button class="auth-tab<?php echo $is_signup ? ' is-active' : ''; ?>" type="button" role="tab" data-auth-mode="signup" aria-controls="panel-signup" id="tab-signup"<?php echo $is_signup ? ' aria-selected="true" aria-current="page"' : ' aria-selected="false"'; ?>>Sign up</button>
					</nav>

					<div class="auth-modes" id="authModes">
						<div class="auth-mode auth-mode--signin<?php echo $is_signup ? '' : ' is-active'; ?>" data-panel="signin" role="tabpanel" id="panel-signin" aria-labelledby="tab-signin" <?php echo $is_signup ? 'hidden' : ''; ?>>
							<header class="auth-welcome">
								<h2>Sign in</h2>
							</header>
							<?php if ($error && ! $is_signup): ?>
								<div class="auth-error" id="authError" role="alert" tabindex="-1" data-error-field="<?php echo html_escape($error_field); ?>">
									<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5m0 4h.01"/></svg>
									<div><strong>Unable to sign in</strong><p><?php echo html_escape($error); ?></p></div>
								</div>
							<?php endif; ?>
							<form method="post" action="<?php echo site_url('login'); ?>" class="auth-form" id="signinForm">
								<?php echo csrf_field(); ?>
								<label class="auth-field">
									<span class="auth-field__label">Username or mobile number</span>
									<span class="auth-field__control">
										<svg class="auth-icon" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
											<circle cx="12" cy="8" r="3.2"/><path d="M5 19c1.4-3.2 3.8-4.8 7-4.8S17.6 15.8 19 19"/>
										</svg>
										<input id="signin-username" type="text" name="username" required value="<?php echo $is_signup ? '' : html_escape($username); ?>" placeholder="juan or 09171234567" autocomplete="username" autocapitalize="none" spellcheck="false" enterkeyhint="next" aria-label="Username or mobile number">
									</span>
								</label>
								<label class="auth-field">
									<span class="auth-field__label">Password</span>
									<span class="auth-field__control auth-field__control--eye">
										<svg class="auth-icon" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
											<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>
										</svg>
										<input id="login-password" type="password" name="password" required placeholder="Your password" autocomplete="current-password" enterkeyhint="done">
										<button class="auth-eye" type="button" data-auth-toggle="login-password" aria-label="Show password" aria-pressed="false">
											<svg class="auth-eye__show" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" hidden><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
											<svg class="auth-eye__hide" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3l18 18"/><path d="M10.6 10.6A3 3 0 0 0 12 15a3 3 0 0 0 2.4-4.4"/><path d="M9.9 5.1A11 11 0 0 1 12 5c6.5 0 10 7 10 7a18 18 0 0 1-3.2 3.8"/><path d="M6.1 6.1A18 18 0 0 0 2 12s3.5 7 10 7c1.3 0 2.5-.2 3.6-.6"/></svg>
										</button>
									</span>
								</label>
								<button class="btn btn--primary btn--block auth-submit" type="submit" data-default-label="Sign in">Sign in</button>
							</form>
							<p class="auth-switch auth-forgot-password"><a href="<?php echo site_url('forgot-password'); ?>">Forgot password?</a></p>
							<p class="auth-switch">New here? <button type="button" class="auth-switch__btn" data-auth-mode="signup">Create an account</button></p>
						</div>

						<div class="auth-mode auth-mode--signup<?php echo $is_signup ? ' is-active' : ''; ?>" data-panel="signup" role="tabpanel" id="panel-signup" aria-labelledby="tab-signup" <?php echo $is_signup ? '' : 'hidden'; ?>>
							<header class="auth-welcome">
								<h2>Create your account</h2>
								<p class="auth-lead">Free resident registration. You can sign in with mobile later.</p>
							</header>
							<?php if ($error && $is_signup): ?>
								<div class="auth-error" id="authError" role="alert" tabindex="-1" data-error-field="<?php echo html_escape($error_field); ?>">
									<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5m0 4h.01"/></svg>
									<div><strong>Check your details</strong><p><?php echo html_escape($error); ?></p></div>
								</div>
							<?php endif; ?>
							<form method="post" action="<?php echo site_url('signup'); ?>" class="auth-form" id="signupForm" novalidate>
								<?php echo csrf_field(); ?>
								<div class="signup-progress" aria-label="Registration progress" aria-live="polite">
									<span class="signup-progress__step is-active" data-signup-progress="1">1. Personal details</span>
									<span class="signup-progress__line" aria-hidden="true"></span>
									<span class="signup-progress__step" data-signup-progress="2">2. Account security</span>
								</div>
								<fieldset class="auth-form-section signup-step is-active" data-signup-step="1">
								<label class="auth-field">
									<span class="auth-field__label">Full name</span>
									<span class="auth-field__control">
										<svg class="auth-icon" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
											<circle cx="12" cy="8" r="3.2"/><path d="M5 19c1.4-3.2 3.8-4.8 7-4.8S17.6 15.8 19 19"/>
										</svg>
										<input id="signup-name" type="text" name="name" required minlength="2" maxlength="120" value="<?php echo html_escape($name); ?>" placeholder="Juan Dela Cruz" autocomplete="name" enterkeyhint="next" aria-describedby="signup-name-hint signup-name-validation" aria-errormessage="signup-name-validation">
									</span>
									<span class="auth-hint" id="signup-name-hint">Use 2–120 characters with at least one letter; spaces, apostrophes, periods, and hyphens are allowed.</span>
									<span class="auth-hint auth-validation-message" id="signup-name-validation" role="status" aria-live="polite" hidden></span>
								</label>
								<label class="auth-field">
									<span class="auth-field__label">Mobile number</span>
									<span class="auth-field__control">
										<input id="signup-phone" type="tel" name="phone" required value="<?php echo html_escape($phone); ?>" placeholder="09171234567" autocomplete="tel" inputmode="numeric" maxlength="11" pattern="09[0-9]{9}" title="11 digits starting with 09" enterkeyhint="next" aria-describedby="signup-phone-hint signup-phone-validation" aria-errormessage="signup-phone-validation">
									</span>
									<span class="auth-hint" id="signup-phone-hint">Enter an 11-digit Philippine mobile number starting with 09.</span>
									<span class="auth-hint auth-validation-message" id="signup-phone-validation" role="status" aria-live="polite" hidden></span>
								</label>
								<label class="auth-field">
									<span class="auth-field__label">Email address</span>
									<span class="auth-field__control">
										<svg class="auth-icon" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
										<input id="signup-email" type="email" name="email" required maxlength="254" value="<?php echo html_escape($email); ?>" placeholder="you@example.com" autocomplete="email" inputmode="email" autocapitalize="none" spellcheck="false" aria-describedby="signup-email-hint signup-email-validation" aria-errormessage="signup-email-validation">
									</span>
									<span class="auth-hint" id="signup-email-hint">We will email a one-time verification link before you can sign in.</span>
									<span class="auth-hint auth-validation-message" id="signup-email-validation" role="status" aria-live="polite" hidden></span>
								</label>
								<label class="auth-field">
									<span class="auth-field__label">Barangay</span>
									<span class="auth-field__control">
										<svg class="auth-icon" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
											<path d="M3 10.5 12 4l9 6.5"/><path d="M5.5 9.5V20h13V9.5M9 20v-6h6v6"/>
										</svg>
										<select id="signup-barangay" name="barangay" required autocomplete="address-level3" enterkeyhint="done" aria-label="Select your barangay" aria-describedby="signup-barangay-hint signup-barangay-validation" aria-errormessage="signup-barangay-validation">
											<option value="">Select your barangay</option>
											<?php foreach ($barangays as $value => $label): ?>
												<option value="<?php echo html_escape($value); ?>"<?php echo $barangay === $value ? ' selected' : ''; ?>><?php echo html_escape($label); ?></option>
											<?php endforeach; ?>
										</select>
									</span>
									<span class="auth-hint" id="signup-barangay-hint">Choose the barangay where you currently live.</span>
									<span class="auth-hint auth-validation-message" id="signup-barangay-validation" role="status" aria-live="polite" hidden></span>
								</label>
								</fieldset>
								<fieldset class="auth-form-section signup-step" data-signup-step="2" hidden>
								<label class="auth-field">
									<span class="auth-field__label">Username</span>
									<span class="auth-field__control">
										<svg class="auth-icon" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
											<path d="M4 20V10l8-5 8 5v10"/><path d="M9 20v-6h6v6"/>
										</svg>
										<input id="signup-username" type="text" name="username" required value="<?php echo html_escape($username); ?>" placeholder="juan_delacruz" autocomplete="username" autocapitalize="none" spellcheck="false" pattern="[a-z0-9_]{3,32}" title="3–32 characters: letters, numbers, underscore" enterkeyhint="next" aria-describedby="signup-username-hint signup-username-validation" aria-errormessage="signup-username-validation">
									</span>
									<span class="auth-hint" id="signup-username-hint">Use 3–32 letters, numbers, or underscores. Availability is checked as you type.</span>
									<span class="auth-hint auth-validation-message" id="signup-username-validation" role="status" aria-live="polite" hidden></span>
								</label>
								<label class="auth-field">
									<span class="auth-field__label">Password</span>
									<span class="auth-field__control auth-field__control--eye">
										<svg class="auth-icon" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
											<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>
										</svg>
										<input id="signup-password" type="password" name="password" required minlength="8" placeholder="At least 8 characters" autocomplete="new-password" enterkeyhint="next" aria-describedby="signup-password-requirements signup-password-validation" aria-errormessage="signup-password-validation">
										<button class="auth-eye" type="button" data-auth-toggle="signup-password" aria-label="Show password" aria-pressed="false">
											<svg class="auth-eye__show" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" hidden><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
											<svg class="auth-eye__hide" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3l18 18"/><path d="M10.6 10.6A3 3 0 0 0 12 15a3 3 0 0 0 2.4-4.4"/><path d="M9.9 5.1A11 11 0 0 1 12 5c6.5 0 10 7 10 7a18 18 0 0 1-3.2 3.8"/><path d="M6.1 6.1A18 18 0 0 0 2 12s3.5 7 10 7c1.3 0 2.5-.2 3.6-.6"/></svg>
										</button>
									</span>
									<ul class="signup-password-requirements" id="signup-password-requirements" aria-label="Password requirements">
										<li data-password-requirement="length">At least 8 characters</li>
									</ul>
									<span class="auth-hint auth-validation-message" id="signup-password-validation" role="status" aria-live="polite" hidden></span>
								</label>
								<label class="auth-field">
									<span class="auth-field__label">Confirm password</span>
									<span class="auth-field__control auth-field__control--eye">
										<svg class="auth-icon" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
											<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>
										</svg>
										<input id="signup-password-confirm" type="password" name="password_confirm" required minlength="8" placeholder="Repeat password" autocomplete="new-password" enterkeyhint="done" aria-describedby="signup-password-confirm-validation" aria-errormessage="signup-password-confirm-validation">
										<button class="auth-eye" type="button" data-auth-toggle="signup-password-confirm" aria-label="Show password" aria-pressed="false">
											<svg class="auth-eye__show" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" hidden><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
											<svg class="auth-eye__hide" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3l18 18"/><path d="M10.6 10.6A3 3 0 0 0 12 15a3 3 0 0 0 2.4-4.4"/><path d="M9.9 5.1A11 11 0 0 1 12 5c6.5 0 10 7 10 7a18 18 0 0 1-3.2 3.8"/><path d="M6.1 6.1A18 18 0 0 0 2 12s3.5 7 10 7c1.3 0 2.5-.2 3.6-.6"/></svg>
										</button>
									</span>
									<span class="auth-hint auth-validation-message" id="signup-password-confirm-validation" role="status" aria-live="polite" hidden></span>
								</label>
								</fieldset>
								<div class="signup-navigation">
									<button class="btn signup-navigation__back" type="button" data-signup-back hidden>Back</button>
									<button class="btn btn--primary btn--block signup-navigation__next" type="button" data-signup-next>Continue</button>
									<button class="btn btn--primary btn--block auth-submit signup-navigation__submit" type="submit" hidden>Create account</button>
								</div>
							</form>
							<p class="auth-switch">Already registered? <button type="button" class="auth-switch__btn" data-auth-mode="signin">Sign in instead</button></p>
						</div>
					</div>

					<footer class="auth-card__actions">
						<p class="auth-trust">
							<svg viewBox="0 0 24 24" width="15" height="15" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l7 3v5c0 4.5-3 7.5-7 8.7C8 18.5 5 15.5 5 11V6l7-3z"/></svg>
							<span>Accounts are stored by MDRRMO Dulag for flood advisories and recovery.</span>
						</p>
					</footer>
				</div>
			</section>
		</section>
	</main>

	<script>
		window.DAGUITAN_AUTH = {
			loginUrl: <?php echo json_encode(site_url('login')); ?>,
			signupUrl: <?php echo json_encode(site_url('signup')); ?>,
			checkUsernameUrl: <?php echo json_encode(site_url('signup/check-username')); ?>
		};
	</script>
	<script src="<?php echo html_escape(base_url('assets/js/error-feedback-sound.js?v=20261201-error-sound-v1')); ?>"></script>
	<script src="<?php echo html_escape($asset_url); ?>js/auth.js?v=<?php echo $asset_v; ?>"></script>
	<script src="<?php echo html_escape($asset_url); ?>js/motion.js?v=20261112-motion"></script>
</body>
</html>
