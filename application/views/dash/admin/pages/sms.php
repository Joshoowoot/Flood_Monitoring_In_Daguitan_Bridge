<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<?php
$sms_auto_enabled = ! empty($sms_auto_enabled);
$sms_auto_last_result = isset($sms_auto_last_result) && is_array($sms_auto_last_result) ? $sms_auto_last_result : NULL;
$sms_sender_name_configured = ! empty($sms_sender_name_configured);
$recipient_count = count($recipients);
$sms_status_labels = array(
	'queued' => 'Queued',
	'processing' => 'Processing',
	'sent' => 'Sent',
	'delivered' => 'Delivered',
	'failed' => 'Failed',
	'unknown' => 'Unknown',
);
$sms_status_notes = array(
	'queued' => 'Accepted by iProg; delivery is not yet confirmed.',
	'processing' => 'iProg is processing the message. Check the status again later.',
	'sent' => 'iProg reports sent, submitted, or completed; this does not confirm handset receipt.',
	'delivered' => 'iProg reports delivered; this provider status is not independent confirmation.',
	'failed' => 'iProg reports delivery failed. Contact iProg with the message reference for its carrier rejection reason.',
	'unknown' => 'Unrecognized provider status; treat delivery as unconfirmed.',
);
?>
<div class="admin-sms-page">
<section class="glass-card admin-sms-card">
	<div class="admin-sms-card__head">
		<div>
			<p class="admin-kicker">Emergency communication</p>
			<h2 class="admin-sms-card__title"><span class="admin-sms-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.4 8.4 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.4 8.4 0 0 1-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 0 1-.9-3.8A8.5 8.5 0 0 1 8.7 3.9a8.4 8.4 0 0 1 3.8-.9h.5a8.5 8.5 0 0 1 8 8v.5Z"/><path d="M8 12h8m-8-3h5"/></svg></span><span>Send SMS to residents</span></h2>
			<p>Compose an emergency message and review it before sending to residents with a mobile number on file.</p>
		</div>
		<strong class="admin-sms-card__count"><svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M7 3h10a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z"/><path d="M9 6h6M10 18h4"/></svg><?php echo $recipient_count; ?><span><?php echo $recipient_count === 1 ? 'recipient' : 'recipients'; ?></span></strong>
	</div>
	<div class="admin-sms-api-check">
		<form method="post" action="<?php echo site_url('admin/sms'); ?>" data-sms-api-check>
			<?php echo csrf_field(); ?>
			<input type="hidden" name="sms_admin_token" value="<?php echo html_escape($sms_admin_token); ?>">
			<input type="hidden" name="action" value="test_connection">
			<button class="btn btn--ghost btn--compact" type="submit">Test iProg API connection</button>
		</form>
		<p>Checks the API token and current SMS credit balance. This test does not send a text message.</p>
		<p>iProg's shared sender supports Globe/TM, DITO, and GOMO. Smart/TNT numbers need an approved custom sender name and supported route; individual sends check this before submission.</p>
		<div class="admin-sms-sender-status<?php echo $sms_sender_name_configured ? ' is-configured' : ''; ?>" role="status">
			<strong>Custom sender name: <?php echo $sms_sender_name_configured ? 'Loaded by this server' : 'Not configured'; ?></strong>
			<span><?php echo $sms_sender_name_configured ? 'Configuration is present, but iProg must still approve it for the account.' : 'The app will use the shared/default sender. Smart/TNT require an iProg-approved custom sender name.'; ?></span>
		</div>
	</div>
	<div class="admin-sms-auto<?php echo $sms_auto_enabled ? ' is-enabled' : ''; ?>">
		<div class="admin-sms-auto__details">
			<div class="admin-sms-auto__state" aria-live="polite">
				<span class="admin-sms-auto__indicator" aria-hidden="true"></span>
				<strong>Automatic alert SMS</strong>
				<span class="admin-sms-auto__label"><?php echo $sms_auto_enabled ? 'ON' : 'OFF'; ?></span>
			</div>
			<p>When enabled, a new sensor reading that changes the bridge status to Yellow or Red sends an alert to residents with mobile numbers. Enabling it does not send a message immediately. Manual broadcasts remain available either way.</p>
			<p class="admin-sms-auto__latency">Automatic sends use the sensor-ingest request, so a slow SMS gateway can delay its response.</p>
		</div>
		<form method="post" action="<?php echo site_url('admin/sms'); ?>" class="admin-sms-auto__form" data-auto-sms-toggle data-enabling="<?php echo $sms_auto_enabled ? '0' : '1'; ?>">
			<?php echo csrf_field(); ?>
			<input type="hidden" name="sms_admin_token" value="<?php echo html_escape($sms_admin_token); ?>">
			<input type="hidden" name="action" value="set_auto_sms">
			<input type="hidden" name="enabled" value="<?php echo $sms_auto_enabled ? '0' : '1'; ?>">
			<button class="admin-sms-auto__switch" type="submit" role="switch" aria-checked="<?php echo $sms_auto_enabled ? 'true' : 'false'; ?>" aria-label="<?php echo $sms_auto_enabled ? 'Automatic SMS is on. Turn off.' : 'Automatic SMS is off. Turn on.'; ?>"<?php if ( ! $sms_auto_enabled): ?> aria-expanded="false" aria-controls="smsAutoConfirm" data-auto-sms-trigger<?php endif; ?>>
				<span><?php echo $sms_auto_enabled ? 'Turn off' : 'Turn on'; ?></span>
				<span class="admin-sms-auto__track" aria-hidden="true"><span></span></span>
			</button>
			<?php if ( ! $sms_auto_enabled): ?>
				<div class="admin-sms-auto__confirm" id="smsAutoConfirm" hidden>
					<p>Confirm to enable automatic alerts. Future Yellow or Red status transitions can text residents; no message is sent immediately.</p>
					<div class="admin-sms-auto__confirm-actions">
						<button class="btn btn--primary btn--compact" type="submit" data-auto-sms-confirm>Confirm and turn on</button>
						<button class="btn btn--ghost btn--compact" type="button" data-auto-sms-cancel>Cancel</button>
					</div>
				</div>
			<?php endif; ?>
			<p class="admin-sms-auto__pending" data-auto-sms-pending role="status" aria-live="polite" hidden>Saving automatic SMS setting…</p>
		</form>
	</div>
	<?php if (! empty($sms_error)): ?>
		<div class="admin-notice admin-notice--error" role="alert" aria-live="assertive" aria-atomic="true" data-admin-notice>
			<span class="admin-notice__icon" aria-hidden="true">
				<svg viewBox="0 0 24 24" fill="none"><path d="M12 8v5m0 3h.01M10.3 3.9 2.8 17a2 2 0 0 0 1.7 3h15a2 2 0 0 0 1.7-3l-7.5-13a2 2 0 0 0-3.4-.1Z" /></svg>
			</span>
			<div class="admin-notice__content">
				<strong>Request not successful</strong>
				<p><?php echo html_escape($sms_error); ?></p>
			</div>
			<button class="admin-notice__dismiss" type="button" aria-label="Dismiss notice" data-admin-notice-dismiss>
				<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18" /></svg>
			</button>
		</div>
	<?php endif; ?>
	<?php if (! empty($sms_success)): ?>
		<div class="admin-notice admin-notice--sms-toast" role="status" aria-live="polite" aria-atomic="true" data-sms-success-toast data-admin-notice>
			<span class="admin-sms-toast__icon" aria-hidden="true">
				<svg viewBox="0 0 24 24" fill="none"><path d="m6 12 4 4 8-8"/></svg>
			</span>
			<div class="admin-sms-toast__content">
				<strong class="admin-sms-toast__eyebrow">Request accepted by iProg</strong>
				<p class="admin-sms-toast__message"><?php echo html_escape($sms_success); ?></p>
				<p class="admin-sms-toast__delivery">Queue acceptance does not confirm delivery to the recipient's handset.</p>
			</div>
			<button class="admin-sms-toast__close" type="button" data-sms-toast-close data-admin-notice-dismiss aria-label="Dismiss SMS status">
				<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>
			</button>
		</div>
	<?php endif; ?>
	<?php if ($sms_auto_last_result !== NULL): ?>
		<?php
		$auto_queued = isset($sms_auto_last_result['queued'])
			? (int) $sms_auto_last_result['queued']
			: (isset($sms_auto_last_result['sent']) ? (int) $sms_auto_last_result['sent'] : 0);
		$auto_total = isset($sms_auto_last_result['total']) ? (int) $sms_auto_last_result['total'] : 0;
		$auto_ok = ! empty($sms_auto_last_result['ok']);
		$auto_label = $auto_ok ? 'Queued by iProg' : ($auto_queued > 0 ? 'Partially queued' : 'Not queued');
		$auto_timestamp = isset($sms_auto_last_result['timestamp']) ? (int) $sms_auto_last_result['timestamp'] : 0;
		?>
		<div class="admin-sms-auto-result" role="status">
			<div>
				<strong>Last automatic alert</strong>
				<span><?php echo $auto_timestamp > 0 ? html_escape(date('M j, Y · g:i A', $auto_timestamp)) : 'Time unavailable'; ?></span>
			</div>
			<span class="sync-pill<?php echo $auto_ok ? ' sync-pill--synced' : ''; ?>"><?php echo html_escape($auto_label); ?> · <?php echo $auto_queued; ?> of <?php echo $auto_total; ?></span>
			<p>iProg queue acceptance does not confirm delivery to residents’ phones.</p>
			<?php if ( ! empty($sms_auto_last_result['error'])): ?><p class="admin-sms-auto-result__error"><?php echo html_escape($sms_auto_last_result['error']); ?></p><?php endif; ?>
		</div>
	<?php endif; ?>
	<?php if (! empty($sms_results)): ?>
		<div class="admin-sms-results" role="status" aria-label="SMS gateway results">
			<strong>iProg request results</strong>
			<p>Queue acceptance does not confirm handset delivery. Shared iProg sender IDs do not support Smart/TNT; those networks require an approved custom sender name configured on the server as <code>IPROG_SMS_SENDER_NAME</code>.</p>
			<ul>
			<?php foreach ($sms_results as $sms_result): ?>
				<li>
					<div class="admin-sms-results__recipient">
						<?php if (isset($sms_result['delivery_status'])): ?>
							<strong>iProg message status</strong>
							<span>Reference: <?php echo html_escape($sms_result['message_id']); ?></span>
						<?php else: ?>
							<strong><?php echo html_escape($sms_result['name'] !== '' ? $sms_result['name'] : 'Unknown recipient'); ?></strong>
							<?php if ($sms_result['phone'] !== ''): ?><span>Destination: <?php echo html_escape($sms_result['phone']); ?></span><?php endif; ?>
						<?php endif; ?>
					</div>
					<?php if (isset($sms_result['delivery_status'])): ?>
						<?php
						$status_key = isset($sms_status_labels[$sms_result['delivery_status']]) ? $sms_result['delivery_status'] : 'unknown';
						$status_label = $sms_status_labels[$status_key];
						?>
						<span class="sync-pill admin-sms-status admin-sms-status--<?php echo html_escape($status_key); ?>">iProg status: <?php echo html_escape($status_label); ?></span>
						<small><?php echo html_escape($sms_status_notes[$status_key]); ?></small>
						<?php if ( ! empty($sms_result['provider_detail'])): ?>
							<small>iProg detail: <?php echo html_escape($sms_result['provider_detail']); ?></small>
						<?php endif; ?>
						<?php if ($status_key === 'unknown' && isset($sms_result['raw_status'])): ?>
							<small>Raw provider status: <?php echo html_escape($sms_result['raw_status']); ?></small>
						<?php endif; ?>
					<?php elseif (! empty($sms_result['ok'])): ?>
						<span class="sync-pill">Accepted by iProg</span>
						<?php if ($sms_result['message_id'] !== ''): ?>
							<form method="post" action="<?php echo site_url('admin/sms'); ?>" class="admin-sms-results__check">
								<?php echo csrf_field(); ?>
								<input type="hidden" name="sms_admin_token" value="<?php echo html_escape($sms_admin_token); ?>">
								<input type="hidden" name="action" value="check_delivery_status">
								<input type="hidden" name="message_id" value="<?php echo html_escape($sms_result['message_id']); ?>">
								<button class="btn btn--ghost btn--compact" type="submit">Check iProg status</button>
							</form>
						<?php else: ?>
							<small>iProg did not return a reference, so delivery status cannot be checked.</small>
						<?php endif; ?>
					<?php else: ?>
						<span class="sync-pill">Not submitted</span>
						<small><?php echo html_escape($sms_result['error']); ?></small>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
			</ul>
		</div>
	<?php endif; ?>
	<form method="post" action="<?php echo site_url('admin/sms'); ?>" class="admin-sms-form">
		<?php echo csrf_field(); ?>
		<input type="hidden" name="sms_admin_token" value="<?php echo html_escape($sms_admin_token); ?>">
		<input type="hidden" name="action" value="broadcast">
		<label class="admin-sms-form__label" for="smsMessage"><svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.4 8.4 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.4 8.4 0 0 1-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 0 1-.9-3.8A8.5 8.5 0 0 1 8.7 3.9a8.4 8.4 0 0 1 3.8-.9h.5a8.5 8.5 0 0 1 8 8v.5Z"/></svg>Message to broadcast</label>
		<div class="admin-sms-template-actions">
			<button type="button" class="btn btn--ghost btn--compact sms-template" data-template="MDRRMO DULAG: ALERT LEVEL 1 - GREEN WARNING
