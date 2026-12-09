<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="admin-residents-page">
<section class="glass-card admin-filter-bar">
	<?php
	$resident_filters = array_filter(array(
		'q' => $search,
		'status' => isset($status_filter) ? $status_filter : '',
		'barangay' => isset($barangay_filter) ? $barangay_filter : '',
	), function ($value) {
		return $value !== '';
	});
	$export_q = http_build_query($resident_filters);
	$resident_query = $export_q !== '' ? '?' . $export_q : '';
	?>
	<header class="admin-resident-filter-head">
		<div>
			<p class="card-kicker">Resident directory</p>
			<h2>Find resident accounts</h2>
			<p>Filter the directory by name, barangay, or account activity.</p>
		</div>
		<span class="admin-resident-filter-head__count"><?php echo (int) $resident_count; ?> found</span>
	</header>
	<form method="get" action="<?php echo site_url('admin/residents'); ?>" class="admin-filters">
		<label>Search <input type="search" name="q" value="<?php echo html_escape($search); ?>" placeholder="Name, username, phone"></label>
		<label>Barangay
			<select name="barangay">
				<option value="">All barangays</option>
				<option value="__none__"<?php echo isset($barangay_filter) && $barangay_filter === '__none__' ? ' selected' : ''; ?>>Not specified</option>
				<?php foreach ($barangays as $value => $label): ?>
					<option value="<?php echo html_escape($value); ?>"<?php echo (isset($barangay_filter) && $barangay_filter === $value) ? ' selected' : ''; ?>><?php echo html_escape($label); ?></option>
				<?php endforeach; ?>
			</select>
		</label>
		<label>Account activity
			<select name="status">
				<option value="">All residents</option>
				<option value="active"<?php echo (isset($status_filter) && $status_filter === 'active') ? ' selected' : ''; ?>>Signed in at least once</option>
				<option value="no_phone"<?php echo (isset($status_filter) && $status_filter === 'no_phone') ? ' selected' : ''; ?>>Missing mobile number</option>
			</select>
		</label>
		<div class="admin-residents-actions">
			<div class="admin-residents-actions__filters">
				<button class="btn btn--primary" type="submit">Apply filters</button>
				<a class="btn btn--ghost" href="<?php echo site_url('admin/residents'); ?>">Clear filters</a>
			</div>
			<details class="admin-history-export admin-residents-export">
				<summary class="btn btn--ghost admin-history-export__trigger admin-residents-export__trigger" aria-label="Choose resident export format">
					<span>Export records</span>
					<span class="admin-history-export__chevron" aria-hidden="true"></span>
				</summary>
				<div class="admin-history-export__menu" aria-label="Resident export formats">
					<a class="admin-history-export__option" href="<?php echo site_url('admin/residents_export' . ($export_q ? '?' . $export_q : '')); ?>">
						<span>CSV spreadsheet</span>
						<small>Resident records for spreadsheets and data processing</small>
					</a>
					<a class="admin-history-export__option" href="<?php echo site_url('admin/residents_export_pdf' . ($export_q ? '?' . $export_q : '')); ?>">
						<span>Formal PDF report</span>
						<small>Branded directory with current filters and page numbers</small>
					</a>
				</div>
			</details>
		</div>
	</form>
</section>

<section class="admin-resident-barangays" aria-label="Resident counts by barangay">
	<header class="admin-resident-barangays__head">
		<div>
			<p class="card-kicker">Community distribution</p>
			<h2>Residents by barangay</h2>
		</div>
		<p>Counts use each resident’s latest saved barangay.</p>
	</header>
	<?php if (empty($barangay_counts)): ?>
		<p class="admin-resident-barangays__empty">No barangay data yet. Residents can add their barangay when they register or update their profile.</p>
	<?php else: ?>
		<div class="admin-resident-barangays__grid">
			<?php foreach ($barangay_counts as $count): ?>
				<?php $count_filter = $count['barangay'] !== '' ? $count['barangay'] : '__none__'; ?>
				<a class="admin-resident-barangay<?php echo isset($barangay_filter) && $barangay_filter === $count_filter ? ' is-active' : ''; ?>" href="<?php echo site_url('admin/residents?' . http_build_query(array('barangay' => $count_filter))); ?>">
					<span><?php echo html_escape($count['barangay_label']); ?></span>
					<strong><?php echo (int) $count['resident_count']; ?></strong>
				</a>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</section>

