(function () {
	function syncEyeIcons(btn, passwordVisible) {
		var showIcon = btn.querySelector('.auth-eye__show');
		var hideIcon = btn.querySelector('.auth-eye__hide');
		if (showIcon && hideIcon) {
			showIcon.toggleAttribute('hidden', passwordVisible);
			hideIcon.toggleAttribute('hidden', !passwordVisible);
			return;
		}
		btn.textContent = passwordVisible ? 'Hide' : 'Show';
	}

	function syncFieldState(input) {
		if (!input) return;
		var control = input.closest('.auth-field__control');
		if (!control) return;
		control.classList.toggle('has-value', String(input.value || '').trim().length > 0);
	}

	function bindToggle(btn) {
		var targetId = btn.getAttribute('data-auth-toggle');
		if (!targetId) return;
		var input = document.getElementById(targetId);
		if (!input) return;
		syncEyeIcons(btn, input.type === 'text');

		btn.addEventListener('click', function () {
			var revealing = input.type === 'password';
			input.type = revealing ? 'text' : 'password';
			btn.setAttribute('aria-pressed', revealing ? 'true' : 'false');
			btn.setAttribute('aria-label', revealing ? 'Hide password' : 'Show password');
			btn.classList.toggle('is-visible', revealing);
			syncEyeIcons(btn, revealing);
		});
		document.querySelectorAll('.auth-form select').forEach(function (select) {
			syncFieldState(select);
			select.addEventListener('change', function () {
				syncFieldState(select);
			});
		});
	}

	document.querySelectorAll('[data-auth-toggle]').forEach(bindToggle);
	document.querySelectorAll('.auth-form input').forEach(function (input) {
		syncFieldState(input);
		input.addEventListener('input', function () {
			syncFieldState(input);
			if (!input.closest('#signupForm') && input.getAttribute('aria-invalid') === 'true') {
				input.removeAttribute('aria-invalid');
			}
		});
		input.addEventListener('blur', function () {
			syncFieldState(input);
		});
	});

	var phone = document.getElementById('signup-phone');
	if (phone) {
		phone.addEventListener('input', function () {
			var digits = phone.value.replace(/\D+/g, '');
			if (digits.length > 11) {
				digits = digits.slice(0, 11);
			}
			if (phone.value !== digits) {
				phone.value = digits;
			}
		});
	}

	var body = document.body;
	var urls = window.DAGUITAN_AUTH || {};
	var signinForm = document.getElementById('signinForm');
	var signupForm = document.getElementById('signupForm');
	var pass = document.getElementById('signup-password');
	var confirm = document.getElementById('signup-password-confirm');
	var usernameAvailability = { value: '', status: 'idle' };
	var usernameCheckTimer = null;
	var usernameCheckSequence = 0;
	var setSignupStep = null;

	function setSignupFieldState(input, state, message) {
		var control = input.closest('.auth-field__control');
		var messageElement = document.getElementById(input.id + '-validation');
		var hintElement = document.getElementById(input.id + '-hint');
		if (control) {
			control.classList.toggle('is-valid', state === 'valid');
			control.classList.toggle('is-invalid', state === 'invalid');
			control.classList.toggle('is-pending', state === 'pending');
		}

		if (hintElement) {
			hintElement.hidden = state !== 'idle';
		}

		if (state === 'invalid') input.setAttribute('aria-invalid', 'true');
		else if (state === 'valid') input.setAttribute('aria-invalid', 'false');
		else input.removeAttribute('aria-invalid');

		if (messageElement) {
			messageElement.textContent = message || '';
			messageElement.hidden = !message;
			messageElement.classList.toggle('is-error', state === 'invalid');
			messageElement.classList.toggle('auth-hint--error', state === 'invalid');
			messageElement.classList.toggle('is-success', state === 'valid' && !!message);
			messageElement.classList.toggle('is-pending', state === 'pending');
		}
	}

	function signupFieldError(input) {
		var value = input.value;
		switch (input.id) {
		case 'signup-name': {
			var name = value.trim().replace(/\s+/gu, ' ');
			var nameLength = Array.from(name).length;
			if (!name) return 'Enter your full name.';
			if (nameLength < 2 || nameLength > 120) return 'Your name must be 2–120 characters long.';
			if (!/^[\p{L}\p{M} .'\u2019-]+$/u.test(name) || !/\p{L}/u.test(name)) {
				return 'Include at least one letter; spaces, apostrophes, periods, and hyphens are allowed.';
			}
			return '';
		}
		case 'signup-phone':
			if (!value) return 'Enter your mobile number.';
			return /^09\d{9}$/.test(value) ? '' : 'Enter 11 digits starting with 09.';
		case 'signup-email':
			if (!value.trim()) return 'Enter your email address.';
			return value.length <= 254 && /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value.trim())
				? ''
				: 'Enter a valid email address.';
		case 'signup-barangay':
			return value ? '' : 'Choose your barangay from the list.';
		case 'signup-username': {
			var username = value.trim().toLowerCase();
			if (!username) return 'Choose a username.';
			if (username.length < 3 || username.length > 32) return 'Username must be 3–32 characters long.';
			return /^[a-z0-9_]+$/.test(username)
				? ''
				: 'Use lowercase letters, numbers, and underscores only.';
		}
		case 'signup-password':
			if (!value) return 'Create a password.';
			return Array.from(value).length >= 8 ? '' : 'Use at least 8 characters.';
		case 'signup-password-confirm':
			if (!value) return 'Re-enter your password.';
			return pass && value === pass.value ? '' : 'Passwords do not match.';
		default:
			return '';
		}
	}

	function resetUsernameAvailability(value) {
		if (usernameCheckTimer !== null) window.clearTimeout(usernameCheckTimer);
		usernameCheckTimer = null;
		usernameCheckSequence += 1;
		usernameAvailability = { value: value, status: 'idle' };
	}

	function requestUsernameAvailability(input, immediate) {
		var value = input.value.trim().toLowerCase();
		if (usernameAvailability.value !== value) resetUsernameAvailability(value);

		if (usernameAvailability.status === 'available') {
			setSignupFieldState(input, 'valid', 'Username is available.');
			return;
		}
		if (usernameAvailability.status === 'taken') {
			setSignupFieldState(input, 'invalid', 'That username is already taken. Try another.');
			return;
		}
		if (usernameAvailability.status === 'pending' && usernameCheckTimer === null) {
			setSignupFieldState(input, 'pending', 'Checking username availability…');
			return;
		}
		if (usernameAvailability.status === 'pending' && !immediate) {
			setSignupFieldState(input, 'pending', 'Checking username availability…');
			return;
		}
		if (usernameAvailability.status === 'error' && !immediate) {
			setSignupFieldState(input, 'invalid', 'We could not check availability. Check your connection and try again.');
			return;
		}

		if (usernameAvailability.status === 'pending' && usernameCheckTimer !== null) {
			window.clearTimeout(usernameCheckTimer);
			usernameCheckTimer = null;
			usernameAvailability.status = 'idle';
		}

		var requestId = ++usernameCheckSequence;
		usernameAvailability = { value: value, status: 'pending' };
		setSignupFieldState(input, 'pending', 'Checking username availability…');
		usernameCheckTimer = window.setTimeout(function () {
			usernameCheckTimer = null;
			if (!urls.checkUsernameUrl) {
				usernameAvailability = { value: value, status: 'error' };
				setSignupFieldState(input, 'invalid', 'Username availability could not be checked. Try again later.');
				return;
			}

			var csrfName = document.querySelector('meta[name="csrf-token-name"]');
			var csrfToken = document.querySelector('meta[name="csrf-token"]');
			var requestBody = new URLSearchParams({ username: value });
			if (csrfName && csrfToken) requestBody.set(csrfName.content, csrfToken.content);

			fetch(urls.checkUsernameUrl, {
				method: 'POST',
				headers: {
					'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
					'X-Requested-With': 'XMLHttpRequest'
				},
				body: requestBody.toString()
			})
				.then(function (response) {
					if (!response.ok) throw new Error('Username availability request failed.');
					return response.json();
				})
				.then(function (result) {
					if (requestId !== usernameCheckSequence || input.value.trim().toLowerCase() !== value) return;
					if (!result || typeof result.available !== 'boolean') {
						throw new Error('Username availability response was invalid.');
					}
					usernameAvailability = { value: value, status: result.available ? 'available' : 'taken' };
					setSignupFieldState(
						input,
						result.available ? 'valid' : 'invalid',
						result.available ? 'Username is available.' : 'That username is already taken. Try another.'
					);
				})
				.catch(function () {
					if (requestId !== usernameCheckSequence || input.value.trim().toLowerCase() !== value) return;
					usernameAvailability = { value: value, status: 'error' };
					setSignupFieldState(input, 'invalid', 'We could not check availability. Check your connection and try again.');
				});
		}, immediate ? 0 : 400);
	}

	function validateSignupField(input, immediateUsernameCheck) {
		var error = signupFieldError(input);
		if (error) {
			if (input.id === 'signup-username') {
				resetUsernameAvailability(input.value.trim().toLowerCase());
			}
			setSignupFieldState(input, 'invalid', error);
			return false;
		}

		if (input.id === 'signup-username') {
			requestUsernameAvailability(input, !!immediateUsernameCheck);
			return usernameAvailability.status === 'available';
		}

		setSignupFieldState(input, 'valid', '');
		return true;
	}

	function firstInvalidSignupField(fields, immediateUsernameCheck) {
		for (var i = 0; i < fields.length; i += 1) {
			if (!validateSignupField(fields[i], immediateUsernameCheck)) return fields[i];
		}
		return null;
	}

	function syncPasswordRequirement() {
		if (!pass || !signupForm) return;
		var requirement = signupForm.querySelector('[data-password-requirement="length"]');
		if (requirement) requirement.classList.toggle('is-met', Array.from(pass.value).length >= 8);
	}

	function setDisabled(form, disabled) {
		if (!form) return;
		form.querySelectorAll('input, select, button[type="submit"]').forEach(function (el) {
			if (el.classList.contains('auth-eye')) return;
			el.disabled = disabled;
		});
		form.querySelectorAll('.auth-eye').forEach(function (el) {
			el.disabled = disabled;
		});
	}

	function markSubmitting(form, label) {
		if (!form || form.dataset.submitting === 'true') return;
		var submit = form.querySelector('button[type="submit"]');
		if (!submit) return;
		form.dataset.submitting = 'true';
		submit.disabled = true;
		submit.classList.add('is-loading');
		submit.setAttribute('aria-busy', 'true');
		submit.textContent = label;
	}

	function syncIntro(signup) {
		var kicker = document.querySelector('.auth-intro [data-auth-kicker-signin]');
		var copy = document.querySelector('.auth-intro [data-auth-copy-signin]');
		if (kicker) {
			kicker.textContent = signup
				? (kicker.getAttribute('data-auth-kicker-signup') || kicker.textContent)
				: (kicker.getAttribute('data-auth-kicker-signin') || kicker.textContent);
		}
		if (copy) {
			copy.textContent = signup
				? (copy.getAttribute('data-auth-copy-signup') || copy.textContent)
				: (copy.getAttribute('data-auth-copy-signin') || copy.textContent);
		}
	}

	function setMode(mode, push) {
		var signup = mode === 'signup';
		body.classList.toggle('auth-body--signup', signup);
		body.classList.toggle('auth-body--signin', !signup);
		body.dataset.authMode = signup ? 'signup' : 'signin';

		document.querySelectorAll('.auth-tab[data-auth-mode]').forEach(function (tab) {
			var on = tab.getAttribute('data-auth-mode') === mode;
			tab.classList.toggle('is-active', on);
			tab.setAttribute('aria-selected', on ? 'true' : 'false');
			if (on) tab.setAttribute('aria-current', 'page');
			else tab.removeAttribute('aria-current');
		});

		document.querySelectorAll('.auth-mode').forEach(function (panel) {
			var on = panel.getAttribute('data-panel') === mode;
			panel.classList.toggle('is-active', on);
			panel.hidden = !on;
		});
		var authModes = document.getElementById('authModes');
		if (authModes) authModes.scrollTop = 0;

		setDisabled(signinForm, signup);
		setDisabled(signupForm, !signup);
		syncIntro(signup);

		var nextUrl = signup ? urls.signupUrl : urls.loginUrl;
		if (push && nextUrl && window.history && history.pushState) {
			history.pushState({ authMode: mode }, '', nextUrl);
			document.title = (signup ? 'Sign up' : 'Sign in') + ' · Daguitan Flood Monitor';
		}

		var focusForm = signup ? signupForm : signinForm;
		var first = signup && focusForm
			? focusForm.querySelector('[data-signup-step]:not([hidden]) input:not([disabled]), [data-signup-step]:not([hidden]) select:not([disabled])')
			: focusForm && focusForm.querySelector('input:not([disabled])');
		if (first && push) first.focus({ preventScroll: true });
	}

	document.querySelectorAll('button[data-auth-mode]').forEach(function (el) {
		el.addEventListener('click', function () {
			setMode(el.getAttribute('data-auth-mode'), true);
		});
	});

	window.addEventListener('popstate', function () {
		var path = (window.location.pathname || '').toLowerCase();
		setMode(path.indexOf('signup') !== -1 || path.indexOf('register') !== -1 ? 'signup' : 'signin', false);
	});

	var signupWizard = document.getElementById('signupForm');
	if (signupWizard) {
		var signupSteps = signupWizard.querySelectorAll('[data-signup-step]');
		var signupProgress = signupWizard.querySelectorAll('[data-signup-progress]');
		var nextSignupStep = signupWizard.querySelector('[data-signup-next]');
		var backSignupStep = signupWizard.querySelector('[data-signup-back]');
		var submitSignup = signupWizard.querySelector('.signup-navigation__submit');

		setSignupStep = function (step) {
			signupWizard.dataset.currentStep = String(step);
			signupProgress.forEach(function (indicator) {
				var active = Number(indicator.getAttribute('data-signup-progress')) === step;
				indicator.classList.toggle('is-active', active);
				if (active) indicator.setAttribute('aria-current', 'step');
				else indicator.removeAttribute('aria-current');
			});
			signupSteps.forEach(function (panel) {
				var active = Number(panel.getAttribute('data-signup-step')) === step;
				panel.hidden = !active;
				panel.classList.toggle('is-active', active);
			});
			nextSignupStep.hidden = step !== 1;
			backSignupStep.hidden = step !== 2;
			submitSignup.hidden = step !== 2;
		};

		nextSignupStep.addEventListener('click', function () {
			var personalFields = signupSteps[0].querySelectorAll('input, select');
			var invalidField = firstInvalidSignupField(personalFields, true);
			if (invalidField) {
				invalidField.focus();
				return;
			}
			setSignupStep(2);
			var firstSecurityField = signupSteps[1].querySelector('input:not([disabled]), select:not([disabled])');
			if (firstSecurityField) firstSecurityField.focus();
		});
		backSignupStep.addEventListener('click', function () {
			var initialError = document.getElementById('authError');
			var errorField = initialError && document.getElementById(initialError.getAttribute('data-error-field'));
			var step = errorField && errorField.closest('[data-signup-step="2"]') ? 2 : 1;
			setSignupStep(step);
			var activeStep = signupSteps[step - 1];
			var focusTarget = errorField && errorField.closest('[data-signup-step]') === activeStep
				? errorField
				: activeStep.querySelector('input:not([disabled]), select:not([disabled])');
			if (focusTarget) focusTarget.focus();
		});
		setSignupStep(1);
	}

	if (signupForm) {
		signupForm.querySelectorAll('input, select').forEach(function (input) {
			input.addEventListener('input', function () {
				if (input.id === 'signup-username') input.value = input.value.toLowerCase();
				if (input.id === 'signup-password') syncPasswordRequirement();
				validateSignupField(input, false);
				if (input === pass && confirm && confirm.value) validateSignupField(confirm, false);
			});
			input.addEventListener('change', function () {
				validateSignupField(input, true);
			});
			input.addEventListener('blur', function () {
				validateSignupField(input, true);
			});
		});
		syncPasswordRequirement();
	}

	if (signupForm) {
		signupForm.addEventListener('submit', function (event) {
			var fields = signupForm.querySelectorAll('input[name], select[name]');
			var invalidField = firstInvalidSignupField(fields, true);
			if (invalidField) {
				event.preventDefault();
				var invalidStep = invalidField.closest('[data-signup-step]');
				if (invalidStep && invalidStep.hidden && setSignupStep) {
					setSignupStep(Number(invalidStep.getAttribute('data-signup-step')));
				}
				invalidField.focus();
				return;
			}
			markSubmitting(signupForm, 'Creating account...');
		});
	}

	if (signinForm) {
		signinForm.addEventListener('submit', function () {
			markSubmitting(signinForm, 'Signing in...');
		});
	}

	setMode(body.dataset.authMode === 'signup' ? 'signup' : 'signin', false);
	if (signupForm) {
		signupForm.querySelectorAll('input, select').forEach(function (input) {
			if (input.value) validateSignupField(input, false);
		});
	}
	var authError = document.getElementById('authError');
	if (authError) {
		var errorTarget = document.getElementById(authError.getAttribute('data-error-field'));
		if (errorTarget) {
			var signupStep = signupForm && signupForm.contains(errorTarget)
				? errorTarget.closest('[data-signup-step]')
				: null;
			if (signupStep && setSignupStep) {
				setSignupStep(Number(signupStep.getAttribute('data-signup-step')));
				var serverMessage = authError.querySelector('p');
				setSignupFieldState(errorTarget, 'invalid', serverMessage ? serverMessage.textContent : 'Check this field.');
			} else {
				errorTarget.setAttribute('aria-invalid', 'true');
				errorTarget.setAttribute('aria-errormessage', 'authError');
			}
			errorTarget.focus();
		} else {
			authError.focus();
		}
	}
})();
