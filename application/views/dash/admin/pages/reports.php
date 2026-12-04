<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="admin-reports-page">
<section class="glass-card admin-reports-actions" aria-labelledby="reportToolsHeading">
	<div class="admin-reports-actions__copy">
		<span class="admin-reports-actions__icon" aria-hidden="true">
			<svg viewBox="0 0 24 24" fill="none"><path d="M7 3.8h7l4 4v12.4H7a2 2 0 0 1-2-2V5.8a2 2 0 0 1 2-2Z" /><path d="M14 4v4h4M8.5 13h7M8.5 16.5h7" /></svg>
		</span>
		<div>
			<p class="admin-kicker">REPORT EXPORT</p>
			<h2 id="reportToolsHeading">Download report data</h2>
			<p class="admin-reports-actions__description">Download this operations snapshot as a spreadsheet.</p>
		</div>
	</div>
	<div class="admin-reports-actions__options">
		<article class="admin-reports-actions__option">
			<span class="admin-reports-actions__option-icon" aria-hidden="true">
				<svg viewBox="0 0 24 24" fill="none"><path d="M5 4h14v16H5zM8 8h2m4 0h2M8 12h2m4 0h2M8 16h2m4 0h2" /><path d="M12 4v16" /></svg>
			</span>
			<div class="admin-reports-actions__option-copy">
				<h3>CSV spreadsheet</h3>
				<p>Use the CSV file to review and analyze this report data.</p>
			</div>
			<a class="btn btn--primary admin-reports-actions__button" href="<?php echo site_url('admin/reports_export'); ?>">
				<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3.5v11m0 0 4-4m-4 4-4-4M5 15.5v3a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-3" /></svg>
				<span>Download CSV</span>
			</a>
		</article>
		<article class="admin-reports-actions__option">
			<span class="admin-reports-actions__option-icon" aria-hidden="true">
				<svg viewBox="0 0 24 24" fill="none"><path d="M5 3.5h10l4 4V20a1.5 1.5 0 0 1-1.5 1.5h-11A1.5 1.5 0 0 1 5 20V3.5Z" /><path d="M14.5 3.5V8H19M8 12h8M8 15h8M8 18h5" /></svg>
			</span>
			<div class="admin-reports-actions__option-copy">
				<h3>Formal PDF report</h3>
				<p>Print-ready MDRRMO letterhead, reporting details, summaries, and readings.</p>
			</div>
			<a class="btn btn--primary admin-reports-actions__button" href="<?php echo site_url('admin/reports_export_pdf'); ?>">
				<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3.5v11m0 0 4-4m-4 4-4-4M5 15.5v3a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-3" /></svg>
				<span>Download PDF</span>
			</a>
		</article>
		<article class="admin-reports-actions__option">
			<span class="admin-reports-actions__option-icon" aria-hidden="true">
				<svg viewBox="0 0 24 24" fill="none"><path d="M5 4h14v16H5zM8 8h8M8 12h8M8 16h8" /></svg>
			</span>
			<div class="admin-reports-actions__option-copy">
				<h3>Complete alert history</h3>
				<p>Machine-readable CSV of all stored flood alert events and acknowledgements.</p>
			</div>
			<a class="btn btn--primary admin-reports-actions__button" href="<?php echo site_url('admin/alerts_export'); ?>">
				<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3.5v11m0 0 4-4m-4 4-4-4M5 15.5v3a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-3" /></svg>
				<span>Download CSV</span>
			</a>
		</article>
	</div>
</section>