<section class="glass-card dash-table-wrap">
	<header class="admin-residents-table-head">
		<h2>Registered residents</h2>
		<div class="admin-residents-table-tools">
			<label class="admin-residents-sort-label" for="residentSort">Sort by</label>
			<select class="admin-residents-sort" id="residentSort" aria-label="Sort registered residents">
				<option value="">Default order</option>
				<option value="4:desc:date">Newest registered</option>
				<option value="4:asc:date">Oldest registered</option>
				<option value="5:desc:date">Most recent sign-in</option>
				<option value="5:asc:date">Least recent sign-in</option>
				<option value="6:desc:number">Most sign-ins</option>
				<option value="6:asc:number">Fewest sign-ins</option>
			</select>
			<span aria-live="polite"><?php echo (int) $resident_count; ?> total</span>
		</div>
	</header>
	<?php if (empty($residents)): ?>
		<?php if ($search !== '' || ! empty($status_filter) || ! empty($barangay_filter)): ?>
			<p class="admin-residents-empty">No residents match these filters. <a href="<?php echo site_url('admin/residents'); ?>">Clear filters</a> to see all registered residents.</p>
		<?php else: ?>
			<p class="admin-residents-empty">No resident accounts are registered yet. Community members can <a href="<?php echo site_url('signup'); ?>">sign up</a> on the public site.</p>
		<?php endif; ?>
	<?php else: ?>
	<div class="admin-resident-files" data-sort-grid role="list" aria-label="Registered resident profiles">
		<?php foreach ($residents as $u):
			$resident_barangay = isset($u['barangay']) ? trim((string) $u['barangay']) : '';
			$resident_barangay_label = $resident_barangay === ''
				? 'Not specified'
				: (isset($barangays[$resident_barangay]) ? $barangays[$resident_barangay] : $resident_barangay);
			$resident_profile_image = isset($u['profile_image']) ? trim((string) $u['profile_image']) : '';
			$resident_email = ! empty($u['email']) ? (string) $u['email'] : '—';
			$resident_username = ! empty($u['username']) ? (string) $u['username'] : '—';
			$resident_phone = ! empty($u['phone']) ? (string) $u['phone'] : '—';
			$resident_registered = isset($u['created_at']) ? (string) $u['created_at'] : '';
			$resident_last_login = $u['last_login_at_display'] === '—' ? '' : (string) $u['last_login_at_display'];
			$resident_name_parts = preg_split('/\s+/', trim((string) $u['name']), -1, PREG_SPLIT_NO_EMPTY);
			$resident_initials = '';
			foreach (array_slice($resident_name_parts, 0, 2) as $resident_name_part)
			{
				$resident_initials .= function_exists('mb_substr') ? mb_substr($resident_name_part, 0, 1, 'UTF-8') : substr($resident_name_part, 0, 1);
			}
		?>
			<article
				class="admin-resident-file"
				role="listitem"
				data-sort-4="<?php echo html_escape($resident_registered); ?>"
				data-sort-5="<?php echo html_escape($resident_last_login); ?>"
				data-sort-6="<?php echo (int) $u['login_count']; ?>"
			>
				<button
					class="admin-resident-open"
					type="button"
					data-resident-detail
					data-resident-name="<?php echo html_escape($u['name']); ?>"
					data-resident-barangay="<?php echo html_escape($resident_barangay_label); ?>"
					data-resident-email="<?php echo html_escape($resident_email); ?>"
					data-resident-username="<?php echo html_escape($resident_username); ?>"
					data-resident-phone="<?php echo html_escape($resident_phone); ?>"
					data-resident-registered="<?php echo html_escape($resident_registered !== '' ? $resident_registered : '—'); ?>"
					data-resident-last-login="<?php echo html_escape($u['last_login_at_display']); ?>"
					data-resident-login-count="<?php echo (int) $u['login_count']; ?>"
					data-resident-notify="<?php echo html_escape($u['notify_status']); ?>"
					aria-haspopup="dialog"
					aria-controls="residentDetailsDialog"
				>
					<span class="admin-resident-file__avatar" aria-hidden="true">
						<?php if ($resident_profile_image !== ''): ?>
							<img src="<?php echo html_escape(site_url('admin/resident-profile-image/' . (int) $u['id'])); ?>" alt="" loading="lazy">
						<?php else: ?>
							<?php echo html_escape($resident_initials !== '' ? $resident_initials : 'R'); ?>
						<?php endif; ?>
					</span>
					<span class="admin-resident-open__name"><?php echo html_escape($u['name']); ?></span>
					<span class="admin-resident-file__barangay"><?php echo html_escape($resident_barangay_label); ?></span>
					<span class="admin-resident-file__footer">
						<span class="admin-resident-file__status<?php echo ! empty($u['phone']) ? ' is-ready' : ''; ?>"><span aria-hidden="true"></span><?php echo html_escape($u['notify_status']); ?></span>
						<span class="admin-resident-open__hint">View profile</span>
					</span>
				</button>
				<form class="admin-resident-file__delete" method="post" action="<?php echo site_url('admin/residents' . $resident_query); ?>" onsubmit="return confirm('Permanently delete this resident account and its sign-in history from the local database? Cloud deletion will be queued for the next sync.');">
					<?php echo csrf_field(); ?>
					<input type="hidden" name="action" value="delete">
					<input type="hidden" name="id" value="<?php echo (int) $u['id']; ?>">
					<input type="hidden" name="resident_delete_token" value="<?php echo html_escape($resident_delete_token); ?>">
					<button class="admin-resident-file__delete-button" type="submit" aria-label="Delete <?php echo html_escape($u['name']); ?>" title="Delete resident">
						<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
							<path d="M4 7h16M9 7V4h6v3m3 0-.8 13H6.8L6 7m4 4v5m4-5v5" />
						</svg>
					</button>
				</form>
			</article>
		<?php endforeach; ?>
	</div>
	<nav class="admin-announcement-pagination" id="residentPagination" aria-label="Resident pages" hidden>
		<p id="residentPageSummary" role="status" aria-live="polite"></p>
		<div class="admin-announcement-pagination__controls">
			<button class="btn btn--ghost btn--compact" type="button" id="residentPrevious" disabled>Previous</button>
			<span>Page <strong id="residentCurrentPage">1</strong> of <strong id="residentPageCount">1</strong></span>
			<button class="btn btn--ghost btn--compact" type="button" id="residentNext" disabled>Next</button>
		</div>
	</nav>
	<?php endif; ?>
