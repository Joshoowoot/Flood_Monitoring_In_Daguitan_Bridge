<?php defined('BASEPATH') OR exit('No direct script access allowed');
$portal_url = isset($portal_url) ? $portal_url : site_url('portal');
$logout_url = isset($logout_url) ? $logout_url : site_url('auth/logout');
$monitor = isset($monitor) && is_array($monitor) ? $monitor : array();
$warning_level = isset($monitor['warning_level']) && in_array($monitor['warning_level'], array('green', 'yellow', 'red'), TRUE)
	? $monitor['warning_level']
	: '';
$selected_level = $warning_level !== '' ? $warning_level : 'green';
$warning_labels = array('green' => 'Alert Level 1 · Green Warning', 'yellow' => 'Alert Level 2 · Yellow Warning', 'red' => 'Alert Level 3 · Red Warning');
$warning_label = $warning_level !== '' ? $warning_labels[$warning_level] : 'Normal';
$sensor_label = isset($monitor['sensor_label']) ? $monitor['sensor_label'] : 'Status unavailable';
$last_updated = ! empty($monitor['last_updated']) ? $monitor['last_updated'] : 'Not available';
$status_url = isset($status_url) ? $status_url : site_url('api/status');
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
	<?php echo csrf_meta(); ?>
	<meta name="theme-color" content="#9b1224"><title><?php echo html_escape($page_title); ?> · Daguitan Flood Monitor</title>
	<link rel="icon" type="image/png" href="<?php echo html_escape($asset_url); ?>img/dulag-logo.png">
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400..900&amp;family=Manrope:wght@400..800&amp;display=optional">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/landing.css?v=20261205-system-language-v10">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/app.css?v=20261207-push-optin-v2">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/typography.css?v=20261127-font-pair-v1">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/responsive.css?v=20261205-language-fit-v1">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/system-theme.css?v=20261121-unified-system-v131">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/resident-shell.css?v=resident-shell-v25-language-sidebar-v1">
</head>
<body class="portal-page resident-portal help-page">
	<div class="gov-bar"><div class="gov-bar__inner"><span>Republic of the Philippines · Municipality of Dulag, Leyte</span><span>Municipal Disaster Risk Reduction and Management Office</span></div></div>
	<header class="topbar"><div class="topbar__inner"><?php $this->load->view('partials/resident_mobile_identity'); ?><div class="topbar__actions"><?php $this->load->view('partials/home_language_picker', array('picker_id' => 'ResidentHelp', 'picker_variant' => 'resident')); ?><?php $this->load->view('partials/notifications_bell'); ?><button class="resident-sidebar-toggle" type="button" id="residentSidebarToggle" aria-label="Open resident navigation" aria-controls="residentSidebar" aria-expanded="false"><span></span><span></span><span></span></button></div></div></header>
	<main id="main" class="resident-layout">
		<aside class="resident-sidebar" id="residentSidebar" aria-label="Resident portal navigation"><div class="resident-sidebar__profile"><a class="resident-sidebar__avatar-button" href="<?php echo html_escape(site_url('portal/profile#profilePictureCard')); ?>" aria-label="Change profile picture" title="Change profile picture"><img class="resident-sidebar__avatar" src="<?php echo html_escape(site_url('portal/profile-image')); ?>" alt=""></a><div><strong><?php echo html_escape($auth_name); ?></strong><span>Resident account</span></div></div><nav class="resident-sidebar__nav" aria-label="Resident portal"><a href="<?php echo html_escape($portal_url); ?>">Dashboard</a><a href="<?php echo site_url('portal/go-bag'); ?>">Go Bag</a><a href="<?php echo site_url('portal/evacuation-centers'); ?>">Evacuation Centers</a><a href="<?php echo site_url('portal/announcements'); ?>">Announcements</a><a href="<?php echo site_url('portal/reports'); ?>">Flood / Hazard Reports</a><a href="<?php echo site_url('portal/profile'); ?>">My Profile</a><a class="is-active" href="<?php echo site_url('portal/help'); ?>" aria-current="page">Help / How to Use</a></nav><div class="resident-sidebar__language"><?php $this->load->view('partials/home_language_picker', array('picker_id' => 'ResidentHelpSidebar', 'picker_variant' => 'resident')); ?></div><a class="resident-sidebar__signout" href="<?php echo html_escape($logout_url); ?>">Sign out</a></aside>
		<div class="resident-layout__content">
			<section class="hero help-page__hero">
				<div class="hero__copy">
					<p class="eyebrow">Resident guide</p>
					<h1>Help / How to Use</h1>
					<p class="lede">A practical guide to reading flood updates and getting your household ready. In an emergency, follow official instructions from MDRRMO and barangay officials.</p>
					<div class="help-page__hero-actions">
						<a class="btn btn--primary" href="<?php echo html_escape($portal_url); ?>">View live status</a>
						<a class="btn btn--ghost" href="<?php echo html_escape(site_url('portal/evacuation-centers')); ?>">Find evacuation centers</a>
					</div>
				</div>
			</section>

			<section class="help-steps" aria-label="How to use the resident portal">
				<header class="help-section-head">
					<div><p class="card-kicker">Portal basics</p><h2>Know what to do</h2></div>
					<p>Use these tools to stay informed and prepare before conditions change.</p>
				</header>
				<div class="help-grid">
					<article class="glass-card help-card">
						<span class="help-card__number" aria-hidden="true">01</span>
						<div><h3>Read the water level</h3><p>Check the current level, trend, and last update on the dashboard. A rising trend means conditions may be changing.</p></div>
						<a href="<?php echo html_escape($portal_url); ?>">Open dashboard <span aria-hidden="true">→</span></a>
					</article>
					<article class="glass-card help-card">
						<span class="help-card__number" aria-hidden="true">02</span>
						<div><h3>Know where to go</h3><p>View listed evacuation locations and directions. Follow the center assigned by barangay officials if it differs.</p></div>
						<a href="<?php echo html_escape(site_url('portal/evacuation-centers')); ?>">View evacuation centers <span aria-hidden="true">→</span></a>
					</article>
					<article class="glass-card help-card">
						<span class="help-card__number" aria-hidden="true">03</span>
						<div><h3>Prepare your Go Bag</h3><p>Use the checklist to track essential supplies, documents, medicines, water, and other household needs.</p></div>
						<a href="<?php echo html_escape(site_url('portal/go-bag')); ?>">Open Go Bag checklist <span aria-hidden="true">→</span></a>
					</article>
					<article class="glass-card help-card">
						<span class="help-card__number" aria-hidden="true">04</span>
						<div><h3>Follow official advisories</h3><p>Use announcements for official notices. Do not rely on forwarded or unverified emergency information.</p></div>
						<a href="<?php echo html_escape(site_url('portal/announcements')); ?>">Read announcements <span aria-hidden="true">→</span></a>
					</article>
				</div>
			</section>

			<section class="help-action-guide" aria-labelledby="helpActionTitle" data-status-url="<?php echo html_escape($status_url); ?>" data-current-level="<?php echo html_escape($warning_level); ?>">
				<header class="help-section-head help-action-guide__head">
					<div><p class="card-kicker">Flood response guide</p><h2 id="helpActionTitle">What to do at each warning level</h2></div>
					<p>Start with the latest monitor status, then follow instructions from MDRRMO and your barangay.</p>
				</header>
				<div class="help-current-status" data-level="<?php echo html_escape($warning_level !== '' ? $warning_level : 'unavailable'); ?>">
					<div class="help-current-status__copy">
						<span class="help-current-status__label">Most recent monitor level</span>
						<strong id="helpCurrentLevel"><?php echo html_escape($warning_label); ?></strong>
						<span id="helpSensorStatus">Sensor: <?php echo html_escape($sensor_label); ?></span>
					</div>
					<div class="help-current-status__meta">
						<span>Last update</span>
						<strong id="helpLastUpdated"><?php echo html_escape($last_updated); ?></strong>
					</div>
					<button class="btn btn--ghost" id="helpRefreshStatus" type="button">Refresh status</button>
					<p class="help-current-status__notice" id="helpStatusMessage" role="status" aria-live="polite"><?php echo $warning_level !== '' ? 'This is the most recent status available when this page loaded.' : 'The latest warning level is unavailable. Refresh the status or check official announcements.'; ?></p>
				</div>
				<p class="help-action-guide__disclaimer">Monitor readings are for awareness and do not replace official evacuation orders. If readings are unavailable or delayed, use official announcements and contact local officials for guidance.</p>
				<div class="help-level-tabs" role="tablist" aria-label="Select a flood warning level">
					<button class="help-level-tab" id="helpTabGreen" type="button" role="tab" aria-controls="helpPanelGreen" aria-selected="<?php echo $selected_level === 'green' ? 'true' : 'false'; ?>" tabindex="<?php echo $selected_level === 'green' ? '0' : '-1'; ?>" data-level="green">Alert Level 1 · Green</button>
					<button class="help-level-tab" id="helpTabYellow" type="button" role="tab" aria-controls="helpPanelYellow" aria-selected="<?php echo $selected_level === 'yellow' ? 'true' : 'false'; ?>" tabindex="<?php echo $selected_level === 'yellow' ? '0' : '-1'; ?>" data-level="yellow">Alert Level 2 · Yellow</button>
					<button class="help-level-tab" id="helpTabRed" type="button" role="tab" aria-controls="helpPanelRed" aria-selected="<?php echo $selected_level === 'red' ? 'true' : 'false'; ?>" tabindex="<?php echo $selected_level === 'red' ? '0' : '-1'; ?>" data-level="red">Alert Level 3 · Red</button>
				</div>
				<div class="help-level-panel" id="helpPanelGreen" role="tabpanel" aria-labelledby="helpTabGreen" data-level-panel="green" <?php echo $selected_level === 'green' ? '' : 'hidden'; ?>>
					<p class="help-level-panel__eyebrow">Alert Level 1 · Green Warning</p>
					<h3>Preparedness and monitoring are required</h3>
					<ul><li>Monitor the dashboard and official announcements regularly.</li><li>Barangay announcements should be made through loudspeakers.</li><li>Keep your Go Bag, essential medicines, documents, and evacuation route ready.</li></ul>
				</div>
				<div class="help-level-panel" id="helpPanelYellow" role="tabpanel" aria-labelledby="helpTabYellow" data-level-panel="yellow" <?php echo $selected_level === 'yellow' ? '' : 'hidden'; ?>>
					<p class="help-level-panel__eyebrow">Alert Level 2 · Yellow Warning</p>
					<h3>Pre-emptive evacuation is required in flood-prone areas</h3>
					<ul><li>Households in flood-prone areas should evacuate pre-emptively.</li><li>Barangay announcements should be made through loudspeakers.</li><li>Follow evacuation routes and instructions from authorized local officials.</li></ul>
				</div>
				<div class="help-level-panel" id="helpPanelRed" role="tabpanel" aria-labelledby="helpTabRed" data-level-panel="red" <?php echo $selected_level === 'red' ? '' : 'hidden'; ?>>
					<p class="help-level-panel__eyebrow">Alert Level 3 · Red Warning</p>
					<h3>Follow official instructions immediately</h3>
					<ul><li>Forced evacuation is under the direction of authorized local authorities.</li><li>The two-minute warning siren protocol requires MDRRMO approval before any automatic activation.</li><li>Do not walk, drive, or ride through floodwater; follow the evacuation route directed by officials.</li></ul>
				</div>
				<div class="help-guide-links">
					<a href="<?php echo html_escape(site_url('portal/announcements')); ?>">Official announcements <span aria-hidden="true">→</span></a>
					<a href="<?php echo html_escape(site_url('portal/evacuation-centers')); ?>">Evacuation centers <span aria-hidden="true">→</span></a>
					<a href="<?php echo html_escape(site_url('portal/go-bag')); ?>">Go Bag checklist <span aria-hidden="true">→</span></a>
					<button class="help-guide-links__print" id="helpPrint" type="button">Print this guide</button>
				</div>
			</section>
		</div>
	</main>
	<div class="resident-sidebar-backdrop" id="residentSidebarBackdrop" hidden></div>
	<nav class="bottom-nav" aria-label="Help quick navigation">
		<a href="<?php echo html_escape($portal_url); ?>">
			<svg viewBox="0 0 24 24" aria-hidden="true" fill="none"><path d="m3 10 9-7 9 7"/><path d="M5.5 9v11h13V9M9.5 20v-6h5v6"/></svg>
			<span>Dashboard</span>
		</a>
		<a href="<?php echo site_url('portal/reports'); ?>">
			<svg viewBox="0 0 24 24" aria-hidden="true" fill="none"><path d="M12 3 2.8 19h18.4L12 3Z"/><path d="M12 9v4M12 16h.01"/></svg>
			<span>Reports</span>
		</a>
		<a href="<?php echo site_url('portal/evacuation-centers'); ?>">
			<svg viewBox="0 0 24 24" aria-hidden="true" fill="none"><path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg>
			<span>Centers</span>
		</a>
		<a href="<?php echo site_url('portal/help'); ?>" class="is-active" aria-current="page">
			<svg viewBox="0 0 24 24" aria-hidden="true" fill="none"><circle cx="12" cy="12" r="9"/><path d="M9.8 9a2.3 2.3 0 1 1 3.5 2c-.9.5-1.3 1.1-1.3 2"/><path d="M12 16h.01"/></svg>
			<span>Help</span>
		</a>
	</nav>
	<script>window.DAGUITAN_NOTIFY = <?php echo json_encode($notify_config, JSON_UNESCAPED_SLASHES); ?>;</script>
	<script src="<?php echo html_escape($asset_url); ?>js/notifications.js?v=20261207-push-optin-v2"></script>
	<script src="<?php echo html_escape($asset_url); ?>js/resident-sidebar.js?v=20261121-remove-sidebar-close-v123"></script>
	<script src="<?php echo html_escape($asset_url); ?>js/resident-mobile.js?v=20261007-mobile-plus2"></script>
	<script src="<?php echo html_escape($asset_url); ?>js/help-guide.js?v=cm-alert-levels-v1"></script>
	<script src="<?php echo html_escape($asset_url); ?>js/home-language.js?v=20261207-announcement-image-size-v1"></script>
	<script src="<?php echo html_escape($asset_url); ?>js/motion.js?v=20261112-motion"></script>
</body>
</html>