Prepare and monitor conditions. Barangay loudspeaker announcements should be made.
Daguitan Bridge | [TIME]"><svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 16c2-2 4-2 6 0s4 2 6 0 4-2 6 0"/><path d="M5 11a7 7 0 0 1 14 0"/><path d="M12 4v2"/></svg><span>Level 1 · Green</span></button>
			<button type="button" class="btn btn--ghost btn--compact sms-template" data-template="MDRRMO DULAG: ALERT LEVEL 2 - YELLOW WARNING
Pre-emptive evacuation is required for flood-prone households. Barangay loudspeaker announcements should be made.
Daguitan Bridge | [TIME]"><svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m12 3 9 16H3l9-16Z"/><path d="M12 9v4m0 3h.01"/></svg><span>Level 2 · Yellow</span></button>
			<button type="button" class="btn btn--ghost btn--compact sms-template" data-template="MDRRMO DULAG: ALERT LEVEL 3 - RED WARNING
Forced evacuation is directed by authorized local authorities. Two-minute warning siren requires MDRRMO approval before automatic activation.
Daguitan Bridge | [TIME]"><svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m12 3 9 16H3l9-16Z"/><path d="M12 9v4m0 3h.01"/></svg><span>Level 3 · Red</span></button>
		</div>
		<p class="admin-sms-form__hint" id="smsFormHint">Broadcasts go to all <?php echo $recipient_count; ?> listed mobile numbers, regardless of the directory search below.</p>
		<textarea id="smsMessage" name="message" rows="6" maxlength="320" required aria-describedby="smsCharacterCount smsSegmentEstimate smsFormHint" placeholder="		Example: MDRRMO DULAG: ALERT LEVEL 2 - YELLOW WARNING
		Pre-emptive evacuation is required for flood-prone households.
		Daguitan Bridge | 2:11 PM"></textarea>
		<div class="admin-sms-form__metrics" role="status" aria-live="polite">
			<span id="smsCharacterCount">0 / 320 characters</span>
			<span id="smsSegmentEstimate">Estimated: 0 SMS segments</span>
		</div>
		<div class="admin-sms-form__foot">
			<span>Maximum 320 characters. Press Send to submit this message to all listed mobile numbers.</span>
			<button class="btn btn--primary" type="submit"<?php echo empty($recipients) ? ' disabled' : ''; ?>>Send to all <?php echo $recipient_count; ?> residents</button>
		</div>
	</form>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
	const apiCheckForm = document.querySelector('[data-sms-api-check]');
	if (apiCheckForm) {
		apiCheckForm.addEventListener('submit', function () {
			const button = apiCheckForm.querySelector('button[type="submit"]');
			if (button) {
				button.disabled = true;
				button.textContent = 'Checking connection...';
			}
		});
	}

	const autoToggleForm = document.querySelector('[data-auto-sms-toggle]');
	if (autoToggleForm) {
		const isEnabling = autoToggleForm.dataset.enabling === '1';
		const switchButton = autoToggleForm.querySelector('[data-auto-sms-trigger]');
		const confirmation = autoToggleForm.querySelector('#smsAutoConfirm');
		const confirmButton = autoToggleForm.querySelector('[data-auto-sms-confirm]');
		const cancelButton = autoToggleForm.querySelector('[data-auto-sms-cancel]');
		const pending = autoToggleForm.querySelector('[data-auto-sms-pending]');

		if (confirmButton) {
			confirmButton.addEventListener('click', function () {
				autoToggleForm.dataset.confirmed = '1';
			});
		}
		if (cancelButton) {
			cancelButton.addEventListener('click', function () {
				confirmation.hidden = true;
				switchButton.setAttribute('aria-expanded', 'false');
				switchButton.disabled = false;
				switchButton.focus();
			});
		}

		autoToggleForm.addEventListener('submit', function (event) {
			if (isEnabling && autoToggleForm.dataset.confirmed !== '1') {
				event.preventDefault();
				confirmation.hidden = false;
				switchButton.setAttribute('aria-expanded', 'true');
				switchButton.disabled = true;
				confirmButton.focus();
				return;
			}

			pending.hidden = false;
			autoToggleForm.querySelectorAll('button').forEach(function (button) {
				button.disabled = true;
			});
		});
	}

	const successToast = document.querySelector('[data-sms-success-toast]');
	if (successToast) {
		const dismissSuccessToast = function () {
			if (!successToast.isConnected || successToast.classList.contains('is-dismissing')) return;
			successToast.classList.add('is-dismissing');
			window.setTimeout(function () {
				successToast.remove();
			}, 300);
		};
		const closeSuccessToast = successToast.querySelector('[data-sms-toast-close]');
		if (closeSuccessToast) closeSuccessToast.addEventListener('click', dismissSuccessToast);
		window.setTimeout(function () {
			if (successToast.isConnected) dismissSuccessToast();
		}, 8000);
	}

    const form = document.querySelector('.admin-sms-form');
    if (!form) return;
    const textarea = form.querySelector('#smsMessage');
    if (!textarea) return;
	const maximumCharacters = 320;
	textarea.removeAttribute('maxlength');
	const characterCount = form.querySelector('#smsCharacterCount');
	const segmentEstimate = form.querySelector('#smsSegmentEstimate');
	const gsmBasic = '@£$¥èéùìòÇ\nØø\rÅåΔ_ΦΓΛΩΠΨΣΘΞ\u001bÆæßÉ !"#¤%&\'()*+,-./0123456789:;<=>?¡ABCDEFGHIJKLMNOPQRSTUVWXYZÄÖÑÜ§¿abcdefghijklmnopqrstuvwxyzäöñüà';
	const gsmExtended = '^{}\\[~]|€\f';

	function updateMessageMetrics() {
		let message = textarea.value;
		const characters = Array.from(message);
		if (characters.length > maximumCharacters) {
			const cursorCharacter = Array.from(message.slice(0, textarea.selectionStart)).length;
			message = characters.slice(0, maximumCharacters).join('');
			textarea.value = message;
			const cursorOffset = Array.from(message).slice(0, Math.min(cursorCharacter, maximumCharacters)).join('').length;
			textarea.setSelectionRange(cursorOffset, cursorOffset);
		}
		if (characterCount) characterCount.textContent = Array.from(message).length + ' / ' + maximumCharacters + ' characters';
		if (!segmentEstimate) return;

		let isGsm = true;
		let septets = 0;
		Array.from(message).forEach(function (character) {
			if (gsmBasic.indexOf(character) !== -1) septets += 1;
			else if (gsmExtended.indexOf(character) !== -1) septets += 2;
			else isGsm = false;
		});

		const units = isGsm ? septets : message.length;
		const singleLimit = isGsm ? 160 : 70;
		const multipartLimit = isGsm ? 153 : 67;
		const segments = units === 0 ? 0 : (units <= singleLimit ? 1 : Math.ceil(units / multipartLimit));
		segmentEstimate.textContent = 'Estimated: ' + segments + (segments === 1 ? ' SMS segment' : ' SMS segments') + (isGsm ? ' · GSM-7' : ' · Unicode');
	}

    form.querySelectorAll('.sms-template').forEach(function (button) {
        button.addEventListener('click', function () {
            const template = button.dataset.template || '';
            textarea.value = template.replace(/\[TIME\]/g, new Date().toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' }));
			updateMessageMetrics();
            textarea.focus();
            textarea.setSelectionRange(textarea.value.length, textarea.value.length);
        });
    });
	textarea.addEventListener('input', updateMessageMetrics);
	form.addEventListener('submit', function () {
		const submitButton = form.querySelector('button[type="submit"]');
		if (submitButton) {
			submitButton.disabled = true;
			submitButton.textContent = 'Sending...';
		}
	});
	document.querySelectorAll('.admin-sms-recipient-action--send').forEach(function (sendForm) {
		sendForm.addEventListener('submit', function (event) {
			const message = textarea.value.trim();
			if (!message) {
				event.preventDefault();
				textarea.focus();
				window.alert('Write a message above before sending.');
				return;
			}
			sendForm.querySelector('[name="message"]').value = message;
			const submitButton = sendForm.querySelector('button[type="submit"]');
			if (submitButton) {
				submitButton.disabled = true;
				submitButton.textContent = 'Sending...';
			}
		});
	});
	document.querySelectorAll('.admin-sms-recipient-action--remove').forEach(function (removeForm) {
		removeForm.addEventListener('submit', function (event) {
			const phone = removeForm.dataset.phone || 'this number';
			if (!window.confirm('Remove ' + phone + ' from this resident profile? Their account will not be deleted.')) {
				event.preventDefault();
				return;
			}
			const submitButton = removeForm.querySelector('button[type="submit"]');
			if (submitButton) {
				submitButton.disabled = true;
				submitButton.textContent = 'Removing...';
			}
		});
	});

	const recipientSearch = document.querySelector('#smsRecipientSearch');
	const recipientRows = Array.from(document.querySelectorAll('[data-sms-recipient]'));
	const recipientSummary = document.querySelector('#smsRecipientSummary');
	const recipientSearchEmpty = document.querySelector('#smsRecipientSearchEmpty');
	const selectAllRecipients = document.querySelector('#smsSelectAll');
	const recipientCheckboxes = Array.from(document.querySelectorAll('.sms-recipient-select'));
	const bulkRemoveForm = document.querySelector('#smsBulkRemoveForm');
	const bulkRemoveButton = document.querySelector('#smsBulkRemoveButton');
	const selectedCountLabel = document.querySelector('#smsSelectedCount');
	const selectionSummary = document.querySelector('#smsSelectionSummary');
	function updateRecipientSelection() {
		const visibleCheckboxes = recipientCheckboxes.filter(function (checkbox) {
			const row = checkbox.closest('[data-sms-recipient]');
			return row && !row.hidden;
		});
		const visibleSelectedCount = visibleCheckboxes.filter(function (checkbox) {
			return checkbox.checked;
		}).length;
		const selectedCount = recipientCheckboxes.filter(function (checkbox) {
			return checkbox.checked;
		}).length;
		recipientCheckboxes.forEach(function (checkbox) {
			const row = checkbox.closest('[data-sms-recipient]');
			if (row) row.classList.toggle('is-selected', checkbox.checked);
		});
		if (selectedCountLabel) selectedCountLabel.textContent = String(selectedCount);
		if (selectionSummary) selectionSummary.textContent = selectedCount + (selectedCount === 1 ? ' resident selected' : ' residents selected');
		if (bulkRemoveButton) bulkRemoveButton.disabled = selectedCount === 0;
		if (selectAllRecipients) {
			selectAllRecipients.disabled = visibleCheckboxes.length === 0;
			selectAllRecipients.checked = visibleCheckboxes.length > 0 && visibleSelectedCount === visibleCheckboxes.length;
			selectAllRecipients.indeterminate = visibleSelectedCount > 0 && visibleSelectedCount < visibleCheckboxes.length;
		}
	}
	function updateRecipientResults() {
		const query = recipientSearch ? recipientSearch.value.trim().toLocaleLowerCase() : '';
		let visibleCount = 0;
		recipientRows.forEach(function (row) {
			const searchable = ((row.dataset.name || '') + ' ' + (row.dataset.phone || '')).toLocaleLowerCase();
			const matches = !query || searchable.indexOf(query) !== -1;
			row.hidden = !matches;
			if (!matches) {
				const checkbox = row.querySelector('.sms-recipient-select');
				if (checkbox) checkbox.checked = false;
			}
			if (matches) visibleCount += 1;
		});
		if (recipientSummary) recipientSummary.textContent = 'Showing ' + visibleCount + ' of ' + recipientRows.length + ' residents';
		if (recipientSearchEmpty) recipientSearchEmpty.hidden = visibleCount > 0;
		updateRecipientSelection();
	}
	if (selectAllRecipients) {
		selectAllRecipients.addEventListener('change', function () {
			recipientCheckboxes.forEach(function (checkbox) {
				const row = checkbox.closest('[data-sms-recipient]');
				if (row && !row.hidden) checkbox.checked = selectAllRecipients.checked;
			});
			updateRecipientSelection();
		});
	}
	recipientCheckboxes.forEach(function (checkbox) {
		checkbox.addEventListener('change', updateRecipientSelection);
	});
	if (bulkRemoveForm) {
		bulkRemoveForm.addEventListener('submit', function (event) {
			const selectedCount = recipientCheckboxes.filter(function (checkbox) {
				return checkbox.checked;
			}).length;
			if (selectedCount === 0 || !window.confirm('Remove mobile numbers for ' + selectedCount + ' selected residents? Their resident accounts will be kept.')) {
				event.preventDefault();
				return;
			}
			if (bulkRemoveButton) {
				bulkRemoveButton.disabled = true;
				bulkRemoveButton.textContent = 'Removing...';
			}
		});
	}
	if (recipientSearch) {
		recipientSearch.addEventListener('input', updateRecipientResults);
		document.addEventListener('keydown', function (event) {
			if (event.key === '/' && !/INPUT|TEXTAREA|SELECT/.test(event.target.tagName) && !event.target.isContentEditable) {
				event.preventDefault();
				recipientSearch.focus();
			}
		});
	}
	updateMessageMetrics();
	updateRecipientResults();
});
</script>

