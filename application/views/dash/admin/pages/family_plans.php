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
			<div class="admin-family-plans__tools">
				<span class="admin-family-plans__count">
					<strong><?php echo number_format(count($family_plans)); ?></strong>
					<span><?php echo count($family_plans) === 1 ? 'plan shown' : 'plans shown'; ?></span>
				</span>
				<form method="get" action="<?php echo site_url('admin/family-plans'); ?>" class="admin-family-plans__search" role="search">
					<label for="familyPlansSearch">Search shared plans</label>
					<div class="admin-family-plans__search-controls">
						<input id="familyPlansSearch" type="search" name="q" value="<?php echo html_escape($family_plans_search); ?>" maxlength="120" placeholder="Name, barangay, destination">
						<button class="btn btn--primary btn--compact" type="submit">
							<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.2" /><path d="m15.4 15.4 4.1 4.1" /></svg>
							<span>Search</span>
						</button>
						<?php if ( ! empty($family_plans_search)): ?><a class="btn btn--ghost btn--compact" href="<?php echo site_url('admin/family-plans'); ?>">Clear</a><?php endif; ?>
					</div>
				</form>
				</div>
		</header>
		<?php if ($family_plans): ?>
			<div class="admin-family-plans__list">
				<?php foreach ($family_plans as $plan): ?>
					<article class="admin-family-plan-card">
						<header>
							<div class="admin-family-plan-card__title">
								<span class="admin-family-plan-card__barangay"><?php echo html_escape($plan['barangay'] !== '' ? $plan['barangay'] : 'Barangay not specified'); ?></span>
								<h3><?php echo html_escape($plan['name']); ?></h3>
							</div>
							<time class="admin-family-plan-card__shared" datetime="<?php echo html_escape(date(DATE_ATOM, strtotime($plan['shared_at']))); ?>">
								<span>Shared</span>
								<strong><?php echo html_escape(date('M j, Y', strtotime($plan['shared_at']))); ?></strong>
							</time>
						</header>
						<dl>
							<div><dt>Evacuation destination</dt><dd><?php echo html_escape($plan['evacuation_place']); ?></dd></div>
							<div><dt>Family meeting point</dt><dd><?php echo $plan['meeting_point'] !== '' ? html_escape($plan['meeting_point']) : 'Not provided'; ?></dd></div>
							<div><dt>Out-of-area contact</dt><dd><?php echo $plan['contact_name'] !== '' ? html_escape($plan['contact_name']) : 'Not provided'; ?><?php if ($plan['contact_phone'] !== ''): ?> · <?php echo html_escape($plan['contact_phone']); ?><?php endif; ?></dd></div>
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
					<h3><?php echo ! empty($family_plans_search) ? 'No plans match this search' : 'No shared plans yet'; ?></h3>
					<p><?php echo ! empty($family_plans_search) ? 'Try another name, barangay, or destination.' : 'When a resident chooses to share a family evacuation plan, it will appear here.'; ?></p>
					<?php if ( ! empty($family_plans_search)): ?><a class="btn btn--ghost btn--compact" href="<?php echo site_url('admin/family-plans'); ?>">Clear search</a><?php endif; ?>
				</div>
			</div>
		<?php endif; ?>
	</section>
</div>