</section>

<?php if (! empty($recent_logins)): ?>
<section class="glass-card dash-table-wrap">
	<header class="admin-residents-table-head">
		<h2>Recent sign-in activity</h2>
		<div class="admin-residents-table-tools">
			<label class="admin-residents-sort-label" for="loginSort">Sort by</label>
			<select class="admin-residents-sort" id="loginSort" aria-label="Sort sign-in activity">
				<option value="">Default order</option>
				<option value="0:desc:date">Newest first</option>
				<option value="0:asc:date">Oldest first</option>
			</select>
		</div>
	</header>
	<div class="admin-residents-activity-lines" role="region" aria-label="Recent sign-in activity">
		<div class="admin-residents-activity-labels" aria-hidden="true">
			<span>Signed in</span>
			<span>Resident</span>
			<span>Mobile</span>
			<span>IP address</span>
		</div>
		<div class="admin-residents-activity-list" data-sort-grid role="list" aria-label="Sign-in records; scroll to see more" tabindex="0">
			<?php foreach ($recent_logins as $log):
				$login_time = isset($log['logged_in_at']) ? (string) $log['logged_in_at'] : '';
			?>
				<article class="admin-residents-activity-row" role="listitem" data-sort-0="<?php echo html_escape($login_time); ?>">
					<time class="admin-residents-activity-time" data-label="Signed in" datetime="<?php echo html_escape($login_time); ?>"><?php echo html_escape($login_time !== '' ? $login_time : '—'); ?></time>
					<div class="admin-residents-activity-resident" data-label="Resident">
						<strong><?php echo html_escape(isset($log['name']) ? $log['name'] : '—'); ?></strong>
						<span><?php echo ! empty($log['username']) ? '@' . html_escape($log['username']) : ''; ?></span>
					</div>
					<span class="admin-residents-activity-mobile" data-label="Mobile"><?php echo ! empty($log['phone']) ? html_escape($log['phone']) : '—'; ?></span>
					<code class="admin-residents-activity-ip" data-label="IP address"><?php echo html_escape(isset($log['ip_address']) ? $log['ip_address'] : '—'); ?></code>
				</article>
			<?php endforeach; ?>
		</div>
	</div>
