<?php defined('BASEPATH') OR exit('No direct script access allowed');
$m = $monitor;
$i = $infra;
$s = isset($snapshot) ? $snapshot : array();
$warning_level = isset($m['warning_level']) ? $m['warning_level'] : 'unavailable';
$warning_labels = array('green' => 'ALERT LEVEL 1', 'yellow' => 'ALERT LEVEL 2', 'red' => 'ALERT LEVEL 3');
$warning_display_label = isset($warning_labels[$warning_level]) ? $warning_labels[$warning_level] : $m['warning_label'];
$wl = html_escape($warning_level);
$water_level = isset($m['water_level_cm']) && is_numeric($m['water_level_cm']) ? (float) $m['water_level_cm'] : NULL;
$green_threshold = (float) $thresholds['green'];
$yellow_threshold = (float) $thresholds['yellow'];
$red_threshold = (float) $thresholds['red'];
$threshold_distance = '—';
$threshold_target = 'to advisory threshold';
if ($m['sensor_status'] === 'waiting')
{
	$threshold_target = 'Waiting for telemetry';
}
elseif ($water_level === NULL)
{
	$threshold_target = 'Water level unavailable';
}
elseif ($water_level > $red_threshold)
{
	$threshold_target = 'Alert Level 3 threshold reached';
}
else
{
	$next_threshold = ($water_level > $yellow_threshold) ? $red_threshold : (($water_level > $green_threshold) ? $yellow_threshold : $green_threshold);
	$threshold_distance = number_format(max(0, $next_threshold - $water_level), 2) . ' cm';
	$threshold_target = ($water_level > $yellow_threshold) ? 'to Alert Level 3' : (($water_level > $green_threshold) ? 'to Alert Level 2' : 'to Alert Level 1');
}
?>
<div class="admin-dashboard">
<section class="admin-dashboard-group" aria-labelledby="adminWaterGroupTitle">
	<header class="admin-dashboard-group__head">
		<div>
			<p class="admin-kicker"><svg class="admin-dashboard-group__icon" viewBox="0 0 24 24" aria-hidden="true" fill="currentColor"><path d="M12 2.8S5.7 10 5.7 14.8a6.3 6.3 0 1 0 12.6 0C18.3 10 12 2.8 12 2.8zm0 15.9a3.8 3.8 0 0 1-3.8-3.8c0-1.6 1.4-4.1 3.8-7.3 2.4 3.2 3.8 5.7 3.8 7.3a3.8 3.8 0 0 1-3.8 3.8z"/></svg>Flood conditions</p>
			<h2 class="admin-dashboard-group__title" id="adminWaterGroupTitle">Water status</h2>
		</div>
		<p>Current readings and proximity to warning levels</p>
	</header>
	<div class="admin-kpi-grid admin-kpi-grid--water">
	<article class="glass-card admin-kpi admin-kpi--water">
		<span class="admin-kpi__icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M3 7c2.2 0 2.2-1.6 4.4-1.6S9.6 7 11.8 7s2.2-1.6 4.4-1.6S18.4 7 21 7"/><path d="M3 12c2.2 0 2.2-1.6 4.4-1.6s2.2 1.6 4.4 1.6 2.2-1.6 4.4-1.6 2.2 1.6 4.8 1.6"/><path d="M3 17c2.2 0 2.2-1.6 4.4-1.6s2.2 1.6 4.4 1.6 2.2-1.6 4.4-1.6 2.2 1.6 4.8 1.6"/></svg></span>
		<h3>Water level</h3>
		<p class="metric" id="admWater"><?php echo $water_level === NULL ? '—' : number_format($water_level, 2) . ' cm'; ?></p>
		<small class="admin-kpi__context"><?php echo $m['sensor_status'] === 'online' ? 'Current reading' : ($m['sensor_status'] === 'offline' ? 'Last recorded · station offline' : 'No reading available'); ?></small>
	</article>
	<article class="glass-card admin-kpi admin-kpi--warning admin-kpi--warning-<?php echo $wl; ?>">
		<span class="admin-kpi__icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="currentColor" stroke="none"><path d="m12 2.8 10 17.4c.5.9-.1 2-1.1 2H3.1c-1 0-1.6-1.1-1.1-2l10-17.4c.5-.9 1.5-.9 2 0z"/><path d="M12 8v6m0 3.1v.1" fill="none" stroke="#fff" stroke-width="2.1" stroke-linecap="round"/></svg></span>
		<h3>Warning level</h3>
		<p class="metric"><span class="status-badge status-badge--<?php echo $wl; ?>" id="admWarning"><?php echo html_escape($warning_display_label); ?></span></p>
	</article>
	<article class="glass-card admin-kpi admin-kpi--rate">
		<span class="admin-kpi__icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 17 10 11l4 4 6-8"/><path d="M15 7h5v5"/></svg></span>
		<h3>Rate of rise</h3>
		<p class="metric" id="admRate"><?php echo ($m['rate_cm_min'] > 0 ? '+' : '') . number_format($m['rate_cm_min'], 2); ?> cm/min</p>
	</article>
	<article class="glass-card admin-kpi admin-kpi--trend">
		<span class="admin-kpi__icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 18V6"/><path d="M4 16h16"/><path d="m7 13 4-4 3 3 5-6"/></svg></span>
		<h3>Water trend</h3>
		<p class="metric" id="admTrend"><?php echo html_escape($m['trend_label']); ?></p>
	</article>
	<article class="glass-card admin-kpi admin-kpi--ett">
		<span class="admin-kpi__icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M7 3h10M7 21h10"/><path d="M8 3v4l4 5-4 5v4M16 3v4l-4 5 4 5v4"/></svg></span>
		<h3>Estimated Time to Next Alert Level</h3>
		<p class="metric" id="admEtt"><?php echo html_escape($m['ett_label']); ?></p>
	</article>
	<article class="glass-card admin-kpi admin-kpi--distance">
		<span class="admin-kpi__icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="8"/><circle cx="12" cy="12" r="3"/><path d="M12 2v3M22 12h-3M12 22v-3M2 12h3"/></svg></span>
		<h3>Distance to next warning threshold</h3>
		<p class="metric" id="admThresholdDistance"><?php echo html_escape($threshold_distance); ?></p>
		<small class="admin-kpi__context" id="admThresholdTarget"><?php echo html_escape($threshold_target); ?></small>
	</article>
	</div>
