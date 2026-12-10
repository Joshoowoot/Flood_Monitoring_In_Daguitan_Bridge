<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
	<meta name="theme-color" content="#9b1224">
	<meta name="robots" content="noindex,nofollow">
	<meta name="description" content="MDRRMO administrator sign in.">
	<?php echo csrf_meta(); ?>
	<title><?php echo html_escape($page_title); ?> · Daguitan Flood Monitor</title>
	<link rel="icon" type="image/png" href="<?php echo html_escape($asset_url); ?>img/dulag-logo.png">
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400..900&amp;family=Manrope:wght@400..800&amp;display=optional">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/landing.css">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/auth.css?v=20261122-mdrrmo-logo-v1">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/system-theme.css?v=20261121-unified-system-v131">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/typography.css?v=20261127-font-pair-v1">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/responsive.css?v=20261120-responsive-v3">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/admin-login.css?v=20261211-responsive-v1">
</head>
<body class="auth-body auth-body--admin<?php echo $email_challenge_active ? ' auth-body--admin-code' : ''; ?>">
	<div class="auth-bg" aria-hidden="true"></div>

	<header class="auth-top">
		<a class="auth-top__brand" href="<?php echo site_url('/'); ?>">
			<img class="auth-ph-seal" src="<?php echo html_escape($asset_url); ?>img/dulag-logo.png" alt="" width="48" height="48">
			<div class="auth-top__titles">
				<p>Republic of the Philippines</p>
				<strong>Municipality of Dulag, Leyte</strong>
			</div>
		</a>
		<p class="auth-top__motto">
			<svg viewBox="0 0 24 24" width="17" height="17" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 19 6v5c0 4.7-3 8-7 10-4-2-7-5.3-7-10V6l7-3Z"/><path d="m9 12 2 2 4-4"/></svg>
			<span>Authorized Operations Access</span>
		</p>
	</header>

	<main class="auth-shell" id="main">
		<section class="auth-panel" aria-label="Daquitan Monitor administrator access">
			<section class="auth-card">
				<div class="auth-card__inner">
					<header class="auth-welcome">
						<p class="auth-admin-badge">
							<svg viewBox="0 0 24 24" width="15" height="15" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 19 6v5c0 4.7-3 8-7 10-4-2-7-5.3-7-10V6l7-3Z"/><path d="m9 12 2 2 4-4"/></svg>
							Secure access
						</p>
						<h1>Administrator Sign In</h1>
						<p class="auth-lead"><?php echo $email_challenge_active ? 'Enter the email code to finish secure sign-in.' : 'Enter your credentials to access the MDRRMO operations console.'; ?></p>
					</header>
					<div class="auth-secure-note auth-secure-note--<?php echo html_escape($station_health['status']); ?>" role="status">
						<span class="auth-secure-note__icon" aria-hidden="true">
							<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="10" width="14" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/><circle cx="12" cy="15" r="1" fill="currentColor" stroke="none"/></svg>
						</span>
						<span><strong>Secure operations channel</strong><small><?php echo html_escape($station_health['label']); ?> · <?php echo html_escape($station_health['detail']); ?></small></span>
					</div>

					<?php if ($error): ?>
						<p class="auth-error" role="alert"><?php echo html_escape($error); ?></p>
					<?php endif; ?>
					<?php if ($notice): ?>
						<p class="auth-success" role="status"><?php echo html_escape($notice); ?></p>
					<?php endif; ?>

					<form method="post" action="<?php echo site_url('admin'); ?>" class="auth-form" id="adminLoginForm" autocomplete="on">
						<?php echo csrf_field(); ?>
						<?php if ($email_challenge_active): ?>
							<?php if ($login_locked): ?>
								<input type="hidden" name="username" value="<?php echo html_escape($email_challenge_username); ?>">
							<?php endif; ?>
							<p class="auth-field__hint">Password accepted. Three recent failed attempts require the emailed 6-digit code. It expires in 5 minutes.</p>
							<label class="auth-field">
								<span class="auth-field__label">Email verification code</span>
								<span class="auth-field__control">
									<input class="auth-code-input" type="text" name="email_code" required pattern="[0-9]{6}" inputmode="numeric" autocomplete="one-time-code" autocapitalize="off" spellcheck="false" aria-describedby="emailCodeHint" autofocus>
								</span>
								<small class="auth-field__hint" id="emailCodeHint">Enter the 6-digit code from your email.</small>
							</label>
						<?php else: ?>
							<label class="auth-field">
								<span class="auth-field__label">
									<svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" fill="currentColor"><circle cx="12" cy="7.5" r="3.5"/><path d="M4.5 20c.45-4 3.2-6 7.5-6s7.05 2 7.5 6z"/></svg>
									Username
								</span>
								<span class="auth-field__control">
									<svg class="auth-icon" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
										<circle cx="12" cy="8" r="3.2"/>
										<path d="M5 19c1.4-3.2 3.8-4.8 7-4.8S17.6 15.8 19 19"/>
									</svg>
									<input type="text" name="username" required maxlength="64" value="<?php echo html_escape($username); ?>" placeholder="Enter your username" autocomplete="username">
								</span>
							</label>
							<label class="auth-field">
								<span class="auth-field__label">
									<svg viewBox="0 0 24 24" width="15" height="15" aria-hidden="true" fill="currentColor"><path d="M7 10V7a5 5 0 0 1 10 0v3h1a2 2 0 0 1 2 2v8H4v-8a2 2 0 0 1 2-2zm2 0h6V7a3 3 0 0 0-6 0z"/></svg>
									Password
								</span>
								<span class="auth-field__control auth-field__control--eye">
									<svg class="auth-icon" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="10" width="14" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
									<input id="password" type="password" name="password" required maxlength="1024" placeholder="Enter your password" autocomplete="current-password">
									<button class="auth-eye" type="button" id="togglePassword" aria-label="Show password" aria-pressed="false">
										<svg class="auth-eye__show" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" hidden>
											<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/>
											<circle cx="12" cy="12" r="3"/>
										</svg>
										<svg class="auth-eye__hide" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
											<path d="M3 3l18 18"/><path d="M10.6 10.6A3 3 0 0 0 12 15a3 3 0 0 0 2.4-4.4"/><path d="M9.9 5.1A11 11 0 0 1 12 5c6.5 0 10 7 10 7a18 18 0 0 1-3.2 3.8"/><path d="M6.1 6.1A18 18 0 0 0 2 12s3.5 7 10 7c1.3 0 2.5-.2 3.6-.6"/>
										</svg>
									</button>
								</span>
							</label>
						<?php endif; ?>
						<button class="btn btn--primary btn--block auth-submit" type="submit" data-default-label="<?php echo $email_challenge_active ? 'Verify and sign in' : 'Sign in'; ?>">
							<svg viewBox="0 0 24 24" width="19" height="19" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 17l5-5-5-5"/><path d="M15 12H3"/><path d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/></svg>
							<span class="auth-submit__label"><?php echo $email_challenge_active ? 'Verify and sign in' : 'Sign in'; ?></span>
						</button>
						<?php if ($login_locked): ?>
							<button class="btn btn--block auth-lockout-recovery" type="submit" name="request_admin_lockout_restart" value="1" formnovalidate>Email me a wait-reset link</button>
							<small class="auth-field__hint">The link goes to the configured administrator security email. Confirming it restarts the full 15-minute wait.</small>
						<?php endif; ?>
						<?php if ($email_challenge_active): ?>
							<button class="btn btn--block" type="submit" name="cancel_email_challenge" value="1" formnovalidate>Start over</button>
						<?php endif; ?>
					</form>
						<p class="auth-access-help"><a href="<?php echo site_url('admin/forgot-password'); ?>">Forgot your administrator password?</a></p>
				</div>
			</section>

			<aside class="auth-intro" aria-label="MDRRMO monitoring information">
				<div class="admin-login-branding">
					<span class="admin-login-branding__seal">
						<img class="admin-ops-carousel__agency-logo" src="<?php echo html_escape($asset_url); ?>img/MDRRMO.png" alt="MDRRMO Dulag logo" width="1197" height="657">
					</span>
					<span class="admin-login-branding__divider" aria-hidden="true"></span>
					<div class="admin-login-branding__title">
						<p class="admin-login-branding__office">MDRRMO</p>
						<p class="admin-login-branding__place">Dulag, Leyte</p>
					</div>
				</div>
				<div class="admin-login-tagline"><span>Prepared Today. Safer Tomorrow.</span></div>

				<section class="admin-ops-carousel" id="adminOperationsCarousel" role="region" aria-roledescription="carousel" aria-label="MDRRMO field operations photos">
					<div class="admin-ops-carousel__frame">
						<div class="admin-ops-carousel__track" data-carousel-track>
							<figure class="admin-ops-carousel__slide is-active" data-carousel-slide role="group" aria-roledescription="slide" aria-hidden="false" aria-label="1 of 3">
								<img src="<?php echo html_escape($asset_url); ?>img/DULAG.jpg" alt="Daguitan River and bridge in Dulag, Leyte." class="admin-ops-carousel__image admin-ops-carousel__image--flood-monitoring">
								<figcaption class="admin-ops-carousel__caption">
									<span class="admin-ops-carousel__live"><i aria-hidden="true"></i> Live monitoring</span>
									<strong>Daguitan Bridge, Dulag, Leyte</strong>
								</figcaption>
							</figure>
							<figure class="admin-ops-carousel__slide" data-carousel-slide role="group" aria-roledescription="slide" aria-hidden="true" aria-label="2 of 3">
								<img src="<?php echo html_escape($asset_url); ?>img/GAWAD%20KAHANDAAN/2283860a-9fc2-40a2-9c98-714b8b46fedf.jpg" alt="MDRRMO personnel taking part in a disaster preparedness planning and coordination session." class="admin-ops-carousel__image admin-ops-carousel__image--preparedness">
								<figcaption class="admin-ops-carousel__caption">
									<span>Preparedness &amp; coordination</span>
									<strong>Gawad Kahandaan</strong>
								</figcaption>
							</figure>
							<figure class="admin-ops-carousel__slide" data-carousel-slide role="group" aria-roledescription="slide" aria-hidden="true" aria-label="3 of 3">
								<img src="<?php echo html_escape($asset_url); ?>img/RIVER%20CLEANING%20for%20SAFER%20DULAG/da0659dd-d660-4dc1-ad1d-6c41911aab89.jpg" alt="Community and response team members clearing debris from a local river channel." class="admin-ops-carousel__image admin-ops-carousel__image--river-cleaning">
								<figcaption class="admin-ops-carousel__caption">
									<span>Community action</span>
									<strong>River Cleaning for Safer Dulag</strong>
								</figcaption>
							</figure>
						</div>
					</div>
				</section>

				<div class="admin-login-features" aria-label="System features">
					<div class="admin-login-feature">
						<svg viewBox="0 0 24 24" width="21" height="21" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 16h18l-2 4H5l-2-4Z"/><path d="M5 12h14"/><path d="M7 8h10"/><path d="M9 4h6"/><path d="m7 12-2 4m7-4-1 4m6-4 2 4"/></svg>
						<span>Flood Monitoring</span>
					</div>
					<div class="admin-login-feature">
						<svg viewBox="0 0 24 24" width="21" height="21" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/><path d="M10 21h4"/></svg>
						<span>Early Warning</span>
					</div>
					<div class="admin-login-feature">
						<svg viewBox="0 0 24 24" width="21" height="21" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 20 6v5c0 4.7-3.4 8.1-8 10-4.6-1.9-8-5.3-8-10V6l8-3Z"/><path d="m8.5 12 2.2 2.2 4.8-4.8"/></svg>
						<span>Community Safety</span>
					</div>
				</div>

				<div class="admin-login-restriction">
					<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 8v5"/><path d="M12 16.5h.01"/></svg>
					<p>Restricted to authorized MDRRMO personnel only. Unauthorized access is prohibited.</p>
				</div>

				<p class="auth-intro__back">
					<a href="<?php echo site_url('/'); ?>">
						<svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M15 18l-6-6 6-6"/></svg>
						Back to public monitor
					</a>
				</p>
			</aside>
		</section>
	</main>

	<script>
		(function () {
			var btn = document.getElementById('togglePassword');
			var input = document.getElementById('password');
			if (!btn || !input) return;
			btn.querySelector('.auth-eye__show').toggleAttribute('hidden', input.type !== 'text');
			btn.querySelector('.auth-eye__hide').toggleAttribute('hidden', input.type === 'text');
			btn.addEventListener('click', function () {
				var show = input.type === 'password';
				input.type = show ? 'text' : 'password';
				btn.setAttribute('aria-pressed', show ? 'true' : 'false');
				btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
				btn.classList.toggle('is-visible', show);
				btn.querySelector('.auth-eye__show').toggleAttribute('hidden', !show);
				btn.querySelector('.auth-eye__hide').toggleAttribute('hidden', show);
			});
		})();
		(function () {
			var form = document.getElementById('adminLoginForm');
			if (!form) return;
			var codeInput = form.querySelector('input[name="email_code"]');
			if (codeInput) {
				codeInput.addEventListener('input', function () {
					var digits = codeInput.value.replace(/\D/g, '').slice(0, 6);
					if (digits !== codeInput.value) codeInput.value = digits;
				});
			}
			form.addEventListener('submit', function (event) {
				var submit = event.submitter || form.querySelector('button[type="submit"]:focus') || form.querySelector('button[type="submit"]');
				if (!submit || submit.disabled) return;
				if (submit.name) {
					var intent = document.createElement('input');
					intent.type = 'hidden';
					intent.name = submit.name;
					intent.value = submit.value;
					form.appendChild(intent);
				}
				submit.disabled = true;
				if (submit.name === 'request_admin_lockout_restart') {
					submit.textContent = 'Sending recovery link...';
					return;
				}
				var label = submit.querySelector('.auth-submit__label');
				if (label) label.textContent = 'Signing in...';
				else submit.textContent = 'Signing in...';
			});
		})();
		(function () {
			var carousel = document.getElementById('adminOperationsCarousel');
			if (!carousel) return;

			var slides = carousel.querySelectorAll('[data-carousel-slide]');
			var track = carousel.querySelector('[data-carousel-track]');
			var reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
			var activeIndex = 0;
			var timer = null;

			if (!track || slides.length < 2) return;

			var loopSlide = slides[0].cloneNode(true);
			loopSlide.removeAttribute('data-carousel-slide');
			loopSlide.setAttribute('aria-hidden', 'true');
			loopSlide.classList.remove('is-active');
			track.appendChild(loopSlide);
			track.style.width = ((slides.length + 1) * 100) + '%';
			for (var i = 0; i <= slides.length; i++) {
				track.children[i].style.flex = '0 0 ' + (100 / (slides.length + 1)) + '%';
			}

			function showSlide(index) {
				activeIndex = index;
				var visibleIndex = activeIndex === slides.length ? 0 : activeIndex;
				for (var i = 0; i < slides.length; i++) {
					var active = i === visibleIndex;
					slides[i].classList.toggle('is-active', active);
					slides[i].setAttribute('aria-hidden', active ? 'false' : 'true');
				}
				track.style.transform = 'translate3d(-' + (activeIndex * 100 / (slides.length + 1)) + '%, 0, 0)';
			}

			function stopRotation() {
				if (timer !== null) {
					window.clearInterval(timer);
					timer = null;
				}
			}

			function startRotation() {
				if (reducedMotion || document.hidden) return;
				stopRotation();
				timer = window.setInterval(function () {
					showSlide(activeIndex === slides.length ? 1 : activeIndex + 1);
				}, 6000);
			}

			track.addEventListener('transitionend', function (event) {
				if (event.target !== track || activeIndex !== slides.length) return;
				track.style.transition = 'none';
				activeIndex = 0;
				track.style.transform = 'translate3d(0, 0, 0)';
				window.requestAnimationFrame(function () {
					track.style.transition = '';
				});
			});

			document.addEventListener('visibilitychange', function () {
				if (document.hidden) stopRotation();
				else startRotation();
			});
			startRotation();
		})();
	</script>
	<script src="<?php echo html_escape(base_url('assets/js/error-feedback-sound.js?v=20261201-error-sound-v1')); ?>"></script>
	<script src="<?php echo html_escape($asset_url); ?>js/motion.js?v=20261112-motion"></script>
</body>
</html>
