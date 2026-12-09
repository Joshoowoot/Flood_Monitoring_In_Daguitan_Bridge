<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$active_alerts = isset($alerts['active']) && is_array($alerts['active']) ? $alerts['active'] : array();
$all_alerts = isset($alerts['all']) && is_array($alerts['all']) ? $alerts['all'] : array();
$active_severity_counts = array('red' => 0, 'yellow' => 0, 'green' => 0);
foreach ($active_alerts as $active_alert)
{
	$level_key = isset($active_alert['warning_level']) ? $active_alert['warning_level'] : '';
	if (isset($active_severity_counts[$level_key]))
	{
		$active_severity_counts[$level_key]++;
	}
}

$sensor_status = isset($monitor['sensor_status']) ? $monitor['sensor_status'] : 'unknown';
$is_sensor_live = $sensor_status === 'online';
$is_waiting_for_sensor = $sensor_status === 'waiting' || $sensor_status === 'unknown';
$has_reading = ! $is_waiting_for_sensor && isset($monitor['water_level_cm']) && is_numeric($monitor['water_level_cm']);
$reading_label = $is_sensor_live ? 'Current water level' : ($has_reading ? 'Last recorded water level' : 'Water level');
$reading_value = $has_reading ? number_format((float) $monitor['water_level_cm'], 2) . ' cm' : 'Unavailable';
$reading_time = ! empty($monitor['last_updated']) ? $monitor['last_updated'] : 'No telemetry timestamp available';
$warning_labels = array('green' => 'Alert Level 1 · Green Warning', 'yellow' => 'Alert Level 2 · Yellow Warning', 'red' => 'Alert Level 3 · Red Warning');
$warning_level = isset($monitor['warning_level']) && isset($warning_labels[$monitor['warning_level']]) ? $monitor['warning_level'] : NULL;
$warning_label = $is_waiting_for_sensor ? 'Awaiting telemetry' : ($has_reading && $warning_level !== NULL ? $warning_labels[$warning_level] : 'Unavailable');
$classification_label = $is_sensor_live ? 'Current classification' : ($has_reading ? 'Last reading classification' : 'Classification');
$connection_labels = array('online' => 'Online', 'offline' => 'Offline', 'waiting' => 'Waiting for telemetry');
$connection_label = isset($connection_labels[$sensor_status]) ? $connection_labels[$sensor_status] : 'Unavailable';
$connection_detail = $is_sensor_live
	? 'Recent telemetry received from Daguitan Bridge.'
	: ($sensor_status === 'offline'
		? 'Displayed water level is last known, not live.'
		: ($is_waiting_for_sensor ? 'Waiting for the first sensor reading.' : 'Sensor state unavailable.'));
$threshold_green = isset($thresholds['green']) ? (float) $thresholds['green'] : NULL;
$threshold_yellow = isset($thresholds['yellow']) ? (float) $thresholds['yellow'] : NULL;
$threshold_red = isset($thresholds['red']) ? (float) $thresholds['red'] : NULL;
?>
<div class="admin-alerts-page">
<section class="glass-card admin-alerts-toolbar">
	<div class="admin-alerts-toolbar__copy">
		<p class="admin-kicker">MDRRMO response actions</p>
		<h2>Review and manage flood alerts</h2>
		<p class="admin-muted">Review threshold warnings and station events, then verify the latest station conditions before acknowledging.</p>
	</div>
	<div class="admin-alerts-toolbar__actions">
	<a class="btn btn--ghost" href="<?php echo site_url('admin/live'); ?>">Live monitoring</a>
	<a class="btn btn--ghost" href="<?php echo site_url('admin/history?warning=red'); ?>">Alert Level 3 history</a>
	</div>
</section>