<section class="glass-card admin-reports-snapshot">
	<header class="admin-reports-section-head">
		<div class="admin-reports-section-title">
			<span class="admin-reports-section-icon" aria-hidden="true">
				<svg viewBox="0 0 24 24" fill="none"><path d="M4 19V5m0 14h16" /><path d="m7 15 3-4 3 2 5-7" /><circle cx="7" cy="15" r="1" /><circle cx="10" cy="11" r="1" /><circle cx="13" cy="13" r="1" /><circle cx="18" cy="6" r="1" /></svg>
			</span>
			<div>
				<p class="admin-kicker">AT A GLANCE</p>
				<h2>Operations snapshot</h2>
			</div>
		</div>
		<div class="admin-reports-meta">
			<span><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="4" y="5.5" width="16" height="15" rx="2" /><path d="M8 3.5v4M16 3.5v4M4 10h16" /></svg><?php echo html_escape(date('F j, Y g:i A')); ?></span>
			<span><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="8.5" /><path d="M12 7v5l3 2" /></svg><?php echo html_escape(isset($summary_label) ? $summary_label : 'Stored readings'); ?></span>
			<span><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 21s7-6.2 7-12a7 7 0 1 0-14 0c0 5.8 7 12 7 12Z" /><circle cx="12" cy="9" r="2.2" /></svg>Daguitan Bridge</span>
		</div>
	</header>
	<p class="admin-reports-note"><span aria-hidden="true"></span> Warning status uses the system's configured thresholds.</p>
	<div class="admin-kpi-grid admin-kpi-grid--4">
		<article class="glass-card admin-kpi admin-reports-kpi--level">
			<div class="admin-reports-kpi__top">
				<h3>Current water level</h3>
				<span class="admin-reports-kpi__icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M3 14c2.2 0 2.2-2 4.5-2s2.3 2 4.5 2 2.3-2 4.5-2 2.3 2 4.5 2M3 18c2.2 0 2.2-2 4.5-2s2.3 2 4.5 2 2.3-2 4.5-2 2.3 2 4.5 2M12 3c-2.2 2.7-3.3 4.4-3.3 6a3.3 3.3 0 0 0 6.6 0c0-1.6-1.1-3.3-3.3-6Z" /></svg></span>
			</div>
			<p class="metric"><?php echo isset($monitor['water_level_cm']) && is_numeric($monitor['water_level_cm']) ? number_format((float) $monitor['water_level_cm'], 2) : '—'; ?> <small>cm</small></p>
			<p class="admin-reports-kpi-detail">Latest station reading</p>
		</article>
		<article class="glass-card admin-kpi admin-reports-kpi--warning">
			<div class="admin-reports-kpi__top">
				<h3>Warning status</h3>
				<span class="admin-reports-kpi__icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M12 3 2.8 20h18.4L12 3Z" /><path d="M12 9v5M12 17.2h.01" /></svg></span>
			</div>
			<p class="metric"><span class="status-badge status-badge--<?php echo html_escape($monitor['warning_level']); ?>"><?php echo html_escape($monitor['warning_label']); ?></span></p>
			<p class="admin-reports-kpi-detail">Threshold classification</p>
		</article>
		<article class="glass-card admin-kpi admin-reports-kpi--readings">
			<div class="admin-reports-kpi__top">
				<h3>Stored readings</h3>
				<span class="admin-reports-kpi__icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M4 20V10h4v10M10 20V4h4v16M16 20v-7h4v7M3 20.5h18" /></svg></span>
			</div>
			<p class="metric"><?php echo (int) $summary['readings']; ?></p>
			<p class="admin-reports-kpi-detail"><?php echo html_escape(isset($summary_label) ? $summary_label : 'Stored readings'); ?></p>
		</article>
		<article class="glass-card admin-kpi admin-reports-kpi--alerts<?php echo ! empty($alerts['active']) ? ' has-active' : ''; ?>">
			<div class="admin-reports-kpi__top">
				<h3>Active alerts</h3>
				<span class="admin-reports-kpi__icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M6 9a6 6 0 1 1 12 0c0 6 2.5 7 2.5 7h-15S8.5 15 8.5 9" /><path d="M10 19a2 2 0 0 0 4 0" /></svg></span>
			</div>
			<p class="metric"><?php echo count($alerts['active']); ?></p>
			<p class="admin-reports-kpi-detail"><?php echo ! empty($alerts['active']) ? 'Require attention' : 'No alerts require attention'; ?></p>
		</article>
	</div>
</section>

