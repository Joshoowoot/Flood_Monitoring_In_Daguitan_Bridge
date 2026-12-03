<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$summary = isset($summary) && is_array($summary) ? $summary : array();
$analytics_data = isset($analytics_data) && is_array($analytics_data) ? $analytics_data : array();
$reading_count = isset($summary['readings']) ? (int) $summary['readings'] : 0;
$has_water_summary = ! empty($summary['available']) && $reading_count > 0;
$thresholds = isset($analytics_data['thresholds']) ? $analytics_data['thresholds'] : array('green' => 24.12, 'yellow' => 35.26, 'red' => 42.50);
$current = isset($analytics_data['current']) ? $analytics_data['current'] : array();
$sensor_status = isset($current['sensor_status']) ? (string) $current['sensor_status'] : 'unavailable';
$sensor_status_class = in_array($sensor_status, array('online', 'offline', 'waiting'), TRUE) ? $sensor_status : 'unavailable';
$sensor_status_label = $sensor_status === 'waiting' ? 'Waiting for telemetry' : ucfirst($sensor_status);
$internet_online = ! empty($current['internet_online']);
?>
<div class="admin-analytics-page">
	<section class="admin-analytics-intro">
		<div>
			<p class="admin-kicker">Historical monitoring</p>
			<h2>Trends &amp; community response</h2>
			<p>Compare stored river readings, local rainfall, alerts, station activity, and community reports.</p>
		</div>
	</section>

	<section class="glass-card admin-analytics-range">
		<div class="admin-analytics-range__copy">
			<div>
				<p class="admin-kicker">Reporting period</p>
				<h2><?php echo html_escape(isset($analytics_range_label) ? $analytics_range_label : 'Last 7 days'); ?></h2>
			</div>
			<p class="admin-muted">All dates and timestamps use Dulag local time.</p>
		</div>
		<form class="admin-analytics-filter" method="get" action="<?php echo site_url('admin'); ?>">
			<label>
				<span>Preset</span>
				<select name="range">
					<option value="today"<?php echo isset($analytics_range) && $analytics_range === 'today' ? ' selected' : ''; ?>>Today</option>
					<option value="7d"<?php echo isset($analytics_range) && $analytics_range === '7d' ? ' selected' : ''; ?>>Last 7 days</option>
					<option value="30d"<?php echo isset($analytics_range) && $analytics_range === '30d' ? ' selected' : ''; ?>>Last 30 days</option>
					<option value="custom"<?php echo isset($analytics_range) && $analytics_range === 'custom' ? ' selected' : ''; ?>>Custom range</option>
				</select>
			</label>
			<label>
				<span>From</span>
				<input type="date" name="from" value="<?php echo html_escape(isset($analytics_range_from) ? $analytics_range_from : ''); ?>" max="<?php echo html_escape(isset($analytics_today) ? $analytics_today : ''); ?>">
			</label>
			<label>
				<span>To</span>
				<input type="date" name="to" value="<?php echo html_escape(isset($analytics_range_to) ? $analytics_range_to : ''); ?>" max="<?php echo html_escape(isset($analytics_today) ? $analytics_today : ''); ?>">
			</label>
			<button class="btn btn--primary" type="submit">Apply filters</button>
		</form>
		<?php if ( ! empty($analytics_range_error)): ?>
			<p class="admin-analytics-error" role="alert"><?php echo html_escape($analytics_range_error); ?></p>
		<?php endif; ?>
	</section>

	<div class="admin-kpi-grid admin-kpi-grid--4 admin-analytics-kpis">
		<article class="glass-card admin-kpi">
			<h3>Water readings</h3>
			<p class="metric"><?php echo ! empty($summary['available']) ? number_format($reading_count) : 'Unavailable'; ?></p>
			<span class="admin-analytics-kpi__detail">stored records in this period</span>
		</article>
		<article class="glass-card admin-kpi">
			<h3>Highest water level</h3>
			<p class="metric"><?php echo $has_water_summary ? number_format((float) $summary['max_level'], 2) . ' cm' : '—'; ?></p>
			<span class="admin-analytics-kpi__detail">maximum recorded level</span>
		</article>
		<article class="glass-card admin-kpi">
			<h3>Average water level</h3>
			<p class="metric"><?php echo $has_water_summary ? number_format((float) $summary['avg_level'], 2) . ' cm' : '—'; ?></p>
			<span class="admin-analytics-kpi__detail">mean of stored readings</span>
		</article>
		<article class="glass-card admin-kpi">
			<h3>Alert Level 3 readings</h3>
			<p class="metric"><?php echo ! empty($summary['available']) ? number_format((int) $summary['warning_counts']['red']) : 'Unavailable'; ?></p>
			<span class="admin-analytics-kpi__detail">at or above <?php echo number_format((float) $thresholds['red'], 2); ?> cm</span>
		</article>
	</div>

	<div class="admin-analytics-visual-grid">
		<section class="glass-card admin-analytics-chart-card admin-analytics-chart-card--wide admin-analytics-chart-card--water">
			<div class="admin-analytics-chart-head">
				<div>
					<p class="admin-kicker">Sensor database</p>
					<h2>Water level history &amp; thresholds</h2>
					<p class="admin-muted">Bucket averages from recorded sensor readings; horizontal guides use the configured warning thresholds.</p>
				</div>
				<span class="admin-analytics-unit">Water level · cm</span>
			</div>
			<div class="admin-analytics-chart" data-chart="water" aria-label="Water level history chart"></div>
		</section>

		<section class="glass-card admin-analytics-chart-card admin-analytics-chart-card--rainfall">
			<div class="admin-analytics-chart-head">
				<div>
					<p class="admin-kicker">Open-Meteo</p>
					<h2>Rainfall monitoring</h2>
					<p class="admin-muted">Daily totals from Open-Meteo weather data, separate from river sensor readings.</p>
				</div>
				<span class="admin-analytics-unit">Precipitation · mm</span>
			</div>
			<div class="admin-analytics-chart" data-chart="rainfall" aria-label="Open-Meteo precipitation chart"></div>
			<?php if ( ! empty($analytics_data['rainfall']['partial']) && ! empty($analytics_data['rainfall']['message'])): ?>
				<p class="admin-analytics-source-note"><?php echo html_escape($analytics_data['rainfall']['message']); ?></p>
			<?php endif; ?>
			<?php if ( ! empty($analytics_data['rainfall']['current_day_partial'])): ?>
				<p class="admin-analytics-source-note">Today's total is partial through the latest available Open-Meteo hour.</p>
			<?php endif; ?>
			<p class="admin-analytics-source-note">Source: Open-Meteo · Dulag coordinates</p>
		</section>

		<section class="glass-card admin-analytics-chart-card admin-analytics-chart-card--trend">
			<div class="admin-analytics-chart-head">
				<div>
					<p class="admin-kicker">Change between intervals</p>
					<h2>Water level trend analysis</h2>
					<p class="admin-muted">Rate derived from consecutive bucket-average readings; gaps remain visible.</p>
				</div>
				<span class="admin-analytics-unit">Rate · cm/min</span>
			</div>
			<div class="admin-analytics-chart" data-chart="trend" aria-label="Water level change rate chart"></div>
		</section>

		<section class="glass-card admin-analytics-chart-card admin-analytics-chart-card--alerts">
			<div class="admin-analytics-chart-head">
				<div>
					<p class="admin-kicker">Stored alerts</p>
					<h2>Flood alert distribution</h2>
					<p class="admin-muted">Alerts by recorded warning severity.</p>
				</div>
			</div>
			<div class="admin-analytics-chart" data-chart="alerts" aria-label="Flood alert distribution doughnut chart"></div>
		</section>

		<section class="glass-card admin-analytics-chart-card admin-analytics-chart-card--sensor">
			<div class="admin-analytics-chart-head">
				<div>
					<p class="admin-kicker">Station and network</p>
					<h2>Sensor &amp; internet availability</h2>
					<p class="admin-muted">Bars show real sensor packets received per interval, not estimated uptime.</p>
				</div>
			</div>
			<div class="admin-analytics-status-row">
				<span class="admin-analytics-status admin-analytics-status--<?php echo html_escape($sensor_status_class); ?>">
					Sensor now: <?php echo html_escape($sensor_status_label); ?>
				</span>
				<span class="admin-analytics-status admin-analytics-status--<?php echo $internet_online ? 'online' : 'offline'; ?>">
					Internet now: <?php echo $internet_online ? 'Online' : 'Offline'; ?>
				</span>
			</div>
			<div class="admin-analytics-chart" data-chart="sensor" aria-label="Sensor readings received per interval bar chart"></div>
			<p class="admin-analytics-source-note">Historical internet status is unavailable because the system does not store a network status history.</p>
		</section>

		<section class="glass-card admin-analytics-chart-card admin-analytics-chart-card--reports admin-analytics-chart-card--wide">
			<div class="admin-analytics-chart-head">
				<div>
					<p class="admin-kicker">Resident-submitted reports</p>
					<h2>Community reports &amp; response</h2>
					<p class="admin-muted">Reports created in this period, grouped by their current stored status.</p>
				</div>
			</div>
			<div class="admin-analytics-chart" data-chart="reports" aria-label="Community report status doughnut chart"></div>
			<p class="admin-analytics-source-note">Response-time statistics are unavailable: status transition timestamps are not stored.</p>
		</section>
	</div>

	<section class="glass-card admin-analytics-threshold-note">
		<p class="admin-kicker">Configured water warning bands</p>
		<div class="admin-analytics-thresholds">
			<span class="admin-analytics-threshold admin-analytics-threshold--green">Alert Level 1 · Green · <?php echo number_format((float) $thresholds['green'], 2); ?> to below <?php echo number_format((float) $thresholds['yellow'], 2); ?> cm</span>
			<span class="admin-analytics-threshold admin-analytics-threshold--yellow">Alert Level 2 · Yellow · <?php echo number_format((float) $thresholds['yellow'], 2); ?> to below <?php echo number_format((float) $thresholds['red'], 2); ?> cm</span>
			<span class="admin-analytics-threshold admin-analytics-threshold--red">Alert Level 3 · Red · <?php echo number_format((float) $thresholds['red'], 2); ?> cm and above</span>
		</div>
	</section>
</div>
