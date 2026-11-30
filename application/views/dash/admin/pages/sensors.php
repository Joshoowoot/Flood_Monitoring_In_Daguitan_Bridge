<?php defined('BASEPATH') OR exit('No direct script access allowed');
$i = $infra;
$m = $monitor;
$packet_age_label = '—';
if ($m['age_seconds'] !== NULL)
{
	$packet_age_seconds = max(0, (int) $m['age_seconds']);
	if ($packet_age_seconds < 60)
	{
		$packet_age_label = $packet_age_seconds . ' sec';
	}
	elseif ($packet_age_seconds < 3600)
	{
		$packet_age_label = floor($packet_age_seconds / 60) . ' min';
	}
	elseif ($packet_age_seconds < 86400)
	{
		$packet_age_label = floor($packet_age_seconds / 3600) . ' hr';
	}
	else
	{
		$packet_age_label = floor($packet_age_seconds / 86400) . ' days';
	}
}
$sensor_groups = array(
	'Bridge station' => array('esp32' => 'ESP32 controller', 'ultrasonic' => 'JSN-SR04T ultrasonic'),
	'Connectivity and power' => array('internet' => 'Internet / cloud sync', 'power' => 'Power supply', 'solar' => 'Solar panel', 'battery' => 'Battery'),
);
$sensor_codes = array(
	'esp32' => 'MCU',
	'ultrasonic' => 'US',
	'internet' => 'NET',
	'power' => 'PWR',
	'solar' => 'SOL',
	'battery' => 'BAT',
);
$sensor_count = 0;
$online_count = 0;
foreach ($sensor_groups as $group_sensors)
{
	foreach ($group_sensors as $key => $title)
	{
		$sensor_count++;
		if (isset($i[$key]['status']) && $i[$key]['status'] === 'online')
		{
			$online_count++;
		}
	}
}
?>
<div class="admin-sensors-page">
	<section class="glass-card admin-sensor-overview" aria-labelledby="adminSensorOverviewTitle">
		<div class="admin-sensor-overview__copy">
			<div class="admin-sensor-overview__heading">
				<div>
					<p class="admin-kicker">Monitoring station</p>
					<h2 id="adminSensorOverviewTitle">Station health</h2>
				</div>
				<span class="admin-sensor-refresh"><span aria-hidden="true"></span>Auto-refresh · every 2 sec</span>
			</div>
			<div class="admin-sensor-overview__reading">
				<span>Last successful reading</span>
				<strong><?php echo html_escape($i['last_reading']); ?></strong>
			</div>
			<?php if ($i['last_error']): ?>
				<p class="admin-sensor-overview__issue" role="status"><?php echo html_escape($i['last_error']); ?></p>
			<?php endif; ?>
		</div>
		<div class="admin-sensor-overview__totals" aria-label="Component status summary">
			<div class="admin-sensor-stat admin-sensor-stat--online">
				<span class="admin-sensor-stat__icon" aria-hidden="true">OK</span>
				<span><strong id="admSensorOnlineCount"><?php echo $online_count; ?></strong><span>Online</span></span>
			</div>
			<div class="admin-sensor-stat admin-sensor-stat--attention">
				<span class="admin-sensor-stat__icon" aria-hidden="true">!</span>
				<span><strong id="admSensorAttentionCount"><?php echo $sensor_count - $online_count; ?></strong><span>Need attention</span></span>
			</div>
		</div>
	</section>

	<div class="admin-sensor-groups">
		<?php foreach ($sensor_groups as $group_title => $group_sensors): ?>
			<section class="admin-sensor-group" aria-label="<?php echo html_escape($group_title); ?>">
				<header>
					<h2><?php echo html_escape($group_title); ?></h2>
					<span><?php echo count($group_sensors); ?> components</span>
				</header>
				<div class="admin-sensor-grid">
					<?php foreach ($group_sensors as $key => $title): ?>
						<?php $d = $i[$key]; ?>
						<article class="glass-card admin-sensor-card admin-sensor-card--<?php echo html_escape($d['status']); ?>" data-infra-key="<?php echo html_escape($key); ?>">
							<div class="admin-sensor-card__head">
								<span class="admin-sensor-card__icon" aria-hidden="true"><?php echo html_escape($sensor_codes[$key]); ?></span>
								<p class="admin-sensor-status admin-sensor-status--<?php echo html_escape($d['status']); ?>"><?php echo html_escape(ucfirst($d['status'])); ?></p>
							</div>
							<h3><?php echo html_escape($title); ?></h3>
							<p class="admin-sensor-card__detail"><?php echo html_escape($d['detail']); ?></p>
							<?php if ($key === 'battery' && isset($d['pct'])): ?>
								<?php $battery_pct = max(0, min(100, (int) $d['pct'])); ?>
								<div class="admin-sensor-battery">
									<div><span>Battery charge</span><strong><?php echo $battery_pct; ?>%</strong></div>
									<div class="gauge gauge--green" role="progressbar" aria-label="Battery charge" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?php echo $battery_pct; ?>">
										<div class="gauge__fill" style="width:<?php echo $battery_pct; ?>%"></div>
									</div>
								</div>
							<?php endif; ?>
						</article>
					<?php endforeach; ?>
				</div>
			</section>
		<?php endforeach; ?>
	</div>

	<section class="glass-card admin-sensor-summary" aria-labelledby="adminSensorConnectionTitle">
		<div class="admin-sensor-summary__head">
			<div>
				<p class="admin-kicker">Data pipeline</p>
				<h2 id="adminSensorConnectionTitle">Connection summary</h2>
				<p>Telemetry freshness and cloud upload queue for this station.</p>
			</div>
		</div>
		<div class="admin-sensor-summary__content">
			<dl class="dash-dl">
				<div><dt>Telemetry source</dt><dd><?php echo html_escape($m['source']); ?></dd></div>
				<div><dt>Packet age</dt><dd id="admPacketAge"><?php echo html_escape($packet_age_label); ?></dd></div>
				<div><dt>Cloud sync queue</dt><dd id="admCloudSync"><?php echo (int) $sync['pending_total'] > 0 ? (int) $sync['pending_total'] . ' pending' : 'Queue clear'; ?></dd></div>
				<div><dt>Pending upload</dt><dd id="admPendingSync"><?php echo (int) $sync['pending_total']; ?> row(s)</dd></div>
			</dl>
			<div class="admin-sensor-summary__actions">
				<div>
					<strong>Cloud synchronization</strong>
					<p>Upload queued monitoring records when the connection is available.</p>
				</div>
				<form method="post" action="<?php echo site_url('admin/sync'); ?>">
					<?php echo csrf_field(); ?>
					<input type="hidden" name="return_to" value="<?php echo html_escape(current_url()); ?>">
					<button class="btn btn--primary" type="submit">Force cloud sync now</button>
				</form>
				<p class="admin-sensor-summary__links"><a href="<?php echo site_url('admin/live'); ?>">Open live monitoring</a><a href="<?php echo site_url('admin/settings'); ?>">Offline window settings</a></p>
			</div>
		</div>
	</section>
</div>