</section>

<section class="admin-dashboard-group" aria-labelledby="adminInfrastructureGroupTitle">
	<header class="admin-dashboard-group__head">
		<div>
			<p class="admin-kicker"><svg class="admin-dashboard-group__icon" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M3 9a14 14 0 0 1 18 0M6.5 12.5a8.5 8.5 0 0 1 11 0M10 16a3.2 3.2 0 0 1 4 0"/><circle cx="12" cy="19" r="1" fill="currentColor" stroke="none"/></svg>System connectivity</p>
			<h2 class="admin-dashboard-group__title" id="adminInfrastructureGroupTitle">Station health</h2>
		</div>
		<p>Sensor and internet connection status</p>
	</header>
	<div class="admin-kpi-grid admin-kpi-grid--support">
	<article class="glass-card admin-kpi admin-kpi--sensor">
		<span class="admin-kpi__icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M12 18v3"/><path d="M8 21h8"/><path d="M5 10a10 10 0 0 1 14 0"/><path d="M8 13a6 6 0 0 1 8 0"/><path d="M10.5 16a2.2 2.2 0 0 1 3 0"/></svg></span>
		<h3>Sensor</h3>
		<p class="metric <?php echo $m['sensor_status'] === 'online' ? 'metric--online' : 'metric--offline'; ?>" id="admSensor">
			<span class="live-dot"></span> <span id="admSensorLabel"><?php echo html_escape($m['sensor_label']); ?></span>
		</p>
	</article>
	<article class="glass-card admin-kpi admin-kpi--internet">
		<span class="admin-kpi__icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="m8 12 2.5 2.5L16 9"/></svg></span>
		<h3>Internet</h3>
		<p class="metric" id="admInternet"><?php echo html_escape($i['internet']['detail']); ?></p>
	</article>
	</div>
</section>