<section class="glass-card admin-sms-recipients">
	<div class="admin-sms-recipients__head">
		<div>
			<h2><span class="admin-sms-icon admin-sms-icon--directory" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8"/></svg></span><span>Recipients with mobile numbers</span></h2>
			<?php if (! empty($recipients)): ?>
				<p>Send the message above to one resident, or remove only their mobile number. Search filters this list, not the broadcast audience.</p>
			<?php endif; ?>
		</div>
		<?php if (! empty($recipients)): ?>
			<label class="admin-sms-recipient-search">
				<svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 5 5"/></svg>
				<span class="sr-only">Search recipients by name or mobile number</span>
				<input type="search" id="smsRecipientSearch" placeholder="Search name or mobile" autocomplete="off" aria-controls="smsRecipientsTable">
				<kbd>/</kbd>
			</label>
		<?php endif; ?>
	</div>
	<?php if (empty($recipients)): ?>
		<div class="admin-sms-empty" role="status">
			<strong>No mobile numbers available</strong>
			<p>Add a resident mobile number before sending a broadcast.</p>
			<a class="btn btn--ghost btn--compact" href="<?php echo site_url('admin/residents'); ?>">Manage residents</a>
		</div>
	<?php else: ?>
		<form id="smsBulkRemoveForm" method="post" action="<?php echo site_url('admin/sms'); ?>" class="admin-sms-bulk-form">
			<?php echo csrf_field(); ?>
			<input type="hidden" name="sms_admin_token" value="<?php echo html_escape($sms_admin_token); ?>">
			<input type="hidden" name="action" value="bulk_remove_phones">
			<div class="admin-sms-bulk-form__info">
				<strong id="smsSelectionSummary" aria-live="polite">0 selected</strong>
				<span>Remove only selected mobile numbers. Resident accounts will be kept.</span>
				<label class="admin-sms-select-all">
					<input type="checkbox" id="smsSelectAll" aria-label="Select all visible residents" aria-controls="smsRecipientsTable">
					<span>Select all visible</span>
				</label>
			</div>
			<button class="btn btn--ghost btn--compact" id="smsBulkRemoveButton" type="submit" disabled>
				Remove selected numbers (<span id="smsSelectedCount">0</span>)
			</button>
		</form>
		<p class="admin-sms-recipient-summary" id="smsRecipientSummary" aria-live="polite">Showing <?php echo count($recipients); ?> of <?php echo count($recipients); ?> residents</p>
		<div class="admin-sms-table-scroll">
		<table class="dash-table" id="smsRecipientsTable">
			<thead>
				<tr>
					<th scope="col" class="admin-sms-select-column"><span class="sr-only">Select resident</span></th>
					<th scope="col">Name</th>
					<th scope="col">Mobile</th>
					<th scope="col">Status</th>
					<th scope="col">Actions</th>
				</tr>
			</thead>
			<tbody>
			<?php foreach ($recipients as $recipient): ?>
				<tr data-sms-recipient data-name="<?php echo html_escape($recipient['name']); ?>" data-phone="<?php echo html_escape($recipient['phone']); ?>">
					<td data-label="Select" class="admin-sms-select-column"><input type="checkbox" class="sms-recipient-select" name="recipient_ids[]" value="<?php echo (int) $recipient['id']; ?>" form="smsBulkRemoveForm" aria-label="Select <?php echo html_escape($recipient['name']); ?>"></td>
					<td data-label="Name"><?php echo html_escape($recipient['name']); ?></td>
					<td data-label="Mobile"><?php echo html_escape($recipient['phone']); ?></td>
					<td data-label="Status"><span class="sms-recipient-status">Number on file</span></td>
					<td data-label="Actions">
						<div class="admin-sms-recipient-actions">
						<form method="post" action="<?php echo site_url('admin/sms'); ?>" class="admin-sms-recipient-action--send" data-phone="<?php echo html_escape($recipient['phone']); ?>">
							<?php echo csrf_field(); ?>
							<input type="hidden" name="sms_admin_token" value="<?php echo html_escape($sms_admin_token); ?>">
							<input type="hidden" name="action" value="send_one">
							<input type="hidden" name="recipient_id" value="<?php echo (int) $recipient['id']; ?>">
							<input type="hidden" name="message" value="">
							<button class="btn btn--primary btn--compact" type="submit">Send SMS</button>
						</form>
						<form method="post" action="<?php echo site_url('admin/sms'); ?>" class="admin-sms-recipient-action--remove" data-phone="<?php echo html_escape($recipient['phone']); ?>">
							<?php echo csrf_field(); ?>
							<input type="hidden" name="sms_admin_token" value="<?php echo html_escape($sms_admin_token); ?>">
							<input type="hidden" name="action" value="remove_phone">
							<input type="hidden" name="recipient_id" value="<?php echo (int) $recipient['id']; ?>">
							<button class="btn btn--ghost btn--compact" type="submit">Remove number</button>
						</form>
						</div>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		</div>
		<p class="admin-sms-search-empty" id="smsRecipientSearchEmpty" hidden>No recipients match your search. Try another name or mobile number.</p>
	<?php endif; ?>
</section>
</div>
