<?php defined('BASEPATH') OR exit('No direct script access allowed');
$m = $monitor;
$i = $infra;
$green = isset($thresholds['green']) ? (float) $thresholds['green'] : 13.44;
$yellow = isset($thresholds['yellow']) ? (float) $thresholds['yellow'] : 24.12;
$red = isset($thresholds['red']) ? (float) $thresholds['red'] : 35.26;
$white = $green;
$level = isset($m['water_level_cm']) && is_numeric($m['water_level_cm']) ? (float) $m['water_level_cm'] : NULL;
$is_live = isset($m['sensor_status']) && $m['sensor_status'] === 'online';
$is_waiting = isset($m['sensor_status']) && $m['sensor_status'] === 'waiting';
$is_invalid = isset($m['sensor_status']) && $m['sensor_status'] === 'invalid';
$has_reading = isset($m['source']) && $m['source'] !== 'none' && $level !== NULL;
$age = isset($m['age_seconds']) && is_numeric($m['age_seconds']) ? max(0, (int) $m['age_seconds']) : NULL;
$age_label = $age === NULL ? 'No telemetry received' : ($age < 60 ? $age . ' sec ago' : floor($age / 60) . ' min ago');
$freshness_label = $is_live ? 'Live · packet received ' . $age_label : ($is_waiting ? 'Waiting for first telemetry' : ($is_invalid ? 'Invalid measurement · packet received ' . $age_label : 'Offline · last packet ' . $age_label));
$threshold_context = ! $has_reading
	? ($is_waiting ? 'Waiting for telemetry' : 'Water level unavailable')
	: (($level > $red) ? 'Alert Level 3 threshold reached'
	: (($level > $yellow) ? number_format($red - $level, 2) . ' cm to Alert Level 3'
	: (($level > $green) ? number_format($yellow - $level, 2) . ' cm to Alert Level 2' : number_format($green - $level, 2) . ' cm to Alert Level 1')));
$threshold_max = max(0.01, $red * 1.25);
$level_percent = $has_reading ? min(100, max(0, ($level / $threshold_max) * 100)) : 0;
$green_percent = min(100, max(0, ($green / $threshold_max) * 100));
$yellow_percent = min(100, max(0, ($yellow / $threshold_max) * 100));
$red_percent = min(100, max(0, ($red / $threshold_max) * 100));
$has_chart_points = isset($chart['points']) && ! empty($chart['points']);
$warning_label = $is_waiting ? 'Awaiting telemetry' : ($has_reading ? $m['warning_label'] : 'Alert level unavailable');
$warning_class = $has_reading
	? (in_array($m['warning_level'], array('green', 'yellow', 'red'), TRUE) ? $m['warning_level'] : 'neutral')
	: ($is_waiting ? 'waiting' : 'unavailable');
$hardware_keys = array('esp32', 'ultrasonic', 'internet');
$selected_summary = isset($live_summaries['60m']) ? $live_summaries['60m'] : array();
$has_24h_history = isset($live_summaries['24h']['readings']) && (int) $live_summaries['24h']['readings'] > 0;
$show_stat = function ($key) use ($selected_summary) {
	if (empty($selected_summary['available']) || empty($selected_summary['readings'])) return '—';
	return isset($selected_summary[$key]) ? number_format((float) $selected_summary[$key], 2) . ' cm' : '—';
};
$show_count = ! empty($selected_summary['available']) ? number_format((int) $selected_summary['readings']) : 'Unavailable';
$peak_rate = isset($selected_summary['peak_rise_cm_min']) && $selected_summary['peak_rise_cm_min'] !== NULL
	? number_format((float) $selected_summary['peak_rise_cm_min'], 2) . ' cm/min'
	: '—';
$weather_available = ! empty($weather['retrieved_at_iso']) && isset($weather['source']) && strpos((string) $weather['source'], 'Open-Meteo') !== FALSE;
$empty_title = empty($chart['available']) ? 'Monitoring history unavailable' : 'No station readings recorded';
$empty_message = empty($chart['available'])
	? 'The water-reading data source is currently unavailable. Live status and system health are shown separately.'
	: 'There are no stored readings in this period. New sensor readings will appear here when received.';
