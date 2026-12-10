<?php defined('BASEPATH') OR exit('No direct script access allowed');
$m = $monitor;
$a = $announcement;
$w = $weather;
$resident_announcements = (isset($announcements) && is_array($announcements)) ? $announcements : array();
$resident_barangay = isset($resident_barangay) ? trim((string) $resident_barangay) : '';
$warning_key = $m['warning_level'];
$warning_level_labels = array('normal' => 'Normal', 'green' => 'ALERT LEVEL 1', 'yellow' => 'ALERT LEVEL 2', 'red' => 'ALERT LEVEL 3');
$warning_level_columns = array('green' => '1', 'yellow' => '2', 'red' => '3');
$warning_level_label = isset($warning_level_labels[$warning_key]) ? $warning_level_labels[$warning_key] : 'Alert level unavailable';
$has_reading = isset($m['source']) && $m['source'] !== 'none';
$logout_url = isset($logout_url) ? $logout_url : site_url('auth/logout');
$reading_is_current = isset($m['sensor_status']) && $m['sensor_status'] === 'online';
$client_monitor = array_intersect_key($m, array_flip(array(
	'station', 'location', 'latitude', 'longitude', 'source', 'sensor_status',
	'sensor_label', 'warning_level', 'warning_label', 'alert_level_number',
	'trend', 'trend_label', 'rate_summary', 'ett_summary', 'distance_summary',
	'last_updated', 'last_updated_iso', 'age_seconds',
)));
$rate_card_label = isset($m['trend']) && $m['trend'] === 'rising'
	? 'Rate of Rise'
	: (isset($m['trend']) && $m['trend'] === 'falling' ? 'Rate of Fall' : 'Rate of Change');
$distance_stage_map = array(
	'Further from next level' => 'far',
	'Moving toward next level' => 'approaching',
	'Close to next level' => 'close',
	'Highest level reached' => 'highest',
);
$distance_stage = $reading_is_current && isset($distance_stage_map[$m['distance_summary']])
	? $distance_stage_map[$m['distance_summary']]
	: 'unavailable';
$ett_state_map = array('Soon' => 'soon', 'Within hours' => 'approaching', 'Not imminent' => 'far', 'No rising trend' => 'steady', 'No higher alert' => 'highest');
$ett_state = $reading_is_current && isset($ett_state_map[$m['ett_summary']])
	? $ett_state_map[$m['ett_summary']]
	: 'unavailable';
$time_note = ! $reading_is_current
	? 'Not available without live sensor data.'
	: ($warning_key === 'red'
		? 'Level 3 is the highest alert. Follow official guidance.'
		: ($m['ett_summary'] === 'No rising trend' ? 'No upward movement is currently detected.' : 'Estimate based on recent sensor trends.'));
$distance_note = ! $reading_is_current
	? ($has_reading ? 'Based on the last saved data; not live.' : 'Waiting for valid sensor data.')
	: ($warning_key === 'red' ? 'No higher warning level is configured.' : 'Qualitative proximity to the next alert level.');
$initial_action = $reading_is_current && isset($actions[0]) && is_string($actions[0])
	? $actions[0]
	: 'A live flood warning cannot be confirmed right now. The displayed alert level is based on the last saved station update and may not reflect current river conditions. Follow current MDRRMO and barangay guidance.';
