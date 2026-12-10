<?php defined('BASEPATH') OR exit('No direct script access allowed');
$m = $monitor;
$w = $weather;
$a = $announcement;
$warning_key = $m['warning_level'];
$warning_levels = array('normal' => 'Normal', 'green' => 'ALERT LEVEL 1', 'yellow' => 'ALERT LEVEL 2', 'red' => 'ALERT LEVEL 3');
$warning_level_label = isset($warning_levels[$warning_key]) ? $warning_levels[$warning_key] : 'Alert level unavailable';
$warning_descriptors = array('green' => 'Green Warning', 'yellow' => 'Yellow Warning', 'red' => 'Red Warning', 'normal' => 'Normal conditions');
$warning_guidance = array(
	'green' => 'Stay prepared and monitor official advisories.',
	'yellow' => 'Remain alert and monitor official advisories.',
	'red' => 'Follow evacuation instructions from authorized local officials.',
	'normal' => 'No flood warning is active. Continue monitoring official advisories.',
);
$warning_descriptor = isset($warning_descriptors[$warning_key]) ? $warning_descriptors[$warning_key] : 'Warning unavailable';
$warning_guidance_text = isset($warning_guidance[$warning_key]) ? $warning_guidance[$warning_key] : 'Follow current guidance from local officials.';
$reading_is_current = isset($m['sensor_status']) && $m['sensor_status'] === 'online';
$station_is_waiting = isset($m['sensor_status']) && $m['sensor_status'] === 'waiting';
$connection_label = $reading_is_current ? 'LIVE' : ($station_is_waiting ? 'WAITING' : 'OFFLINE');
$has_reading = isset($m['source']) && $m['source'] !== 'none';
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
$wx_theme = isset($w['theme']) ? (string) $w['theme'] : 'cloudy';
if ( ! preg_match('/^[a-z]+(-[a-z]+)?$/', $wx_theme))
{
	$wx_theme = 'cloudy';
}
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
	<meta name="description" content="Real-time flood monitoring and early warning information for Daguitan Bridge, Dulag, Leyte.">
	<title><?php echo html_escape($page_title); ?> · Dulag, Leyte</title>
	<link rel="manifest" href="<?php echo html_escape($base_url); ?>manifest.webmanifest">
	<link rel="icon" type="image/png" href="<?php echo html_escape($asset_url); ?>img/dulag-logo.png">
	<link rel="apple-touch-icon" href="<?php echo html_escape($asset_url); ?>icons/pwa-icon-192.png">
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400..900&amp;family=Manrope:wght@400..800&amp;display=optional">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/landing.css?v=20261211-alert-metrics-v2">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/landing-weather.css?v=20261129-weather-clarity-v8">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/app.css?v=20261207-push-optin-v2">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/public-theme.css?v=20261209-glass-mobile-drawer-v1">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/system-theme.css?v=20261209-glass-mobile-drawer-v1">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/typography.css?v=20261127-font-pair-v1">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/responsive.css?v=20261207-public-navigation-drawer-v2">
</head>
<body class="landing-page landing-home">

	<div class="gov-bar" data-home-language-exclude translate="no">
		<div class="gov-bar__inner">
			<span>Republic of the Philippines · Municipality of Dulag, Leyte</span>
			<span>Municipal Disaster Risk Reduction and Management Office</span>
		</div>
	</div>

	<div class="wx-scene" id="wxScene" data-theme="<?php echo html_escape($wx_theme); ?>" data-weather-state="loading" data-wind="calm" aria-hidden="true">
		<div class="wx-sky"></div>
		<div class="wx-sun">
			<div class="wx-sun__glow"></div>
			<div class="wx-sun__disc"></div>
		</div>
		<div class="wx-clouds">
			<div class="wx-cloud wx-cloud--1"></div>
			<div class="wx-cloud wx-cloud--2"></div>
			<div class="wx-cloud wx-cloud--3"></div>
			<div class="wx-cloud wx-cloud--4"></div>
			<div class="wx-cloud wx-cloud--5"></div>
			<div class="wx-cloud wx-cloud--6"></div>
			<div class="wx-cloud wx-cloud--7"></div>
			<div class="wx-cloud wx-cloud--8"></div>
		</div>
		<div class="wx-rain wx-rain--back" id="wxRainBack"></div>
		<div class="wx-rain wx-rain--front" id="wxRainFront"></div>
		<div class="wx-lightning"></div>
		<div class="wx-fog"></div>
		<div class="wx-ground"></div>
		<svg class="wx-river" viewBox="0 0 1440 200" preserveAspectRatio="none" aria-hidden="true">
			<path class="wx-river__wave wx-river__wave--1" d="M0,120 C240,90 480,150 720,110 S1200,80 1440,120 L1440,200 L0,200 Z"/>
			<path class="wx-river__wave wx-river__wave--2" d="M0,140 C360,160 720,100 1080,130 S1320,150 1440,135 L1440,200 L0,200 Z"/>
		</svg>
	</div>

	<header class="topbar" id="topbar">
		<div class="topbar__inner">
			<a class="brand" href="<?php echo html_escape(isset($home_url) ? $home_url : '#home'); ?>" aria-label="Daguitan Flood Monitor home">
				<span class="brand__mark" aria-hidden="true">
					<img class="brand__logo" src="<?php echo html_escape($asset_url); ?>img/dulag-logo.png" alt="" width="40" height="40">
				</span>
				<span class="brand__text">
					<span class="brand__name brand__name--desktop">DAGUITAN FLOOD MONITOR</span>
					<span class="brand__name brand__name--mobile">Daguitan Monitor</span>
				</span>
			</a>

			<nav class="nav-desktop" aria-label="Primary">
				<?php $this->load->view('partials/public_nav', array('nav_variant' => 'desktop')); ?>
			</nav>

			<div class="topbar__actions">
				<?php $this->load->view('partials/home_language_picker', array('picker_id' => 'Topbar', 'picker_variant' => 'topbar')); ?>
				<span class="sr-only" data-home-language-status role="status" aria-live="polite"></span>
				<?php if ( ! empty($auth_role)): ?>
					<a class="btn btn--ghost btn--compact" href="<?php echo html_escape($auth_role === 'admin' ? site_url('admin') : site_url('portal')); ?>"><?php echo html_escape($auth_name); ?></a>
					<a class="btn btn--primary btn--compact" href="<?php echo html_escape($logout_url); ?>">Sign out</a>
				<?php else: ?>
				<div class="access-btns" role="group" aria-label="Resident access">
					<a class="btn btn--ghost btn--compact" href="<?php echo html_escape($login_user); ?>">Sign in</a>
					<a class="btn btn--primary btn--compact" href="<?php echo html_escape($signup_url); ?>">Sign up</a>
				</div>
				<?php endif; ?>
				<button class="icon-btn hamburger" type="button" id="menuBtn" aria-label="Open menu" aria-controls="mobileMenu" aria-expanded="false">
					<span></span><span></span><span></span>
				</button>
			</div>
		</div>
	</header>

	<?php $this->load->view('partials/mobile_drawer', array(
		'drawer_picker_id' => 'Drawer',
		'drawer_home_url' => isset($home_url) ? $home_url : site_url()
	)); ?>

	<main id="main">
		<section class="hero" id="home">
			<div class="hero__copy reveal">
				<p class="eyebrow">Daguitan Bridge · Dulag, Leyte</p>
				<h1><span>Stay Informed.</span> <span>Stay Prepared.</span> <strong>Stay Safe.</strong></h1>
				<p class="lede">Real-time flood monitoring and early warning information for Daguitan Bridge, Dulag, Leyte.</p>
				<div class="hero__actions">
					<a class="btn btn--primary" href="#monitor">View Live Status</a>
					<a class="btn btn--ghost" href="#safety">Safety reminders</a>
				</div>
			</div>

			<article class="status-panel reveal<?php echo $reading_is_current ? '' : ' is-offline'; ?>" id="monitor" data-alert-level="<?php echo $has_reading ? html_escape($warning_key) : 'unavailable'; ?>" aria-labelledby="statusTitle">
				<div class="status-panel__wave" aria-hidden="true"></div>
				<div class="status-panel__header">
					<div class="status-panel__title">
						<span class="status-panel__title-icon" aria-hidden="true">
							<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12h3l2-5 4 10 3-7 2 2h4"/></svg>
						</span>
						<div>
							<p class="status-panel__kicker" id="statusTitle">Flood monitoring status</p>
							<p class="status-panel__station">Daguitan Bridge Station</p>
							<p class="status-panel__location">Dulag, Leyte</p>
						</div>
					</div>
					<span class="status-panel__connection" id="heroConnection"><?php echo html_escape($connection_label); ?></span>
				</div>
				<div class="status-panel__reading">
					<div class="status-panel__reading-main">
						<span class="status-panel__reading-label" id="heroReadingLabel"><?php echo $reading_is_current ? 'Current flood warning' : ($has_reading ? 'Last recorded flood warning' : 'Flood warning unavailable'); ?></span>
						<button class="status-badge status-badge--<?php echo $has_reading ? html_escape($warning_key) : 'unavailable'; ?> status-panel__level-badge" id="heroStatusBadge" type="button" data-warning-details="<?php echo html_escape($warning_key); ?>" aria-expanded="false" aria-controls="warningDetails" title="<?php echo $reading_is_current ? 'View impacts and safety guidance for this level' : 'Live sensor data is unavailable'; ?>"<?php echo $reading_is_current && in_array($warning_key, array('green', 'yellow', 'red'), TRUE) ? '' : ' disabled'; ?>>
							<strong id="heroStatusLabel"><?php echo $has_reading ? html_escape($warning_level_label) : 'NO LIVE DATA'; ?></strong>
						</button>
						<span class="status-panel__warning-descriptor" id="heroWarningDescriptor"><?php echo html_escape($warning_descriptor); ?></span>
						<p class="status-panel__warning-guidance" id="heroWarningGuidance"><?php echo html_escape($warning_guidance_text); ?></p>
						<span class="status-panel__warning-icon" aria-hidden="true">
							<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m12 3 10 18H2L12 3Z"/><path d="M12 9v5m0 3h.01"/></svg>
						</span>
					</div>
				</div>
				<span class="sr-only" id="heroStatusSr"><?php echo $reading_is_current ? 'Current alert status: ' . html_escape($warning_level_label) : ($has_reading ? 'Last recorded alert status: ' . html_escape($warning_level_label) . '. This is historical data and may not reflect current river conditions.' : 'Live alert status cannot be confirmed because no sensor data is available.'); ?></span>
			</article>

			<div class="alert-metrics-grid hero__metrics" role="list" aria-label="Flood trend and alert outlook">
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

		<section class="section section--tight" id="alerts">
			<article class="glass-card warn-board reveal" aria-labelledby="warningLevelsTitle">
				<div class="warn-board__head">
					<div class="warn-board__intro">
						<span class="warn-board__intro-icon" aria-hidden="true">
							<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 2.8 19a1.4 1.4 0 0 0 1.2 2.1h16a1.4 1.4 0 0 0 1.2-2.1L12 3Z"/><path d="M12 9v4m0 3h.01"/></svg>
						</span>
						<div class="warn-board__intro-copy">
							<p class="card-kicker">Flood safety guide</p>
							<h2 id="warningLevelsTitle">Know the warning levels</h2>
							<p>Select a warning level to view barangay protocol and recommended resident actions.</p>
						</div>
					</div>
					<span class="warn-board__hint">
						<svg viewBox="0 0 20 20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M10 17a7 7 0 1 0 0-14 7 7 0 0 0 0 14Z"/><path d="M10 9v4m0-7h.01"/></svg>
						Choose a warning for guidance
					</span>
				</div>
				<div class="warn-board__list" role="list" aria-label="Flood warning protocols">
					<div class="warning-track__item<?php echo $warning_key === 'green' && $has_reading ? ' is-active' : ''; ?>" role="listitem" data-level="green">
						<button class="warning-track__button" type="button" data-warning-details="green" aria-expanded="false" aria-controls="warningDetails"<?php echo $warning_key === 'green' && $has_reading ? ' aria-current="true"' : ''; ?>>
							<span class="warn-board__spec">
								<span class="warning-chip warning-chip--green"><span aria-hidden="true">●</span> WARNING</span>
								<span class="warn-board__current"<?php echo $warning_key !== 'green' || ! $has_reading ? ' hidden' : ''; ?>><?php echo $reading_is_current ? 'Current level' : 'Last recorded'; ?></span>
								<strong class="warn-board__level">ALERT LEVEL 1</strong>
								<span class="warn-board__phase">Preparedness and monitoring</span>
							</span>
							<span class="warn-board__status-group">
								<span class="warn-board__status">Floodwater has reached the green marker. Listen for barangay loudspeaker updates and prepare to follow evacuation guidance.</span>
								<span class="warn-board__action">View protocol &amp; actions <svg viewBox="0 0 16 16" width="14" height="14" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m6 3 5 5-5 5"/></svg></span>
							</span>
						</button>
					</div>
					<div class="warning-track__item<?php echo $warning_key === 'yellow' && $has_reading ? ' is-active' : ''; ?>" role="listitem" data-level="yellow">
						<button class="warning-track__button" type="button" data-warning-details="yellow" aria-expanded="false" aria-controls="warningDetails"<?php echo $warning_key === 'yellow' && $has_reading ? ' aria-current="true"' : ''; ?>>
							<span class="warn-board__spec">
								<span class="warning-chip warning-chip--yellow"><span aria-hidden="true">●</span> WARNING</span>
								<span class="warn-board__current"<?php echo $warning_key !== 'yellow' || ! $has_reading ? ' hidden' : ''; ?>><?php echo $reading_is_current ? 'Current level' : 'Last recorded'; ?></span>
								<strong class="warn-board__level">ALERT LEVEL 2</strong>
								<span class="warn-board__phase">Pre-emptive evacuation</span>
							</span>
							<span class="warn-board__status-group">
								<span class="warn-board__status">Floodwater has reached the yellow marker. Follow barangay loudspeaker updates and prepare for pre-emptive evacuation from flood-prone areas.</span>
								<span class="warn-board__action">View protocol &amp; actions <svg viewBox="0 0 16 16" width="14" height="14" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m6 3 5 5-5 5"/></svg></span>
							</span>
						</button>
					</div>
					<div class="warning-track__item warning-track__item--critical<?php echo $warning_key === 'red' && $has_reading ? ' is-active' : ''; ?>" role="listitem" data-level="red">
						<button class="warning-track__button" type="button" data-warning-details="red" aria-expanded="false" aria-controls="warningDetails"<?php echo $warning_key === 'red' && $has_reading ? ' aria-current="true"' : ''; ?>>
							<span class="warn-board__spec">
								<span class="warning-chip warning-chip--red"><span aria-hidden="true">●</span> WARNING</span>
								<span class="warn-board__current"<?php echo $warning_key !== 'red' || ! $has_reading ? ' hidden' : ''; ?>><?php echo $reading_is_current ? 'Current level' : 'Last recorded'; ?></span>
								<strong class="warn-board__level">ALERT LEVEL 3</strong>
								<span class="warn-board__phase">Forced evacuation</span>
							</span>
							<span class="warn-board__status-group">
								<span class="warn-board__status">Forced evacuation is under the direction of authorized local authorities. Stay away from floodwater and follow official instructions.</span>
								<span class="warn-board__action">View protocol &amp; actions <svg viewBox="0 0 16 16" width="14" height="14" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m6 3 5 5-5 5"/></svg></span>
							</span>
						</button>
					</div>
				</div>
				<?php $this->load->view('partials/warning_details_dialog'); ?>
			</article>

			<?php
			$forecast = (isset($w['forecast']) && is_array($w['forecast'])) ? $w['forecast'] : array();
			$hourly_forecast = (isset($w['hourly_forecast']) && is_array($w['hourly_forecast'])) ? $w['hourly_forecast'] : array();
			$wx_wind = (int) $w['wind_kmh'] . ' km/h';
			$wx_humidity_meter = max(0, min(100, (int) $w['humidity']));
			$wx_rain_chance_meter = max(0, min(100, (int) (isset($w['rain_chance']) ? $w['rain_chance'] : 0)));
			$wx_cloud_meter = max(0, min(100, (int) (isset($w['cloud_pct']) ? $w['cloud_pct'] : 0)));
			if ( ! empty($w['wind_dir']))
			{
				$wx_wind .= ' ' . $w['wind_dir'];
			}
			?>
			<article class="wx-now<?php echo empty($hourly_forecast) ? '' : ' wx-now--split'; ?> glass-card reveal split-gap" aria-labelledby="weatherTitle">
				<div class="wx-now__now">
					<div class="weather-card__icon" id="wxCardIcon" aria-hidden="true" data-theme="<?php echo html_escape($wx_theme); ?>"></div>
					<div class="wx-now__tempwrap">
						<p class="wx-now__temp" id="wxCardTemp"><?php echo (int) $w['temp_c']; ?>°</p>
						<p class="wx-now__feels">Feels like <span id="wxCardFeels"><?php echo (int) (isset($w['feels_like_c']) ? $w['feels_like_c'] : $w['temp_c']); ?>°</span></p>
					</div>
					<div class="wx-now__meta">
						<h2 id="weatherTitle">Dulag weather</h2>
						<p class="wx-now__cond" id="wxCardCond"><?php echo html_escape($w['condition']); ?></p>
						<p class="wx-now__source" id="wxCardSource"><?php echo html_escape($w['source']); ?></p>
						<p class="wx-now__updated"><span>Weather updated</span>
							<time id="wxCardUpdated"<?php echo ! empty($w['retrieved_at_iso']) ? ' datetime="' . html_escape($w['retrieved_at_iso']) . '"' : ''; ?>><?php echo html_escape(isset($w['retrieved_at']) ? $w['retrieved_at'] : 'Update time unavailable'); ?></time>
						</p>
					</div>
				</div>
				<div class="wx-hourly" id="wxHourly"<?php echo empty($hourly_forecast) ? ' hidden' : ''; ?>>
					<div class="wx-hourly__heading">
						<div>
							<p class="wx-hourly__title">24-hour forecast</p>
							<p class="wx-hourly__caption">Temperature and conditions by hour</p>
						</div>
						<span class="wx-hourly__unit">°C</span>
					</div>
					<div class="wx-hourly__scroll">
						<div class="wx-hourly__timeline">
							<svg class="wx-hourly__chart" id="wxHourlyChart" viewBox="0 0 800 158" preserveAspectRatio="none" role="img" aria-label="Hourly temperature forecast"></svg>
							<div class="wx-hourly__track" id="wxHourlyTrack" role="list" aria-label="Hourly weather details"></div>
						</div>
					</div>
				</div>
				<ul class="wx-now__stats">
					<li class="wx-stat">
						<div><span>Humidity</span><strong id="wxCardHumidity"><?php echo (int) $w['humidity']; ?>%</strong></div>
						<span class="wx-stat__dial" id="wxHumidityDial" style="--meter: <?php echo $wx_humidity_meter; ?>%" aria-hidden="true"></span>
					</li>
					<li class="wx-stat">
						<div><span>Rain</span><strong id="wxCardRain"><?php echo number_format($w['rainfall_mm'], 1); ?> mm</strong></div>
						<span class="wx-stat__icon wx-stat__icon--drop" aria-hidden="true"></span>
					</li>
					<li class="wx-stat">
						<div><span>Wind</span><strong id="wxCardWind"><?php echo html_escape($wx_wind); ?></strong></div>
						<span class="wx-stat__compass" id="wxWindCompass" aria-hidden="true"><?php echo html_escape(isset($w['wind_dir']) ? $w['wind_dir'] : 'N'); ?></span>
					</li>
					<li class="wx-stat">
						<div><span>Rain chance</span><strong id="wxCardChance"><?php echo $wx_rain_chance_meter; ?>%</strong></div>
						<span class="wx-stat__dial" id="wxChanceDial" style="--meter: <?php echo $wx_rain_chance_meter; ?>%" aria-hidden="true"></span>
					</li>
					<li class="wx-stat">
						<div><span>Clouds</span><strong id="wxCardCloud"><?php echo $wx_cloud_meter; ?>%</strong></div>
						<span class="wx-stat__dial" id="wxCloudDial" style="--meter: <?php echo $wx_cloud_meter; ?>%" aria-hidden="true"></span>
					</li>
					<li class="wx-stat">
						<div><span>Pressure</span><strong id="wxCardPressure"><?php echo (int) (isset($w['pressure_hpa']) ? $w['pressure_hpa'] : 1013); ?> hPa</strong></div>
						<span class="wx-stat__icon wx-stat__icon--pressure" aria-hidden="true">hPa</span>
					</li>
				</ul>
				<div class="wx-now__week" id="wxWeek"<?php echo empty($forecast) ? ' hidden' : ''; ?>>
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
								<p class="wx-now__drain"><svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3.5s6 7 6 11a6 6 0 1 1-12 0c0-4 6-11 6-11Z"/><path d="M9 15a3 3 0 0 0 3 3"/></svg><span><?php echo (int) $day['rain_chance']; ?>%</span></p>
							</article>
						<?php endforeach; ?>
					</div>
				</div>
			</article>
		</section>

		<section class="section section--tight" id="safety">
			<header class="section__head reveal">
				<h2>Safety reminders</h2>
			</header>
			<div class="metric-grid safety-grid">
				<article class="glass-card reveal">
					<div class="glass-card__icon" aria-hidden="true">
						<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M12 3l8 4v6c0 5-3.4 8.2-8 9-4.6-.8-8-4-8-9V7l8-4z"/></svg>
					</div>
					<h3>Alert Level 1</h3>
					<p class="card-copy">Prepare and monitor conditions. Barangay announcements should be made through loudspeakers.</p>
				</article>
				<article class="glass-card reveal">
					<div class="glass-card__icon" aria-hidden="true">
						<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M12 9v4"/><path d="M12 17h.01"/><path d="M10.3 4.3L2.8 18a2 2 0 0 0 1.7 3h15a2 2 0 0 0 1.7-3L13.7 4.3a2 2 0 0 0-3.4 0z"/></svg>
					</div>
					<h3>Alert Level 2</h3>
					<p class="card-copy">Households in flood-prone areas should evacuate pre-emptively. Barangay loudspeaker announcements should be made.</p>
				</article>
				<article class="glass-card reveal">
					<div class="glass-card__icon" aria-hidden="true">
						<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M12 2v4M12 18v4M4.9 4.9l2.8 2.8M16.3 16.3l2.8 2.8M2 12h4M18 12h4M4.9 19.1l2.8-2.8M16.3 7.7l2.8-2.8"/></svg>
					</div>
					<h3>Alert Level 3</h3>
					<p class="card-copy">Forced evacuation is directed by authorized local authorities. Follow official instructions and stay away from floodwater.</p>
				</article>
			</div>
			<article class="hotline-panel glass-card reveal">
				<div class="hotline-panel__heading">
					<h3>Emergency hotlines</h3>
					<p>Call MDRRMO Dulag or barangay responders if someone is trapped.</p>
				</div>
				<ul class="hotline-panel__list">
					<li><strong>DRR / Rescue</strong><span><a href="tel:09175738524">0917-573-8524</a> / <a href="tel:09705592222">0970-559-2222</a></span></li>
					<li><strong>Bureau of Fire Protection (BFP)</strong><span><a href="tel:09177938524">0917-793-8524</a> / <a href="tel:09171135292">0917-113-5292</a> or <a href="tel:09603061905">0960-306-1905</a></span></li>
					<li><strong>Philippine National Police (PNP)</strong><span><a href="tel:09176838524">0917-683-8524</a> / <a href="tel:09985986493">0998-598-6493</a></span></li>
					<li><strong>Rural Health Unit (RHU)</strong><span><a href="tel:09175938524">0917-593-8524</a></span></li>
				</ul>
			</article>
		</section>

		<section class="cta-band reveal">
			<div>
				<p class="eyebrow">Install · Stay ready</p>
				<h2>Take flood monitoring with you</h2>
				<p>Install the app for color-coded flood alerts and emergency notices. When the warning rises, be ready to act.</p>
				<ul class="install-features" aria-label="App features">
					<li><span aria-hidden="true">●</span> Color-coded alerts</li>
					<li><span aria-hidden="true">●</span> Emergency notices</li>
					<li><span aria-hidden="true">●</span> Quick home-screen access</li>
				</ul>
				<button class="btn btn--light" type="button" id="installBtn">Install App <span aria-hidden="true">→</span></button>
				<p class="hint" id="installHint" hidden>Use your browser menu and choose Add to Home Screen.</p>
			</div>
			<div class="phone" aria-hidden="true">
				<div class="phone__bezel">
					<div class="phone__screen">
						<div class="phone__bar">🌊 Daguitan Monitor</div>
						<div class="phone__status">
							<small id="phoneStatusKicker"><?php echo $reading_is_current ? 'CURRENT ALERT LEVEL' : ($has_reading ? 'LAST RECORDED ALERT LEVEL' : 'ALERT LEVEL UNAVAILABLE'); ?></small>
							<strong id="phoneStatus"><?php echo $has_reading ? html_escape($warning_level_label) : 'NO LIVE DATA'; ?></strong>
							<span id="phoneMeta">Follow official guidance</span>
						</div>
						<div class="phone__tiles">
							<span id="phoneLevel"><?php echo $has_reading ? html_escape($warning_level_label) : 'NO LIVE ALERT'; ?></span>
						</div>
					</div>
				</div>
			</div>
		</section>
	</main>

	<footer class="footer">
		<div class="footer__inner">
			<a class="brand" href="<?php echo html_escape(isset($home_url) ? $home_url : '#home'); ?>" aria-label="Daguitan Flood Monitor home">
				<span class="brand__mark" aria-hidden="true">
					<img class="brand__logo" src="<?php echo html_escape($asset_url); ?>img/dulag-logo.png" alt="" width="40" height="40">
				</span>
				<span class="brand__text">
					<span class="brand__name">DAGUITAN FLOOD MONITOR</span>
					<span class="footer__place">Municipality of Dulag, Leyte · MDRRMO</span>
				</span>
			</a>
			<nav class="footer__nav" aria-label="Footer">
				<?php $this->load->view('partials/public_nav', array('nav_variant' => 'desktop')); ?>
			</nav>
		</div>
		<div class="footer__bar">
			<div class="footer__bar-inner">
				<p class="footer__copyright">
					<span>© <?php echo date('Y'); ?> Municipality of Dulag, Leyte.</span>
					<span class="footer__copyright-note">Community flood awareness for Dulag, Leyte.</span>
				</p>
				<a class="footer__team-link" href="<?php echo html_escape(site_url('about') . '#developersTitle'); ?>" aria-label="Meet the developers: John Roque B. Abina, Euan Josh Amor, and Jennie Merrielle G. Lagunzad">
					<span class="footer__team-icon" aria-hidden="true">
						<svg viewBox="0 0 24 24" fill="none"><path d="M16 20v-1.5a3.5 3.5 0 0 0-3.5-3.5h-5A3.5 3.5 0 0 0 4 18.5V20"/><circle cx="10" cy="7.5" r="3.5"/><path d="M16 4.3a3.5 3.5 0 0 1 0 6.8M20 20v-1.5a3.5 3.5 0 0 0-2.7-3.4"/></svg>
					</span>
					<span class="footer__team-copy">
						<span class="footer__team-kicker">Designed &amp; developed by</span>
						<strong>J. Abina · E. Amor · J. Lagunzad</strong>
					</span>
					<span class="footer__team-action">Meet the team <span aria-hidden="true">→</span></span>
				</a>
			</div>
		</div>
	</footer>

	<script>
		window.DAGUITAN = <?php echo json_encode(array(
			'monitor' => $client_monitor,
			'weather' => $w,
			'announcement' => $a,
			'statusUrl' => $status_url,
			'weatherUrl' => site_url('api/weather'),
			'homeUrl' => isset($home_url) ? $home_url : site_url(),
			'pollMs' => 1000,
		), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
	</script>
	<script src="<?php echo html_escape($asset_url); ?>js/landing-weather.js?v=20261130-forecast-icons-v1"></script>
	<?php if (isset($auth_role) && $auth_role === 'user'): ?>
	<script src="<?php echo html_escape($asset_url); ?>js/monitor-alert-sound.js?v=20261210-red-guidance-v1"></script>
	<?php endif; ?>
	<script src="<?php echo html_escape($asset_url); ?>js/landing.js?v=20261211-alert-metrics-v2"></script>
	<script src="<?php echo html_escape($asset_url); ?>js/home-language.js?v=20261210-flood-status-card-v1"></script>
	<script src="<?php echo html_escape($asset_url); ?>js/motion.js?v=20261112-motion"></script>
</body>
</html>
