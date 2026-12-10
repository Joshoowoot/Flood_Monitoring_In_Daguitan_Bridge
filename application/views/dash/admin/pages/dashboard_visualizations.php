<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$summary = isset($summary) && is_array($summary) ? $summary : array();
$analytics_data = isset($analytics_data) && is_array($analytics_data) ? $analytics_data : array();
$reading_count = isset($summary['readings']) ? (int) $summary['readings'] : 0;
$has_water_summary = ! empty($summary['available']) && $reading_count > 0;
$thresholds = isset($analytics_data['thresholds']) ? $analytics_data['thresholds'] : array('green' => 13.44, 'yellow' => 24.12, 'red' => 35.26);
$current = isset($analytics_data['current']) ? $analytics_data['current'] : array();
$sensor_status = isset($current['sensor_status']) ? (string) $current['sensor_status'] : 'unavailable';
$sensor_status_class = in_array($sensor_status, array('online', 'offline', 'waiting'), TRUE) ? $sensor_status : 'unavailable';
$sensor_status_label = $sensor_status === 'waiting' ? 'Waiting for telemetry' : ucfirst($sensor_status);
$internet_online = ! empty($current['internet_online']);
$is_standalone_analytics = isset($admin_section) && $admin_section === 'analytics';
$analytics_action = $is_standalone_analytics ? site_url('admin/analytics') : site_url('admin');
$analytics_range_value = isset($analytics_range) ? $analytics_range : '7d';
$custom_range = $analytics_range_value === 'custom';
$analytics_range_from_value = isset($analytics_range_from) ? $analytics_range_from : '';
$analytics_range_to_value = isset($analytics_range_to) ? $analytics_range_to : '';
$analytics_today_value = isset($analytics_today) ? $analytics_today : '';
$analytics_export_base = site_url('admin/analytics-chart-export');
$analytics_export_period = array('range' => $analytics_range_value);
if ($custom_range)
{
	$analytics_export_period['from'] = $analytics_range_from_value;
	$analytics_export_period['to'] = $analytics_range_to_value;
}
$analytics_chart_labels = array(
	'water' => 'Water level history',
	'rainfall' => 'Rainfall monitoring',
	'trend' => 'Water level trend',
	'alerts' => 'Flood alert distribution',
	'sensor' => 'Sensor readings',
	'reports' => 'Community report status',
);
$analytics_chart_exports = array();
foreach ($analytics_chart_labels as $chart_key => $chart_label)
{
	$analytics_chart_exports[$chart_key] = array();
	foreach (array('csv', 'pdf') as $format)
	{
		$query = http_build_query(array_merge($analytics_export_period, array('chart' => $chart_key, 'format' => $format)));
		$analytics_chart_exports[$chart_key][$format] = $analytics_export_base . '?' . $query;
	}
}
$render_chart_export = function ($chart_key) use ($analytics_chart_labels, $analytics_chart_exports) {
	$chart_label = $analytics_chart_labels[$chart_key];
	?>
	<details class="admin-history-export admin-analytics-export">
		<summary class="btn btn--ghost btn--compact admin-history-export__trigger" aria-label="Export <?php echo html_escape($chart_label); ?> graph">
			<span>Export</span>
			<span class="admin-history-export__chevron" aria-hidden="true"></span>
		</summary>
		<div class="admin-history-export__menu" aria-label="<?php echo html_escape($chart_label); ?> export formats">
			<a class="admin-history-export__option" href="<?php echo html_escape($analytics_chart_exports[$chart_key]['csv']); ?>">
				<span>CSV spreadsheet</span>
				<small>Chart values with report metadata</small>
			</a>
			<a class="admin-history-export__option" href="<?php echo html_escape($analytics_chart_exports[$chart_key]['pdf']); ?>">
				<span>Branded PDF report</span>
				<small>Graph preview, data, official header and footer</small>
			</a>
		</div>
	</details>
	<?php
};
?>
<div class="admin-analytics-page<?php echo $is_standalone_analytics ? ' admin-analytics-page--standalone' : ''; ?>">
	<section class="admin-analytics-intro">
		<div>
			<p class="admin-kicker">Daguitan Bridge · Monitoring insights</p>
			<h2>Understand the trends behind every alert.</h2>
			<p>Review water levels, rainfall, station activity, flood alerts, and community reports over time.</p>
		</div>
		<?php if ($is_standalone_analytics): ?>
			<div class="admin-analytics-intro__period">
				<span>Reporting period</span>
				<strong><?php echo html_escape(isset($analytics_range_label) ? $analytics_range_label : 'Last 7 days'); ?></strong>
				<small><?php echo html_escape($analytics_range_from_value); ?> – <?php echo html_escape($analytics_range_to_value); ?></small>
			</div>
		<?php endif; ?>
	</section>

	<section class="glass-card admin-analytics-range" aria-labelledby="analyticsRangeTitle">
		<div class="admin-analytics-range__copy">
			<div>
				<p class="admin-kicker">Explore the data</p>
				<h2 id="analyticsRangeTitle">Choose a date range</h2>
			</div>
			<p class="admin-muted">Dates and timestamps use Dulag local time.</p>
		</div>
		<form class="admin-analytics-filter<?php echo $custom_range ? ' has-custom-range' : ''; ?>" method="get" action="<?php echo $analytics_action; ?>" aria-label="Filter analytics by date range">
			<label>
				<span>Preset</span>
				<select name="range" id="analyticsRange">
					<option value="today"<?php echo $analytics_range_value === 'today' ? ' selected' : ''; ?>>Today</option>
					<option value="7d"<?php echo $analytics_range_value === '7d' ? ' selected' : ''; ?>>Last 7 days</option>
					<option value="30d"<?php echo $analytics_range_value === '30d' ? ' selected' : ''; ?>>Last 30 days</option>
					<option value="custom"<?php echo $custom_range ? ' selected' : ''; ?>>Custom range</option>
				</select>
			</label>
			<div class="admin-analytics-filter__custom-dates" id="analyticsCustomDates"<?php echo $custom_range ? '' : ' hidden'; ?>>
				<label>
					<span>Start date</span>
					<input type="date" name="from" id="analyticsFrom" value="<?php echo html_escape($analytics_range_from_value); ?>" max="<?php echo html_escape($analytics_today_value); ?>"<?php echo $custom_range ? ' required' : ' disabled'; ?>>
				</label>
				<label>
					<span>End date</span>
					<input type="date" name="to" id="analyticsTo" value="<?php echo html_escape($analytics_range_to_value); ?>" max="<?php echo html_escape($analytics_today_value); ?>"<?php echo $custom_range ? ' required' : ' disabled'; ?>>
				</label>
			</div>
			<button class="btn btn--primary" type="submit">
				<span>Apply range</span>
				<svg viewBox="0 0 24 24" width="17" height="17" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
			</button>
		</form>
		<p class="admin-analytics-filter__hint" id="analyticsRangeHint"<?php echo $custom_range ? ' hidden' : ''; ?>>Select <strong>Custom range</strong> to enter specific start and end dates.</p>
		<?php if ( ! empty($analytics_range_error)): ?>
			<p class="admin-analytics-error" role="alert"><?php echo html_escape($analytics_range_error); ?></p>
		<?php endif; ?>
	</section>

	<section class="admin-kpi-grid admin-kpi-grid--4 admin-analytics-kpis" aria-label="Key analytics for the selected period">
		<article class="glass-card admin-kpi admin-analytics-kpi--readings">
			<span class="admin-analytics-kpi__icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M12 3.5S5.5 10 5.5 14.5a6.5 6.5 0 0 0 13 0C18.5 10 12 3.5 12 3.5Z"/><path d="M9 15.5a3 3 0 0 0 3 3"/></svg></span>
			<h3>Water readings</h3>
			<p class="metric"><?php echo ! empty($summary['available']) ? number_format($reading_count) : 'Unavailable'; ?></p>
			<span class="admin-analytics-kpi__detail">stored records in this period</span>
		</article>
		<article class="glass-card admin-kpi admin-analytics-kpi--maximum">
			<span class="admin-analytics-kpi__icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M4 19h16"/><path d="m6 15 4-4 3 3 5-7"/><path d="M14 7h4v4"/></svg></span>
			<h3>Highest water level</h3>
			<p class="metric"><?php echo $has_water_summary ? number_format((float) $summary['max_level'], 2) . ' cm' : '—'; ?></p>
			<span class="admin-analytics-kpi__detail">maximum recorded level</span>
		</article>
		<article class="glass-card admin-kpi admin-analytics-kpi--average">
			<span class="admin-analytics-kpi__icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M4 19h16"/><path d="M7 15v-4M12 15V6M17 15V9"/></svg></span>
			<h3>Average water level</h3>
			<p class="metric"><?php echo $has_water_summary ? number_format((float) $summary['avg_level'], 2) . ' cm' : '—'; ?></p>
			<span class="admin-analytics-kpi__detail">mean of stored readings</span>
		</article>
		<article class="glass-card admin-kpi admin-analytics-kpi--alerts">
			<span class="admin-analytics-kpi__icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="m12 3 9 17H3L12 3Z"/><path d="M12 9v5M12 17.2v.1"/></svg></span>
			<h3>Alert Level 3 readings</h3>
			<p class="metric"><?php echo ! empty($summary['available']) && isset($summary['warning_counts']['red']) ? number_format((int) $summary['warning_counts']['red']) : 'Unavailable'; ?></p>
			<span class="admin-analytics-kpi__detail">at or above <?php echo number_format((float) $thresholds['red'], 2); ?> cm</span>
		</article>
	</section>

	<div class="admin-analytics-visual-grid">
		<section class="glass-card admin-analytics-chart-card admin-analytics-chart-card--wide admin-analytics-chart-card--water">
			<div class="admin-analytics-chart-head">
				<div>
					<p class="admin-kicker">Sensor database</p>
					<h2>Water level history &amp; thresholds</h2>
					<p class="admin-muted">Follow rising, falling, and steady water levels between recorded intervals. Switch to All thresholds to compare readings with the warning levels.</p>
				</div>
				<?php if ($is_standalone_analytics): ?>
					<div class="admin-analytics-chart-head__tools">
						<span class="admin-analytics-unit">Water level · cm</span>
						<?php $render_chart_export('water'); ?>
					</div>
				<?php else: ?>
					<span class="admin-analytics-unit">Water level · cm</span>
				<?php endif; ?>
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
				<?php if ($is_standalone_analytics): ?>
					<div class="admin-analytics-chart-head__tools">
						<span class="admin-analytics-unit">Precipitation · mm</span>
						<?php $render_chart_export('rainfall'); ?>
					</div>
				<?php else: ?>
					<span class="admin-analytics-unit">Precipitation · mm</span>
				<?php endif; ?>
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
					<p class="admin-muted">Each horizontal bar shows the rate between consecutive bucket-average readings; gaps remain visible.</p>
				</div>
				<?php if ($is_standalone_analytics): ?>
					<div class="admin-analytics-chart-head__tools">
						<span class="admin-analytics-unit">Rate · cm/min</span>
						<?php $render_chart_export('trend'); ?>
					</div>
				<?php else: ?>
					<span class="admin-analytics-unit">Rate · cm/min</span>
				<?php endif; ?>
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
				<?php if ($is_standalone_analytics): ?>
					<div class="admin-analytics-chart-head__tools">
						<?php $render_chart_export('alerts'); ?>
					</div>
				<?php endif; ?>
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
				<?php if ($is_standalone_analytics): ?>
					<div class="admin-analytics-chart-head__tools">
						<?php $render_chart_export('sensor'); ?>
					</div>
				<?php endif; ?>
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
				<?php if ($is_standalone_analytics): ?>
					<div class="admin-analytics-chart-head__tools">
						<?php $render_chart_export('reports'); ?>
					</div>
				<?php endif; ?>
			</div>
			<div class="admin-analytics-chart" data-chart="reports" aria-label="Community report status doughnut chart"></div>
			<p class="admin-analytics-source-note">Response-time statistics are unavailable: status transition timestamps are not stored.</p>
		</section>
	</div>

	<section class="glass-card admin-analytics-threshold-note">
		<p class="admin-kicker">Configured water warning bands</p>
		<div class="admin-analytics-thresholds">
			<span class="admin-analytics-threshold admin-analytics-threshold--green">ALERT LEVEL 1 · above <?php echo number_format((float) $thresholds['green'], 2); ?> through <?php echo number_format((float) $thresholds['yellow'], 2); ?> cm</span>
			<span class="admin-analytics-threshold admin-analytics-threshold--yellow">Alert Level 2 · above <?php echo number_format((float) $thresholds['yellow'], 2); ?> through <?php echo number_format((float) $thresholds['red'], 2); ?> cm</span>
			<span class="admin-analytics-threshold admin-analytics-threshold--red">Alert Level 3 · above <?php echo number_format((float) $thresholds['red'], 2); ?> cm</span>
		</div>
	</section>
</div>