<section class="glass-card dash-table-wrap">
	<header class="admin-reports-section-head">
		<div class="admin-reports-section-title">
			<span class="admin-reports-section-icon" aria-hidden="true">
				<svg viewBox="0 0 24 24" fill="none"><path d="M4 19V5m0 14h16" /><path d="m7 15 3-4 3 2 5-7" /></svg>
			</span>
			<div>
				<p class="admin-kicker">MONITORING DATA</p>
				<h2>Recent readings <span>Report extract</span></h2>
			</div>
		</div>
		<div class="admin-reports-table-tools">
			<label class="admin-reports-sort-label" for="reportReadingSort">Sort by</label>
			<select class="admin-reports-sort" id="reportReadingSort" aria-label="Sort report readings">
				<option value="">Default</option>
				<option value="0:desc:date">Newest</option>
				<option value="0:asc:date">Oldest</option>
				<option value="1:desc:number">Highest level</option>
				<option value="1:asc:number">Lowest level</option>
				<option value="3:desc:number">Fastest</option>
				<option value="3:asc:number">Slowest</option>
			</select>
			<span class="admin-reports-count"><?php echo count($history_rows); ?> <?php echo count($history_rows) === 1 ? 'reading' : 'readings'; ?></span>
		</div>
	</header>
	<?php if (empty($history_rows)): ?>
		<div class="admin-reports-empty" role="status">
			<span aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M4 19V5m0 14h16" /><path d="M8 15h.01M12 11h.01M16 13h.01" /></svg></span>
		<div><strong>No readings for this period</strong><p>No stored sensor readings were found for <?php echo html_escape(isset($summary_label) ? $summary_label : 'this report period'); ?>.</p></div>
		</div>
	<?php else: ?>
	<div class="admin-table-scroll admin-reports-readings-scroll" role="region" aria-label="Recent readings. Scroll to see more readings." tabindex="0">
		<table class="dash-table">
			<thead><tr><th>Date &amp; time</th><th>Water level</th><th>Warning status</th><th>Rate of change</th><th>Estimated Time to Next Alert Level</th></tr></thead>
			<tbody>
				<?php foreach ($history_rows as $row): ?>
					<tr>
						<td data-sort-value="<?php echo (int) $row['ts']; ?>"><?php echo html_escape(date('M j, g:i A', (int) $row['ts'])); ?></td>
						<td data-sort-value="<?php echo is_numeric($row['water_level_cm']) ? (float) $row['water_level_cm'] : ''; ?>"><?php echo is_numeric($row['water_level_cm']) ? number_format((float) $row['water_level_cm'], 2) . ' cm' : 'Not available'; ?></td>
						<td><span class="status-badge status-badge--<?php echo in_array($row['warning_level'], array('green', 'yellow', 'red'), TRUE) ? html_escape($row['warning_level']) : 'neutral'; ?>"><?php echo html_escape($row['warning_label']); ?></span></td>
						<td data-sort-value="<?php echo is_numeric($row['rate_cm_min']) ? (float) $row['rate_cm_min'] : ''; ?>"><?php echo is_numeric($row['rate_cm_min']) ? number_format((float) $row['rate_cm_min'], 2) . ' cm/min' : '—'; ?></td>
						<td><?php echo html_escape($row['ett_label']); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<?php endif; ?>
</section>

<section class="glass-card dash-table-wrap">
	<header class="admin-reports-section-head">
		<div class="admin-reports-section-title">
			<span class="admin-reports-section-icon admin-reports-section-icon--alerts" aria-hidden="true">
				<svg viewBox="0 0 24 24" fill="none"><path d="M6 9a6 6 0 1 1 12 0c0 6 2.5 7 2.5 7h-15S8.5 15 8.5 9" /><path d="M10 19a2 2 0 0 0 4 0" /></svg>
			</span>
			<div>
				<p class="admin-kicker">ALERT LOG</p>
				<h2>Recent alerts</h2>
			</div>
		</div>
		<div class="admin-reports-table-tools">
			<label class="admin-reports-sort-label" for="reportAlertSort">Sort by</label>
			<select class="admin-reports-sort" id="reportAlertSort" aria-label="Sort report alerts">
				<option value="">Default</option>
				<option value="0:desc:date">Newest</option>
				<option value="0:asc:date">Oldest</option>
			</select>
			<span class="admin-reports-count"><?php echo count($alerts['active']); ?> active <span aria-hidden="true">·</span> <?php echo count($alerts['all']); ?> total</span>
		</div>
	</header>
	<?php if (empty($alerts['all'])): ?>
		<div class="admin-reports-empty" role="status">
			<span aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M6 9a6 6 0 1 1 12 0c0 6 2.5 7 2.5 7h-15S8.5 15 8.5 9" /><path d="M10 19a2 2 0 0 0 4 0" /></svg></span>
			<div><strong>No alerts to display</strong><p>There are no alert records available for this report.</p></div>
		</div>
	<?php else: ?>
	<div class="admin-table-scroll admin-reports-alerts-scroll" role="region" aria-label="Recent alerts. Scroll to see more alerts." tabindex="0">
		<table class="dash-table">
			<thead><tr><th>Date &amp; time</th><th>Alert</th><th>Status</th></tr></thead>
			<tbody id="reportAlertRows">
				<?php foreach ($alerts['all'] as $alert): ?>
					<tr>
						<td data-sort-value="<?php echo (int) strtotime($alert['triggered_at']); ?>"><?php echo html_escape(date('M j, g:i A', strtotime($alert['triggered_at']))); ?></td>
						<td><?php echo html_escape($alert['title']); ?></td>
						<td><span class="admin-reports-alert-status admin-reports-alert-status--<?php echo $alert['status'] === 'active' ? 'active' : 'acknowledged'; ?>"><?php echo html_escape(ucfirst($alert['status'])); ?></span></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<?php endif; ?>
</section>
</div>