<section class="glass-card admin-alerts-snapshot" aria-labelledby="adminAlertsSnapshotTitle">
	<div class="admin-alerts-snapshot__head">
		<div>
			<p class="admin-kicker">Live context</p>
			<h2 id="adminAlertsSnapshotTitle">Current station snapshot</h2>
		</div>
		<p class="admin-alerts-snapshot__note">The lists show up to the 100 latest events. "Active" means awaiting acknowledgement, not necessarily a current flood condition. Acknowledge-all applies to every active alert.</p>
	</div>
	<div class="admin-alerts-snapshot__grid">
		<article class="admin-alerts-snapshot__card">
			<span class="admin-alerts-snapshot__label"><?php echo html_escape($reading_label); ?></span>
			<strong class="admin-alerts-snapshot__value"><?php echo html_escape($reading_value); ?></strong>
			<span class="admin-alerts-snapshot__detail"><?php echo html_escape($reading_time); ?></span>
		</article>
		<article class="admin-alerts-snapshot__card admin-alerts-snapshot__card--<?php echo html_escape($warning_level !== NULL ? $warning_level : 'waiting'); ?>">
			<span class="admin-alerts-snapshot__label"><?php echo html_escape($classification_label); ?></span>
			<strong class="admin-alerts-snapshot__value"><?php echo html_escape($warning_label); ?></strong>
			<span class="admin-alerts-snapshot__detail">
				<?php if ($threshold_yellow !== NULL && $threshold_red !== NULL): ?>
					Green above <?php echo number_format($threshold_green, 2); ?> cm · Yellow above <?php echo number_format($threshold_yellow, 2); ?> cm · Red above <?php echo number_format($threshold_red, 2); ?> cm
				<?php else: ?>
					Threshold configuration unavailable
				<?php endif; ?>
			</span>
		</article>
		<article class="admin-alerts-snapshot__card admin-alerts-snapshot__card--<?php echo html_escape(in_array($sensor_status, array('online', 'offline', 'waiting'), TRUE) ? $sensor_status : 'unknown'); ?>">
			<span class="admin-alerts-snapshot__label">Sensor connection</span>
			<strong class="admin-alerts-snapshot__value"><?php echo html_escape($connection_label); ?></strong>
			<span class="admin-alerts-snapshot__detail"><?php echo html_escape($connection_detail); ?></span>
		</article>
	</div>
</section>