<section class="admin-dashboard-group" aria-labelledby="adminResponseGroupTitle">
	<header class="admin-dashboard-group__head">
		<div>
			<p class="admin-kicker"><svg class="admin-dashboard-group__icon" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="3"/><path d="M12 2v3m0 14v3m10-10h-3M5 12H2m17.1-7.1L17 7m-10 10-2.1 2.1m14.2 0L17 17M7 7 4.9 4.9"/></svg>Operations</p>
			<h2 class="admin-dashboard-group__title" id="adminResponseGroupTitle">Response &amp; data sync</h2>
		</div>
		<p>Alerts that need attention and queued cloud updates</p>
	</header>
	<div class="admin-kpi-grid admin-kpi-grid--support">
	<article class="glass-card admin-kpi admin-kpi--alerts<?php echo ! empty($s['active_alerts']) ? ' has-active' : ''; ?>">
		<span class="admin-kpi__icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M8 17v-5a4 4 0 0 1 8 0v5"/><path d="M6 17h12l1.5 2H4.5z"/><path d="M12 2v3M4.6 5.2l2.1 2.1m12.7-2.1-2.1 2.1"/></svg></span>
		<h3>Active alerts</h3>
		<p class="metric"><a href="<?php echo site_url('admin/alerts'); ?>"><?php echo (int) (isset($s['active_alerts']) ? $s['active_alerts'] : 0); ?></a></p>
	</article>
	<article class="glass-card admin-kpi admin-kpi--sync<?php echo ! empty($s['pending_sync']) ? ' has-pending' : ''; ?>">
		<span class="admin-kpi__icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M7 18H5.5a3.5 3.5 0 0 1-.2-7A6.5 6.5 0 0 1 18 9.5a4.25 4.25 0 0 1 .5 8.5H17"/><path d="M12 21v-9m-3 3 3-3 3 3"/></svg></span>
		<h3>Pending cloud sync</h3>
		<p class="metric"><span id="admPendingSync"><?php echo (int) (isset($s['pending_sync']) ? $s['pending_sync'] : 0); ?></span> rows</p>
	</article>
	</div>
</section>

<section class="glass-card admin-chart-card">
	<div class="admin-chart-card__head">
		<div>
			<p class="admin-kicker">Live telemetry</p>
			<h2>Real-time water level</h2>
			<p class="admin-chart-card__description">Water level over the past 60 minutes, measured against flood warning thresholds.</p>
		</div>
		<p class="admin-chart-refresh"><span aria-hidden="true"></span> Updates every 5 seconds</p>
	</div>
	<div class="admin-chart-layout">
		<div class="admin-chart-wrap">
			<canvas id="adminWaterChart" height="240" aria-label="Water level during the past 60 minutes"></canvas>
			<div class="admin-chart-empty" id="admChartEmpty" hidden>
				<span class="admin-chart-empty__icon" aria-hidden="true">
					<svg viewBox="0 0 48 48" fill="none">
						<path d="M7 35h34M10 29l8-8 7 6 12-13" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
						<path d="M31 14h6v6" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
					</svg>
				</span>
				<strong>No recent readings</strong>
				<p>No sensor readings were received in the past 60 minutes. The chart will update when fresh telemetry arrives.</p>
			</div>
		</div>
		<aside class="admin-threshold-meter" aria-label="Current water level and flood warning thresholds">
			<div class="admin-threshold-meter__summary">
				<p class="admin-kicker">Current warning</p>
				<strong class="admin-threshold-meter__current admin-threshold-meter__current--<?php echo $wl; ?>"><?php echo html_escape($warning_display_label); ?></strong>
				<span class="admin-threshold-meter__reading"><?php echo $water_level === NULL ? 'Water level unavailable' : number_format($water_level, 2) . ' cm water level'; ?></span>
			</div>
			<div class="admin-threshold-meter__scale">
				<div class="admin-threshold-meter__level<?php echo $wl === 'red' ? ' is-active' : ''; ?> admin-threshold-meter__level--red"><span>ALERT LEVEL 3 <b>RED WARNING</b></span><small>&gt; <?php echo number_format($thresholds['red'], 2); ?> cm</small></div>
				<div class="admin-threshold-meter__level<?php echo $wl === 'yellow' ? ' is-active' : ''; ?> admin-threshold-meter__level--yellow"><span>ALERT LEVEL 2 <b>YELLOW WARNING</b></span><small>&gt;<?php echo number_format($thresholds['yellow'], 2); ?>–≤<?php echo number_format($thresholds['red'], 2); ?> cm</small></div>
				<div class="admin-threshold-meter__level<?php echo $wl === 'green' ? ' is-active' : ''; ?> admin-threshold-meter__level--green"><span>ALERT LEVEL 1 <b>GREEN WARNING</b></span><small>&gt;<?php echo number_format($thresholds['green'], 2); ?>–≤<?php echo number_format($thresholds['yellow'], 2); ?> cm</small></div>
				<div class="admin-threshold-meter__level<?php echo $wl === 'normal' ? ' is-active' : ''; ?> admin-threshold-meter__level--neutral"><span>NORMAL</span><small>≤ <?php echo number_format($thresholds['green'], 2); ?> cm</small></div>
			</div>
		</aside>
	</div>