</section>
<?php endif; ?>
<?php if (! empty($residents)): ?>
<dialog class="admin-resident-dialog" id="residentDetailsDialog" tabindex="-1" aria-labelledby="residentDetailsTitle" aria-describedby="residentDetailsDescription">
	<header class="admin-resident-dialog__head">
		<div>
			<p class="admin-resident-dialog__eyebrow">RESIDENT ACCOUNT</p>
			<h2 id="residentDetailsTitle">Resident details</h2>
			<p id="residentDetailsDescription">Profile information and recent account activity</p>
		</div>
	</header>
	<div class="admin-resident-dialog__content">
		<div class="admin-resident-dialog__identity">
			<span class="admin-resident-dialog__avatar" id="residentDetailsInitials" aria-hidden="true">R</span>
			<div class="admin-resident-dialog__identity-copy">
				<strong id="residentDetailsBarangay">Not specified</strong>
				<span>Barangay</span>
			</div>
			<div class="admin-resident-dialog__readiness">
				<span>SMS readiness</span>
				<span class="admin-pill admin-pill--warning" id="residentDetailsNotify">No phone</span>
			</div>
		</div>
		<p class="admin-resident-dialog__section-label">Account information</p>
		<dl class="admin-resident-dialog__details">
			<div class="admin-resident-dialog__detail"><dt>Email address</dt><dd id="residentDetailsEmail">—</dd></div>
			<div class="admin-resident-dialog__detail"><dt>Username</dt><dd id="residentDetailsUsername">—</dd></div>
			<div class="admin-resident-dialog__detail"><dt>Mobile number</dt><dd id="residentDetailsPhone">—</dd></div>
			<div class="admin-resident-dialog__detail"><dt>Registered</dt><dd id="residentDetailsRegistered">—</dd></div>
			<div class="admin-resident-dialog__detail"><dt>Last sign-in</dt><dd id="residentDetailsLastLogin">—</dd></div>
			<div class="admin-resident-dialog__detail admin-resident-dialog__detail--metric">
				<div><dt>Total sign-ins</dt><dd id="residentDetailsLoginCount">0</dd></div>
				<span>Recorded account sign-ins</span>
			</div>
		</dl>
	</div>
	<footer class="admin-resident-dialog__footer">
		<p>Details reflect information saved to this account.</p>
		<button class="btn btn--ghost" type="button" data-resident-dialog-close>Close</button>
	</footer>
</dialog>
<?php endif; ?>
</div>