?>
<div class="admin-live-page">
	<div class="admin-live-toolbar">
		<div class="admin-live-toolbar__copy">
			<p class="admin-live-update">
				<span class="live-dot<?php echo $is_live ? '' : ($is_waiting ? ' is-waiting' : ' is-offline'); ?>" id="admLiveDot" aria-hidden="true"></span>
				<strong id="admMonitoringStatus" role="status"><?php echo $is_live ? 'Live monitoring active' : ($is_waiting ? 'Waiting for station data' : 'Station offline'); ?></strong>
				<span>Automatic status check every 2 seconds</span>
				<span class="admin-live-connection"><span>Internet / sync</span><strong id="admConnectionStatus"><?php echo html_escape(isset($sync['internet_label']) ? $sync['internet_label'] : 'Unavailable'); ?></strong></span>
			</p>
		</div>
		<div class="admin-live-actions">
			<button class="btn btn--ghost btn--compact" type="button" id="admRefreshNow">Refresh now</button>
			<a class="btn btn--ghost btn--compact" href="<?php echo site_url('admin/alerts'); ?>">Review flood alerts</a>
			<a class="btn btn--primary btn--compact" href="<?php echo site_url('admin/announcements'); ?>">Publish advisory</a>
		</div>
	</div>

	<section class="admin-live-alert-banner admin-live-alert-banner--<?php echo html_escape($warning_class); ?><?php echo $is_live ? '' : ' is-historical'; ?>" id="adminLiveAlertBanner" aria-label="Current official flood warning level">
		<div>
			<p class="admin-kicker"><?php echo $is_live ? 'CURRENT FLOOD WARNING' : ($has_reading ? 'LAST RECORDED FLOOD WARNING' : 'FLOOD WARNING STATUS'); ?></p>
			<h2 id="admPrimaryAlertLevel"><?php echo html_escape($warning_label); ?></h2>
			<p id="admPrimaryAlertData"><?php echo $has_reading ? number_format($level, 2) . ' cm' . ($is_live ? '' : ' · historical, not live') : ($is_waiting ? 'Awaiting sensor data' : 'No valid sensor reading is available'); ?></p>
		</div>
		<div class="admin-live-alert-track" id="admAlertTrack" role="group" aria-label="Three-level flood warning indicator">
			<span class="admin-live-alert-track__segment admin-live-alert-track__segment--green<?php echo $has_reading && $m['warning_level'] === 'green' ? ' is-active' : ''; ?>" data-level="green">ALERT LEVEL 1 · GREEN</span>
			<span class="admin-live-alert-track__segment admin-live-alert-track__segment--yellow<?php echo $has_reading && $m['warning_level'] === 'yellow' ? ' is-active' : ''; ?>" data-level="yellow">ALERT LEVEL 2 · YELLOW</span>
			<span class="admin-live-alert-track__segment admin-live-alert-track__segment--red<?php echo $has_reading && $m['warning_level'] === 'red' ? ' is-active' : ''; ?>" data-level="red">ALERT LEVEL 3 · RED</span>
		</div>
	</section>

	<section class="admin-live-metrics" aria-label="Current flood monitoring status">
		<article class="glass-card admin-live-metric admin-live-metric--level<?php echo $is_live ? '' : ($is_waiting ? ' is-waiting' : ' is-stale'); ?>">
			<div class="admin-live-metric__top"><span id="admLevelMetricLabel"><?php echo $is_live ? 'Current water level' : ($is_waiting ? 'Water level' : 'Last known water level'); ?></span><span class="admin-live-metric__icon" aria-hidden="true">cm</span></div>
			<p class="admin-live-level" id="admWater"><?php echo $has_reading ? number_format($level, 2) : '—'; ?> <span>cm</span></p>
			<p class="admin-live-metric__detail" id="admFreshness" role="status"><?php echo html_escape($freshness_label); ?></p>
		</article>
		<article class="glass-card admin-live-metric admin-live-metric--warning">
			<div class="admin-live-metric__top"><span>Official warning level</span><span class="admin-live-metric__icon" aria-hidden="true">!</span></div>
			<p class="admin-live-metric__value"><span class="status-badge status-badge--<?php echo html_escape($warning_class); ?>" id="admWarning" role="status"><?php echo html_escape($warning_label); ?></span></p>
			<p class="admin-live-metric__detail">Thresholds from current monitoring configuration</p>
		</article>
		<article class="glass-card admin-live-metric">
			<div class="admin-live-metric__top"><span>Rate of rise</span><span class="admin-live-metric__icon" aria-hidden="true">↕</span></div>
			<p class="admin-live-metric__value" id="admRate"><?php echo ! $has_reading || ! is_numeric($m['rate_cm_min']) ? '—' : (($m['rate_cm_min'] > 0 ? '+' : '') . number_format($m['rate_cm_min'], 2) . ' cm/min'); ?></p>
			<p class="admin-live-metric__detail">Based on recent sensor readings</p>
		</article>
		<article class="glass-card admin-live-metric">
			<div class="admin-live-metric__top"><span>Water level trend</span><span class="admin-live-metric__icon" aria-hidden="true">⌁</span></div>
			<p class="admin-live-metric__value" id="admTrend"><?php echo $has_reading ? html_escape($m['trend_label']) : '—'; ?></p>
			<p class="admin-live-metric__detail">Estimated Time to Next Alert Level: <span id="admEtt"><?php echo $has_reading ? html_escape($m['ett_label']) : '—'; ?></span></p>
		</article>
		<article class="glass-card admin-live-metric">
			<div class="admin-live-metric__top"><span>Distance to next alert level</span><span class="admin-live-metric__icon" aria-hidden="true">⌖</span></div>
			<p class="admin-live-metric__value" id="admThresholdDistance"><?php echo ! $has_reading || $level > $red ? '—' : number_format(($level > $yellow ? $red : ($level > $green ? $yellow : $green)) - $level, 2) . ' cm'; ?></p>
			<p class="admin-live-metric__detail" id="admThresholdTarget"><?php echo html_escape($threshold_context); ?></p>
			<span class="admin-live-sr-only" id="admThresholdContext"><?php echo html_escape($is_waiting ? 'Waiting for telemetry' : $threshold_context); ?></span>
		</article>
		<article class="glass-card admin-live-metric admin-live-metric--sensor<?php echo $is_live ? ' metric--online' : ($is_waiting ? ' metric--waiting' : ' metric--offline'); ?>" id="admSensor">
			<div class="admin-live-metric__top"><span>Sensor status</span><span class="admin-live-status-dot" aria-hidden="true"></span></div>
			<p class="admin-live-metric__value" id="admSensorLabel"><?php echo $is_live ? 'Online' : ($is_waiting ? 'Awaiting data' : ($is_invalid ? 'Invalid measurement' : 'Offline')); ?></p>
			<p class="admin-live-metric__detail">Last reading: <span id="admUpdated"><?php echo $is_waiting ? 'No reading yet' : html_escape($m['last_updated']); ?></span></p>
		</article>
	</section>

	<section class="glass-card admin-live-condition<?php echo $is_live ? '' : ($is_waiting ? ' is-waiting' : ' is-stale'); ?>" aria-labelledby="adminLiveConditionTitle">
		<div class="admin-live-section-head">
			<div><p class="admin-kicker">Flood condition</p><h2 id="adminLiveConditionTitle">Water level against configured thresholds</h2></div>
			<span class="admin-live-condition__reading" id="admConditionReading"><?php echo ! $has_reading ? ($is_waiting ? 'Awaiting a current reading' : 'Water level unavailable') : (($is_live ? 'Latest: ' : 'Last known: ') . number_format($level, 2) . ' cm'); ?></span>
		</div>
		<div class="admin-live-threshold">
			<div class="admin-threshold-track" id="admThresholdMeter" role="meter" aria-label="Water level relative to configured alert thresholds" aria-valuemin="0" aria-valuemax="<?php echo number_format($threshold_max, 2, '.', ''); ?>" aria-valuenow="<?php echo number_format($has_reading ? $level : 0, 2, '.', ''); ?>" style="--green-position: <?php echo number_format($green_percent, 2, '.', ''); ?>%; --yellow-position: <?php echo number_format($yellow_percent, 2, '.', ''); ?>%; --red-position: <?php echo number_format($red_percent, 2, '.', ''); ?>%"<?php echo ! $has_reading ? ' aria-valuetext="Water level unavailable"' : ''; ?>>
				<span class="admin-threshold-track__fill admin-threshold-track__fill--<?php echo html_escape($warning_class); ?>" id="admThresholdFill" style="width: <?php echo number_format($level_percent, 2, '.', ''); ?>%"></span>
				<i class="admin-threshold-track__marker admin-threshold-track__marker--green" style="left: <?php echo number_format($green_percent, 2, '.', ''); ?>%" aria-hidden="true"></i>
				<i class="admin-threshold-track__marker" style="left: <?php echo number_format($yellow_percent, 2, '.', ''); ?>%" aria-hidden="true"></i>
				<i class="admin-threshold-track__marker admin-threshold-track__marker--red" style="left: <?php echo number_format($red_percent, 2, '.', ''); ?>%" aria-hidden="true"></i>
			</div>
			<div class="admin-live-threshold__scale"><span><i class="admin-live-band-dot"></i>Normal · White <strong>0–<?php echo number_format($white, 2); ?> cm</strong></span><span><i class="admin-live-band-dot admin-live-band-dot--green"></i>Alert Level 1 · Green <strong>&gt;<?php echo number_format($green, 2); ?>–≤<?php echo number_format($yellow, 2); ?> cm</strong></span><span><i class="admin-live-band-dot admin-live-band-dot--yellow"></i>Alert Level 2 · Yellow <strong>&gt;<?php echo number_format($yellow, 2); ?>–≤<?php echo number_format($red, 2); ?> cm</strong></span><span><i class="admin-live-band-dot admin-live-band-dot--red"></i>Alert Level 3 · Red <strong>&gt; <?php echo number_format($red, 2); ?> cm</strong></span></div>
		</div>
	</section>

	<div class="admin-live-grid">
		<section class="glass-card admin-live-chart" aria-labelledby="adminLiveChartTitle">
			<div class="admin-live-chart__head">
				<div><p class="admin-kicker">Sensor history · water level in centimeters</p><h2 id="adminLiveChartTitle">Water level history and threshold analysis</h2><p class="admin-muted" id="admChartDescription">Stored readings shown against the configured warning thresholds. Sensor history is independent of weather data.</p></div>
				<div class="admin-live-chart__filters" role="group" aria-label="Chart time period">
					<?php foreach ($live_periods as $key => $period): ?>
						<button type="button" class="admin-live-period<?php echo $key === '60m' ? ' is-active' : ''; ?>" data-live-period="<?php echo html_escape($key); ?>" aria-pressed="<?php echo $key === '60m' ? 'true' : 'false'; ?>"<?php echo ($key === '24h' && ! $has_24h_history) ? ' disabled' : ''; ?>><?php echo html_escape($period['label']); ?></button>
					<?php endforeach; ?>
				</div>
			</div>
			<div class="admin-live-chart__legend" aria-label="Chart legend">
				<span><i class="admin-live-legend-dot admin-live-legend-dot--reading"></i>Water level</span>
				<span><i class="admin-live-legend-line admin-live-legend-line--yellow"></i>Alert Level 1 · <?php echo number_format($green, 2); ?> cm</span>
				<span><i class="admin-live-legend-line admin-live-legend-line--yellow"></i>Alert Level 2 · <?php echo number_format($yellow, 2); ?> cm</span>
				<span><i class="admin-live-legend-line admin-live-legend-line--red"></i>Alert Level 3 · <?php echo number_format($red, 2); ?> cm</span>
			</div>
			<div class="admin-live-chart__plot">
				<canvas id="adminWaterChart" data-window-seconds="3600" height="270" aria-label="Water level history for the past 60 minutes"<?php echo $has_chart_points ? '' : ' hidden'; ?>></canvas>
				<div class="admin-live-chart__empty" id="admChartEmpty"<?php echo $has_chart_points ? ' hidden' : ''; ?>>
					<span class="admin-live-chart__empty-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M3 18h18M5 15l4-4 3 3 7-8"/><path d="M15 6h4v4"/></svg></span>
					<strong><?php echo html_escape($empty_title); ?></strong>
					<span><?php echo html_escape($empty_message); ?></span>
				</div>
				<div class="admin-live-tooltip" id="admChartTooltip" role="tooltip" hidden></div>
			</div>
			<p class="admin-live-chart__note">Each plotted point represents the average of stored readings in its time bucket; gaps indicate periods without stored sensor data.</p>
		</section>

		<section class="glass-card admin-live-analytics" aria-labelledby="adminLiveStatsTitle">
			<div class="admin-live-section-head">
				<div><p class="admin-kicker">Selected chart period</p><h2 id="adminLiveStatsTitle">Water level statistics</h2><p class="admin-muted" id="admStatsPeriod">Last 60 minutes · database snapshot at page load</p></div>
				<span class="admin-live-section-tag">Sensor data · cm</span>
			</div>
			<div class="admin-live-stats">
				<article><span>Highest level</span><strong id="admLiveStatMax"><?php echo $show_stat('max_level'); ?></strong></article>
				<article><span>Lowest level</span><strong id="admLiveStatMin"><?php echo $show_stat('min_level'); ?></strong></article>
				<article><span>Average level</span><strong id="admLiveStatAvg"><?php echo $show_stat('avg_level'); ?></strong></article>
				<article><span>Valid readings</span><strong id="admLiveStatCount"><?php echo $show_count; ?></strong></article>
				<article><span>Peak rate of rise</span><strong id="admLiveStatPeak"><?php echo $peak_rate; ?></strong></article>
			</div>
			<p class="admin-live-chart__note">Statistics use actual stored records from page load; reload the page to recalculate. Peak rise is shown only when adjacent time-bucket readings are available.</p>
		</section>

		<section class="glass-card admin-live-hardware" aria-labelledby="adminLiveHealthTitle">
			<div class="admin-live-section-head">
				<div><p class="admin-kicker">System health</p><h2 id="adminLiveHealthTitle">Sensor and connection status</h2><p class="admin-muted">Hardware telemetry, internet connectivity, and synchronization are shown separately.</p></div>
				<span class="admin-live-section-tag"><?php echo count($hardware_keys); ?> checks</span>
			</div>
			<ul class="admin-device-list">
				<?php foreach ($hardware_keys as $key): ?>
					<?php $d = $i[$key]; ?>
					<li>
						<div><strong><?php echo html_escape($d['label']); ?></strong><span<?php echo $key === 'internet' ? ' id="admInternetDetail"' : ''; ?>><?php echo html_escape($d['detail']); ?></span></div>
						<span class="admin-pill admin-pill--<?php echo html_escape($d['status']); ?>"<?php echo ($key === 'esp32' || $key === 'ultrasonic') ? ' data-adm-sensor-pill="' . html_escape($key) . '"' : (($key === 'internet') ? ' id="admInternetPill"' : ''); ?>><?php echo html_escape(ucfirst($d['status'])); ?></span>
					</li>
				<?php endforeach; ?>
			</ul>
			<div class="admin-live-sync-row">
				<div><span>Monitoring station availability</span><strong id="admStationAvailability"><?php echo $is_live ? 'Available' : ($is_waiting ? 'Awaiting first reading' : 'Unavailable · offline'); ?></strong></div>
				<div><span>Last successful data synchronization</span><strong id="admLastCloudCopy"><?php echo ! empty($sync['last_synced_at']) ? html_escape($sync['last_synced_at']) : 'Not yet synchronized'; ?></strong></div>
			</div>
		</section>

		<section class="glass-card admin-live-weather">
			<div class="admin-live-section-head">
				<div><p class="admin-kicker">Supplementary conditions</p><h2>Local weather</h2><p class="admin-muted">Weather context is separate from sensor readings; flood warnings are based on river level.</p></div>
				<span class="admin-live-section-tag" id="admWeatherStatus"><?php echo $weather_available ? html_escape($weather['source']) : 'Weather unavailable'; ?></span>
			</div>
			<dl class="dash-dl admin-weather-grid">
				<div><dt>Condition</dt><dd id="admWeatherCondition"><?php echo $weather_available ? html_escape($weather['condition']) : 'Unavailable'; ?></dd></div>
				<div><dt>Temperature</dt><dd id="admWeatherTemperature"><?php echo $weather_available ? ((int) $weather['temp_c'] . ' °C') : 'Unavailable'; ?></dd></div>
				<div><dt>Humidity</dt><dd id="admWeatherHumidity"><?php echo $weather_available ? ((int) $weather['humidity'] . '%') : 'Unavailable'; ?></dd></div>
				<div><dt>Rainfall</dt><dd id="admWeatherRainfall"><?php echo $weather_available ? (number_format($weather['rainfall_mm'], 1) . ' mm') : 'Unavailable'; ?></dd></div>
			</dl>
			<p class="admin-live-chart__note">Last weather update: <span id="admWeatherUpdated"><?php echo $weather_available ? html_escape($weather['retrieved_at']) : 'Unavailable'; ?></span></p>
		</section>
	</div>
</div>
