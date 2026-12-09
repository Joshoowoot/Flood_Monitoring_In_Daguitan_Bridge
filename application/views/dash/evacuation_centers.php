<?php defined('BASEPATH') OR exit('No direct script access allowed');
$centers = (isset($centers) && is_array($centers)) ? $centers : array();
$barangays = (isset($barangays) && is_array($barangays)) ? $barangays : array();
$resident_barangay = isset($resident_barangay) && is_string($resident_barangay) ? trim($resident_barangay) : '';
foreach ($centers as $center)
{
	$center_barangay = isset($center['barangay']) ? trim((string) $center['barangay']) : '';
	if ($center_barangay !== '' && ! array_key_exists($center_barangay, $barangays))
	{
		$barangays[$center_barangay] = $center_barangay;
	}
}
if ($resident_barangay !== '' && ! array_key_exists($resident_barangay, $barangays))
{
	$barangays[$resident_barangay] = $resident_barangay;
}
$evacuation_hazard_icon_paths = array(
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
	<meta name="description" content="Resident evacuation centers for Dulag, Leyte.">
	<title><?php echo html_escape($page_title); ?> · Daguitan Flood Monitor</title>
	<link rel="icon" type="image/png" href="<?php echo html_escape($asset_url); ?>img/dulag-logo.png">
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400..900&amp;family=Manrope:wght@400..800&amp;display=optional">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/landing.css?v=20261205-system-language-v10">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/app.css?v=20261210-hazard-overlay-v1">
	<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/typography.css?v=20261127-font-pair-v1">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/responsive.css?v=20261205-language-fit-v1">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/system-theme.css?v=20261121-unified-system-v131">
	<link rel="stylesheet" href="<?php echo html_escape($asset_url); ?>css/resident-shell.css?v=resident-shell-v28-map-key-v1">
</head>
<body class="portal-page resident-portal evacuation-page">

	<div class="gov-bar">
		<div class="gov-bar__inner">
			<span>Republic of the Philippines · Municipality of Dulag, Leyte</span>
			<span>Municipal Disaster Risk Reduction and Management Office</span>
		</div>
	</div>

	<header class="topbar" id="topbar">
		<div class="topbar__inner">
			<?php $this->load->view('partials/resident_mobile_identity'); ?>
			<div class="topbar__actions">
				<?php $this->load->view('partials/home_language_picker', array('picker_id' => 'ResidentEvacuation', 'picker_variant' => 'resident')); ?>
				<?php $this->load->view('partials/notifications_bell'); ?>
				<button class="resident-sidebar-toggle" type="button" id="residentSidebarToggle" aria-label="Open resident navigation" aria-controls="residentSidebar" aria-expanded="false">
					<span></span><span></span><span></span>
				</button>
			</div>
		</div>
	</header>

	<main id="main" class="resident-layout">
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
				<a href="<?php echo html_escape($portal_url); ?>">Dashboard</a>
				<a href="<?php echo html_escape(site_url('portal/go-bag')); ?>">Go Bag</a>
				<a class="is-active" href="<?php echo html_escape(site_url('portal/evacuation-centers')); ?>" aria-current="page">Evacuation Centers</a>
				<a href="<?php echo html_escape(site_url('portal/announcements')); ?>">Announcements</a>
				<a href="<?php echo html_escape(site_url('portal/reports')); ?>">Flood / Hazard Reports</a>
				<a href="<?php echo html_escape(site_url('portal/profile')); ?>">My Profile</a>
				<a href="<?php echo html_escape(site_url('portal/help')); ?>">Help / How to Use</a>
			</nav>
			<div class="resident-sidebar__language">
				<?php $this->load->view('partials/home_language_picker', array('picker_id' => 'ResidentEvacuationSidebar', 'picker_variant' => 'resident')); ?>
			</div>
			<a class="resident-sidebar__signout" href="<?php echo html_escape($logout_url); ?>">Sign out</a>
		</aside>
		<div class="resident-layout__content">
		<section class="hero evacuation-page__hero">
			<div class="hero__copy reveal">
				<p class="eyebrow">Resident safety · Dulag, Leyte</p>
				<h1>Evacuation Centers</h1>
				<p class="lede">Browse listed centers, get directions, and call the listed contact before traveling. Follow the evacuation center assigned by barangay officials.</p>
			</div>
			<?php if ( ! empty($centers)): $featured_center = $centers[0]; ?>
			<article class="glass-card announce-card announce-card--yellow reveal" aria-labelledby="featuredCenterTitle">
				<div class="announce-card__head">
					<div>
						<p class="card-kicker">Featured listed center</p>
						<h2 id="featuredCenterTitle"><?php echo html_escape($featured_center['name']); ?></h2>
						<p class="issuer">Barangay <?php echo html_escape($featured_center['barangay']); ?></p>
					</div>
					<span class="pill">Availability not live</span>
				</div>
				<p><?php echo html_escape($featured_center['address']); ?></p>
				<p class="issuer">Availability is not updated live. Call the listed contact and follow the center assigned by barangay officials.</p>
			</article>
			<?php endif; ?>
		</section>

		<section class="section section--tight evacuation-page__map-section" id="locationMap" aria-labelledby="evacuationMapTitle">
			<div class="glass-card evacuation-map">
				<div class="evacuation-map__head">
					<div class="evacuation-map__title">
						<span class="evacuation-map__title-icon" aria-hidden="true">
							<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6.5 9 4l6 2.5L21 4v13.5L15 20l-6-2.5L3 20V6.5Z"/><path d="M9 4v13.5M15 6.5V20M5.5 9.5h1M17 10h1"/></svg>
						</span>
						<span>
							<span class="evacuation-map__eyebrow">Area overview · Dulag, Leyte</span>
							<h2 id="evacuationMapTitle">Hazards &amp; evacuation centers</h2>
						</span>
					</div>
					<p>Explore reported hazards and listed evacuation centers across Dulag. Choose a map marker for its location details.</p>
				</div>
				<div class="resident-map-key evacuation-map__key">
					<div class="resident-map-key__heading">
						<svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 5h16M4 12h16M4 19h16"/><circle cx="8" cy="5" r="1.5"/><circle cx="15" cy="12" r="1.5"/><circle cx="10" cy="19" r="1.5"/></svg>
						<span><strong>Map key</strong><small>Select a category to show only matching map features.</small></span>
					</div>
					<div class="hazard-legend" id="evacuationMapFilterPicker" role="group" aria-label="Filter map features">
						<button class="resident-map-key__item" type="button" data-map-filter="all" aria-pressed="true"><span>All map features</span></button>
						<?php foreach ((isset($hazard_types) && is_array($hazard_types)) ? $hazard_types : array() as $type_key => $type): ?>
						<button class="resident-map-key__item" type="button" data-map-filter="<?php echo html_escape($type_key); ?>" aria-pressed="false">
							<span class="resident-map-key__icon" style="--hazard-color: <?php echo html_escape($type['color']); ?>" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><?php echo isset($evacuation_hazard_icon_paths[$type_key]) ? $evacuation_hazard_icon_paths[$type_key] : $evacuation_hazard_icon_paths['flood']; ?></svg></span>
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
					<details class="resident-official-hazard-layers" id="evacuationOfficialHazardLayers">
						<summary class="resident-official-hazard-layers__summary">
							<span class="resident-official-hazard-layers__summary-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m12 3 9 5-9 5-9-5 9-5Z"/><path d="m3 12 9 5 9-5M3 16l9 5 9-5"/></svg></span>
							<span class="resident-official-hazard-layers__summary-copy"><strong id="evacuationOfficialHazardLayersTitle">Official hazard overlays</strong><small>MGB reference layers · not live alerts</small></span>
						</summary>
						<div class="resident-official-hazard-layers__intro">
							<p id="evacuationOfficialHazardOverlayNote">Optional reference layers from the Mines and Geosciences Bureau. They show susceptibility, not live conditions or official warnings.</p>
						</div>
						<div class="resident-official-hazard-layers__options">
							<label class="resident-official-hazard-layers__option">
								<input type="checkbox" data-hazard-overlay="flood" aria-describedby="evacuationOfficialHazardOverlayNote">
								<span class="resident-official-hazard-layers__swatch resident-official-hazard-layers__swatch--flood" aria-hidden="true"></span>
								<span>Flood susceptibility (MGB)</span>
							</label>
							<label class="resident-official-hazard-layers__option">
								<input type="checkbox" data-hazard-overlay="landslide" aria-describedby="evacuationOfficialHazardOverlayNote">
								<span class="resident-official-hazard-layers__swatch resident-official-hazard-layers__swatch--landslide" aria-hidden="true"></span>
								<span>Rain-induced landslide susceptibility (MGB)</span>
							</label>
						</div>
						<p class="resident-official-hazard-layers__status" data-hazard-overlay-status role="status" aria-live="polite">Official hazard map overlays are off.</p>
						<a class="resident-official-hazard-layers__link" href="https://hazardhunter.georisk.gov.ph/" target="_blank" rel="noopener noreferrer">Open HazardHunterPH</a>
					</details>
					<p class="evacuation-map__key-hint">Choose a key to filter pins. Select All map features to reset; open a marker for details.</p>
				</div>
				<div class="resident-map-toolbar">
					<div class="resident-map-toolbar__label">
						<span class="resident-map-toolbar__icon" aria-hidden="true">
							<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7h10M18 7h2M4 17h2m4 0h10"/><circle cx="16" cy="7" r="2"/><circle cx="8" cy="17" r="2"/></svg>
						</span>
						<span><strong>Map style</strong><small>Choose the map view that works best for you.</small></span>
					</div>
					<div class="map-style-switcher" id="evacuationMapStylePicker"></div>
				</div>
				<p class="evacuation-map__status" id="evacuationMapStatus" role="status" aria-live="polite">Map is optional. Search and choose a location from the list below if map tiles are slow or unavailable.</p>
				<div id="evacuationMap" class="evacuation-map__canvas" role="region" tabindex="0" aria-label="Map of hazards and evacuation centers"></div>
			</div>
		</section>

		<section class="section section--tight evacuation-page__centers" id="centerLocations" aria-labelledby="centerListTitle">
			<div class="section__head">
				<div>
					<p class="card-kicker">MDRRMO directory</p>
					<h2 id="centerListTitle">Evacuation center locations</h2>
				</div>
				<p>Availability and capacity are not updated live. Confirm with the listed contact and follow your barangay’s assigned center.</p>
			</div>
			<div class="evacuation-directory-filters">
				<label class="evacuation-search" for="centerSearch"><span>Search locations</span>
					<input id="centerSearch" type="search" inputmode="search" autocomplete="off" placeholder="Search by center, barangay, or address">
				</label>
				<label class="evacuation-barangay-filter" for="centerBarangayFilter"><span>Filter by center location</span>
					<select id="centerBarangayFilter" aria-describedby="centerBarangayFilterNote">
						<option value="">All center locations</option>
						<?php foreach ($barangays as $value => $label): ?>
						<option value="<?php echo html_escape((string) $value); ?>"><?php echo html_escape($label); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
			</div>
			<p class="evacuation-barangay-filter__note" id="centerBarangayFilterNote">Selecting a barangay filters centers located there; it does not confirm your assigned evacuation center. Follow your barangay officials.</p>
			<div class="evacuation-distance-tools">
				<button class="btn btn--ghost btn--compact" id="showCenterDistances" type="button">Show distances from my location</button>
				<p id="centerDistanceStatus" role="status" aria-live="polite">Location is requested only if you choose the button. Distances are approximate and straight-line, not travel routes.</p>
			</div>
			<p class="evacuation-search__status" id="centerSearchStatus" role="status" aria-live="polite"><?php echo count($centers); ?> <?php echo count($centers) === 1 ? 'location' : 'locations'; ?> listed</p>
			<div class="evacuation-center-list-wrap">
				<button class="evacuation-center-scroll-button" id="evacuationCenterScrollButton" type="button" aria-controls="evacuationCenterScroll" hidden>
					<svg viewBox="0 0 24 24" aria-hidden="true" fill="none"><path d="m6 9 6 6 6-6"/></svg>
					<span>Scroll down for more centers</span>
				</button>
				<div class="evacuation-center-list-scroll" id="evacuationCenterScroll" role="region" aria-label="Scrollable evacuation center list" tabindex="0">
					<div class="evacuation-grid" id="evacuationCenterList">
						<?php foreach ($centers as $index => $center):
							$center_street_view_url = 'https://www.google.com/maps/@?api=1&map_action=pano&viewpoint='
								. rawurlencode(number_format((float) $center['latitude'], 6, '.', '') . ',' . number_format((float) $center['longitude'], 6, '.', ''));
						?>
						<article class="glass-card evacuation-card<?php echo $index === 0 ? ' evacuation-card--featured' : ''; ?>" data-center-lat="<?php echo html_escape((string) (float) $center['latitude']); ?>" data-center-lng="<?php echo html_escape((string) (float) $center['longitude']); ?>" data-center-barangay="<?php echo html_escape($center['barangay']); ?>" data-center-search="<?php echo html_escape($center['name'] . ' ' . $center['barangay'] . ' ' . $center['address']); ?>">
							<div class="evacuation-card__heading">
								<div>
									<p class="card-kicker evacuation-card__rank"<?php echo $index === 0 ? '' : ' hidden'; ?>><?php echo $index === 0 ? 'Featured listed center' : ''; ?></p>
									<h3><?php echo html_escape($center['name']); ?></h3>
									<p class="evacuation-card__barangay">Barangay <?php echo html_escape($center['barangay']); ?></p>
								</div>
								<span class="evacuation-card__marker" aria-hidden="true"><?php echo sprintf('%02d', $index + 1); ?></span>
							</div>
							<dl class="evacuation-card__details">
								<div><dt>Address</dt><dd><?php echo html_escape($center['address']); ?></dd></div>
								<div class="evacuation-card__distance" hidden><dt>Approx. straight-line distance</dt><dd></dd></div>
								<div><dt>Capacity</dt><dd><?php echo html_escape($center['capacity']); ?></dd></div>
							</dl>
							<div class="evacuation-card__actions">
								<a class="btn btn--primary btn--compact" href="<?php echo html_escape($center['maps']); ?>" target="_blank" rel="noopener" data-current-location-directions>
									<svg viewBox="0 0 24 24" aria-hidden="true" fill="none"><path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg>
									<span>Get directions</span>
								</a>
								<a class="btn btn--ghost btn--compact" href="<?php echo html_escape($center_street_view_url); ?>" target="_blank" rel="noopener noreferrer">
									<svg viewBox="0 0 24 24" aria-hidden="true" fill="none"><path d="M2.5 12s3.3-6 9.5-6 9.5 6 9.5 6-3.3 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="3"/></svg>
									<span>Open Street View</span>
								</a>
								<?php if ( ! empty($center['phone_link'])): ?><a class="btn btn--ghost btn--compact" href="<?php echo html_escape($center['phone_link']); ?>">
									<svg viewBox="0 0 24 24" aria-hidden="true" fill="none"><path d="M7 3h3l2 5-2.2 1.5a15 15 0 0 0 4.7 4.7L16 12l5 2v3c0 1.1-.9 2-2 2C10.7 19 5 13.3 5 6c0-1.7.9-3 2-3Z"/></svg>
									<span>Call contact</span>
								</a><?php endif; ?>
								<button class="btn btn--ghost btn--compact" type="button" data-center-details-open aria-haspopup="dialog" aria-controls="evacuationCenterDetails<?php echo (int) $center['id']; ?>">
									<svg viewBox="0 0 24 24" aria-hidden="true" fill="none"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg>
									<span>View details</span>
								</button>
							</div>
							<p class="evacuation-card__directions-status" hidden role="status" aria-live="polite"></p>
							<dialog class="evacuation-center-dialog" id="evacuationCenterDetails<?php echo (int) $center['id']; ?>" aria-labelledby="evacuationCenterDetailsTitle<?php echo (int) $center['id']; ?>">
								<header class="evacuation-center-dialog__head">
									<div>
										<p class="card-kicker">Evacuation center details</p>
										<h3 id="evacuationCenterDetailsTitle<?php echo (int) $center['id']; ?>"><?php echo html_escape($center['name']); ?></h3>
										<p>Barangay <?php echo html_escape($center['barangay']); ?></p>
									</div>
									<button class="evacuation-center-dialog__close" type="button" data-center-details-close aria-label="Close center details">&times;</button>
								</header>
								<div class="evacuation-center-dialog__body">
									<?php if ( ! empty($center['image_url'])): ?>
									<img class="evacuation-center-dialog__photo" src="<?php echo html_escape($center['image_url']); ?>" alt="Photo of <?php echo html_escape($center['name']); ?>" loading="lazy">
									<?php else: ?>
									<div class="evacuation-center-dialog__photo-placeholder">No facility photo has been provided for this center.</div>
									<?php endif; ?>
									<dl class="evacuation-center-dialog__details">
										<div><dt>Address or landmark</dt><dd><?php echo html_escape($center['address']); ?></dd></div>
										<div><dt>Capacity information</dt><dd><?php echo html_escape($center['capacity']); ?></dd></div>
										<?php if ( ! empty($center['phone'])): ?><div><dt>Listed contact</dt><dd><?php echo html_escape($center['phone']); ?></dd></div><?php endif; ?>
										<div><dt>Availability</dt><dd>Not updated live. Call the listed contact and follow your barangay’s instructions.</dd></div>
									</dl>
								</div>
								<footer class="evacuation-center-dialog__actions">
									<a class="btn btn--primary btn--compact" href="<?php echo html_escape($center['maps']); ?>" target="_blank" rel="noopener">Open directions</a>
									<a class="btn btn--ghost btn--compact" href="<?php echo html_escape($center_street_view_url); ?>" target="_blank" rel="noopener noreferrer">Open Street View</a>
									<?php if ( ! empty($center['phone_link'])): ?><a class="btn btn--ghost btn--compact" href="<?php echo html_escape($center['phone_link']); ?>">Call listed contact</a><?php endif; ?>
								</footer>
							</dialog>
						</article>
						<?php endforeach; ?>
					</div>
				</div>
			</div>
			<p class="evacuation-empty" id="evacuationSearchEmpty" hidden>No evacuation centers match these filters. Choose another barangay or search term.</p>
		</section>
		</div>
	</main>
	<div class="location-guidance-toast" id="locationGuidanceToast" role="status" aria-live="polite" hidden>
		<svg class="location-guidance-toast__icon" viewBox="0 0 24 24" aria-hidden="true" fill="none"><path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg>
		<div class="location-guidance-toast__copy">
			<strong>Share your location for directions</strong>
			<p id="locationGuidanceToastMessage">Your destination is set. Turn on Location Services on your phone and allow this site to use your location to add your current position as the starting point.</p>
		</div>
		<button class="location-guidance-toast__close" type="button" aria-label="Dismiss location message">&times;</button>
	</div>
	<div class="resident-sidebar-backdrop" id="residentSidebarBackdrop" hidden></div>
	<nav class="bottom-nav" aria-label="Evacuation center quick navigation">
		<a href="<?php echo html_escape($portal_url); ?>">
			<svg viewBox="0 0 24 24" aria-hidden="true" fill="none"><path d="m3 10 9-7 9 7"/><path d="M5.5 9v11h13V9M9.5 20v-6h5v6"/></svg>
			<span>Dashboard</span>
		</a>
		<a href="<?php echo site_url('portal/reports'); ?>">
			<svg viewBox="0 0 24 24" aria-hidden="true" fill="none"><path d="M12 3 2.8 19h18.4L12 3Z"/><path d="M12 9v4M12 16h.01"/></svg>
			<span>Reports</span>
		</a>
		<a href="<?php echo site_url('portal/evacuation-centers'); ?>" class="is-active" aria-current="page">
			<svg viewBox="0 0 24 24" aria-hidden="true" fill="none"><path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg>
			<span>Centers</span>
		</a>
		<a href="<?php echo site_url('portal/profile'); ?>">
			<svg viewBox="0 0 24 24" aria-hidden="true" fill="none"><circle cx="12" cy="8" r="4"/><path d="M4.5 21a7.5 7.5 0 0 1 15 0"/></svg>
			<span>Profile</span>
		</a>
	</nav>
	<script>window.DAGUITAN_NOTIFY = <?php echo json_encode($notify_config, JSON_UNESCAPED_SLASHES); ?>;</script>
	<script src="<?php echo html_escape($asset_url); ?>js/notifications.js?v=20261207-push-optin-v2"></script>
	<script src="<?php echo html_escape($asset_url); ?>js/resident-sidebar.js?v=20261121-remove-sidebar-close-v123"></script>
	<script src="<?php echo html_escape($asset_url); ?>js/resident-mobile.js?v=20261129-center-list-scroll-v3"></script>
	<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
	<script src="<?php echo html_escape($asset_url); ?>js/resident-map-layers.js?v=google-street-view-v7"></script>
	<script src="<?php echo html_escape($asset_url); ?>js/dulag-hazard-overlays.js?v=mgb-hazard-overlays-v1"></script>
	<script>
		(function () {
			var centers = <?php echo json_encode($centers, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
			var hazards = <?php echo json_encode(isset($hazards) ? $hazards : array(), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
			var monitor = <?php echo json_encode(isset($monitor) ? $monitor : array(), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
		var hazardIconPaths = <?php echo json_encode($evacuation_hazard_icon_paths, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
			var hazardImageBase = <?php echo json_encode(site_url('hazard-image/'), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
			var locationGuidanceToast = document.getElementById('locationGuidanceToast');
			var locationGuidanceToastMessage = document.getElementById('locationGuidanceToastMessage');
			var locationGuidanceClose = document.querySelector('.location-guidance-toast__close');
			var showLocationGuidance = function (message) {
				if (!locationGuidanceToast || !locationGuidanceToastMessage) return;
				locationGuidanceToastMessage.textContent = message;
				locationGuidanceToast.hidden = false;
			};
			if (locationGuidanceClose && locationGuidanceToast) {
				locationGuidanceClose.addEventListener('click', function () {
					locationGuidanceToast.hidden = true;
				});
			}
			var directionLinks = document.querySelectorAll('[data-current-location-directions]');
			Array.prototype.forEach.call(directionLinks, function (link) {
				var card = link.closest('.evacuation-card');
				var status = card ? card.querySelector('.evacuation-card__directions-status') : null;
				var setStatus = function (message) {
					if (!status) return;
					status.textContent = message;
					status.hidden = false;
				};

				link.addEventListener('click', function (event) {
					event.preventDefault();
					showLocationGuidance('Your destination is set. Turn on Location Services on your phone and allow this site to use your location to add your current position as the starting point.');
					setStatus('Waiting for location access. Allow the request on your phone or browser to start directions from your current position.');
					var directionsTab = window.open('about:blank', '_blank');
					if (!directionsTab) {
						setStatus('A new tab could not be opened. Directions are opening in this tab.');
						showLocationGuidance('Your browser blocked a new tab. Allow pop-ups for this site if you want directions to open separately.');
						window.location.assign(link.href);
						return;
					}
					directionsTab.opener = null;
					directionsTab.document.title = 'Getting your location';
					directionsTab.document.body.textContent = 'Allow location access in your browser to start directions from your current position.';

					if (!navigator.geolocation) {
						setStatus('Location access is unavailable. Directions opened with the destination only.');
						showLocationGuidance('Location is unavailable in this browser. Check your phone’s Location Services and browser permissions; you can still use the destination in Google Maps.');
						directionsTab.location.replace(link.href);
						return;
					}

					navigator.geolocation.getCurrentPosition(function (position) {
						var directionsUrl = new URL(link.href);
						directionsUrl.searchParams.set('origin', position.coords.latitude + ',' + position.coords.longitude);
						directionsUrl.searchParams.set('dir_action', 'navigate');
						setStatus('Directions are starting from your current location.');
						showLocationGuidance('Location found. Opening Google Maps directions from your current position.');
						directionsTab.location.replace(directionsUrl.toString());
					}, function () {
						setStatus('We couldn’t access your location. Directions opened with the destination only.');
						showLocationGuidance('We couldn’t access your location. Turn on Location Services and allow location for this site in your browser settings, then tap Get directions again.');
						directionsTab.location.replace(link.href);
					}, { enableHighAccuracy: true, timeout: 15000, maximumAge: 30000 });
				});
			});

			Array.prototype.forEach.call(document.querySelectorAll('[data-center-details-open]'), function (button) {
				var dialog = document.getElementById(button.getAttribute('aria-controls'));
				if (!dialog || typeof dialog.showModal !== 'function') return;
				button.addEventListener('click', function () { dialog.showModal(); });
				var closeButton = dialog.querySelector('[data-center-details-close]');
				if (closeButton) closeButton.addEventListener('click', function () { dialog.close(); });
				dialog.addEventListener('click', function (event) {
					if (event.target === dialog) dialog.close();
				});
			});

			var distanceButton = document.getElementById('showCenterDistances');
			var distanceStatus = document.getElementById('centerDistanceStatus');
			var centerList = document.getElementById('evacuationCenterList');
			if (distanceButton && distanceStatus && centerList) {
				distanceButton.addEventListener('click', function () {
					if (!navigator.geolocation) {
						distanceStatus.textContent = 'Location access is unavailable in this browser. You can still browse and search the center list.';
						return;
					}
					distanceButton.disabled = true;
					distanceStatus.textContent = 'Waiting for your location permission to estimate distances...';
					navigator.geolocation.getCurrentPosition(function (position) {
						var latitude = position.coords.latitude;
						var longitude = position.coords.longitude;
						var cards = Array.prototype.slice.call(centerList.querySelectorAll('.evacuation-card'));
						var locatedCards = cards.map(function (card) {
							var centerLatitude = Number(card.getAttribute('data-center-lat'));
							var centerLongitude = Number(card.getAttribute('data-center-lng'));
							if (!Number.isFinite(centerLatitude) || !Number.isFinite(centerLongitude)) return null;
							var radians = Math.PI / 180;
							var latDiff = (centerLatitude - latitude) * radians;
							var lngDiff = (centerLongitude - longitude) * radians;
							var a = Math.sin(latDiff / 2) * Math.sin(latDiff / 2)
								+ Math.cos(latitude * radians) * Math.cos(centerLatitude * radians)
								* Math.sin(lngDiff / 2) * Math.sin(lngDiff / 2);
							var distance = 6371 * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
							return { card: card, distance: distance };
						});
						var missingCoordinates = locatedCards.filter(function (item) { return item === null; }).length;
						locatedCards = locatedCards.filter(function (item) { return item !== null; });
						locatedCards.sort(function (a, b) { return a.distance - b.distance; });
						locatedCards.forEach(function (item, index) {
							var distanceRow = item.card.querySelector('.evacuation-card__distance');
							var distanceValue = distanceRow ? distanceRow.querySelector('dd') : null;
							if (distanceValue) {
								distanceValue.textContent = item.distance < 1
									? Math.round(item.distance * 1000 / 50) * 50 + ' m'
									: item.distance.toFixed(1) + ' km';
								distanceRow.hidden = false;
							}
							var rank = item.card.querySelector('.evacuation-card__rank');
							if (rank) {
								rank.textContent = index === 0 ? 'Nearest by straight-line distance' : '';
								rank.hidden = index !== 0;
							}
							item.card.classList.toggle('evacuation-card--featured', index === 0);
							var marker = item.card.querySelector('.evacuation-card__marker');
							if (marker) marker.textContent = String(index + 1).padStart(2, '0');
							centerList.appendChild(item.card);
						});
						distanceStatus.textContent = locatedCards.length
							? 'Centers are sorted nearest to farthest by approximate straight-line distance. Your location is used only in this browser and is not saved. Follow the center assigned by barangay officials.'
							: 'No evacuation centers have usable coordinates for distance estimates.';
						if (missingCoordinates) {
							distanceStatus.textContent += ' ' + missingCoordinates + ' center(s) without coordinates remain unsorted.';
						}
						distanceButton.textContent = 'Update distances from my location';
						distanceButton.disabled = false;
					}, function (error) {
						var message = error.code === error.PERMISSION_DENIED
							? 'Location permission was denied. You can still browse and search the center list.'
							: (error.code === error.TIMEOUT
								? 'The location request timed out. Try again or browse the center list.'
								: 'Your location could not be determined. Try again or browse the center list.');
						distanceStatus.textContent = message;
						distanceButton.disabled = false;
					}, { enableHighAccuracy: false, timeout: 12000, maximumAge: 60000 });
				});
			}

			var mapElement = document.getElementById('evacuationMap');
			if (!mapElement || !window.L) return;
			var boundaryUrl = <?php echo json_encode($asset_url . 'data/dulag-municipality-boundary.geojson', JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
			var map = L.map(mapElement).setView([10.9525, 125.0322], 13);
			var mapLayers = window.DaguitanMapLayers.add(map, document.getElementById('evacuationMapStylePicker'));
			mapLayers.forEach(function (layer) {
				layer.on('tileerror', function () {
				var status = document.getElementById('evacuationMapStatus');
				if (status) status.textContent = 'Map tiles could not be loaded. Use the searchable evacuation-center list below for directions and contact details.';
				});
			});
			var bounds = [];
			var mapFilterItems = [];
			var activeMapFilter = 'all';
			var selectedMapBarangay = '';
			var mapFilterPicker = document.getElementById('evacuationMapFilterPicker');
			function applyMapFilters() {
				mapFilterItems.forEach(function (item) {
					var visible = (activeMapFilter === 'all' || item.category === activeMapFilter)
						&& (item.category !== 'evacuation' || !selectedMapBarangay || item.barangay === selectedMapBarangay);
					if (visible && !map.hasLayer(item.layer)) item.layer.addTo(map);
					if (!visible && map.hasLayer(item.layer)) map.removeLayer(item.layer);
				});
				if (mapFilterPicker) {
					mapFilterPicker.querySelectorAll('[data-map-filter]').forEach(function (button) {
						button.setAttribute('aria-pressed', button.getAttribute('data-map-filter') === activeMapFilter ? 'true' : 'false');
					});
				}
			}
			function registerMapFilterItem(layer, category, barangay) {
				mapFilterItems.push({
					layer: layer,
					category: category,
					barangay: String(barangay || '').trim().toLocaleLowerCase()
				});
				applyMapFilters();
			}
			if (mapFilterPicker) {
				mapFilterPicker.querySelectorAll('[data-map-filter]').forEach(function (button) {
					button.addEventListener('click', function () {
						activeMapFilter = button.getAttribute('data-map-filter') || 'all';
						applyMapFilters();
					});
				});
			}
			var stationPoint = [Number(monitor.latitude), Number(monitor.longitude)];
			if (stationPoint.every(Number.isFinite) && stationPoint[0] >= -90 && stationPoint[0] <= 90
				&& stationPoint[1] >= -180 && stationPoint[1] <= 180) {
				bounds.push(stationPoint);
				var stationIcon = L.divIcon({
					className: 'evacuation-map-marker-host',
					html: '<span class="evacuation-map-marker evacuation-map-marker--station"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2.5a7.5 7.5 0 0 0-7.5 7.5c0 5.2 7.5 12 7.5 12s7.5-6.8 7.5-12A7.5 7.5 0 0 0 12 2.5Z"></path><circle cx="12" cy="10" r="2"></circle><path d="M7.5 15.5c1.2-.8 2.4-.8 3.6 0s2.4.8 3.6 0 2.4-.8 3.6 0"></path></svg></span>',
					iconSize: [40, 46],
					iconAnchor: [20, 44],
					popupAnchor: [0, -42]
				});
				var stationPopup = document.createElement('div');
				stationPopup.className = 'evacuation-center-popup';
				var stationName = document.createElement('strong');
				stationName.textContent = monitor.station || 'Daguitan Bridge Monitoring Station';
				var stationLocation = document.createElement('span');
				stationLocation.textContent = monitor.location || 'Daguitan Bridge, Dulag, Leyte';
				var stationStatus = document.createElement('span');
				stationStatus.textContent = 'Sensor status: ' + (monitor.sensor_label || 'Unknown');
				stationPopup.appendChild(stationName);
				stationPopup.appendChild(stationLocation);
				stationPopup.appendChild(stationStatus);
				window.DaguitanMapLayers.appendGoogleMapsLinks(stationPopup, stationPoint[0], stationPoint[1]);
				var stationMarker = L.marker(stationPoint, {
					icon: stationIcon,
					title: 'Daguitan Bridge flood sensor',
					alt: 'Daguitan Bridge flood sensor'
				}).bindPopup(stationPopup);
				registerMapFilterItem(stationMarker, 'station');
			} else {
				console.error('Cannot display the flood sensor map marker because its coordinates are invalid.');
			}
			var evacuationCenterIcon = L.divIcon({
				className: 'evacuation-map-marker-host',
				html: '<span class="evacuation-map-marker evacuation-map-marker--center"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 7v10m-5-5h10"/></svg></span>',
				iconSize: [36, 42],
				iconAnchor: [18, 42],
				popupAnchor: [0, -37]
			});
			centers.forEach(function (center) {
				var point = [Number(center.latitude), Number(center.longitude)];
				bounds.push(point);
				var popup = document.createElement('div');
				popup.className = 'evacuation-center-popup';
				if (typeof center.image_url === 'string' && center.image_url !== '') {
					var photo = document.createElement('img');
					photo.className = 'evacuation-center-popup__image';
					photo.src = center.image_url;
					photo.alt = 'Photo of ' + center.name;
					photo.loading = 'lazy';
					popup.appendChild(photo);
				}
				var name = document.createElement('strong');
				name.textContent = center.name;
				var details = document.createElement('span');
				details.textContent = 'Barangay ' + center.barangay + ' · ' + center.address;
				popup.appendChild(name);
				popup.appendChild(details);
				window.DaguitanMapLayers.appendGoogleMapsLinks(popup, point[0], point[1]);
				var centerMarker = L.marker(point, {
					icon: evacuationCenterIcon,
					title: center.name + ' · Barangay ' + center.barangay,
					riseOnHover: true,
					zIndexOffset: 200
				}).bindPopup(popup);
				registerMapFilterItem(centerMarker, 'evacuation', center.barangay);
			});
			var mapBarangayFilter = document.getElementById('centerBarangayFilter');
			if (mapBarangayFilter) {
				var updateCenterMarkers = function () {
					selectedMapBarangay = mapBarangayFilter.value.trim().toLocaleLowerCase();
					applyMapFilters();
				};
				mapBarangayFilter.addEventListener('change', updateCenterMarkers);
				updateCenterMarkers();
			}
			hazards.forEach(function (hazard) {
				var point = [Number(hazard.latitude), Number(hazard.longitude)];
				bounds.push(point);
				var hazardLabel = String(hazard.type_label || 'Reported hazard');
				var hazardIconPath = Object.prototype.hasOwnProperty.call(hazardIconPaths, hazard.type)
					? hazardIconPaths[hazard.type]
					: hazardIconPaths.flood;
				var markerColor = typeof hazard.color === 'string' && /^#[0-9a-f]{6}$/i.test(hazard.color) ? hazard.color : '#b42335';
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
					riseOnHover: true
				}).bindPopup(popup);
				registerMapFilterItem(hazardMarker, hazard.type);
			});
			if (bounds.length > 1) map.fitBounds(bounds, { padding: [28, 28] });
			fetch(boundaryUrl).then(function (response) {
				if (!response.ok) throw new Error('Dulag boundary request failed with status ' + response.status);
				return response.json();
			}).then(function (boundaryData) {
				var boundaryOutline = L.geoJSON(boundaryData, {
					style: { color: '#fff', weight: 7, opacity: 0.9, fillOpacity: 0, interactive: false }
				});
				var boundary = L.geoJSON(boundaryData, {
					attribution: 'Boundary: <a href="https://data.humdata.org/dataset/philippines-administrative-levels-0-to-3" target="_blank" rel="noopener noreferrer">NAMRIA / PSA / OCHA via geoBoundaries</a> (<a href="https://creativecommons.org/licenses/by/3.0/igo/" target="_blank" rel="noopener noreferrer">CC BY 3.0 IGO</a>)',
					style: { color: '#9b1224', weight: 3, opacity: 0.98, fillColor: '#d83148', fillOpacity: 0.025, interactive: false }
				});
				registerMapFilterItem(L.layerGroup([boundaryOutline, boundary]), 'boundary');
				var boundaryBounds = boundary.getBounds();
				bounds.forEach(function (point) { boundaryBounds.extend(point); });
				if (boundaryBounds.isValid()) map.fitBounds(boundaryBounds, { padding: [28, 28], maxZoom: 11 });
			}).catch(function (error) {
				console.error('Unable to load the Dulag municipal boundary.', error);
			});
			if (window.DulagHazardOverlays && typeof window.DulagHazardOverlays.bind === 'function') {
				window.DulagHazardOverlays.bind(map, document.getElementById('evacuationOfficialHazardLayers'));
			} else {
				var overlayStatus = document.querySelector('#evacuationOfficialHazardLayers [data-hazard-overlay-status]');
				if (overlayStatus) overlayStatus.textContent = 'Official hazard map overlays could not be initialized.';
				console.error('The Dulag official hazard overlay module did not load.');
			}
		})();
	</script>
	<script src="<?php echo html_escape($asset_url); ?>js/home-language.js?v=20261207-announcement-image-size-v1"></script>
	<script src="<?php echo html_escape($asset_url); ?>js/motion.js?v=20261112-motion"></script>
</body>
</html>
