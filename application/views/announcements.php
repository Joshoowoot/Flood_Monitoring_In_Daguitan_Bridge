<?php defined('BASEPATH') OR exit('No direct script access allowed');
$m = $monitor;
$w = $weather;
$a = $announcement;
$facebook_page_url = 'https://www.facebook.com/106150564177638';
$list = (isset($announcements) && is_array($announcements)) ? $announcements : array();
$announcement_count = count($list);
$warning_key = $m['warning_level'];
$wx_theme = isset($w['theme']) ? (string) $w['theme'] : 'cloudy';
if ( ! preg_match('/^[a-z]+(-[a-z]+)?$/', $wx_theme))
{
	$wx_theme = 'cloudy';
}

$level_label = function ($level) {
	if ($level === 'red')
	{
		return 'Emergency';
	}
	if ($level === 'yellow')
	{
		return 'Advisory';
	}
	return 'Information';
};

$featured_level = isset($a['level']) ? $a['level'] : 'info';
if ($featured_level !== 'red' && $featured_level !== 'yellow')
{
	$featured_level = 'info';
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
	<meta name="description" content="MDRRMO Dulag announcements, flood advisories, and emergency notices for Daguitan Bridge.">
	<title><?php echo html_escape($page_title); ?> · Dulag, Leyte</title>
	<link rel="manifest" href="<?php echo html_escape($base_url); ?>manifest.webmanifest">
	<link rel="icon" type="image/png" href="<?php echo html_escape($asset_url); ?>img/dulag-logo.png">
	<link rel="apple-touch-icon" href="<?php echo html_escape($asset_url); ?>icons/pwa-icon-192.png">
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400..900&amp;family=Manrope:wght@400..800&amp;display=optional">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/landing.css?v=20261201-public-footer-team-v1">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/landing-weather.css?v=20261130-public-backdrop-v1">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/app.css?v=20261121-remove-sidebar-close-v123">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/public-theme.css?v=20261130-fullwidth-glass-v4">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/system-theme.css?v=20261121-unified-system-v136-all-public-pages">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/announcements.css?v=20261204-resident-announcements-ux-v1">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/typography.css?v=20261127-font-pair-v1">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/responsive.css?v=20261129-hide-public-bottom-nav-v1">
	<?php if ( ! empty($resident_portal) ) : ?>
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/resident-shell.css?v=resident-shell-v22">
	<?php endif; ?>
</head>
<body class="landing-page landing-home announce-page<?php echo ! empty($resident_portal) ? ' portal-page resident-portal' : ''; ?>">

	<div class="gov-bar">
		<div class="gov-bar__inner">
			<span>Republic of the Philippines · Municipality of Dulag, Leyte</span>
			<span>Municipal Disaster Risk Reduction and Management Office</span>
		</div>
	</div>

	<div class="wx-scene" id="wxScene" data-theme="<?php echo html_escape($wx_theme); ?>" aria-hidden="true">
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
		<div class="wx-fog"></div>
		<div class="wx-ground"></div>
		<svg class="wx-river" viewBox="0 0 1440 200" preserveAspectRatio="none" aria-hidden="true">
			<path class="wx-river__wave wx-river__wave--1" d="M0,120 C240,90 480,150 720,110 S1200,80 1440,120 L1440,200 L0,200 Z"/>
			<path class="wx-river__wave wx-river__wave--2" d="M0,140 C360,160 720,100 1080,130 S1320,150 1440,135 L1440,200 L0,200 Z"/>
		</svg>
	</div>

	<header class="topbar" id="topbar">
		<div class="topbar__inner">
			<?php if (empty($resident_portal)): ?>
			<a class="brand" href="<?php echo html_escape(isset($home_url) ? $home_url : site_url()); ?>" aria-label="Daguitan Flood Monitor home">
				<span class="brand__mark" aria-hidden="true">
					<img class="brand__logo" src="<?php echo html_escape($asset_url); ?>img/dulag-logo.png" alt="" width="40" height="40">
				</span>
				<span class="brand__text">
					<span class="brand__name brand__name--desktop">DAGUITAN FLOOD MONITOR</span>
					<span class="brand__name brand__name--mobile">Daguitan Monitor</span>
				</span>
			</a>
			<?php endif; ?>

			<?php if ( ! empty($resident_portal)): ?>
			<?php $this->load->view('partials/resident_mobile_identity'); ?>
			<?php endif; ?>

			<nav class="nav-desktop" aria-label="Primary">
				<?php $this->load->view('partials/public_nav'); ?>
			</nav>

			<div class="topbar__actions">
				<?php if ( ! empty($auth_role) && empty($resident_portal)): ?>
					<a class="btn btn--ghost btn--compact" href="<?php echo html_escape($auth_role === 'admin' ? site_url('admin') : site_url('portal')); ?>"><?php echo html_escape($auth_name); ?></a>
					<a class="btn btn--primary btn--compact" href="<?php echo html_escape($logout_url); ?>">Sign out</a>
				<?php elseif (empty($auth_role)): ?>
				<div class="access-btns" role="group" aria-label="Resident access">
					<a class="btn btn--ghost btn--compact" href="<?php echo html_escape($login_user); ?>">Sign in</a>
					<a class="btn btn--primary btn--compact" href="<?php echo html_escape($signup_url); ?>">Sign up</a>
				</div>
				<?php endif; ?>
				<?php if ( ! empty($resident_portal)): ?>
				<?php $this->load->view('partials/notifications_bell'); ?>
				<?php else: ?>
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
				<?php endif; ?>
				<?php if ( ! empty($resident_portal)): ?>
				<button class="resident-sidebar-toggle" type="button" id="residentSidebarToggle" aria-label="Open resident navigation" aria-controls="residentSidebar" aria-expanded="false">
					<span></span><span></span><span></span>
				</button>
				<?php else: ?>
				<button class="icon-btn hamburger" type="button" id="menuBtn" aria-label="Open menu" aria-controls="mobileMenu" aria-expanded="false">
					<span></span><span></span><span></span>
				</button>
				<?php endif; ?>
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
			<a class="btn btn--primary btn--block" href="<?php echo html_escape(isset($home_url) ? $home_url : site_url()); ?>#monitor">View live status</a>
		</div>
	</div>

	<main id="main"<?php echo ! empty($resident_portal) ? ' class="resident-layout"' : ''; ?>>
		<?php if ( ! empty($resident_portal)): ?>
		<aside class="resident-sidebar" id="residentSidebar" aria-label="Resident portal navigation">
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
				<a href="<?php echo html_escape($home_url); ?>">Dashboard</a>
				<a href="<?php echo html_escape(site_url('portal/go-bag')); ?>">Go Bag</a>
				<a href="<?php echo html_escape(site_url('portal/evacuation-centers')); ?>">Evacuation Centers</a>
				<a class="is-active" href="<?php echo html_escape($announcements_url); ?>" aria-current="page">Announcements</a>
				<a href="<?php echo html_escape(site_url('portal/reports')); ?>">Flood / Hazard Reports</a>
				<a href="<?php echo html_escape(site_url('portal/profile')); ?>">My Profile</a>
				<a href="<?php echo html_escape(site_url('portal/help')); ?>">Help / How to Use</a>
			</nav>
			<a class="resident-sidebar__signout" href="<?php echo html_escape($logout_url); ?>">Sign out</a>
		</aside>
		<div class="resident-layout__content">
		<?php endif; ?>
		<section class="hero announce-hero" id="home">
			<div class="hero__copy reveal">
				<p class="eyebrow">MDRRMO Dulag · Public notices</p>
				<h1>Announcements and flood advisories</h1>
				<p class="lede">Official notices for residents near Daguitan Bridge. Check live river status, then follow MDRRMO guidance when an advisory is active.</p>
				<div class="hero__actions">
					<a class="btn btn--primary" href="<?php echo html_escape(isset($home_url) ? $home_url : site_url()); ?>#monitor">View live status</a>
					<a class="btn btn--ghost" href="#notices">Browse notices</a>
					<a class="btn btn--ghost" href="<?php echo html_escape($facebook_page_url); ?>" target="_blank" rel="noopener noreferrer">Follow on Facebook</a>
				</div>
			</div>
		</section>

		<?php if (empty($resident_portal)): ?>
		<section class="section section--tight public-live-advisory" id="live-advisory"<?php echo empty($a['active']) || ! isset($a['level']) || $a['level'] !== 'red' ? ' hidden' : ''; ?>>
			<article class="glass-card announce-card announce-card--red is-active" aria-labelledby="publicLiveAdvisoryTitle">
				<div class="announce-card__head">
					<div>
						<p class="card-kicker">Active emergency advisory</p>
						<h2 id="publicLiveAdvisoryTitle">Follow official instructions</h2>
					</div>
					<span class="pill">Emergency</span>
				</div>
				<div id="announceBody">
					<p class="status-badge status-badge--red"><?php echo html_escape($a['title']); ?></p>
					<p class="announce-live-scope" id="announceScope"><?php echo ! empty($a['barangay']) ? 'For Barangay ' . html_escape($a['barangay']) : 'Municipality-wide notice'; ?></p>
					<p class="live-advisory__copy" id="announceCopy"><?php echo nl2br(html_escape($a['body'])); ?></p>
					<button class="live-advisory__toggle" type="button" data-toggle-announcement aria-controls="announceCopy" aria-expanded="false" hidden>Read full advisory</button>
				</div>
				<p class="issuer"><?php echo html_escape(isset($a['issuer']) ? $a['issuer'] : 'MDRRMO Dulag'); ?></p>
			</article>
		</section>
		<?php endif; ?>

		<?php if ( ! empty($resident_portal)): ?>
		<section class="section section--tight" id="live-advisory">
			<article class="glass-card announce-card reveal announce-card--<?php echo html_escape($featured_level); ?><?php echo ! empty($a['active']) ? ' is-active' : ''; ?>" aria-labelledby="announceTitle">
				<div class="announce-card__head">
					<div>
						<p class="card-kicker">Live advisory</p>
						<h2 id="announceTitle">Current notice</h2>
					</div>
					<span class="pill" id="announcePill"><?php echo ! empty($a['active']) ? 'Active' : 'Quiet'; ?></span>
				</div>
				<div id="announceBody" class="live-advisory__body">
					<?php if ( ! empty($a['active'])): ?>
						<p class="status-badge status-badge--<?php echo html_escape($featured_level === 'info' ? 'yellow' : $featured_level); ?>"><?php echo html_escape($a['title']); ?></p>
					<?php else: ?>
						<p class="announce-card__empty"><?php echo html_escape($a['title']); ?></p>
					<?php endif; ?>
					<p class="announce-live-scope" id="announceScope"><?php echo ! empty($a['barangay']) ? 'For Barangay ' . html_escape($a['barangay']) : 'Municipality-wide notice'; ?></p>
					<p class="live-advisory__copy" id="announceCopy"><?php echo nl2br(html_escape($a['body'])); ?></p>
					<button class="live-advisory__toggle" type="button" data-toggle-announcement aria-controls="announceCopy" aria-expanded="false" hidden>Read full advisory</button>
				</div>
				<p class="issuer"><?php echo html_escape(isset($a['issuer']) ? $a['issuer'] : 'MDRRMO Dulag'); ?></p>
			</article>
		</section>
		<?php endif; ?>

		<section class="section" id="notices">
			<header class="section__head reveal">
				<h2>Published announcements</h2>
				<p><?php echo ! empty($resident_portal) ? 'Barangay-specific notices for your area appear first, along with every municipality-wide advisory.' : 'Municipality-wide advisories posted by MDRRMO Dulag for residents.'; ?></p>
				<?php if ($announcement_count > 0 && empty($resident_portal)): ?>
					<span class="announce-count" aria-label="<?php echo $announcement_count; ?> published <?php echo $announcement_count === 1 ? 'notice' : 'notices'; ?>">
						<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M6 3.75h8l4 4v12.5H6z"/><path d="M14 3.75v4h4M9 12h6M9 15.5h6"/></svg>
						<strong><?php echo $announcement_count; ?></strong>
						<span><?php echo $announcement_count === 1 ? 'notice' : 'notices'; ?></span>
					</span>
				<?php endif; ?>
			</header>

			<?php if ( ! empty($list)): ?>
				<div class="notice-controls" aria-label="Announcement search and filters">
					<label class="notice-search">
						<span class="sr-only">Search announcements</span>
						<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="10.8" cy="10.8" r="6.8"></circle><path d="m16 16 5 5"></path></svg>
						<input type="search" id="announcementSearch" placeholder="Search notices" autocomplete="off">
					</label>
					<div class="notice-filters" role="group" aria-label="Filter announcements by severity">
						<button type="button" class="notice-filter is-active" data-notice-filter="all" aria-pressed="true">
							<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h6v6h-6z"/></svg>
							All
						</button>
						<button type="button" class="notice-filter" data-notice-filter="red" aria-pressed="false">
							<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="m12 3 10 18H2L12 3Z"/><path d="M12 9v5M12 17h.01"/></svg>
							Emergency
						</button>
						<button type="button" class="notice-filter" data-notice-filter="yellow" aria-pressed="false">
							<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
							Advisory
						</button>
						<button type="button" class="notice-filter" data-notice-filter="info" aria-pressed="false">
							<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg>
							Information
						</button>
					</div>
					<label class="notice-sort">
						<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M8 4v16M4.5 7.5 8 4l3.5 3.5M16 20V4m-3.5 12.5L16 20l3.5-3.5"/></svg>
						<span>Sort</span>
						<select id="announcementSort">
							<option value="newest">Newest first</option>
							<option value="oldest">Oldest first</option>
						</select>
					</label>
				</div>
				<p class="announce-results" id="announcementResults" role="status" aria-live="polite"></p>
				<p class="notice-no-results" id="announcementNoResults" aria-hidden="true" hidden>No notices match your search or filters. Try changing them.</p>
			<?php endif; ?>

			<?php if (empty($list)): ?>
				<article class="glass-card reveal announce-empty">
					<p class="announce-card__empty">No published announcements yet</p>
					<p><?php echo ! empty($resident_portal) && empty($resident_barangay) ? 'No municipality-wide notices are published yet. Add your barangay in My Profile to receive notices targeted to your area.' : 'When MDRRMO posts an official notice for your area, it will appear here. Continue to watch live water levels during heavy rainfall.'; ?></p>
				</article>
			<?php else: ?>
				<?php $announcement_index = 0; ?>
				<ul class="announce-list" tabindex="0" aria-label="Published announcement notices">
					<?php foreach ($list as $ann):
						$announcement_index++;
						$ann_level = isset($ann['level']) ? $ann['level'] : 'info';
						if ($ann_level !== 'red' && $ann_level !== 'yellow')
						{
							$ann_level = 'info';
						}
						$updated = isset($ann['updated_at']) ? $ann['updated_at'] : '';
						$updated_label = $updated !== '' ? date('M j, Y · g:i A', strtotime($updated)) : '';
						$ann_barangay = isset($ann['barangay']) ? trim((string) $ann['barangay']) : '';
					?>
						<li class="glass-card reveal announce-item announce-item--<?php echo html_escape($ann_level); ?>" data-announcement-level="<?php echo html_escape($ann_level); ?>" data-announcement-date="<?php echo html_escape($updated); ?>">
							<button class="announce-item__trigger" type="button" data-toggle-announcement aria-controls="publishedAnnouncementDetails<?php echo $announcement_index; ?>" aria-expanded="false">
								<span class="announce-item__meta">
									<span class="warning-chip warning-chip--<?php echo $ann_level === 'info' ? 'green' : html_escape($ann_level); ?>">
										<span aria-hidden="true">●</span> <?php echo html_escape(strtoupper($level_label($ann_level))); ?>
									</span>
									<span class="announce-item__scope">
										<svg class="announce-item__meta-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg>
										<?php echo $ann_barangay !== '' ? 'Barangay ' . html_escape($ann_barangay) : 'Municipality-wide'; ?>
									</span>
									<?php if ($updated_label !== ''): ?>
										<time datetime="<?php echo html_escape($updated); ?>">
											<svg class="announce-item__meta-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><rect x="3.5" y="5" width="17" height="16" rx="2"/><path d="M7.5 3v4M16.5 3v4M3.5 10h17"/></svg>
											<?php echo html_escape($updated_label); ?>
										</time>
									<?php endif; ?>
								</span>
								<span class="announce-item__heading">
									<span class="announce-item__title"><?php echo html_escape($ann['title']); ?></span>
								</span>
							</button>
							<dialog class="announce-item__details" id="publishedAnnouncementDetails<?php echo $announcement_index; ?>" aria-labelledby="publishedAnnouncementDialogTitle<?php echo $announcement_index; ?>">
								<div class="announce-item__dialog-head">
									<h2 id="publishedAnnouncementDialogTitle<?php echo $announcement_index; ?>"><?php echo html_escape($ann['title']); ?></h2>
									<button class="announce-item__dialog-close" type="button" data-close-announcement>
										<span aria-hidden="true">×</span> Close
									</button>
								</div>
								<div class="announce-item__dialog-body">
									<p class="announce-item__copy" id="publishedAnnouncementBody<?php echo $announcement_index; ?>"><?php echo nl2br(html_escape($ann['body'])); ?></p>
									<?php if ( ! empty($ann['images'])): ?>
										<div class="announce-item__images" aria-label="Announcement photos">
											<?php foreach ($ann['images'] as $image_index => $image_name):
												if ( ! preg_match('/^[a-f0-9]{32}\.(jpg|jpeg|png|webp)$/', $image_name)) continue;
											?>
												<img src="<?php echo html_escape(site_url('announcement-image/' . $image_name)); ?>" alt="Photo <?php echo (int) $image_index + 1; ?> attached to <?php echo html_escape($ann['title']); ?>" loading="lazy">
											<?php endforeach; ?>
										</div>
									<?php endif; ?>
									<p class="issuer">MDRRMO Dulag</p>
								</div>
							</dialog>
						</li>
					<?php endforeach; ?>
				</ul>
				<nav class="notice-pagination" id="announcementPagination" aria-label="Announcement pages" hidden>
					<button class="notice-page-button" type="button" data-notice-page="previous" aria-label="Previous page" disabled>Previous</button>
					<span class="notice-page-label" id="announcementPageLabel" aria-live="polite"></span>
					<button class="notice-page-button" type="button" data-notice-page="next" aria-label="Next page">Next</button>
				</nav>
			<?php endif; ?>
		</section>

		<section class="section section--tight" id="safety">
			<header class="section__head reveal">
				<h2>If an advisory is active</h2>
			</header>
			<div class="metric-grid safety-grid">
				<article class="glass-card reveal safety-guidance-card safety-guidance-card--steady">
					<span class="safety-guidance-card__icon" aria-hidden="true">
						<svg viewBox="0 0 24 24"><path d="M2.5 12s3.3-6.5 9.5-6.5 9.5 6.5 9.5 6.5-3.3 6.5-9.5 6.5S2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="2.7"/></svg>
					</span>
					<div class="safety-guidance-card__content">
						<p class="safety-guidance-card__level">Alert Level 1 · Green Warning</p>
						<h3>Prepare and monitor</h3>
						<p class="card-copy">Preparedness and monitoring are required. Barangay announcements should be made through loudspeakers.</p>
					</div>
				</article>
				<article class="glass-card reveal safety-guidance-card safety-guidance-card--advisory">
					<span class="safety-guidance-card__icon" aria-hidden="true">
						<svg viewBox="0 0 24 24"><path d="m12 3 10 18H2L12 3Z"/><path d="M12 9v5M12 17h.01"/></svg>
					</span>
					<div class="safety-guidance-card__content">
						<p class="safety-guidance-card__level">Alert Level 2 · Yellow Warning</p>
						<h3>Pre-emptive evacuation</h3>
						<p class="card-copy">Households in flood-prone areas should evacuate pre-emptively. Barangay announcements should be made through loudspeakers.</p>
					</div>
				</article>
				<article class="glass-card reveal safety-guidance-card safety-guidance-card--emergency">
					<span class="safety-guidance-card__icon" aria-hidden="true">
						<svg viewBox="0 0 24 24"><path d="m12 3 8 3v5c0 5-3.3 8.5-8 10-4.7-1.5-8-5-8-10V6l8-3Z"/><path d="M12 8v5M12 16h.01"/></svg>
					</span>
					<div class="safety-guidance-card__content">
						<p class="safety-guidance-card__level">Alert Level 3 · Red Warning</p>
						<h3>Forced evacuation</h3>
						<p class="card-copy">Forced evacuation is directed by authorized local authorities. The two-minute warning siren requires MDRRMO approval before automatic activation.</p>
					</div>
				</article>
			</div>
			<article class="hotline-panel glass-card reveal">
				<div class="hotline-panel__heading">
					<div class="hotline-panel__title">
						<span class="hotline-panel__icon" aria-hidden="true">
							<svg viewBox="0 0 24 24"><path d="M5 4h3l2 5-2 1.5a15 15 0 0 0 5.5 5.5L15 14l5 2v3c0 1-1 2-2 2C10 20 4 14 3 6c0-1 1-2 2-2Z"/></svg>
						</span>
						<div>
							<p class="hotline-panel__eyebrow">Keep these contacts handy</p>
							<h3>Emergency hotlines</h3>
						</div>
					</div>
					<p>Call MDRRMO Dulag or barangay responders if someone is trapped.</p>
				</div>
				<ul class="hotline-panel__list">
					<li class="hotline-item">
						<strong class="hotline-panel__agency">DRR / Rescue</strong>
						<span class="hotline-panel__numbers">
							<a href="tel:09175738524"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4h3l2 5-2 1.5a15 15 0 0 0 5.5 5.5L15 14l5 2v3c0 1-1 2-2 2C10 20 4 14 3 6c0-1 1-2 2-2Z"/></svg>0917-573-8524</a>
							<a href="tel:09705592222"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4h3l2 5-2 1.5a15 15 0 0 0 5.5 5.5L15 14l5 2v3c0 1-1 2-2 2C10 20 4 14 3 6c0-1 1-2 2-2Z"/></svg>0970-559-2222</a>
						</span>
					</li>
					<li class="hotline-item">
						<strong class="hotline-panel__agency">Bureau of Fire Protection (BFP)</strong>
						<span class="hotline-panel__numbers">
							<a href="tel:09177938524"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4h3l2 5-2 1.5a15 15 0 0 0 5.5 5.5L15 14l5 2v3c0 1-1 2-2 2C10 20 4 14 3 6c0-1 1-2 2-2Z"/></svg>0917-793-8524</a>
							<a href="tel:09171135292"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4h3l2 5-2 1.5a15 15 0 0 0 5.5 5.5L15 14l5 2v3c0 1-1 2-2 2C10 20 4 14 3 6c0-1 1-2 2-2Z"/></svg>0917-113-5292</a>
							<a href="tel:09603061905"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4h3l2 5-2 1.5a15 15 0 0 0 5.5 5.5L15 14l5 2v3c0 1-1 2-2 2C10 20 4 14 3 6c0-1 1-2 2-2Z"/></svg>0960-306-1905</a>
						</span>
					</li>
					<li class="hotline-item">
						<strong class="hotline-panel__agency">Philippine National Police (PNP)</strong>
						<span class="hotline-panel__numbers">
							<a href="tel:09176838524"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4h3l2 5-2 1.5a15 15 0 0 0 5.5 5.5L15 14l5 2v3c0 1-1 2-2 2C10 20 4 14 3 6c0-1 1-2 2-2Z"/></svg>0917-683-8524</a>
							<a href="tel:09985986493"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4h3l2 5-2 1.5a15 15 0 0 0 5.5 5.5L15 14l5 2v3c0 1-1 2-2 2C10 20 4 14 3 6c0-1 1-2 2-2Z"/></svg>0998-598-6493</a>
						</span>
					</li>
					<li class="hotline-item">
						<strong class="hotline-panel__agency">Rural Health Unit (RHU)</strong>
						<span class="hotline-panel__numbers">
							<a href="tel:09175938524"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4h3l2 5-2 1.5a15 15 0 0 0 5.5 5.5L15 14l5 2v3c0 1-1 2-2 2C10 20 4 14 3 6c0-1 1-2 2-2Z"/></svg>0917-593-8524</a>
						</span>
					</li>
				</ul>
			</article>
		</section>

		<section class="official-resources reveal" aria-label="Official information sources">
			<article class="fb-page-shell official-resource-card" aria-label="MDRRMO Dulag Facebook timeline">
				<div class="fb-page-shell__heading">
					<div>
						<p class="official-resource-card__eyebrow">MDRRMO Dulag · Official Facebook</p>
						<h2>MDRRMO Dulag</h2>
					</div>
					<a href="<?php echo html_escape($facebook_page_url); ?>" target="_blank" rel="noopener noreferrer">View posts on Facebook</a>
				</div>
				<p class="fb-page-shell__intro">Recent official posts from MDRRMO Dulag appear below. If Facebook does not load the timeline, use the link above to view the posts.</p>
				<div class="fb-page-shell__embed">
					<iframe
						title="Scrollable MDRRMO Dulag Facebook timeline"
						src="https://www.facebook.com/plugins/page.php?href=<?php echo rawurlencode($facebook_page_url); ?>&amp;width=500&amp;height=260&amp;tabs=timeline&amp;small_header=false&amp;adapt_container_width=true&amp;hide_cover=false&amp;show_facepile=true"
						width="500"
						height="260"
						style="border:none"
						scrolling="yes"
						frameborder="0"
						allow="autoplay; clipboard-write; encrypted-media; picture-in-picture; web-share"
						loading="lazy">
					</iframe>
				</div>
			</article>
			<article class="pagasa-info-card official-resource-card" aria-labelledby="pagasaInfoTitle">
				<p class="pagasa-info-card__eyebrow">Official source · PAGASA</p>
				<h2 id="pagasaInfoTitle">Flood information</h2>
				<p class="pagasa-info-card__summary">Check official flood forecasts, warnings, and safety information from the Philippine Atmospheric, Geophysical and Astronomical Services Administration.</p>
				<div class="pagasa-info-card__features" aria-label="PAGASA flood information includes">
					<span>Flood forecasts</span>
					<span>Warnings</span>
					<span>Safety updates</span>
				</div>
				<a class="pagasa-info-card__link" href="https://www.pagasa.dost.gov.ph/flood#flood-information" target="_blank" rel="noopener noreferrer">
					Visit PAGASA flood information
					<span aria-hidden="true">↗</span>
				</a>
				<p class="pagasa-info-card__note">Official PAGASA information opens in a new tab.</p>
			</article>
		</section>
		<?php if ( ! empty($resident_portal)): ?></div><?php endif; ?>
	</main>
	<?php if ( ! empty($resident_portal)): ?>
	<div class="resident-sidebar-backdrop" id="residentSidebarBackdrop" hidden></div>
	<?php endif; ?>

	<?php if (empty($resident_portal)): ?>
	<footer class="footer">
		<div class="footer__inner">
			<a class="brand" href="<?php echo html_escape(isset($home_url) ? $home_url : site_url()); ?>" aria-label="Daguitan Flood Monitor home">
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
	<?php endif; ?>

	<?php if ( ! empty($resident_portal)): ?>
	<nav class="bottom-nav" aria-label="Announcements quick navigation">
		<a href="<?php echo html_escape($home_url); ?>">
			<svg class="bottom-nav__icon" viewBox="0 0 24 24" aria-hidden="true" fill="none"><path d="m3 10 9-7 9 7"/><path d="M5.5 9v11h13V9M9.5 20v-6h5v6"/></svg>
			<span>Dashboard</span>
		</a>
		<a href="#live-advisory">
			<svg class="bottom-nav__icon" viewBox="0 0 24 24" aria-hidden="true" fill="none"><path d="M12 3 2.8 19h18.4L12 3Z"/><path d="M12 9v4M12 16h.01"/></svg>
			<span>Advisory</span>
		</a>
		<a href="#notices" class="is-active" aria-current="page">
			<svg class="bottom-nav__icon" viewBox="0 0 24 24" aria-hidden="true" fill="none"><path d="M5 3.5h14a2 2 0 0 1 2 2v15H7a2 2 0 0 1-2-2z"/><path d="M5 18.5a2 2 0 0 0 2 2M9 8h8M9 12h8M9 16h5"/></svg>
			<span>Notices</span>
		</a>
		<a href="<?php echo html_escape(site_url('portal/evacuation-centers')); ?>">
			<svg class="bottom-nav__icon" viewBox="0 0 24 24" aria-hidden="true" fill="none"><path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg>
			<span>Centers</span>
		</a>
	</nav>
	<?php else: ?>
	<nav class="bottom-nav" aria-label="App">
		<a href="<?php echo html_escape(isset($home_url) ? $home_url : site_url()); ?>">
			<svg class="bottom-nav__icon" viewBox="0 0 24 24" aria-hidden="true" fill="none"><path d="m3 10 9-7 9 7"/><path d="M5.5 9v11h13V9M9.5 20v-6h5v6"/></svg>
			Home
		</a>
		<a href="<?php echo html_escape(isset($home_url) ? $home_url : site_url()); ?>#monitor">
			<svg class="bottom-nav__icon" viewBox="0 0 24 24" aria-hidden="true" fill="none"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 12h4l2.5-4 4.5 8 2.5-4H21"/></svg>
			Monitor
		</a>
		<a href="<?php echo html_escape(isset($announcements_url) ? $announcements_url : site_url('announcements')); ?>" class="is-active" aria-current="page">
			<svg class="bottom-nav__icon" viewBox="0 0 24 24" aria-hidden="true" fill="none"><path d="M5 3.5h14a2 2 0 0 1 2 2v15H7a2 2 0 0 1-2-2z"/><path d="M5 18.5a2 2 0 0 0 2 2M9 8h8M9 12h8M9 16h5"/></svg>
			News
		</a>
		<a href="<?php echo html_escape(isset($about_url) ? $about_url : site_url('about')); ?>">
			<svg class="bottom-nav__icon" viewBox="0 0 24 24" aria-hidden="true" fill="none"><circle cx="12" cy="12" r="9"/><path d="M12 11v5"/><path d="M12 8h.01"/></svg>
			About
		</a>
	</nav>
	<?php endif; ?>

	<script>
		window.DAGUITAN = <?php echo json_encode(array(
			'monitor' => $m,
			'weather' => $w,
			'announcement' => $a,
			'statusUrl' => $status_url,
			'weatherUrl' => site_url('api/weather'),
			'homeUrl' => isset($home_url) ? $home_url : site_url(),
			'pollMs' => 5000,
		), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
	</script>
	<script src="<?php echo html_escape($asset_url); ?>js/landing-weather.js?v=20261130-public-backdrop-v1"></script>
	<?php if (isset($auth_role) && $auth_role === 'user'): ?>
	<script src="<?php echo html_escape($asset_url); ?>js/monitor-alert-sound.js?v=cm-alert-protocols-v1"></script>
	<?php endif; ?>
	<script src="<?php echo html_escape($asset_url); ?>js/landing.js?v=cm-alert-levels-v1"></script>
	<?php if ( ! empty($notify_config)): ?>
	<script>window.DAGUITAN_NOTIFY = <?php echo json_encode($notify_config, JSON_UNESCAPED_SLASHES); ?>;</script>
	<script src="<?php echo html_escape($asset_url); ?>js/notifications.js?v=20261201-ding-ding-v2"></script>
	<?php endif; ?>
	<?php if ( ! empty($resident_portal)): ?>
	<script src="<?php echo html_escape($asset_url); ?>js/resident-sidebar.js?v=20261121-remove-sidebar-close-v123"></script>
	<script src="<?php echo html_escape($asset_url); ?>js/resident-mobile.js?v=20261012-announcements-nav1"></script>
	<?php endif; ?>
	<script src="<?php echo html_escape($asset_url); ?>js/motion.js?v=20261112-motion"></script>
</body>
</html>