</section>

<?php
$this->load->view('dash/admin/pages/dashboard_visualizations', array(
	'summary' => $summary,
	'analytics_data' => $analytics_data,
	'analytics_range' => $analytics_range,
	'analytics_range_label' => $analytics_range_label,
	'analytics_range_from' => $analytics_range_from,
	'analytics_range_to' => $analytics_range_to,
	'analytics_today' => $analytics_today,
	'analytics_range_error' => $analytics_range_error,
));
?>

<div class="admin-dashboard-activity">
	<section class="glass-card dash-table-wrap admin-dashboard-readings">
		<header class="admin-dashboard-panel-head">
			<div>
			<p class="admin-kicker">Monitoring data</p>
			<h2>Latest readings</h2>
			</div>
			<a class="btn btn--ghost btn--compact admin-dashboard-action" href="<?php echo site_url('admin/history'); ?>">View history <span aria-hidden="true">→</span></a>
		</header>
		<div class="admin-table-scroll">
		<table class="dash-table">
			<thead><tr><th>Time</th><th>Level</th><th>Warning</th><th>Trend</th></tr></thead>
			<tbody id="admRecentBody">
				<?php foreach ($history as $row): ?>
					<tr>
						<td><?php echo html_escape(date('M j, g:i A', (int) $row['ts'])); ?></td>
						<td><?php echo number_format($row['water_level_cm'], 2); ?> cm</td>
						<td><span class="status-badge status-badge--<?php echo html_escape($row['warning_level']); ?>"><?php echo html_escape($row['warning_label']); ?></span></td>
						<td><?php echo html_escape($row['trend_label']); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		</div>
	</section>

<?php if (! empty($recent_logins)): ?>
<section class="glass-card admin-recent-logins">
	<div class="admin-recent-logins__head">
		<div>
			<p class="admin-kicker">Access activity</p>
			<h2>Recent sign-ins</h2>
		</div>
		<a class="btn btn--ghost btn--compact admin-dashboard-action" href="<?php echo site_url('admin/residents'); ?>">Manage residents <span aria-hidden="true">→</span></a>
	</div>
	<div class="admin-recent-logins__table-wrap">
		<table class="admin-recent-logins__table">
			<thead><tr><th scope="col">When</th><th scope="col">Name</th><th scope="col">Mobile</th><th scope="col">Role</th></tr></thead>
			<tbody>
				<?php foreach ($recent_logins as $log): ?>
					<?php
						$login_role = isset($log['role']) ? strtolower(trim((string) $log['role'])) : 'user';
						$role_class = in_array($login_role, array('admin', 'user'), TRUE) ? $login_role : 'other';
					?>
					<tr>
						<td data-label="When"><time><?php echo html_escape(isset($log['logged_in_at']) ? $log['logged_in_at'] : '—'); ?></time></td>
						<td data-label="Name" class="admin-recent-logins__name"><?php echo html_escape(isset($log['name']) ? $log['name'] : '—'); ?></td>
						<td data-label="Mobile"><?php if (! empty($log['phone'])): ?><?php echo html_escape($log['phone']); ?><?php else: ?><span class="admin-recent-logins__empty">Not provided</span><?php endif; ?></td>
						<td data-label="Role"><span class="admin-recent-logins__role admin-recent-logins__role--<?php echo $role_class; ?>"><?php echo html_escape(ucfirst($login_role)); ?></span></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
</section>
<?php endif; ?>
</div>
</div>
