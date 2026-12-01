<?php defined('BASEPATH') OR exit('No direct script access allowed');
$family_plans = isset($family_plans) && is_array($family_plans) ? $family_plans : array();
?>
<div class="admin-family-plans-page">
	<section class="admin-family-plans__notice" aria-label="Privacy and consent notice">
		<span class="admin-family-plans__notice-icon" aria-hidden="true">
			<svg viewBox="0 0 24 24" fill="none">
				<path d="M12 3 19 6v5c0 4.7-2.9 8-7 10-4.1-2-7-5.3-7-10V6l7-3Z" />
				<path d="m9 12 2 2 4-4" />
			</svg>
		</span>
		<div class="admin-family-plans__notice-copy">
			<p class="admin-family-plans__notice-kicker">PRIVACY &amp; CONSENT</p>
			<strong>Only plans residents choose to share appear here</strong>
			<p>Residents can revoke sharing at any time, and revoked plans are removed from this list. Use these plans alongside official barangay assignments, not as a substitute for them.</p>
		</div>
	</section>
	<?php if ( ! empty($family_plans_error)): ?>
		<p class="admin-family-plans__error" role="alert">
			<strong>Plans unavailable</strong>
			<span><?php echo html_escape($family_plans_error); ?></span>
		</p>
	<?php endif; ?>
	<section class="glass-card admin-family-plans__directory" aria-labelledby="familyPlansHeading">
		<header class="admin-family-plans__header">
			<div class="admin-family-plans__heading">
				<p class="admin-kicker">Resident coordination</p>
				<h2 id="familyPlansHeading">Shared family plans</h2>
				<p>Find plans by resident name, barangay, or destination.</p>
			</div>
			<div class="admin-family-plans__summary">
				<button type="button" class="admin-family-plans__count" id="familyPlansCount" aria-expanded="false" aria-controls="familyPlansCountPopover">
					<strong><?php echo number_format(count($family_plans)); ?></strong>
					<span><?php echo count($family_plans) === 1 ? 'plan' : 'plans'; ?></span>
				</button>
				<div class="admin-family-plans__count-popover" id="familyPlansCountPopover" role="status" hidden>
					<strong><?php echo number_format(count($family_plans)); ?> shared <?php echo count($family_plans) === 1 ? 'family plan' : 'family plans'; ?></strong>
					<span><?php echo $family_plans_barangay !== '' ? 'Filtered by ' . html_escape($family_plans_barangays[$family_plans_barangay]) : 'Showing all Dulag barangays'; ?></span>
				</div>
			</div>
		</header>
		<div class="admin-family-plans__toolbar">
				<form method="get" action="<?php echo site_url('admin/family-plans'); ?>" class="admin-family-plans__search" role="search">
					<label class="admin-family-plans__search-field" for="familyPlansSearch">
						<span>Search shared plans</span>
						<div class="admin-family-plans__search-input">
							<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.2" /><path d="m15.4 15.4 4.1 4.1" /></svg>
							<input id="familyPlansSearch" type="search" name="q" value="<?php echo html_escape($family_plans_search); ?>" maxlength="120" placeholder="Name, barangay, or destination">
						</div>
					</label>
					<div class="admin-family-plans__search-controls">
						<label class="admin-family-plans__classification" for="familyPlansBarangay">
							<span>Classification</span>
							<select id="familyPlansBarangay" name="barangay">
								<option value="">All barangays</option>
								<?php foreach ($family_plans_barangays as $barangay_key => $barangay_label): ?>
									<option value="<?php echo html_escape($barangay_key); ?>"<?php echo $family_plans_barangay === $barangay_key ? ' selected' : ''; ?>><?php echo html_escape($barangay_label); ?></option>
								<?php endforeach; ?>
							</select>
						</label>
					</div>
					<div class="admin-family-plans__search-actions">
						<button class="btn btn--primary btn--compact" type="submit"><span>Search</span></button>
						<?php if ( ! empty($family_plans_search) || ! empty($family_plans_barangay)): ?><a class="btn btn--ghost btn--compact" href="<?php echo site_url('admin/family-plans'); ?>">Clear</a><?php endif; ?>
					</div>
				</form>
		</div>
		<?php if ($family_plans): ?>
			<div class="admin-family-plans__list">
				<?php foreach ($family_plans as $plan_index => $plan): ?>
					<?php
					$plan_id = 'familyPlan' . (int) $plan_index;
					$plan_name = isset($plan['name']) ? (string) $plan['name'] : 'Resident';
					$transport_labels = array('needed' => 'Assistance is needed', 'not_needed' => 'No assistance needed', 'unsure' => 'Not sure yet');
					$transport_value = isset($plan['transport_assistance']) ? (string) $plan['transport_assistance'] : '';
					?>
					<article class="admin-family-plan-card">
						<button type="button" class="admin-family-plan-card__tile" data-family-plan-trigger aria-expanded="false" aria-controls="<?php echo html_escape($plan_id); ?>" aria-label="View family plan for <?php echo html_escape($plan_name); ?>">
							<span class="admin-family-plan-card__tile-barangay"><?php echo html_escape($plan['barangay'] !== '' ? $plan['barangay'] : 'Barangay not specified'); ?></span>
							<strong><?php echo html_escape($plan_name); ?></strong>
							<span class="admin-family-plan-card__tile-destination">
								<span>Evacuation destination</span>
								<strong><?php echo html_escape($plan['evacuation_place']); ?></strong>
							</span>
							<span class="admin-family-plan-card__tile-shared">Shared · <?php echo html_escape(date('M j', strtotime($plan['shared_at']))); ?></span>
						</button>
						<div class="admin-family-plan-card__popover" id="<?php echo html_escape($plan_id); ?>" data-family-plan-popover hidden>
							<section class="admin-family-plan-card__panel" role="dialog" aria-modal="true" aria-labelledby="<?php echo html_escape($plan_id); ?>Title">
								<header class="admin-family-plan-card__panel-header">
									<div>
										<span class="admin-family-plan-card__barangay"><?php echo html_escape($plan['barangay'] !== '' ? $plan['barangay'] : 'Barangay not specified'); ?></span>
										<h3 id="<?php echo html_escape($plan_id); ?>Title"><?php echo html_escape($plan_name); ?></h3>
									</div>
									<button type="button" class="admin-family-plan-card__close" data-family-plan-close aria-label="Close family plan details">
										<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18" /></svg>
									</button>
								</header>
								<div class="admin-family-plan-card__panel-meta">
									<span>Shared</span>
									<time datetime="<?php echo html_escape(date(DATE_ATOM, strtotime($plan['shared_at']))); ?>"><?php echo html_escape(date('M j, Y', strtotime($plan['shared_at']))); ?></time>
								</div>
								<p class="admin-family-plan-card__destination">
									<span>Evacuation destination</span>
									<strong><?php echo html_escape($plan['evacuation_place']); ?></strong>
								</p>
								<dl class="admin-family-plan-card__facts">
									<div><dt>Family meeting point</dt><dd><?php echo $plan['meeting_point'] !== '' ? html_escape($plan['meeting_point']) : 'Not provided'; ?></dd></div>
									<div><dt>Out-of-area contact</dt><dd><?php echo $plan['contact_name'] !== '' ? html_escape($plan['contact_name']) : 'Not provided'; ?><?php if ($plan['contact_phone'] !== ''): ?> · <?php echo html_escape($plan['contact_phone']); ?><?php endif; ?></dd></div>
									<div><dt>People expected to evacuate</dt><dd><?php echo isset($plan['household_count']) && $plan['household_count'] !== '' ? html_escape($plan['household_count']) : 'Not provided'; ?></dd></div>
									<div><dt>Transport assistance</dt><dd><?php echo html_escape(isset($transport_labels[$transport_value]) ? $transport_labels[$transport_value] : 'Not provided'); ?></dd></div>
									<div><dt>Last reviewed</dt><dd><?php echo ! empty($plan['last_reviewed_at']) ? html_escape(date('M j, Y', strtotime($plan['last_reviewed_at']))) : 'Not recorded'; ?></dd></div>
								</dl>
								<div class="admin-family-plan-card__support">
									<strong>Support needs</strong>
									<p><?php echo $plan['support_needs'] ? html_escape(implode(', ', $plan['support_needs'])) : 'None selected'; ?></p>
								</div>
								<p class="admin-family-plan-card__consent">
									<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3 19 6v5c0 4.7-2.9 8-7 10-4.1-2-7-5.3-7-10V6l7-3Z" /><path d="m9 12 2 2 4-4" /></svg>
									<span>Consent recorded <?php echo html_escape(date('M j, Y g:i A', strtotime($plan['consented_at']))); ?></span>
								</p>
							</section>
						</div>
					</article>
				<?php endforeach; ?>
			</div>
		<?php elseif (empty($family_plans_error)): ?>
			<div class="admin-family-plans__empty" role="status">
				<span class="admin-family-plans__empty-icon" aria-hidden="true">
					<svg viewBox="0 0 24 24" fill="none">
						<path d="M3.5 7.5h6l2 2h9v9.2a1.8 1.8 0 0 1-1.8 1.8H5.3a1.8 1.8 0 0 1-1.8-1.8V7.5Z" />
						<path d="M3.8 7.5V5.8A1.8 1.8 0 0 1 5.6 4h4l2 2h6.8" />
					</svg>
				</span>
				<div>
					<h3><?php echo ! empty($family_plans_search) || ! empty($family_plans_barangay) ? 'No plans match this filter' : 'No shared plans yet'; ?></h3>
					<p><?php echo ! empty($family_plans_search) || ! empty($family_plans_barangay) ? 'Try another name, barangay, or destination.' : 'When a resident chooses to share a family evacuation plan, it will appear here.'; ?></p>
					<?php if ( ! empty($family_plans_search) || ! empty($family_plans_barangay)): ?><a class="btn btn--ghost btn--compact" href="<?php echo site_url('admin/family-plans'); ?>">Clear filter</a><?php endif; ?>
				</div>
			</div>
		<?php endif; ?>
	</section>
