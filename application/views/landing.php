<?php defined('BASEPATH') OR exit('No direct script access allowed');
$m = $monitor;
$w = $weather;
$a = $announcement;
$trend_arrow = ($m['trend'] === 'falling') ? '↓' : (($m['trend'] === 'steady') ? '→' : '↑');
$warning_key = $m['warning_level'];
$gauge_pct = isset($m['gauge_pct']) ? (int) $m['gauge_pct'] : 8;
$ett_label = isset($m['ett_label']) ? $m['ett_label'] : '—';
$rate_prefix = ($m['rate_cm_min'] > 0) ? '+' : '';
$reading_is_current = isset($m['sensor_status']) && $m['sensor_status'] === 'online';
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
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/landing.css?v=20261201-warning-dialog-v1">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/landing-weather.css?v=20261129-weather-clarity-v8">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/app.css?v=20261007-bottomremoved1-type1">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/public-theme.css?v=20261130-fullwidth-glass-v4">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/system-theme.css?v=20261121-unified-system-v136-all-public-pages">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/typography.css?v=20261127-font-pair-v1">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/responsive.css?v=20261129-hide-public-bottom-nav-v1">
</head>
<body class="landing-page landing-home">

	<div class="gov-bar">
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
				<?php $this->load->view('partials/public_nav'); ?>
			</nav>

			<div class="topbar__actions">
				<?php if ( ! empty($auth_role)): ?>
					<a class="btn btn--ghost btn--compact" href="<?php echo html_escape($auth_role === 'admin' ? site_url('admin') : site_url('portal')); ?>"><?php echo html_escape($auth_name); ?></a>
					<a class="btn btn--primary btn--compact" href="<?php echo html_escape($logout_url); ?>">Sign out</a>
				<?php else: ?>
				<div class="access-btns" role="group" aria-label="Resident access">
					<a class="btn btn--ghost btn--compact" href="<?php echo html_escape($login_user); ?>">Sign in</a>
					<a class="btn btn--primary btn--compact" href="<?php echo html_escape($signup_url); ?>">Sign up</a>
				</div>
				<?php endif; ?>
				<?php if ( ! empty($notify_config)): ?>
				<?php $this->load->view('partials/notifications_bell'); ?>
				<?php else: ?>
				<button class="icon-btn" type="button" id="notifyBtn" aria-label="Notifications, no unread alerts">
					<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
						<path d="M6 8a6 6 0 1 1 12 0c0 7 3 8 3 8H3s3-1 3-8"/>
						<path d="M10 19a2 2 0 0 0 4 0"/>
					</svg>
				</button>
				<?php endif; ?>
				<button class="icon-btn hamburger" type="button" id="menuBtn" aria-label="Open menu" aria-controls="mobileMenu" aria-expanded="false">
					<span></span><span></span><span></span>
				</button>
			</div>
		</div>
	</header>

	<div class="drawer" id="mobileMenu" hidden>
		<div class="drawer__panel" role="dialog" aria-modal="true" aria-labelledby="menuTitle">
			<div class="drawer__head">
				<p id="menuTitle">Menu</p>
				<button class="icon-btn" type="button" id="menuClose" aria-label="Close menu">
					<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 6l12 12M18 6L6 18"/></svg>
				</button>
			</div>
			<nav class="drawer__nav" aria-label="Mobile">
				<?php $this->load->view('partials/public_nav'); ?>
				<?php if ( ! empty($auth_role)): ?>
					<a href="<?php echo html_escape($auth_role === 'admin' ? site_url('admin') : site_url('portal')); ?>">Dashboard</a>
					<a href="<?php echo html_escape($logout_url); ?>">Sign out</a>
				<?php else: ?>
					<a href="<?php echo html_escape($login_user); ?>">Sign in</a>
					<a href="<?php echo html_escape($signup_url); ?>">Sign up</a>
				<?php endif; ?>
			</nav>
			<a class="btn btn--primary btn--block" href="#monitor">View Live Status</a>
		</div>
	</div>

	<main id="main">
		<section class="hero" id="home">
			<div class="hero__copy reveal">
				<p class="eyebrow">Daguitan Bridge · Dulag, Leyte</p>
				<h1>Stay Informed. Stay Prepared. Stay Safe.</h1>
				<p class="lede">Real-time flood monitoring and early warning information for Daguitan Bridge, Dulag, Leyte.</p>
				<div class="hero__actions">
					<a class="btn btn--primary" href="#monitor">View Live Status</a>
					<a class="btn btn--ghost" href="#safety">Safety reminders</a>
				</div>
			</div>

			<article class="status-panel reveal<?php echo $reading_is_current ? '' : ' is-offline'; ?>" aria-labelledby="statusTitle">
				<div class="status-panel__wave" aria-hidden="true"></div>
				<p class="status-panel__kicker" id="statusTitle">Current Flood Status</p>
				<p class="status-badge status-badge--<?php echo $reading_is_current ? html_escape($warning_key) : 'unavailable'; ?>" id="heroStatusBadge">
					<span class="status-dot" aria-hidden="true"></span>
					<span id="heroStatusLabel"><?php echo $reading_is_current ? strtoupper(html_escape($m['warning_label'])) : 'NO LIVE DATA'; ?></span>
					<span class="sr-only" id="heroStatusSr"><?php echo $reading_is_current ? 'Warning level: ' . html_escape($m['warning_label']) : 'Live warning status cannot be confirmed because current sensor data is unavailable.'; ?></span>
				</p>
				<p class="status-panel__notice" id="heroGuidance"><?php echo $reading_is_current ? 'Current sensor data is available. Follow the displayed level and official MDRRMO guidance.' : 'Live status cannot be confirmed. The level below is the last saved reading and may not reflect current bridge conditions.'; ?></p>
				<div class="status-panel__grid">
					<div>
						<span class="meta">Water Level</span>
						<strong class="metric" id="heroWaterLevel" data-count="<?php echo html_escape($m['water_level_m']); ?>" data-suffix=" m">0.00 m</strong>
					</div>
					<div>
						<span class="meta">Trend</span>
						<strong id="heroTrend"><?php echo $trend_arrow; ?> <?php echo html_escape($m['trend_label']); ?></strong>
					</div>
					<div>
						<span class="status-panel__freshness-label">Sensor data received</span>
						<time id="heroUpdated" datetime="<?php echo html_escape($m['last_updated_iso']); ?>"><?php echo html_escape($m['last_updated']); ?></time>
					</div>
				</div>
				<div class="gauge gauge--<?php echo html_escape($warning_key); ?>" id="heroGauge" aria-hidden="true">
					<div class="gauge__fill" id="heroGaugeFill" style="--level: <?php echo (int) $gauge_pct; ?>%"></div>
				</div>
			</article>

			<div class="metric-grid metric-grid--inline hero__metrics" id="monitor">
				<article class="glass-card reveal">
					<div class="glass-card__icon" aria-hidden="true">
						<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M12 3s6 7 6 11a6 6 0 1 1-12 0c0-4 6-11 6-11z"/></svg>
					</div>
					<h3>Water Level</h3>
					<p class="metric" id="cardWater"><?php echo number_format($m['water_level_m'], 2); ?> m</p>
				</article>
				<article class="glass-card reveal">
					<div class="glass-card__icon" aria-hidden="true">
						<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M4 16l6-6 4 4 6-8"/><path d="M16 6h4v4"/></svg>
					</div>
					<h3>Water Trend</h3>
					<p class="metric" id="cardTrend"><?php echo $trend_arrow; ?> <?php echo html_escape($m['trend_label']); ?></p>
				</article>
				<article class="glass-card reveal">
					<div class="glass-card__icon" aria-hidden="true">
						<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><circle cx="12" cy="12" r="8"/><path d="M12 8v5l3 2"/></svg>
					</div>
					<h3>Rate of Rise</h3>
					<p class="metric" id="cardRate"><?php echo $rate_prefix . number_format($m['rate_cm_min'], 2); ?> cm/min</p>
				</article>
				<article class="glass-card reveal">
					<div class="glass-card__icon" aria-hidden="true">
						<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><circle cx="12" cy="12" r="8"/><path d="M12 8v5l3 2"/></svg>
					</div>
					<h3>Est. time-to-threshold</h3>
					<p class="metric" id="cardEtt"><?php echo html_escape($ett_label); ?></p>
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
							<p>Select a color to see its water-level range, possible impacts, and recommended actions.</p>
						</div>
					</div>
					<span class="warn-board__hint">
						<svg viewBox="0 0 20 20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M10 17a7 7 0 1 0 0-14 7 7 0 0 0 0 14Z"/><path d="M10 9v4m0-7h.01"/></svg>
						Choose a level for guidance
					</span>
				</div>
				<div class="warn-board__list" role="list" aria-label="Flood warning levels">
					<div class="warning-track__item<?php echo $warning_key === 'green' ? ' is-active' : ''; ?>" role="listitem" data-level="green">
						<button class="warning-track__button" type="button" data-warning-details="green" aria-expanded="false" aria-controls="warningDetails"<?php echo $warning_key === 'green' ? ' aria-current="true"' : ''; ?>>
							<span class="warn-board__spec">
								<span class="warning-chip warning-chip--green"><span aria-hidden="true">●</span> GREEN</span>
								<strong>Safe</strong>
								<span class="warn-board__current">Current level</span>
							</span>
							<span class="warn-board__status-group">
								<span class="warn-board__status">Below advisory level. Keep monitoring local conditions.</span>
								<span class="warn-board__action">See safety guidance <svg viewBox="0 0 16 16" width="14" height="14" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m6 3 5 5-5 5"/></svg></span>
							</span>
						</button>
					</div>
					<div class="warning-track__item<?php echo $warning_key === 'yellow' ? ' is-active' : ''; ?>" role="listitem" data-level="yellow">
						<button class="warning-track__button" type="button" data-warning-details="yellow" aria-expanded="false" aria-controls="warningDetails"<?php echo $warning_key === 'yellow' ? ' aria-current="true"' : ''; ?>>
							<span class="warn-board__spec">
								<span class="warning-chip warning-chip--yellow"><span aria-hidden="true">●</span> YELLOW</span>
								<strong>Monitor</strong>
								<span class="warn-board__current">Current level</span>
							</span>
							<span class="warn-board__status-group">
								<span class="warn-board__status">Water is in the caution range. Stay alert and follow local advisories.</span>
								<span class="warn-board__action">See safety guidance <svg viewBox="0 0 16 16" width="14" height="14" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m6 3 5 5-5 5"/></svg></span>
							</span>
						</button>
					</div>
					<div class="warning-track__item warning-track__item--critical<?php echo $warning_key === 'red' ? ' is-active' : ''; ?>" role="listitem" data-level="red">
						<button class="warning-track__button" type="button" data-warning-details="red" aria-expanded="false" aria-controls="warningDetails"<?php echo $warning_key === 'red' ? ' aria-current="true"' : ''; ?>>
							<span class="warn-board__spec">
								<span class="warning-chip warning-chip--red"><span aria-hidden="true">●</span> RED</span>
								<strong>Critical</strong>
								<span class="warn-board__current">Current level</span>
							</span>
							<span class="warn-board__status-group">
								<span class="warn-board__status">Critical level reached. Move away from the river and follow MDRRMO instructions.</span>
								<span class="warn-board__action">See safety guidance <svg viewBox="0 0 16 16" width="14" height="14" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m6 3 5 5-5 5"/></svg></span>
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
					<h3>Before flooding</h3>
					<p class="card-copy">Keep a go-bag, store drinking water, and agree on a household meeting point.</p>
				</article>
				<article class="glass-card reveal">
					<div class="glass-card__icon" aria-hidden="true">
						<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M12 9v4"/><path d="M12 17h.01"/><path d="M10.3 4.3L2.8 18a2 2 0 0 0 1.7 3h15a2 2 0 0 0 1.7-3L13.7 4.3a2 2 0 0 0-3.4 0z"/></svg>
					</div>
					<h3>Yellow advisory</h3>
					<p class="card-copy">Stay alert, avoid the riverbank, and prepare to move if water keeps rising.</p>
				</article>
				<article class="glass-card reveal">
					<div class="glass-card__icon" aria-hidden="true">
						<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M12 2v4M12 18v4M4.9 4.9l2.8 2.8M16.3 16.3l2.8 2.8M2 12h4M18 12h4M4.9 19.1l2.8-2.8M16.3 7.7l2.8-2.8"/></svg>
					</div>
					<h3>Red / critical</h3>
					<p class="card-copy">Follow MDRRMO instructions. Do not cross flowing water or wait on the bridge.</p>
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
				<p>Install the app for live levels and emergency notices. When the warning rises, be ready to act.</p>
				<ul class="install-features" aria-label="App features">
					<li><span aria-hidden="true">●</span> Live flood levels</li>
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
							<small>CURRENT FLOOD STATUS</small>
							<strong id="phoneStatus"><?php echo strtoupper(html_escape($m['warning_label'])); ?></strong>
							<span id="phoneMeta"><?php echo number_format($m['water_level_m'], 2); ?> m · <?php echo html_escape($m['trend_label']); ?></span>
						</div>
						<div class="phone__tiles">
							<span id="phoneWater"><?php echo number_format($m['water_level_m'], 2); ?> m</span><span id="phoneTrend"><?php echo $trend_arrow; ?> <?php echo html_escape($m['trend_label']); ?></span>
							<span id="phoneRate"><?php echo $rate_prefix . number_format($m['rate_cm_min'], 2); ?></span><span id="phoneEtt"><?php echo html_escape($ett_label); ?></span>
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
				<?php $this->load->view('partials/public_nav'); ?>
			</nav>
		</div>
		<div class="footer__bar">
			<div class="footer__bar-inner">
				<p>© <?php echo date('Y'); ?> Municipality of Dulag, Leyte. Developed for community flood awareness.</p>
				<p class="footer__credit">Designed and developed by J. Abina, E. Amor, and J. Lagunzad</p>
			</div>
		</div>
	</footer>

	<script>
		window.DAGUITAN = <?php echo json_encode(array(
			'monitor' => $m,
			'thresholds' => array('yellow' => (float) $yellow_m, 'red' => (float) $red_m),
			'weather' => $w,
			'announcement' => $a,
			'statusUrl' => $status_url,
			'weatherUrl' => site_url('api/weather'),
			'homeUrl' => isset($home_url) ? $home_url : site_url(),
			'pollMs' => 2000,
		), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
	</script>
	<script src="<?php echo html_escape($asset_url); ?>js/landing-weather.js?v=20261130-forecast-icons-v1"></script>
	<?php if (isset($auth_role) && $auth_role === 'user'): ?>
	<script src="<?php echo html_escape($asset_url); ?>js/monitor-alert-sound.js?v=20261023-alert-controls1"></script>
	<?php endif; ?>
	<script src="<?php echo html_escape($asset_url); ?>js/landing.js?v=20261201-warning-dialog-copy-v1"></script>
	<?php if ( ! empty($notify_config)): ?>
	<script>window.DAGUITAN_NOTIFY = <?php echo json_encode($notify_config, JSON_UNESCAPED_SLASHES); ?>;</script>
	<script src="<?php echo html_escape($asset_url); ?>js/notifications.js?v=20261201-ding-ding-v2"></script>
	<?php endif; ?>
	<script src="<?php echo html_escape($asset_url); ?>js/motion.js?v=20261112-motion"></script>
</body>
</html>