$emergency_contact = NULL;
foreach ((isset($evacuation_centers) && is_array($evacuation_centers)) ? $evacuation_centers : array() as $center)
{
	$phone = isset($center['phone']) ? trim((string) $center['phone']) : '';
	$phone_link = preg_replace('/[^0-9+]/', '', $phone);
	if ($phone_link !== '')
	{
		$emergency_contact = array(
			'name' => isset($center['name']) ? (string) $center['name'] : 'Listed evacuation center',
			'phone_link' => 'tel:' . $phone_link,
		);
		break;
	}
}
$portal_hazard_icon_paths = array(
	'flood' => '<path d="M3 8.5c1.6 1.4 3.2 1.4 4.8 0s3.2-1.4 4.8 0 3.2 1.4 4.8 0 3.2-1.4 4.8 0"/><path d="M3 14c1.6 1.4 3.2 1.4 4.8 0s3.2-1.4 4.8 0 3.2 1.4 4.8 0 3.2-1.4 4.8 0"/>',
	'landslide' => '<path d="m3 19 6.5-12L14 15l2.4-4L21 19H3Z"/><path d="m8 12 1.5 1.5 1.4-1.5"/>',
	'storm_surge' => '<path d="M5.2 12.5a4.2 4.2 0 0 1 .8-8.3 5.2 5.2 0 0 1 9.8 1.6 3.4 3.4 0 1 1 .8 6.7H5.2Z"/><path d="M4 17c1.5-1.2 3-1.2 4.5 0s3 1.2 4.5 0 3-1.2 4.5 0 3 1.2 4.5 0"/>',
	'fire' => '<path d="M12 21a6 6 0 0 0 6-6c0-3.1-2.2-5.3-5-8-.2 2-1.1 3.1-2.3 3.8C10.8 8 9.7 5.7 8.2 3 8.4 7 6 9.3 6 13.2A6.2 6.2 0 0 0 12 21Z"/><path d="M12 21a3 3 0 0 0 3-3c0-1.3-.9-2.4-2.3-3.8-.2 1.4-1 1.8-1.7 2.2.1-.9-.4-1.8-1.1-2.7-.1 2.5-.9 3-.9 4.3A3 3 0 0 0 12 21Z"/>',
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
	<?php echo csrf_meta(); ?>
	<meta name="theme-color" content="#9b1224">
	<meta name="apple-mobile-web-app-capable" content="yes">
	<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
	<meta name="apple-mobile-web-app-title" content="Daguitan Monitor">
	<meta name="description" content="Resident flood watch for Daguitan Bridge, Dulag, Leyte.">
	<title><?php echo html_escape($page_title); ?> · Daguitan Flood Monitor</title>
	<link rel="manifest" href="<?php echo html_escape($base_url); ?>manifest.webmanifest">
	<link rel="icon" type="image/png" href="<?php echo html_escape($asset_url); ?>img/dulag-logo.png">
	<link rel="apple-touch-icon" href="<?php echo html_escape($asset_url); ?>icons/pwa-icon-192.png">
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400..900&amp;family=Manrope:wght@400..800&amp;display=optional">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/landing.css?v=20261211-alert-metrics-v2">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/landing-weather.css?v=20261121-weather-location-ui-v1">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/app.css?v=20261210-hazard-overlay-v1">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/resident-portal.css?v=20261205-station-popup-v1">
	<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/typography.css?v=20261127-font-pair-v1">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/responsive.css?v=20261205-language-fit-v1">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/system-theme.css?v=20261121-unified-system-v131">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/resident-shell.css?v=resident-shell-v28-map-key-v1">
</head>
<body class="portal-page resident-portal resident-dashboard">

	<div class="gov-bar">
		<div class="gov-bar__inner">
			<span>Republic of the Philippines · Municipality of Dulag, Leyte</span>
			<span>Municipal Disaster Risk Reduction and Management Office</span>
		</div>
	</div>

	<div class="ambient" aria-hidden="true">
		<div class="ambient__blob ambient__blob--one"></div>
		<div class="ambient__blob ambient__blob--two"></div>
		<div class="ambient__blob ambient__blob--three"></div>
		<div class="ambient__particles" id="particles"></div>
	</div>

	<header class="topbar" id="topbar">
		<div class="topbar__inner">
			<?php $this->load->view('partials/resident_mobile_identity'); ?>
			<div class="topbar__actions">
				<?php $this->load->view('partials/home_language_picker', array('picker_id' => 'ResidentDashboard', 'picker_variant' => 'resident')); ?>
				<?php $this->load->view('partials/notifications_bell'); ?>
				<button class="resident-sidebar-toggle" type="button" id="residentSidebarToggle" aria-label="Open resident navigation" aria-controls="residentSidebar" aria-expanded="false">
					<span></span><span></span><span></span>
				</button>
			</div>
		</div>
	</header>

	<main id="main" class="resident-layout">
		<aside class="resident-sidebar" id="residentSidebar" aria-label="Resident portal navigation">
			<button class="resident-sidebar__close" type="button" id="residentSidebarClose" aria-label="Close resident navigation">
				<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>
			</button>
			<div class="resident-sidebar__profile">
				<a class="resident-sidebar__avatar-button" href="<?php echo html_escape(site_url('portal/profile#profilePictureCard')); ?>" aria-label="Change profile picture" title="Change profile picture">
					<img class="resident-sidebar__avatar" src="<?php echo html_escape(site_url('portal/profile-image')); ?>" alt="">
				</a>
				<div>
					<strong><?php echo html_escape($auth_name); ?></strong>
					<span>Resident account</span>
				</div>
			</div>
			<nav class="resident-sidebar__nav" aria-label="Resident portal">
				<a class="is-active" href="#home" aria-current="page"><span class="resident-sidebar__item-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m3 10 9-7 9 7"/><path d="M5.5 9v11h13V9M9.5 20v-6h5v6"/></svg></span><span>Dashboard</span></a>
				<a href="<?php echo site_url('portal/go-bag'); ?>"><span class="resident-sidebar__item-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M7 7V5a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v2"/><rect x="4" y="7" width="16" height="14" rx="2"/><path d="M12 11v6M9 14h6"/></svg></span><span>Go Bag</span></a>
				<a href="<?php echo html_escape(site_url('portal/evacuation-centers')); ?>"><span class="resident-sidebar__item-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg></span><span>Evacuation Centers</span></a>
				<a href="<?php echo html_escape(site_url('portal/announcements')); ?>"><span class="resident-sidebar__item-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 13V8a2 2 0 0 1 2-2h3l8-3v16l-8-3H6a2 2 0 0 1-2-2Z"/><path d="m9 16 1.5 5h3L12 17M20 8l2-2M20 13h3M20 18l2 2"/></svg></span><span>Announcements</span></a>
				<a href="<?php echo html_escape(site_url('portal/reports')); ?>"><span class="resident-sidebar__item-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 3 2.8 19h18.4L12 3Z"/><path d="M12 9v4M12 16h.01"/></svg></span><span>Flood / Hazard Reports</span></a>
				<a href="<?php echo site_url('portal/profile'); ?>"><span class="resident-sidebar__item-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg></span><span>My Profile</span></a>
				<a href="<?php echo site_url('portal/help'); ?>"><span class="resident-sidebar__item-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M9.6 9a2.5 2.5 0 1 1 4.1 1.9c-1 .8-1.7 1.2-1.7 2.6M12 17h.01"/></svg></span><span>Help / How to Use</span></a>
			</nav>
			<div class="resident-sidebar__language">
				<?php $this->load->view('partials/home_language_picker', array('picker_id' => 'ResidentDashboardSidebar', 'picker_variant' => 'resident')); ?>
			</div>
			<a class="resident-sidebar__signout" href="<?php echo html_escape($logout_url); ?>">Sign out</a>
		</aside>
		<div class="resident-sidebar-backdrop" id="residentSidebarBackdrop" hidden></div>
		<div class="resident-layout__content">
		<section class="hero" id="home">
			<div class="hero__copy reveal">
				<p class="eyebrow">Resident dashboard · Daguitan Bridge</p>
				<h1><span>Welcome back,</span> <span class="resident-dashboard__name"><?php echo html_escape($auth_name); ?></span></h1>
				<p class="lede">Your local flood and safety updates, all in one place. Review the latest station report and official advisories before making decisions.</p>
			</div>

			<article class="status-panel reveal<?php echo $reading_is_current ? '' : ' is-offline'; ?>" id="monitor" aria-labelledby="statusTitle">
				<div class="status-panel__wave" aria-hidden="true"></div>
				<p class="status-panel__kicker" id="statusTitle">Alert level · Daguitan Bridge</p>
				<button class="status-badge status-badge--<?php echo $has_reading ? html_escape($warning_key) : 'unavailable'; ?>" id="heroStatusBadge" type="button" data-warning-details="<?php echo html_escape($warning_key); ?>" aria-expanded="false" aria-controls="warningDetails" title="<?php echo $reading_is_current ? 'View impacts and safety guidance for this level' : 'Live sensor data is unavailable'; ?>"<?php echo $reading_is_current && in_array($warning_key, array('green', 'yellow', 'red'), TRUE) ? '' : ' disabled'; ?>>
					<span class="status-dot" aria-hidden="true"></span>
					<span id="heroStatusLabel"><?php echo $has_reading ? html_escape($warning_level_label) : 'NO LIVE DATA'; ?></span>
					<span class="sr-only" id="heroStatusSr"><?php echo $reading_is_current ? 'Current alert level: ' . html_escape($warning_level_label) : ($has_reading ? 'Last recorded alert level: ' . html_escape($warning_level_label) . '. This is historical data, not a live status.' : 'Live warning status cannot be confirmed because current sensor data is unavailable.'); ?></span>
					<span class="portal-status-badge__hint" aria-hidden="true"<?php echo $reading_is_current ? '' : ' hidden'; ?>>Details</span>
				</button>
				<div class="alert-level-track" id="heroAlertTrack" data-status="<?php echo $reading_is_current ? 'current' : ($has_reading ? 'historical' : 'unavailable'); ?>" role="group" aria-label="Three-level flood alert scale">
					<div class="alert-level-track__segment alert-level-track__segment--green<?php echo $warning_key === 'green' && $has_reading ? ' is-active' : ''; ?>" data-alert-level="green" aria-hidden="true"><strong>ALERT LEVEL 1</strong></div>
					<div class="alert-level-track__segment alert-level-track__segment--yellow<?php echo $warning_key === 'yellow' && $has_reading ? ' is-active' : ''; ?>" data-alert-level="yellow" aria-hidden="true"><strong>ALERT LEVEL 2</strong></div>
					<div class="alert-level-track__segment alert-level-track__segment--red<?php echo $warning_key === 'red' && $has_reading ? ' is-active' : ''; ?>" data-alert-level="red" aria-hidden="true"><strong>ALERT LEVEL 3</strong></div>
					<span class="alert-level-track__marker" id="heroLevelMarker" style="grid-column: <?php echo html_escape(isset($warning_level_columns[$warning_key]) ? $warning_level_columns[$warning_key] : ''); ?>;"<?php echo isset($warning_level_columns[$warning_key]) && $has_reading ? '' : ' hidden'; ?>><?php echo $reading_is_current ? 'LIVE' : 'LAST SAVED'; ?></span>
				</div>
				<p class="portal-status-guidance">
					<span class="portal-status-guidance__label" id="heroGuidanceLabel"><?php echo $reading_is_current ? 'Current warning guidance' : 'Status notice'; ?></span>
					<span id="heroGuidance"><?php echo html_escape($initial_action); ?></span>
				</p>
				<p class="portal-connection" id="portalConnection" role="status" aria-live="polite">
					<span class="portal-connection__dot" aria-hidden="true"></span>
					<span id="portalConnectionText"><?php echo html_escape($m['sensor_status'] === 'online' ? 'Live alert status · refreshes every few seconds' : ($m['sensor_status'] === 'waiting' ? 'Waiting for the station\'s first alert status' : ($m['sensor_status'] === 'invalid' ? 'Sensor status unavailable' : 'Station offline · last saved alert shown'))); ?></span>
				</p>
				<p class="portal-threshold-note" id="portalThresholdNote">Alert levels are color-coded. Follow official evacuation guidance.</p>
			</article>
			<div class="alert-metrics-grid" role="list" aria-label="Flood trend and alert outlook">
				<article class="alert-metric-card alert-metric-card--trend reveal" role="listitem" aria-labelledby="cardTrendLabel" data-state="<?php echo $has_reading ? html_escape($m['trend']) : 'unavailable'; ?>">
					<span class="alert-metric-card__icon" aria-hidden="true">
						<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 16c3-4 5 4 8 0s5 4 10-4"/><path d="M3 20h18"/></svg>
					</span>
					<div class="alert-metric-card__content">
						<h3 id="cardTrendLabel">Water Trend</h3>
						<strong class="alert-metric-card__value" id="cardTrend"><?php echo $has_reading ? html_escape($m['trend_label']) : 'Unavailable'; ?></strong>
						<p class="alert-metric-card__note" id="cardTrendNote"><?php echo $reading_is_current ? 'Current station trend' : ($has_reading ? 'Last observed trend' : 'Waiting for station data'); ?></p>
					</div>
				</article>
				<article class="alert-metric-card alert-metric-card--rate reveal" role="listitem" aria-labelledby="cardRateLabel" data-state="<?php echo $has_reading ? html_escape($m['trend']) : 'unavailable'; ?>">
					<span class="alert-metric-card__icon" aria-hidden="true">
						<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5.6 18a8 8 0 1 1 12.8 0"/><path d="m12 14 3.5-3.5"/><path d="M8 18h8"/></svg>
					</span>
					<div class="alert-metric-card__content">
						<h3 id="cardRateLabel"><?php echo html_escape($rate_card_label); ?></h3>
						<strong class="alert-metric-card__value" id="cardRate"><?php echo $has_reading ? html_escape($m['rate_summary']) : 'Unavailable'; ?></strong>
						<p class="alert-metric-card__note" id="cardRateNote"><?php echo $reading_is_current ? 'Change across recent readings' : ($has_reading ? 'Last recorded pace · not live' : 'Waiting for station data'); ?></p>
					</div>
				</article>
				<article class="alert-metric-card alert-metric-card--time reveal" role="listitem" aria-labelledby="cardEttLabel" data-state="<?php echo html_escape($ett_state); ?>">
					<span class="alert-metric-card__icon" aria-hidden="true">
						<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
					</span>
					<div class="alert-metric-card__content">
						<h3 id="cardEttLabel">Estimated Time to Next Alert</h3>
						<strong class="alert-metric-card__value" id="cardEtt"><?php echo html_escape($m['ett_summary']); ?></strong>
						<p class="alert-metric-card__note" id="cardEttNote"><?php echo html_escape($time_note); ?></p>
					</div>
				</article>
				<article class="alert-metric-card alert-metric-card--distance reveal" role="listitem" aria-labelledby="cardDistanceLabel" data-state="<?php echo html_escape($distance_stage); ?>">
					<span class="alert-metric-card__icon" aria-hidden="true">
						<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="4"/><path d="M12 2v3m10 7h-3M12 22v-3M2 12h3"/></svg>
					</span>
					<div class="alert-metric-card__content">
						<h3 id="cardDistanceLabel">Distance to Next Alert</h3>
						<strong class="alert-metric-card__value" id="cardDistance"><?php echo html_escape($m['distance_summary']); ?></strong>
						<p class="alert-metric-card__note" id="cardDistanceNote"><?php echo html_escape($distance_note); ?></p>
						<div class="alert-proximity" id="cardDistanceIndicator" data-stage="<?php echo html_escape($distance_stage); ?>" aria-hidden="true"><span></span><span></span><span></span></div>
					</div>
				</article>
			</div>
		</section>

		<nav class="resident-quick-actions" aria-label="Emergency and preparedness actions">
			<a href="<?php echo html_escape(site_url('portal/evacuation-centers')); ?>"><span class="resident-quick-actions__icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg></span><span class="resident-quick-actions__copy"><strong>Evacuation Centers</strong><span>View locations and directions</span></span></a>
			<a href="<?php echo html_escape(site_url('portal/go-bag')); ?>"><span class="resident-quick-actions__icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M7 7V5a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v2"/><rect x="4" y="7" width="16" height="14" rx="2"/><path d="M12 11v6M9 14h6"/></svg></span><span class="resident-quick-actions__copy"><strong>My Go Bag</strong><span>Review your preparedness checklist</span></span></a>
			<a href="<?php echo html_escape($base_url); ?>offline-guide.html"><span class="resident-quick-actions__icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M5 4.5A2.5 2.5 0 0 1 7.5 2H20v17H7.5A2.5 2.5 0 0 0 5 21.5v-17Z"/><path d="M5 4.5v17M9 7h7M9 11h7"/></svg></span><span class="resident-quick-actions__copy"><strong>Safety Guide</strong><span>Available offline after first visit</span></span></a>
			<?php if ($emergency_contact !== NULL): ?>
			<a href="<?php echo html_escape($emergency_contact['phone_link']); ?>" aria-label="Call listed contact for <?php echo html_escape($emergency_contact['name']); ?>"><span class="resident-quick-actions__icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M7 3H4a1 1 0 0 0-1 1c0 9.4 7.6 17 17 17a1 1 0 0 0 1-1v-3l-5-2-2 2a14 14 0 0 1-6-6l2-2-3-5Z"/></svg></span><span class="resident-quick-actions__copy"><strong>Call listed contact</strong><span><?php echo html_escape($emergency_contact['name']); ?></span></span></a>
			<?php endif; ?>
		</nav>

		<?php $this->load->view('partials/warning_details_dialog'); ?>

		<section class="section section--tight resident-barangay-alerts" id="alerts" aria-labelledby="barangayAlertsTitle">
			<header class="section__head">
				<div class="resident-barangay-alerts__intro">
					<h2 id="barangayAlertsTitle">Latest Alerts</h2>
					<p><?php echo $resident_barangay !== '' ? 'Showing updates for Barangay ' . html_escape($resident_barangay) . ' and Dulag municipality.' : 'Current notices are municipality-wide. <a href="' . html_escape(site_url('portal/profile')) . '">Add your barangay</a> to receive area-specific updates.'; ?></p>
				</div>
			</header>
			<?php if ( ! empty($resident_announcements)): ?>
			<div class="resident-barangay-alerts__list<?php echo count($resident_announcements) === 1 ? ' resident-barangay-alerts__list--single' : ''; ?>">
				<?php foreach (array_slice($resident_announcements, 0, 4) as $resident_announcement):
					$notice_level = isset($resident_announcement['level']) ? $resident_announcement['level'] : 'info';
					$notice_target = isset($resident_announcement['barangay']) ? trim((string) $resident_announcement['barangay']) : '';
					$notice_label = ($notice_level === 'red') ? 'Emergency' : (($notice_level === 'yellow') ? 'Advisory' : 'Information');
					$notice_body = isset($resident_announcement['body']) ? (string) $resident_announcement['body'] : '';
				?>
				<article
					class="resident-barangay-alert resident-barangay-alert--<?php echo html_escape($notice_level); ?>"
					role="button"
					tabindex="0"
					aria-label="Open alert: <?php echo html_escape($resident_announcement['title']); ?>"
					aria-haspopup="dialog"
					aria-controls="residentAlertDialog"
					data-alert-open
					data-alert-title="<?php echo html_escape($resident_announcement['title']); ?>"
					data-alert-level="<?php echo html_escape($notice_level); ?>"
					data-alert-label="<?php echo html_escape($notice_label); ?>"
					data-alert-target="<?php echo html_escape($notice_target !== '' ? 'Barangay ' . $notice_target : 'Municipality-wide'); ?>"
					data-alert-body="<?php echo html_escape($notice_body); ?>"
				>
					<div class="resident-barangay-alert__meta">
						<span><?php echo html_escape($notice_label); ?></span>
						<span><?php echo $notice_target !== '' ? 'Barangay ' . html_escape($notice_target) : 'Municipality-wide'; ?></span>
					</div>
					<h3><?php echo html_escape($resident_announcement['title']); ?></h3>
					<p class="resident-barangay-alert__summary"><?php echo html_escape(trim($notice_body) !== '' ? $notice_body : 'Open this notice for full details and guidance.'); ?></p>
					<span class="resident-barangay-alert__open" aria-hidden="true">View full alert <span>→</span></span>
					<template class="resident-alert-images-template">
						<?php if ( ! empty($resident_announcement['images'])): ?>
							<?php foreach ($resident_announcement['images'] as $image_index => $image_name):
								if ( ! preg_match('/^[a-f0-9]{32}\.(jpg|jpeg|png|webp)$/', $image_name)) continue;
							?>
								<img src="<?php echo html_escape(site_url('announcement-image/' . $image_name)); ?>" alt="Photo <?php echo (int) $image_index + 1; ?> attached to <?php echo html_escape($resident_announcement['title']); ?>" loading="lazy">
							<?php endforeach; ?>
						<?php endif; ?>
					</template>
				</article>
				<?php endforeach; ?>
			</div>
			<?php else: ?>
			<p class="resident-barangay-alerts__empty"><?php echo $resident_barangay !== '' ? 'There are no current announcements for your barangay. Check all announcements for the latest municipality-wide updates.' : 'There are no current municipality-wide announcements.'; ?></p>
			<?php endif; ?>
		</section>

		<dialog class="resident-alert-dialog" id="residentAlertDialog" aria-labelledby="residentAlertDialogTitle">
			<div class="resident-alert-dialog__surface">
				<header class="resident-alert-dialog__head">
					<div class="resident-alert-dialog__badges">
						<span class="resident-alert-dialog__badge" id="residentAlertDialogLevelBadge" data-level="info">
							<svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 2.8 20h18.4L12 3Z"/><path d="M12 9v5m0 3h.01"/></svg>
							<span id="residentAlertDialogLevel">Information</span>
						</span>
						<span class="resident-alert-dialog__badge">
							<svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s7-6.2 7-12a7 7 0 1 0-14 0c0 5.8 7 12 7 12Z"/><circle cx="12" cy="9" r="2.2"/></svg>
							<span id="residentAlertDialogTarget">Municipality-wide</span>
						</span>
					</div>
					<button class="resident-alert-dialog__close" type="button" data-alert-close aria-label="Close alert">
						<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="m6 6 12 12M18 6 6 18"/></svg>
					</button>
				</header>
				<div class="resident-alert-dialog__content">
					<p class="resident-alert-dialog__eyebrow"><svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3.5h8l4 4V21H6z"/><path d="M14 4v4h4M9 13h6m-6 4h6"/></svg>Community notice</p>
					<h2 id="residentAlertDialogTitle"></h2>
					<div class="resident-alert-dialog__body" id="residentAlertDialogBody"></div>
					<div class="resident-alert-dialog__images" id="residentAlertDialogImages" aria-label="Alert photos"></div>
				</div>
			</div>
		</dialog>

		<section class="section section--tight" aria-labelledby="portalEvacuationMapTitle">
			<div class="glass-card evacuation-map">
				<div class="evacuation-map__head">
					<div class="evacuation-map__title">
						<span class="evacuation-map__title-icon" aria-hidden="true">
							<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6.5 9 4l6 2.5L21 4v13.5L15 20l-6-2.5L3 20V6.5Z"/><path d="M9 4v13.5M15 6.5V20M5.5 9.5h1M17 10h1"/></svg>
						</span>
						<div>
							<p class="evacuation-map__eyebrow">Dulag safety map</p>
							<h2 id="portalEvacuationMapTitle">Hazards &amp; Evacuation Areas</h2>
						</div>
					</div>
					<p>View reported hazards, evacuation centers, and the municipal boundary. Select a map marker for details.</p>
				</div>
				<div class="resident-map-key">
					<div class="resident-map-key__heading">
						<svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 5h16M4 12h16M4 19h16"/><circle cx="8" cy="5" r="1.5"/><circle cx="15" cy="12" r="1.5"/><circle cx="10" cy="19" r="1.5"/></svg>
						<span><strong>Map key</strong><small>Select a category to show only matching map features.</small></span>
					</div>
					<div class="hazard-legend" id="portalMapFilterPicker" role="group" aria-label="Filter map features">
					<button class="resident-map-key__item" type="button" data-map-filter="all" aria-pressed="true"><span>All map features</span></button>
					<?php foreach ((isset($hazard_types) && is_array($hazard_types)) ? $hazard_types : array() as $type_key => $type): ?>
					<button class="resident-map-key__item" type="button" data-map-filter="<?php echo html_escape($type_key); ?>" aria-pressed="false">
						<span class="resident-map-key__icon" style="--hazard-color: <?php echo html_escape($type['color']); ?>" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><?php echo isset($portal_hazard_icon_paths[$type_key]) ? $portal_hazard_icon_paths[$type_key] : $portal_hazard_icon_paths['flood']; ?></svg></span>
						<span><?php echo html_escape($type['label']); ?></span>
					</button>
					<?php endforeach; ?>
					<button class="resident-map-key__item" type="button" data-map-filter="evacuation" aria-pressed="false">
						<span class="resident-map-key__icon resident-map-key__icon--evacuation" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s7-6.2 7-12a7 7 0 1 0-14 0c0 5.8 7 12 7 12Z"/><path d="M12 6v6m-3-3h6"/></svg></span>
						<span>Evacuation center</span>
					</button>
					<button class="resident-map-key__item" type="button" data-map-filter="station" aria-pressed="false">
						<span class="resident-map-key__icon resident-map-key__icon--station" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 10a10 10 0 0 1 14 0M8 13a6 6 0 0 1 8 0M10.5 16a2.2 2.2 0 0 1 3 0"/><circle cx="12" cy="19" r="1"/></svg></span>
						<span>Flood sensor</span>
					</button>
					<button class="resident-map-key__item" type="button" data-map-filter="boundary" aria-pressed="false">
						<span class="resident-map-key__icon resident-map-key__icon--boundary" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m4 6 5-2 6 2 5-2v14l-5 2-6-2-5 2V6Z"/><path d="M9 4v14m6-12v14"/></svg></span>
						<span>Dulag boundary</span>
					</button>
					</div>
					<details class="resident-official-hazard-layers" id="portalOfficialHazardLayers">
						<summary class="resident-official-hazard-layers__summary">
							<span class="resident-official-hazard-layers__summary-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m12 3 9 5-9 5-9-5 9-5Z"/><path d="m3 12 9 5 9-5M3 16l9 5 9-5"/></svg></span>
							<span class="resident-official-hazard-layers__summary-copy"><strong id="portalOfficialHazardLayersTitle">Official hazard overlays</strong><small>MGB reference layers · not live alerts</small></span>
						</summary>
						<div class="resident-official-hazard-layers__intro">
							<p id="portalOfficialHazardOverlayNote">Optional reference layers from the Mines and Geosciences Bureau. They show susceptibility, not live conditions or official warnings.</p>
						</div>
						<div class="resident-official-hazard-layers__options">
							<label class="resident-official-hazard-layers__option">
								<input type="checkbox" data-hazard-overlay="flood" aria-describedby="portalOfficialHazardOverlayNote">
								<span class="resident-official-hazard-layers__swatch resident-official-hazard-layers__swatch--flood" aria-hidden="true"></span>
								<span>Flood susceptibility (MGB)</span>
							</label>
							<label class="resident-official-hazard-layers__option">
								<input type="checkbox" data-hazard-overlay="landslide" aria-describedby="portalOfficialHazardOverlayNote">
								<span class="resident-official-hazard-layers__swatch resident-official-hazard-layers__swatch--landslide" aria-hidden="true"></span>
								<span>Rain-induced landslide susceptibility (MGB)</span>
							</label>
						</div>
						<p class="resident-official-hazard-layers__status" data-hazard-overlay-status role="status" aria-live="polite">Official hazard map overlays are off.</p>
						<a class="resident-official-hazard-layers__link" href="https://hazardhunter.georisk.gov.ph/" target="_blank" rel="noopener noreferrer">Open HazardHunterPH</a>
					</details>
				</div>
				<div class="resident-map-toolbar">
					<div class="resident-map-toolbar__label">
						<span class="resident-map-toolbar__icon" aria-hidden="true">
							<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6.5 9 4l6 2.5L21 4v13.5L15 20l-6-2.5L3 20V6.5Z"/><path d="M9 4v13.5M15 6.5V20"/></svg>
						</span>
						<span><strong>Map style</strong><small>Choose the map view that works best for you.</small></span>
					</div>
					<div class="map-style-switcher" id="portalMapStylePicker"></div>
				</div>
				<div id="portalEvacuationMap" class="evacuation-map__canvas" aria-label="Map of hazards and evacuation centers"></div>
			</div>
		</section>

		<section class="section resident-dashboard__weather" aria-labelledby="weatherSectionTitle">
			<header class="section__head resident-weather__head">
				<div>
					<p class="resident-weather__eyebrow">
						<svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5.2 14.5a4.2 4.2 0 0 1 .8-8.3 5.2 5.2 0 0 1 9.8 1.6 3.4 3.4 0 1 1 .8 6.7H5.2Z"/><path d="M8 18v2m4-2v2m4-2v2"/></svg>
						Local forecast
					</p>
					<h2 id="weatherSectionTitle">Weather in Dulag</h2>
				</div>
				<p>Current conditions and a seven-day forecast. Provider updates may arrive less often than this page refreshes.</p>
			</header>
			<article class="wx-now glass-card reveal" aria-labelledby="weatherTitle">
				<div class="wx-now__now">
					<div class="weather-card__icon" id="wxCardIcon" aria-hidden="true" data-theme="<?php echo html_escape(isset($w['theme']) ? $w['theme'] : 'cloudy'); ?>"></div>
					<div class="wx-now__tempwrap">
						<p class="wx-now__temp" id="wxCardTemp"><?php echo (int) $w['temp_c']; ?>°</p>
						<p class="wx-now__feels">Feels like <span id="wxCardFeels"><?php echo (int) (isset($w['feels_like_c']) ? $w['feels_like_c'] : $w['temp_c']); ?>°</span></p>
					</div>
					<div class="wx-now__meta">
						<div class="wx-now__summary">
							<p class="wx-now__current-label"><span aria-hidden="true"></span>Current conditions</p>
							<h2 id="weatherTitle">Dulag weather</h2>
							<p class="wx-now__cond" id="wxCardCond"><?php echo html_escape($w['condition']); ?></p>
							<p class="wx-now__source" id="wxCardSource"><?php echo html_escape(isset($w['source']) ? $w['source'] : ''); ?></p>
						</div>
						<p class="wx-now__updated">
							<svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
							<span><span>Weather checked</span>
								<time id="wxCardUpdated"<?php echo ! empty($w['retrieved_at_iso']) ? ' datetime="' . html_escape($w['retrieved_at_iso']) . '"' : ''; ?>><?php echo html_escape(isset($w['retrieved_at']) ? $w['retrieved_at'] : 'Update time unavailable'); ?></time>
							</span>
						</p>
					</div>
					<div class="wx-location-control">
						<div class="wx-location-control__row">
							<button class="btn btn--ghost btn--compact" id="wxUseMyLocation" type="button">
								<svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s7-6.2 7-12a7 7 0 1 0-14 0c0 5.8 7 12 7 12Z"/><circle cx="12" cy="9" r="2.2"/></svg>
								<span id="wxLocationButtonLabel">Use my location</span>
							</button>
							<p class="wx-location-control__note" id="wxLocationStatus" role="status" aria-live="polite">Showing Daguitan weather.</p>
						</div>
						<details class="wx-location-control__privacy">
							<summary><svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 11v5m0-8h.01"/></svg>Privacy &amp; accuracy</summary>
							<p>Your location is requested only after you choose it and allow browser access. It is sent to Open-Meteo for a nearby weather estimate and is not saved by this app. Exact conditions require a local weather sensor.</p>
						</details>
					</div>
				</div>
				<div class="wx-now__stats-section">
					<div class="wx-now__section-heading">
						<div>
							<h3>Weather details</h3>
							<p>Conditions at your selected location</p>
						</div>
					</div>
				<ul class="wx-now__stats">
					<li><div class="wx-now__stat-label"><svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3s6 7 6 11a6 6 0 1 1-12 0c0-4 6-11 6-11Z"/><path d="M9 15a3 3 0 0 0 3 3"/></svg><span>Humidity</span></div><strong id="wxCardHumidity"><?php echo (int) $w['humidity']; ?>%</strong></li>
					<li><div class="wx-now__stat-label"><svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3s5 5.8 5 9.5a5 5 0 1 1-10 0C7 8.8 12 3 12 3Z"/><path d="M9.5 14.5a2.5 2.5 0 0 0 2.5 2.5"/></svg><span>Rain</span></div><strong id="wxCardRain"><?php echo number_format($w['rainfall_mm'], 1); ?> mm</strong></li>
					<li><div class="wx-now__stat-label"><svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 8c2.4-2 4.8-2 7.2 0s4.8 2 7.2 0 3.2-1.6 4.6-.7"/><path d="M2 13c2.5-2 5-2 7.5 0s5 2 7.5 0 3.5-1.8 5-.8"/><path d="M4 18c2-1.5 4-1.5 6 0s4 1.5 6 0"/></svg><span>Wind</span></div><strong id="wxCardWind"><?php echo (int) $w['wind_kmh']; ?> km/h <?php echo html_escape(isset($w['wind_dir']) ? $w['wind_dir'] : ''); ?></strong></li>
					<li><div class="wx-now__stat-label"><svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5.2 12.5a4.2 4.2 0 0 1 .8-8.3 5.2 5.2 0 0 1 9.8 1.6 3.4 3.4 0 1 1 .8 6.7H5.2Z"/><path d="m8 16-1 2m5-2-1 2m5-2-1 2"/></svg><span>Rain chance</span></div><strong id="wxCardChance"><?php echo (int) (isset($w['rain_chance']) ? $w['rain_chance'] : 0); ?>%</strong></li>
					<li><div class="wx-now__stat-label"><svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5.2 16a4.2 4.2 0 0 1 .8-8.3 5.2 5.2 0 0 1 9.8 1.6 3.4 3.4 0 1 1 .8 6.7H5.2Z"/><path d="M8 12h.01m4-2h.01m4 3h.01"/></svg><span>Clouds</span></div><strong id="wxCardCloud"><?php echo (int) (isset($w['cloud_pct']) ? $w['cloud_pct'] : 0); ?>%</strong></li>
					<li><div class="wx-now__stat-label"><svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 12 16 8m-9 9 2-2"/></svg><span>Pressure</span></div><strong id="wxCardPressure"><?php echo (int) (isset($w['pressure_hpa']) ? $w['pressure_hpa'] : 1013); ?> hPa</strong></li>
				</ul>
				</div>
				<?php $forecast = (isset($w['forecast']) && is_array($w['forecast'])) ? $w['forecast'] : array(); ?>
				<?php if ( ! empty($forecast)): ?>
				<div class="wx-now__week" id="wxWeek">
					<div class="wx-now__week-head">
						<div>
							<h3>7-day forecast</h3>
							<p>Daily highs, lows, and rain chance</p>
						</div>
						<span class="wx-now__week-unit">Temperature · °C</span>
					</div>
					<div class="wx-now__days">
						<?php foreach ($forecast as $i => $day): ?>
							<article class="wx-now__day<?php echo $i === 0 ? ' is-today' : ''; ?>" title="<?php echo html_escape($day['condition']); ?>">
								<p class="wx-now__dlabel"><?php echo html_escape($day['label']); ?></p>
								<svg class="wx-now__forecast-icon" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5.2 16a4.2 4.2 0 0 1 .8-8.3 5.2 5.2 0 0 1 9.8 1.6 3.4 3.4 0 1 1 .8 6.7H5.2Z"/></svg>
								<p class="wx-now__dcond"><?php echo html_escape($day['condition']); ?></p>
								<div class="wx-now__temperatures">
									<p class="wx-now__dhi"><?php echo (int) $day['temp_max']; ?>°</p>
									<p class="wx-now__dlo"><?php echo (int) $day['temp_min']; ?>°</p>
								</div>
								<p class="wx-now__drain"><svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 11a8 8 0 0 1 16 0H4Z"/><path d="M12 11v9m-3-3 3 3 3-3"/></svg><span><?php echo (int) $day['rain_chance']; ?>%</span></p>
							</article>
						<?php endforeach; ?>
					</div>
				</div>
				<?php endif; ?>
			</article>
		</section>

		</div>
	</main>

	<nav class="bottom-nav" aria-label="Dashboard quick navigation">
		<a href="#home" class="is-active" aria-current="page">
			<svg viewBox="0 0 24 24" aria-hidden="true" fill="none"><path d="m3 10 9-7 9 7"/><path d="M5.5 9v11h13V9M9.5 20v-6h5v6"/></svg>
			<span>Dashboard</span>
		</a>
		<a href="#alerts">
			<svg viewBox="0 0 24 24" aria-hidden="true" fill="none"><path d="M12 3 2.8 19h18.4L12 3Z"/><path d="M12 9v4M12 16h.01"/></svg>
			<span>Alerts</span>
		</a>
		<a href="<?php echo html_escape(site_url('portal/go-bag')); ?>">
			<svg viewBox="0 0 24 24" aria-hidden="true" fill="none"><path d="M7 7V5a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v2"/><rect x="4" y="7" width="16" height="14" rx="2"/><path d="M12 11v6M9 14h6"/></svg>
			<span>Go Bag</span>
		</a>
		<a href="<?php echo html_escape(site_url('portal/evacuation-centers')); ?>">
			<svg viewBox="0 0 24 24" aria-hidden="true" fill="none"><path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg>
			<span>Centers</span>
		</a>
	</nav>

	<script>
		window.DAGUITAN = <?php echo json_encode(array(
			'monitor' => $client_monitor,
			'weather' => $w,
			'statusUrl' => $status_url,
			'weatherUrl' => site_url('api/weather'),
			'pollMs' => 5000,
			'actions' => $actions_map,
		), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
	</script>
	<script src="<?php echo html_escape($asset_url); ?>js/monitor-alert-sound.js?v=20261210-red-guidance-v1"></script>
	<script src="<?php echo html_escape($asset_url); ?>js/landing-weather.js?v=20261128-weather-icons-v1"></script>
	<script src="<?php echo html_escape($asset_url); ?>js/landing.js?v=20261211-alert-metrics-v2"></script>
	<script src="<?php echo html_escape($asset_url); ?>js/resident-sidebar.js?v=20261121-remove-sidebar-close-v123"></script>
	<script src="<?php echo html_escape($asset_url); ?>js/resident-mobile.js?v=20261007-mobile-plus2"></script>
	<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
	<script src="<?php echo html_escape($asset_url); ?>js/resident-map-layers.js?v=google-street-view-v7"></script>
	<script src="<?php echo html_escape($asset_url); ?>js/dulag-hazard-overlays.js?v=mgb-hazard-overlays-v1"></script>
	<script>
		(function () {
			var centers = <?php echo json_encode(isset($evacuation_centers) ? $evacuation_centers : array(), JSON_UNESCAPED_SLASHES); ?>;
			var hazards = <?php echo json_encode(isset($hazards) ? $hazards : array(), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
			var hazardIconPaths = <?php echo json_encode($portal_hazard_icon_paths, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
			var hazardImageBase = <?php echo json_encode(site_url('hazard-image/'), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
			var mapElement = document.getElementById('portalEvacuationMap');
			if (!mapElement || !window.L) return;
			var boundaryUrl = <?php echo json_encode($asset_url . 'data/dulag-municipality-boundary.geojson', JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
			var monitor = (window.DAGUITAN && window.DAGUITAN.monitor) ? window.DAGUITAN.monitor : {};
			var stationPoint = [Number(monitor.latitude), Number(monitor.longitude)];
			var map = L.map(mapElement).setView(stationPoint, 13);
			window.DaguitanMapLayers.add(map, document.getElementById('portalMapStylePicker'));
			var mapFilterItems = [];
			var activeMapFilter = 'all';
			var mapFilterPicker = document.getElementById('portalMapFilterPicker');
			function applyMapFilter() {
				mapFilterItems.forEach(function (item) {
					var visible = activeMapFilter === 'all' || item.category === activeMapFilter;
					if (visible && !map.hasLayer(item.layer)) item.layer.addTo(map);
					if (!visible && map.hasLayer(item.layer)) map.removeLayer(item.layer);
				});
				if (mapFilterPicker) {
					mapFilterPicker.querySelectorAll('[data-map-filter]').forEach(function (button) {
						button.setAttribute('aria-pressed', button.getAttribute('data-map-filter') === activeMapFilter ? 'true' : 'false');
					});
				}
			}
			function registerMapFilterItem(layer, category) {
				mapFilterItems.push({ layer: layer, category: category });
				applyMapFilter();
			}
			if (mapFilterPicker) {
				mapFilterPicker.querySelectorAll('[data-map-filter]').forEach(function (button) {
					button.addEventListener('click', function () {
						activeMapFilter = button.getAttribute('data-map-filter') || 'all';
						applyMapFilter();
					});
				});
			}
			var bounds = [];
			bounds.push(stationPoint);
			var stationIcon = L.divIcon({
				className: 'monitoring-station-marker',
				html: '<span class="monitoring-station-marker__pin"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2.5a7.5 7.5 0 0 0-7.5 7.5c0 5.2 7.5 12 7.5 12s7.5-6.8 7.5-12A7.5 7.5 0 0 0 12 2.5Z"></path><circle cx="12" cy="10" r="2"></circle><path d="M7.5 15.5c1.2-.8 2.4-.8 3.6 0s2.4.8 3.6 0 2.4-.8 3.6 0"></path></svg></span>',
				iconSize: [40, 46],
				iconAnchor: [20, 44],
				popupAnchor: [0, -42]
			});
			var stationPopup = document.createElement('div');
			stationPopup.className = 'monitoring-station-popup';
			var stationHeader = document.createElement('div');
			stationHeader.className = 'monitoring-station-popup__header';
			var stationGlyph = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
			stationGlyph.setAttribute('viewBox', '0 0 24 24');
			stationGlyph.setAttribute('fill', 'none');
			stationGlyph.setAttribute('stroke', 'currentColor');
			stationGlyph.setAttribute('stroke-width', '1.8');
			stationGlyph.setAttribute('stroke-linecap', 'round');
			stationGlyph.setAttribute('stroke-linejoin', 'round');
			stationGlyph.setAttribute('aria-hidden', 'true');
			stationGlyph.setAttribute('focusable', 'false');
			[
				'M3 18h18',
				'M5 15V9',
				'M9 15V5',
				'M13 15v-4',
				'M17 15V7',
				'M21 15v-2'
			].forEach(function (pathData) {
				var path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
				path.setAttribute('d', pathData);
				stationGlyph.appendChild(path);
			});
			var stationGlyphWrap = document.createElement('span');
			stationGlyphWrap.className = 'monitoring-station-popup__icon';
			stationGlyphWrap.appendChild(stationGlyph);
			var stationIdentity = document.createElement('div');
			stationIdentity.className = 'monitoring-station-popup__identity';
			var stationType = document.createElement('span');
			stationType.className = 'monitoring-station-popup__eyebrow';
			stationType.textContent = 'Monitoring station';
			var stationName = document.createElement('strong');
			stationName.className = 'monitoring-station-popup__name';
			stationName.textContent = monitor.station || 'Daguitan Bridge Monitoring Station';
			stationIdentity.appendChild(stationType);
			stationIdentity.appendChild(stationName);
			stationHeader.appendChild(stationGlyphWrap);
			stationHeader.appendChild(stationIdentity);

			var stationStatusRow = document.createElement('div');
			stationStatusRow.className = 'monitoring-station-popup__status-row';
			var stationStatusLabel = document.createElement('span');
			stationStatusLabel.className = 'monitoring-station-popup__status-label';
			stationStatusLabel.textContent = 'Sensor status';
			var stationStatus = document.createElement('span');
			var stationStatusValue = ['online', 'offline', 'waiting', 'invalid'].indexOf(String(monitor.sensor_status || '').toLowerCase()) >= 0
				? String(monitor.sensor_status).toLowerCase()
				: 'unknown';
			stationStatus.className = 'monitoring-station-popup__status monitoring-station-popup__status--' + stationStatusValue;
			var stationStatusDot = document.createElement('span');
			stationStatusDot.className = 'monitoring-station-popup__status-dot';
			stationStatusDot.setAttribute('aria-hidden', 'true');
			var stationStatusText = document.createElement('span');
			stationStatusText.textContent = monitor.sensor_label || 'Unknown';
			stationStatus.appendChild(stationStatusDot);
			stationStatus.appendChild(stationStatusText);
			stationStatusRow.appendChild(stationStatusLabel);
			stationStatusRow.appendChild(stationStatus);

			var stationLocationRow = document.createElement('div');
			stationLocationRow.className = 'monitoring-station-popup__location';
			var stationLocationGlyph = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
			stationLocationGlyph.setAttribute('viewBox', '0 0 24 24');
			stationLocationGlyph.setAttribute('fill', 'none');
			stationLocationGlyph.setAttribute('stroke', 'currentColor');
			stationLocationGlyph.setAttribute('stroke-width', '1.8');
			stationLocationGlyph.setAttribute('stroke-linecap', 'round');
			stationLocationGlyph.setAttribute('stroke-linejoin', 'round');
			stationLocationGlyph.setAttribute('aria-hidden', 'true');
			stationLocationGlyph.setAttribute('focusable', 'false');
			var stationLocationPin = document.createElementNS('http://www.w3.org/2000/svg', 'path');
			stationLocationPin.setAttribute('d', 'M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z');
			var stationLocationCenter = document.createElementNS('http://www.w3.org/2000/svg', 'circle');
			stationLocationCenter.setAttribute('cx', '12');
			stationLocationCenter.setAttribute('cy', '10');
			stationLocationCenter.setAttribute('r', '2.5');
			stationLocationGlyph.appendChild(stationLocationPin);
			stationLocationGlyph.appendChild(stationLocationCenter);
			var stationLocation = document.createElement('span');
			stationLocation.textContent = monitor.location || 'Daguitan Bridge, Dulag, Leyte';
			stationLocationRow.appendChild(stationLocationGlyph);
			stationLocationRow.appendChild(stationLocation);

			var stationActions = document.createElement('div');
			stationActions.className = 'monitoring-station-popup__actions';
			stationPopup.appendChild(stationHeader);
			stationPopup.appendChild(stationStatusRow);
			stationPopup.appendChild(stationLocationRow);
			window.DaguitanMapLayers.appendGoogleMapsLinks(stationActions, stationPoint[0], stationPoint[1]);
			stationPopup.appendChild(stationActions);
			var stationMarker = L.marker(stationPoint, {
				icon: stationIcon,
				title: 'Daguitan Bridge flood sensor',
				alt: 'Daguitan Bridge flood sensor'
			}).bindPopup(stationPopup, {
				maxWidth: Math.max(180, Math.min(300, mapElement.clientWidth - 32)),
				minWidth: Math.max(160, Math.min(240, mapElement.clientWidth - 48))
			});
			registerMapFilterItem(stationMarker, 'station');
			var centerIcon = L.divIcon({
				className: 'evacuation-center-marker',
				html: '<span class="evacuation-center-marker__pin"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2.5a7.5 7.5 0 0 0-7.5 7.5c0 5.2 7.5 12 7.5 12s7.5-6.8 7.5-12A7.5 7.5 0 0 0 12 2.5Z"></path><path d="M12 7v7m-3.5-3.5h7"></path></svg></span>',
				iconSize: [36, 42],
				iconAnchor: [18, 40],
				popupAnchor: [0, -38]
			});
			centers.forEach(function (center) {
				var point = [Number(center.latitude), Number(center.longitude)];
				bounds.push(point);
				var popup = document.createElement('div');
				popup.className = 'evacuation-center-popup';
				var name = document.createElement('strong');
				name.textContent = center.name;
				var barangay = document.createElement('span');
				barangay.textContent = 'Barangay ' + center.barangay;
				var address = document.createElement('span');
				address.textContent = center.address;
				popup.appendChild(name);
				popup.appendChild(barangay);
				popup.appendChild(address);
				window.DaguitanMapLayers.appendGoogleMapsLinks(popup, point[0], point[1]);
				var centerMarker = L.marker(point, { icon: centerIcon, title: center.name, alt: center.name }).bindPopup(popup);
				registerMapFilterItem(centerMarker, 'evacuation');
			});
			hazards.forEach(function (hazard) {
				var point = [Number(hazard.latitude), Number(hazard.longitude)];
				bounds.push(point);
				var hazardLabel = String(hazard.type_label || 'Reported hazard');
				var hazardIconPath = Object.prototype.hasOwnProperty.call(hazardIconPaths, hazard.type)
					? hazardIconPaths[hazard.type]
					: hazardIconPaths.flood;
				var markerColor = typeof hazard.color === 'string' && /^#[0-9a-f]{6}$/i.test(hazard.color)
					? hazard.color
					: '#b42335';
				var hazardIcon = L.divIcon({
					className: 'evacuation-map-marker-host',
					html: '<span class="evacuation-map-marker evacuation-map-marker--hazard" style="--marker-color:' + markerColor + '"><svg viewBox="0 0 24 24" aria-hidden="true">' + hazardIconPath + '</svg></span>',
					iconSize: [32, 38],
					iconAnchor: [16, 38],
					popupAnchor: [0, -34]
				});
				var popup = document.createElement('div');
				popup.className = 'hazard-pin-popup';
				if (typeof hazard.image === 'string' && /^[a-f0-9]{32}\.(jpg|jpeg|png|webp)$/.test(hazard.image)) {
					var photo = document.createElement('img');
					photo.className = 'hazard-pin-popup__image';
					photo.src = hazardImageBase + hazard.image;
					photo.alt = 'Photo of ' + hazard.name;
					photo.loading = 'lazy';
					popup.appendChild(photo);
				}
				var name = document.createElement('strong');
				name.textContent = hazard.name;
				var category = document.createElement('span');
				category.className = 'hazard-pin-popup__type';
				category.style.setProperty('--hazard-color', markerColor);
				category.textContent = hazardLabel;
				var location = document.createElement('span');
				location.className = 'hazard-pin-popup__location';
				location.textContent = 'Barangay ' + hazard.barangay;
				popup.appendChild(name);
				popup.appendChild(category);
				popup.appendChild(location);
				if (hazard.description) {
					var description = document.createElement('span');
					description.className = 'hazard-pin-popup__description';
					description.textContent = hazard.description;
					popup.appendChild(description);
				}
				window.DaguitanMapLayers.appendGoogleMapsLinks(popup, point[0], point[1]);
				var hazardMarker = L.marker(point, {
					icon: hazardIcon,
					title: hazard.name + ' · ' + hazardLabel + ' · Barangay ' + hazard.barangay,
					alt: hazard.name + ' · ' + hazardLabel + ' · Barangay ' + hazard.barangay,
					riseOnHover: true
				}).bindPopup(popup);
				registerMapFilterItem(hazardMarker, hazard.type);
			});
			if (bounds.length > 1) map.fitBounds(bounds, { padding: [28, 28], maxZoom: 14 });
			fetch(boundaryUrl).then(function (response) {
				if (!response.ok) throw new Error('Boundary request failed with status ' + response.status);
				return response.json();
			}).then(function (boundaryData) {
				var boundaryOutline = L.geoJSON(boundaryData, {
					style: { color: '#fff', weight: 7, opacity: 0.9, fillOpacity: 0, interactive: false }
				});
				var boundary = L.geoJSON(boundaryData, {
					attribution: 'Boundary: <a href="https://data.humdata.org/dataset/philippines-administrative-levels-0-to-3" target="_blank" rel="noopener noreferrer">NAMRIA / PSA / OCHA via geoBoundaries</a> (<a href="https://creativecommons.org/licenses/by/3.0/igo/" target="_blank" rel="noopener noreferrer">CC BY 3.0 IGO</a>)',
					style: { color: '#9b1224', weight: 3, opacity: 0.98, fillColor: '#d83148', fillOpacity: 0.035, interactive: false }
				});
				registerMapFilterItem(L.layerGroup([boundaryOutline, boundary]), 'boundary');
				var boundaryBounds = boundary.getBounds();
				bounds.forEach(function (point) { boundaryBounds.extend(point); });
				if (boundaryBounds.isValid()) map.fitBounds(boundaryBounds, { padding: [28, 28], maxZoom: 13 });
			}).catch(function (error) {
				console.error('Unable to load the Dulag municipal boundary.', error);
			});
			if (window.DulagHazardOverlays && typeof window.DulagHazardOverlays.bind === 'function') {
				window.DulagHazardOverlays.bind(map, document.getElementById('portalOfficialHazardLayers'));
			} else {
				var overlayStatus = document.querySelector('[data-hazard-overlay-status]');
				if (overlayStatus) overlayStatus.textContent = 'Official hazard map overlays could not be initialized.';
				console.error('The Dulag official hazard overlay module did not load.');
			}
		})();
	</script>
	<?php if ( ! empty($notify_config)): ?>
	<script>
		window.DAGUITAN_NOTIFY = <?php echo json_encode($notify_config, JSON_UNESCAPED_SLASHES); ?>;
	</script>
	<script src="<?php echo html_escape($asset_url); ?>js/notifications.js?v=20261207-push-optin-v2"></script>
	<?php endif; ?>
	<script src="<?php echo html_escape($asset_url); ?>js/home-language.js?v=20261210-red-guidance-v1"></script>
	<script src="<?php echo html_escape($asset_url); ?>js/motion.js?v=20261112-motion"></script>
</body>
</html>