</div>
<script>
(function () {
	var countButton = document.getElementById('familyPlansCount');
	var popover = document.getElementById('familyPlansCountPopover');
	var planTriggers = document.querySelectorAll('[data-family-plan-trigger]');
	var openPlanPopover = null;
	var openPlanTrigger = null;

	function closeCountPopover() {
		if (!countButton || !popover) return;
		popover.hidden = true;
		countButton.setAttribute('aria-expanded', 'false');
	}

	function closePlanPopover(restoreFocus) {
		if (!openPlanPopover) return;
		openPlanPopover.hidden = true;
		if (openPlanTrigger) {
			openPlanTrigger.setAttribute('aria-expanded', 'false');
			if (restoreFocus) openPlanTrigger.focus();
		}
		openPlanPopover = null;
		openPlanTrigger = null;
	}

	if (countButton && popover) {
		countButton.addEventListener('click', function (event) {
			event.stopPropagation();
			var willOpen = popover.hidden;
			closePlanPopover(false);
			popover.hidden = !willOpen;
			countButton.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
		});
	}

	Array.prototype.forEach.call(planTriggers, function (trigger) {
		var planPopover = document.getElementById(trigger.getAttribute('aria-controls'));
		if (!planPopover) return;
		var closeButton = planPopover.querySelector('[data-family-plan-close]');

		trigger.addEventListener('click', function () {
			closeCountPopover();
			closePlanPopover(false);
			openPlanPopover = planPopover;
			openPlanTrigger = trigger;
			planPopover.hidden = false;
			trigger.setAttribute('aria-expanded', 'true');
			if (closeButton) closeButton.focus();
		});

		if (closeButton) {
			closeButton.addEventListener('click', function () {
				closePlanPopover(true);
			});
		}

		planPopover.addEventListener('click', function (event) {
			if (event.target === planPopover) closePlanPopover(true);
		});
	});

	document.addEventListener('click', closeCountPopover);
	document.addEventListener('keydown', function (event) {
		if (event.key === 'Escape') {
			closeCountPopover();
			closePlanPopover(true);
		}
	});
})();
</script>
