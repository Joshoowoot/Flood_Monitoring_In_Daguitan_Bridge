<?php defined('BASEPATH') OR exit('No direct script access allowed');
$portal_url = isset($portal_url) ? $portal_url : site_url('portal');
$logout_url = isset($logout_url) ? $logout_url : site_url('auth/logout');
$base_url = isset($base_url) ? $base_url : base_url();
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
	<?php echo csrf_meta(); ?>
	<meta name="theme-color" content="#9b1224">
	<meta name="description" content="Household Go Bag checklist for flood readiness in Dulag, Leyte.">
	<title><?php echo html_escape($page_title); ?> · Daguitan Flood Monitor</title>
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
<body class="portal-page resident-portal go-bag-page">
	<div class="gov-bar"><div class="gov-bar__inner"><span>Republic of the Philippines · Municipality of Dulag, Leyte</span><span>Municipal Disaster Risk Reduction and Management Office</span></div></div>
	<header class="topbar" id="topbar">
		<div class="topbar__inner">
			<?php $this->load->view('partials/resident_mobile_identity'); ?>
			<div class="topbar__actions"><?php $this->load->view('partials/home_language_picker', array('picker_id' => 'ResidentGoBag', 'picker_variant' => 'resident')); ?><?php $this->load->view('partials/notifications_bell'); ?><button class="resident-sidebar-toggle" type="button" id="residentSidebarToggle" aria-label="Open resident navigation" aria-controls="residentSidebar" aria-expanded="false"><span></span><span></span><span></span></button></div>
		</div>
	</header>
	<main id="main" class="resident-layout">
		<aside class="resident-sidebar" id="residentSidebar" aria-label="Resident portal navigation">
			<div class="resident-sidebar__profile"><a class="resident-sidebar__avatar-button" href="<?php echo html_escape(site_url('portal/profile#profilePictureCard')); ?>" aria-label="Change profile picture" title="Change profile picture"><img class="resident-sidebar__avatar" src="<?php echo html_escape(site_url('portal/profile-image')); ?>" alt=""></a><div><strong><?php echo html_escape($auth_name); ?></strong><span>Resident account</span></div></div>
			<nav class="resident-sidebar__nav" aria-label="Resident portal">
				<a href="<?php echo html_escape($portal_url); ?>">Dashboard</a>
				<a class="is-active" href="<?php echo site_url('portal/go-bag'); ?>" aria-current="page">Go Bag</a>
				<a href="<?php echo site_url('portal/evacuation-centers'); ?>">Evacuation Centers</a>
				<a href="<?php echo site_url('portal/announcements'); ?>">Announcements</a>
				<a href="<?php echo site_url('portal/reports'); ?>">Flood / Hazard Reports</a>
				<a href="<?php echo site_url('portal/profile'); ?>">My Profile</a>
				<a href="<?php echo site_url('portal/help'); ?>">Help / How to Use</a>
			</nav>
			<div class="resident-sidebar__language">
				<?php $this->load->view('partials/home_language_picker', array('picker_id' => 'ResidentGoBagSidebar', 'picker_variant' => 'resident')); ?>
			</div>
			<a class="resident-sidebar__signout" href="<?php echo html_escape($logout_url); ?>">Sign out</a>
		</aside>
		<div class="resident-layout__content">
			<section class="hero go-bag-page__hero">
				<div class="hero__copy">
					<p class="eyebrow">Resident readiness · Dulag, Leyte</p>
					<h1>Prepare your Go Bag</h1>
					<p class="lede">Keep essential supplies together so your household can move quickly when MDRRMO or barangay officials issue an evacuation instruction.</p>
				</div>
				<article class="glass-card announce-card">
					<p class="card-kicker">Before heavy rain</p>
					<h2>Keep it ready near an exit</h2>
					<p>Check medicines, batteries, drinking water, and important documents regularly.</p>
				</article>
			</section>
			<section class="go-bag-offline-callout" aria-labelledby="offlineGuideTitle">
				<div><p class="card-kicker">Works without a connection</p><h2 id="offlineGuideTitle">Keep emergency steps available offline</h2><p>Open the guide once while online so this device can keep a copy for when service is unavailable.</p></div>
				<a class="btn btn--primary" href="<?php echo html_escape(rtrim($base_url, '/') . '/offline-guide.html'); ?>">Open offline emergency guide <span aria-hidden="true">→</span></a>
				<p id="offlineGuideStatus" class="go-bag-offline-callout__status" role="status" aria-live="polite">Offline guide availability will be checked on this device.</p>
			</section>
			<section class="section section--tight go-bag-page__checklist" id="goBagChecklist" aria-labelledby="goBagChecklistTitle">
				<header class="section__head">
					<h2 id="goBagChecklistTitle">Household readiness checklist</h2>
					<p>Open a category and check off the supplies you have ready.</p>
				</header>
				<div class="go-bag-progress" role="status" aria-live="polite">
					<strong id="goBagReadyPercent">0%</strong>
					<span>of your checklist ready</span>
					<div class="go-bag-progress__track" role="progressbar" aria-label="Go Bag checklist completion" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0">
						<span id="goBagReadyBar"></span>
					</div>
				</div>
				<div class="go-bag-grid go-bag-grid--page">
					<article class="glass-card go-bag-card" data-go-bag-card>
						<button class="go-bag-card__toggle" type="button" aria-expanded="false" aria-controls="goBagDetailsDocuments">
							<span class="go-bag-card__number">01</span><span><strong>Documents</strong><small>IDs, certificates, contacts, and cash.</small></span><span class="go-bag-card__chevron" aria-hidden="true">+</span>
						</button>
						<div class="go-bag-card__details" id="goBagDetailsDocuments" hidden>
							<label><input type="checkbox" data-go-bag-item> Valid IDs and certificates</label>
							<label><input type="checkbox" data-go-bag-item> Medicines list and emergency contacts</label>
							<label><input type="checkbox" data-go-bag-item> Cash in a waterproof pouch</label>
						</div>
					</article>
					<article class="glass-card go-bag-card" data-go-bag-card>
						<button class="go-bag-card__toggle" type="button" aria-expanded="false" aria-controls="goBagDetailsFood">
							<span class="go-bag-card__number">02</span><span><strong>Water and food</strong><small>Water, food, and basic utensils.</small></span><span class="go-bag-card__chevron" aria-hidden="true">+</span>
						</button>
						<div class="go-bag-card__details" id="goBagDetailsFood" hidden>
							<label><input type="checkbox" data-go-bag-item> Drinking water</label>
							<label><input type="checkbox" data-go-bag-item> Ready-to-eat food</label>
							<label><input type="checkbox" data-go-bag-item> Manual can opener and utensils</label>
						</div>
					</article>
					<article class="glass-card go-bag-card" data-go-bag-card>
						<button class="go-bag-card__toggle" type="button" aria-expanded="false" aria-controls="goBagDetailsPower">
							<span class="go-bag-card__number">03</span><span><strong>Light and power</strong><small>Light, charging, and signaling items.</small></span><span class="go-bag-card__chevron" aria-hidden="true">+</span>
						</button>
						<div class="go-bag-card__details" id="goBagDetailsPower" hidden>
							<label><input type="checkbox" data-go-bag-item> Flashlight and spare batteries</label>
							<label><input type="checkbox" data-go-bag-item> Power bank and charging cable</label>
							<label><input type="checkbox" data-go-bag-item> Whistle</label>
						</div>
					</article>
					<article class="glass-card go-bag-card" data-go-bag-card>
						<button class="go-bag-card__toggle" type="button" aria-expanded="false" aria-controls="goBagDetailsHealth">
							<span class="go-bag-card__number">04</span><span><strong>Health and clothing</strong><small>Medicines, hygiene, and warm clothing.</small></span><span class="go-bag-card__chevron" aria-hidden="true">+</span>
						</button>
						<div class="go-bag-card__details" id="goBagDetailsHealth" hidden>
							<label><input type="checkbox" data-go-bag-item> Prescription medicines and first aid</label>
							<label><input type="checkbox" data-go-bag-item> Hygiene supplies</label>
							<label><input type="checkbox" data-go-bag-item> Change of clothes and blanket</label>
						</div>
					</article>
					<article class="glass-card go-bag-card" data-go-bag-card>
						<button class="go-bag-card__toggle" type="button" aria-expanded="false" aria-controls="goBagDetailsCommunication">
							<span class="go-bag-card__number">05</span><span><strong>Communication</strong><small>Stay connected during evacuation.</small></span><span class="go-bag-card__chevron" aria-hidden="true">+</span>
						</button>
						<div class="go-bag-card__details" id="goBagDetailsCommunication" hidden>
							<label><input type="checkbox" data-go-bag-item> Charged phone</label>
							<label><input type="checkbox" data-go-bag-item> Emergency contact list</label>
							<label><input type="checkbox" data-go-bag-item> Small radio if available</label>
						</div>
					</article>
					<article class="glass-card go-bag-card" data-go-bag-card>
						<button class="go-bag-card__toggle" type="button" aria-expanded="false" aria-controls="goBagDetailsFamily">
							<span class="go-bag-card__number">06</span><span><strong>Family needs</strong><small>Supplies for each household member.</small></span><span class="go-bag-card__chevron" aria-hidden="true">+</span>
						</button>
						<div class="go-bag-card__details" id="goBagDetailsFamily" hidden>
							<label><input type="checkbox" data-go-bag-item> Baby or senior-care supplies</label>
							<label><input type="checkbox" data-go-bag-item> Disability support items</label>
							<label><input type="checkbox" data-go-bag-item> Pet supplies if needed</label>
						</div>
					</article>
				</div>
			</section>
			<section class="section go-bag-family-plan" id="familyPlan" aria-labelledby="familyPlanTitle">
				<header class="family-plan__head">
					<div><p class="card-kicker">Plan together</p><h2 id="familyPlanTitle">Family evacuation plan</h2></div>
					<p>Agree on the details before an alert, so everyone knows where to go and how to reconnect.</p>
				</header>
				<div class="family-plan__notice">
					<strong>Private unless you choose to share</strong>
					<span>Your plan is saved only in this browser unless you actively share it below. A shared copy can be viewed by authorized MDRRMO administrators for evacuation coordination, and you can revoke access at any time. Avoid entering details you do not want stored on this device. Downloaded or printed copies may be seen by others.</span>
				</div>
				<form id="familyPlanForm" class="family-plan__form"
					data-share-url="<?php echo html_escape($family_plan_share_url); ?>"
					data-status-url="<?php echo html_escape($family_plan_status_url); ?>"
					data-revoke-url="<?php echo html_escape($family_plan_revoke_url); ?>"
					data-share-token="<?php echo html_escape($family_plan_share_token); ?>">
					<div class="family-plan__fields">
						<label class="family-plan__field" for="familyMeetingPoint">
							<span>Family meeting point</span>
							<small>Where should everyone meet if separated?</small>
							<input id="familyMeetingPoint" name="meetingPoint" type="text" maxlength="120" autocomplete="off" placeholder="Example: a safe, familiar place away from floodwater">
						</label>
						<label class="family-plan__field" for="familyEvacuationPlace">
							<span>Evacuation destination</span>
							<small>Use the location assigned by barangay officials.</small>
							<input id="familyEvacuationPlace" name="evacuationPlace" type="text" maxlength="120" autocomplete="off" placeholder="Enter your assigned evacuation location">
						</label>
						<label class="family-plan__field" for="familyContactName">
							<span>Out-of-area contact <em>(optional)</em></span>
							<small>A relative or trusted person your household can check in with.</small>
							<input id="familyContactName" name="contactName" type="text" maxlength="80" autocomplete="off" placeholder="Contact name">
						</label>
						<label class="family-plan__field" for="familyContactPhone">
							<span>Contact phone <em>(optional)</em></span>
							<small>Share the number with household members.</small>
							<input id="familyContactPhone" name="contactPhone" type="tel" maxlength="32" autocomplete="off" placeholder="Phone number">
						</label>
						<label class="family-plan__field" for="familyHouseholdCount">
							<span>People expected to evacuate <em>(optional)</em></span>
							<small>Count everyone leaving together; do not list names.</small>
							<input id="familyHouseholdCount" name="householdCount" type="number" min="1" max="50" step="1" inputmode="numeric" placeholder="Number of people">
						</label>
						<label class="family-plan__field" for="familyTransportAssistance">
							<span>Transport assistance <em>(optional)</em></span>
							<small>Will anyone need help getting to the evacuation center?</small>
							<select id="familyTransportAssistance" name="transportAssistance">
								<option value="">Select if known</option>
								<option value="needed">Assistance is needed</option>
								<option value="not_needed">No assistance needed</option>
								<option value="unsure">Not sure yet</option>
							</select>
						</label>
					</div>
					<fieldset class="family-plan__support">
						<legend>Does anyone need extra help evacuating?</legend>
						<p>Select only the support types you want to include. These categories will be shared only if you opt in below.</p>
						<div class="family-plan__support-options">
							<label><input type="checkbox" name="supportNeeds" value="Young children or infants"> Young children or infants</label>
							<label><input type="checkbox" name="supportNeeds" value="Older adults"> Older adults</label>
							<label><input type="checkbox" name="supportNeeds" value="Mobility or accessibility support"> Mobility or accessibility support</label>
							<label><input type="checkbox" name="supportNeeds" value="Medication or health supplies"> Medication or health supplies</label>
							<label><input type="checkbox" name="supportNeeds" value="Pets or service animals"> Pets or service animals</label>
						</div>
					</fieldset>
					<div class="family-plan__sharing">
						<h3>Share a copy with MDRRMO</h3>
						<p>Sharing is optional and separate from saving this plan on your device. Your evacuation destination is required; other details are optional. Clearing this device's saved plan does not remove a shared copy; use Revoke shared copy. This is not an emergency request or a replacement for official evacuation instructions.</p>
						<label class="family-plan__consent">
							<input id="familyPlanConsent" type="checkbox" value="1">
							<span>I agree to share my name, barangay, and the plan details above, including optional headcount and transport information, with authorized MDRRMO administrators for evacuation coordination. I have permission to share any contact details I entered and understand I can revoke sharing later.</span>
						</label>
						<div class="family-plan__actions family-plan__sharing-actions">
							<button class="btn btn--primary" id="familyPlanShare" type="button">Share plan with MDRRMO</button>
							<button class="btn btn--ghost" id="familyPlanRevoke" type="button"<?php echo empty($family_plan_share_status['shared']) ? ' hidden' : ''; ?>>Revoke shared copy</button>
						</div>
						<p class="family-plan__share-status" id="familyPlanShareStatus" role="status" aria-live="polite"><?php if (empty($family_plan_share_status['ok'])): ?>Sharing status could not be loaded. Refresh this page to check whether a copy is shared.<?php elseif ( ! empty($family_plan_share_status['shared'])): ?>A copy is currently shared with MDRRMO. Shared <?php echo html_escape(date('M j, Y g:i A', strtotime($family_plan_share_status['shared_at']))); ?>.<?php else: ?>No plan copy is currently shared with MDRRMO.<?php endif; ?></p>
					</div>
					<div class="family-plan__actions">
						<button class="btn btn--primary" type="submit">Save &amp; mark reviewed</button>
						<button class="btn btn--ghost" id="familyPlanDownload" type="button">Download a copy</button>
						<button class="btn btn--ghost" id="familyPlanPrint" type="button">Print plan</button>
						<button class="family-plan__clear" id="familyPlanClear" type="button">Clear this device's saved plan</button>
					</div>
					<p class="family-plan__review" id="familyPlanReview" role="status" aria-live="polite">Save your plan after reviewing it with your household to start the 90-day review reminder. Update it sooner whenever household size, transport needs, contacts, destinations, or support needs change.</p>
					<p class="family-plan__status" id="familyPlanStatus" role="status" aria-live="polite">Plan details have not been saved on this device.</p>
				</form>
			</section>
			<section class="section go-bag-page__note">
				<div class="glass-card">
					<h2>Before you leave</h2>
					<p>Follow MDRRMO and barangay instructions. Bring your Go Bag, lock your home, turn off electricity only if safe, and never cross moving floodwater.</p>
				</div>
			</section>
		</div>
	</main>
	<div class="resident-sidebar-backdrop" id="residentSidebarBackdrop" hidden></div>
	<nav class="bottom-nav" aria-label="Go Bag quick navigation">
		<a href="#main" class="is-active" aria-current="page">
			<svg viewBox="0 0 24 24" aria-hidden="true" fill="none"><path d="M7 7V5a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v2"/><rect x="4" y="7" width="16" height="14" rx="2"/><path d="M12 11v6M9 14h6"/></svg>
			<span>Go Bag</span>
		</a>
		<a href="#goBagChecklist">
			<svg viewBox="0 0 24 24" aria-hidden="true" fill="none"><path d="M9 5h10M9 12h10M9 19h10"/><path d="m3.5 5 1.5 1.5L7.5 4M3.5 12l1.5 1.5L7.5 11M3.5 19l1.5 1.5L7.5 18"/></svg>
			<span>Checklist</span>
		</a>
		<a href="#familyPlan">
			<svg viewBox="0 0 24 24" aria-hidden="true" fill="none"><circle cx="9" cy="8" r="3"/><path d="M3.5 20a5.5 5.5 0 0 1 11 0M17 8a3 3 0 0 1 0 6M17 16a4.5 4.5 0 0 1 4 4"/></svg>
			<span>Family plan</span>
		</a>
		<a href="<?php echo html_escape(site_url('portal/evacuation-centers')); ?>">
			<svg viewBox="0 0 24 24" aria-hidden="true" fill="none"><path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg>
			<span>Centers</span>
		</a>
	</nav>
	<script>window.DAGUITAN_NOTIFY = <?php echo json_encode($notify_config, JSON_UNESCAPED_SLASHES); ?>;</script>
	<script src="<?php echo html_escape($asset_url); ?>js/notifications.js?v=20261207-push-optin-v2"></script>
	<script src="<?php echo html_escape($asset_url); ?>js/resident-sidebar.js?v=20261121-remove-sidebar-close-v123"></script>
	<script src="<?php echo html_escape($asset_url); ?>js/resident-mobile.js?v=20261007-mobile-plus2"></script>
	<script>
		(function () {
			if (!('serviceWorker' in navigator)) {
				document.getElementById('offlineGuideStatus').textContent = 'This browser does not support offline guide storage. Open or print the guide while connected.';
				return;
			}
			var guideStatus = document.getElementById('offlineGuideStatus');
			var workerUrl = <?php echo json_encode(rtrim($base_url, '/') . '/sw.js', JSON_UNESCAPED_SLASHES); ?>;
			navigator.serviceWorker.register(workerUrl).then(function (registration) {
				if (registration.active) {
					guideStatus.textContent = 'Offline support is active for this site. Open the guide while online and wait for it to load before relying on it offline.';
				} else {
					guideStatus.textContent = 'Preparing offline guide storage. Keep this page open briefly while connected.';
				}
			}).catch(function () {
				guideStatus.textContent = 'Could not prepare offline guide storage. Open or print the guide while connected.';
			});
		})();
	</script>
	<script src="<?php echo html_escape($asset_url); ?>js/go-bag-plan.js?v=20261201-household-plan-fields-v1"></script>
	<script>
		(function () {
			var cards = document.querySelectorAll('[data-go-bag-card]');
			var items = document.querySelectorAll('[data-go-bag-item]');
			var percent = document.getElementById('goBagReadyPercent');
			var bar = document.getElementById('goBagReadyBar');
			function updateProgress() {
				var checked = document.querySelectorAll('[data-go-bag-item]:checked').length;
				var value = items.length ? Math.round((checked / items.length) * 100) : 0;
				percent.textContent = value + '%';
				bar.style.width = value + '%';
				bar.parentElement.setAttribute('aria-valuenow', value);
			}
			cards.forEach(function (card) {
				var toggle = card.querySelector('.go-bag-card__toggle');
				var details = card.querySelector('.go-bag-card__details');
				var chevron = card.querySelector('.go-bag-card__chevron');
				toggle.addEventListener('click', function () {
					var open = details.hidden;
					details.hidden = !open;
					toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
					chevron.textContent = open ? '-' : '+';
				});
			});
			items.forEach(function (item) { item.addEventListener('change', updateProgress); });
			updateProgress();
		})();
	</script>
	<script src="<?php echo html_escape($asset_url); ?>js/home-language.js?v=20261207-announcement-image-size-v1"></script>
	<script src="<?php echo html_escape($asset_url); ?>js/motion.js?v=20261112-motion"></script>
</body>
</html>