<div class="admin-split">
	<section class="glass-card admin-alerts-active-panel">
		<div class="admin-alerts-panel-head">
			<div class="admin-alerts-panel-title">
				<p class="admin-kicker">Needs review</p>
				<h2>Active alerts</h2>
				<div class="admin-alerts-severity-counts" aria-label="Active alerts by severity">
					<span class="admin-alerts-severity-counts__critical">Alert Level 3 · Red <strong><?php echo number_format($active_severity_counts['red']); ?></strong></span>
					<span class="admin-alerts-severity-counts__advisory">Alert Level 2 · Yellow <strong><?php echo number_format($active_severity_counts['yellow']); ?></strong></span>
					<span class="admin-alerts-severity-counts__prepared">Alert Level 1 · Green <strong><?php echo number_format($active_severity_counts['green']); ?></strong></span>
				</div>
			</div>
			<div class="admin-alerts-panel-head__actions">
				<span class="admin-alert-count"><?php echo number_format(count($active_alerts)); ?> <span>active</span></span>
				<label class="admin-alert-sort">Sort
					<select data-alert-sort="activeAlertsList">
						<option value="newest">Newest</option>
						<option value="oldest">Oldest</option>
						<option value="severity">Severity</option>
					</select>
				</label>
				<form method="post" action="<?php echo site_url('admin/alert_acknowledge_all'); ?>" onsubmit="return confirm('Acknowledge all active alerts?');">
					<?php echo csrf_field(); ?>
					<button class="btn btn--primary btn--compact" type="submit"<?php echo empty($active_alerts) ? ' disabled' : ''; ?>>Acknowledge all active</button>
				</form>
			</div>
		</div>
		<?php if (empty($active_alerts)): ?>
			<div class="admin-alerts-empty"><strong>No active alerts awaiting acknowledgement</strong><p>This does not indicate that conditions are safe; check the current station reading and official announcements.</p></div>
		<?php else: ?>
			<ul class="admin-alert-list" id="activeAlertsList">
				<?php foreach ($active_alerts as $alert): ?>
					<li class="admin-alert admin-alert--<?php echo html_escape($alert['warning_level']); ?>" data-alert-time="<?php echo (int) strtotime($alert['triggered_at']); ?>" data-alert-level="<?php echo html_escape($alert['warning_level']); ?>">
						<div>
							<div class="admin-alert__title"><strong><?php echo html_escape($alert['title']); ?></strong><span class="status-badge status-badge--<?php echo html_escape($alert['warning_level']); ?>"><?php echo html_escape(isset($warning_labels[$alert['warning_level']]) ? $warning_labels[$alert['warning_level']] : 'Alert level unavailable'); ?></span></div>
							<p><?php echo html_escape($alert['body']); ?></p>
							<p class="admin-muted"><time datetime="<?php echo html_escape(date(DATE_ATOM, strtotime($alert['triggered_at']))); ?>"><?php echo html_escape(date('M j, Y g:i A', strtotime($alert['triggered_at']))); ?></time><span><?php echo number_format($alert['water_level_cm'], 2); ?> cm water level</span></p>
						</div>
						<a class="btn btn--primary btn--compact" href="<?php echo site_url('admin/alert_acknowledge/' . (int) $alert['id']); ?>" aria-label="Acknowledge <?php echo html_escape($alert['title']); ?> alert">Acknowledge</a>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</section>
	<section class="glass-card dash-table-wrap admin-alert-history-panel">
		<div class="admin-alerts-panel-head">
			<div class="admin-alerts-panel-title">
				<p class="admin-kicker">Recorded events</p>
				<h2>Alert history</h2>
			</div>
			<span class="admin-alert-count"><?php echo number_format(count($all_alerts)); ?> <span>records</span></span>
			<label class="admin-alert-sort">Sort
				<select data-alert-sort="alertHistoryRows">
					<option value="newest">Newest</option>
					<option value="oldest">Oldest</option>
					<option value="severity">Severity</option>
				</select>
			</label>
		</div>
		<?php if (empty($all_alerts)): ?>
			<div class="admin-alerts-empty"><strong>No alert history yet</strong><p>Alerts will appear here when water crosses a warning threshold or the sensor goes offline.</p></div>
		<?php else: ?>
		<div class="admin-alert-history-scroll">
		<table class="dash-table">
			<thead><tr><th>When</th><th>Title</th><th>Level</th><th>Water</th><th>Status</th><th>Acknowledged by</th></tr></thead>
			<tbody id="alertHistoryRows">
				<?php foreach ($all_alerts as $alert): ?>
					<tr data-alert-time="<?php echo (int) strtotime($alert['triggered_at']); ?>" data-alert-level="<?php echo html_escape($alert['warning_level']); ?>">
						<td><time datetime="<?php echo html_escape(date(DATE_ATOM, strtotime($alert['triggered_at']))); ?>"><?php echo html_escape(date('M j, Y · g:i A', strtotime($alert['triggered_at']))); ?></time></td>
						<td><?php echo html_escape($alert['title']); ?></td>
						<td><span class="status-badge status-badge--<?php echo html_escape($alert['warning_level']); ?>"><?php echo html_escape(isset($warning_labels[$alert['warning_level']]) ? $warning_labels[$alert['warning_level']] : 'Alert level unavailable'); ?></span></td>
						<td><?php echo number_format($alert['water_level_cm'], 2); ?> cm</td>
						<td>
							<span class="admin-alert-status admin-alert-status--<?php echo html_escape($alert['status']); ?>"><?php echo html_escape(ucfirst($alert['status'])); ?></span>
							<?php if ( ! empty($alert['acknowledged_at'])): ?>
								<small class="admin-alert-ack-time">Acknowledged <?php echo html_escape(date('M j, Y g:i A', strtotime($alert['acknowledged_at']))); ?></small>
							<?php endif; ?>
						</td>
						<td>
							<?php if ($alert['status'] === 'active'): ?>
								<span class="admin-alert-ack-person admin-alert-ack-person--pending">Pending acknowledgement</span>
							<?php elseif (isset($alert['acknowledged_by']) && trim((string) $alert['acknowledged_by']) !== ''): ?>
								<span class="admin-alert-ack-person"><?php echo html_escape($alert['acknowledged_by']); ?></span>
							<?php else: ?>
								<span class="admin-alert-ack-person admin-alert-ack-person--missing">Name not recorded</span>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		</div>
		<?php endif; ?>
	</section>
</div>
</div>
<script>
(function () {
	var severityRank = { red: 0, yellow: 1, green: 2 };
	document.querySelectorAll('[data-alert-sort]').forEach(function (control) {
		control.addEventListener('change', function () {
			var list = document.getElementById(control.getAttribute('data-alert-sort'));
			if (!list) return;

			var items = Array.prototype.slice.call(list.children);
			items.sort(function (a, b) {
				var timeA = Number(a.getAttribute('data-alert-time')) || 0;
				var timeB = Number(b.getAttribute('data-alert-time')) || 0;
				if (control.value === 'severity') {
					var levelA = severityRank[a.getAttribute('data-alert-level')];
					var levelB = severityRank[b.getAttribute('data-alert-level')];
					var severityDifference = (typeof levelA === 'number' ? levelA : 3) - (typeof levelB === 'number' ? levelB : 3);
					if (severityDifference) return severityDifference;
				}
				return control.value === 'oldest' ? timeA - timeB : timeB - timeA;
			});
			items.forEach(function (item) { list.appendChild(item); });
		});
	});
})();
</script>
