<?php defined('BASEPATH') OR exit('No direct script access allowed');
$section = isset($admin_section) ? $admin_section : 'dashboard';
$admin_login_notice = $this->session->flashdata('admin_login_notice');
$cloud_notice = $this->input->get('cloud_notice');
$cloud_notice_type = $this->input->get('cloud_notice_type');
if (is_string($cloud_notice) && trim($cloud_notice) !== ''
	&& is_string($cloud_notice_type) && in_array($cloud_notice_type, array('success', 'error', 'warning', 'info'), TRUE))
{
	$sync_notice = $cloud_notice;
	$sync_notice_type = $cloud_notice_type;
}
else
{
	$sync_notice_type = $this->session->flashdata('sync_notice_type');
}
$sync_notice_type = in_array($sync_notice_type, array('success', 'error', 'warning', 'info'), TRUE)
	? $sync_notice_type
	: 'info';
$nav_groups = array(
	'Overview' => array('dashboard', 'live', 'analytics', 'history'),
	'Operations' => array('alerts', 'announcements', 'community_reports', 'evacuation', 'hazards', 'sms', 'sensors'),
	'Administration' => array('residents', 'family_plans', 'reports', 'settings'),
);
function admin_nav_icon($key) {
	$icons = array(
		'dashboard' => '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="8" height="8" rx="1.5"/><rect x="13" y="3" width="8" height="5" rx="1.5"/><rect x="13" y="10" width="8" height="11" rx="1.5"/><rect x="3" y="13" width="8" height="8" rx="1.5"/></svg>',
		'live' => '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M5 12.5a7 7 0 0 1 14 0"/><path d="M12 16v3"/><circle cx="12" cy="12.5" r="1.2" fill="currentColor" stroke="none"/></svg>',
		'analytics' => '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 19V5M4 19h17"/><path d="m7 15 4-4 3 2 5-6"/><path d="M16 7h3v3"/></svg>',
		'history' => '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="8"/><path d="M12 8v4l3 2"/></svg>',
		'alerts' => '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M6 8a6 6 0 1 1 12 0c0 7 3 8 3 8H3s3-1 3-8"/><path d="M10 19a2 2 0 0 0 4 0"/></svg>',
		'sensors' => '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 3v3"/><path d="M6 8a6 6 0 1 0 12 0"/><path d="M4 20h16"/></svg>',
		'announcements' => '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 10v4"/><path d="M7 8v8"/><path d="M10 6v12"/><path d="M13 9v6"/><path d="M16 7v10"/><path d="M19 10v4"/></svg>',
		'evacuation' => '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 21s7-6.2 7-12a7 7 0 1 0-14 0c0 5.8 7 12 7 12z"/><circle cx="12" cy="9" r="2.2"/></svg>',
		'hazards' => '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 3 2.8 20h18.4L12 3z"/><path d="M12 9v5"/><circle cx="12" cy="17" r=".7" fill="currentColor" stroke="none"/></svg>',
		'community_reports' => '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 5.5A2.5 2.5 0 0 1 6.5 3h11A2.5 2.5 0 0 1 20 5.5v7a2.5 2.5 0 0 1-2.5 2.5H10l-5 4v-4.5a2.5 2.5 0 0 1-1-2z"/><path d="M8 8h8M8 11h5"/></svg>',
		'sms' => '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 5.5A2.5 2.5 0 0 1 6.5 3h11A2.5 2.5 0 0 1 20 5.5v8a2.5 2.5 0 0 1-2.5 2.5H10l-5 4v-5.5a2.5 2.5 0 0 1-1-2z"/><path d="M8 8h8M8 11h5"/></svg>',
		'residents' => '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="8" r="3.2"/><path d="M5 19c1.4-3.2 3.8-4.8 7-4.8s5.6 1.6 7 4.8"/></svg>',
		'family_plans' => '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v16H6.5A2.5 2.5 0 0 0 4 21z"/><path d="M4 5.5v13A2.5 2.5 0 0 1 6.5 16H20"/><path d="M9 8h7M9 11h5"/></svg>',
		'reports' => '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M6 4h9l3 3v13H6z"/><path d="M9 13h6M9 17h4"/></svg>',
		'settings' => '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="3"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>',
	);
	return isset($icons[$key]) ? $icons[$key] : $icons['dashboard'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
	<?php echo csrf_meta(); ?>
	<meta name="theme-color" content="#6e0d1a">
	<meta name="robots" content="noindex,nofollow">
	<title><?php echo html_escape($page_title); ?> · MDRRMO Admin Portal</title>
	<link rel="icon" type="image/png" href="<?php echo html_escape($asset_url); ?>img/dulag-logo.png">
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400..900&amp;family=Manrope:wght@400..800&amp;display=optional">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/landing.css?v=20261205-system-language-v10">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/app.css?v=20261207-push-optin-v2">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/admin-portal.css?v=20261210-sync-button-layout-v5">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/system-theme.css?v=20261121-unified-system-v131">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/typography.css?v=20261127-font-pair-v1">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/responsive.css?v=20261205-language-fit-v1">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/admin-shell.css?v=20261126-shell-v1">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/admin-dashboard-cards.css?v=20261126-dashboard-cards-v2">
	<?php if (in_array($section, array('dashboard', 'analytics'), TRUE)): ?>
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/admin-analytics.css?v=20261210-water-trend">
	<?php endif; ?>
	<?php if ($section === 'live'): ?>
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/admin-live.css?v=20261203-live-layout-v1">
	<?php endif; ?>
</head>
<body class="admin-portal">
	<div class="admin-layout">
		<aside class="admin-sidebar" id="adminSidebar" aria-label="Admin navigation">
			<div class="admin-sidebar__head">
				<a class="admin-sidebar__brand" href="<?php echo site_url('admin'); ?>">
					<img src="<?php echo html_escape($asset_url); ?>img/dulag-logo.png" alt="" width="44" height="44">
					<div>
						<strong>Daguitan Monitor</strong>
						<span>MDRRMO Admin Portal</span>
					</div>
				</a>
			</div>

			<div class="admin-sidebar__scroll">
				<?php foreach ($nav_groups as $group_label => $keys): ?>
					<p class="admin-nav__group"><?php echo html_escape($group_label); ?></p>
					<nav class="admin-nav" aria-label="<?php echo html_escape($group_label); ?>">
						<?php foreach ($keys as $key): ?>
							<?php if ( ! isset($admin_nav[$key])) continue;
							$item = $admin_nav[$key]; ?>
							<a class="admin-nav__link<?php echo $section === $key ? ' is-active' : ''; ?>" href="<?php echo site_url($item['href']); ?>">
								<span class="admin-nav__icon"><?php echo admin_nav_icon($key); ?></span>
								<span class="admin-nav__text"><?php echo html_escape($item['label']); ?></span>
								<?php if ($key === 'alerts' && ! empty($portal_stats['active_alerts'])): ?>
									<span class="admin-nav__badge"><?php echo (int) $portal_stats['active_alerts']; ?></span>
								<?php elseif ($key === 'sensors' && isset($portal_stats['sensor_online']) && ! $portal_stats['sensor_online']): ?>
									<span class="admin-nav__badge admin-nav__badge--warn" title="Sensor offline">!</span>
								<?php elseif ($key === 'residents' && ! empty($portal_stats['residents'])): ?>
									<span class="admin-nav__badge admin-nav__badge--muted"><?php echo (int) $portal_stats['residents']; ?></span>
								<?php endif; ?>
							</a>
						<?php endforeach; ?>
					</nav>
				<?php endforeach; ?>
			</div>

			<div class="admin-sidebar__foot">
				<a class="admin-nav__link admin-nav__link--logout" href="<?php echo html_escape($logout_url); ?>">
					<span class="admin-nav__icon"><svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M10 17l5-5-5-5"/><path d="M15 12H4"/><path d="M19 4v16"/></svg></span>
					<span class="admin-nav__text">Logout</span>
				</a>
				<p class="admin-sidebar__gov">Republic of the Philippines · Dulag, Leyte</p>
			</div>
		</aside>

		<div class="admin-backdrop" id="adminBackdrop" hidden></div>

		<div class="admin-stage">
			<header class="admin-header">
				<div class="admin-header__left">
					<button class="admin-header__menu" type="button" id="adminNavToggle" aria-expanded="false" aria-controls="adminSidebar" aria-label="Open menu">
						<span></span><span></span><span></span>
					</button>
					<div>
						<p class="admin-kicker"><span>Daguitan Bridge</span><span class="admin-header__crumb-separator" aria-hidden="true">/</span><span>MDRRMO Dulag</span></p>
						<h1><?php echo html_escape($page_heading); ?></h1>
					</div>
				</div>
				<div class="admin-header__actions">
					<?php $this->load->view('partials/notifications_bell'); ?>
					<a class="btn btn--ghost btn--compact admin-header__public" href="<?php echo html_escape($public_url); ?>">
						<svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/></svg>
						<span>Public site</span>
					</a>
				</div>
			</header>

			<div class="admin-main">
				<?php if ( ! empty($page_lede)): ?>
					<p class="admin-lede"><?php echo html_escape($page_lede); ?></p>
				<?php endif; ?>

				<?php if ( ! empty($sync_notice)): ?>
					<div class="admin-notice admin-notice--<?php echo html_escape($sync_notice_type); ?>"
						role="<?php echo $sync_notice_type === 'error' ? 'alert' : 'status'; ?>"
						aria-live="<?php echo $sync_notice_type === 'error' ? 'assertive' : 'polite'; ?>"
						aria-atomic="true" data-admin-notice data-admin-notice-persistent data-admin-notice-scroll>
						<span class="admin-notice__icon" aria-hidden="true">
							<?php if ($sync_notice_type === 'success'): ?>
								<svg viewBox="0 0 24 24" fill="none"><path d="m5 12 4.5 4.5L19 7" /></svg>
							<?php elseif ($sync_notice_type === 'error'): ?>
								<svg viewBox="0 0 24 24" fill="none"><path d="M12 8v5m0 3h.01M10.3 3.9 2.8 17a2 2 0 0 0 1.7 3h15a2 2 0 0 0 1.7-3l-7.5-13a2 2 0 0 0-3.4-.1Z" /></svg>
							<?php elseif ($sync_notice_type === 'warning'): ?>
								<svg viewBox="0 0 24 24" fill="none"><path d="M12 8v5m0 3h.01M10.3 3.9 2.8 17a2 2 0 0 0 1.7 3h15a2 2 0 0 0 1.7-3l-7.5-13a2 2 0 0 0-3.4-.1Z" /></svg>
							<?php else: ?>
								<svg viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="9" /><path d="M12 11v5m0-8h.01" /></svg>
							<?php endif; ?>
						</span>
						<div class="admin-notice__content">
							<strong><?php echo $sync_notice_type === 'success' ? 'Success' : ($sync_notice_type === 'error' ? 'Action failed' : ($sync_notice_type === 'warning' ? 'Partial success' : 'Information')); ?></strong>
							<p><?php echo html_escape($sync_notice); ?></p>
						</div>
						<button class="admin-notice__dismiss" type="button" aria-label="Dismiss notice" data-admin-notice-dismiss>
							<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18" /></svg>
						</button>
					</div>
				<?php endif; ?>

				<?php if ( ! empty($admin_login_notice)): ?>
					<div class="admin-notice admin-notice--success" role="status" aria-live="polite" aria-atomic="true" data-admin-notice>
						<span class="admin-notice__icon" aria-hidden="true">
							<svg viewBox="0 0 24 24" fill="none"><path d="m5 12 4.5 4.5L19 7" /></svg>
						</span>
						<div class="admin-notice__content">
							<strong>Signed in</strong>
							<p><?php echo html_escape($admin_login_notice); ?></p>
						</div>
						<button class="admin-notice__dismiss" type="button" aria-label="Dismiss notice" data-admin-notice-dismiss>
							<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18" /></svg>
						</button>
					</div>
				<?php endif; ?>

				<div class="admin-content">
					<?php $this->load->view('dash/admin/pages/' . $section); ?>
				</div>
			</div>
		</div>
	</div>

	<script>
		window.DAGUITAN_ADMIN = <?php
		$admin_js = array(
			'statusUrl'  => isset($status_url) ? $status_url : '',
			'weatherUrl' => site_url('api/weather'),
			'pollMs'     => 5000,
			'thresholds' => isset($thresholds) ? $thresholds : array('green' => 13.44, 'yellow' => 24.12, 'red' => 35.26),
		);
		if (isset($chart))
		{
			$admin_js['chart'] = $chart;
		}
		if (isset($live_summaries))
		{
			$admin_js['liveSummaries'] = $live_summaries;
		}
		if (isset($history_chart))
		{
			$admin_js['historyChart'] = $history_chart;
		}
		if (isset($analytics_data))
		{
			$admin_js['analytics'] = $analytics_data;
		}
		echo json_encode($admin_js, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
		?>;
	</script>
	<script src="<?php echo html_escape($asset_url); ?>js/admin-portal.js?v=20261211-cloud-action-banner-v2"></script>
	<?php if (in_array($section, array('dashboard', 'analytics'), TRUE)): ?>
	<script src="<?php echo html_escape($asset_url); ?>js/admin-analytics.js?v=20261210-water-trend"></script>
	<?php endif; ?>
	<?php if ($section === 'community_reports'): ?>
	<script src="<?php echo html_escape($asset_url); ?>js/admin-community-reports.js?v=20261201-report-trend-v1"></script>
	<?php endif; ?>
	<?php if ( ! empty($notify_config)): ?>
	<script>
		window.DAGUITAN_NOTIFY = <?php echo json_encode($notify_config, JSON_UNESCAPED_SLASHES); ?>;
	</script>
	<script src="<?php echo html_escape($asset_url); ?>js/notifications.js?v=20261207-push-optin-v2"></script>
	<?php endif; ?>
	<script src="<?php echo html_escape($asset_url); ?>js/home-language.js?v=20261210-branch-merge-v1"></script>
	<script src="<?php echo html_escape($asset_url); ?>js/motion.js?v=20261112-motion"></script>
</body>
</html>
