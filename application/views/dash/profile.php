<?php defined('BASEPATH') OR exit('No direct script access allowed');
$portal_url = isset($portal_url) ? $portal_url : site_url('portal');
$logout_url = isset($logout_url) ? $logout_url : site_url('auth/logout');
$auth_phone = trim((string) $auth_phone);
$profile_form_values = isset($profile_form_values) && is_array($profile_form_values) ? $profile_form_values : array();
$profile_name_value = isset($profile_form_values['name']) ? $profile_form_values['name'] : $auth_name;
$profile_phone_value = isset($profile_form_values['phone']) ? $profile_form_values['phone'] : $auth_phone;
$profile_barangay_value = isset($profile_form_values['barangay']) ? $profile_form_values['barangay'] : (isset($auth_barangay) ? $auth_barangay : '');
$barangays = isset($barangays) && is_array($barangays) ? $barangays : array();
$profile_avatars = isset($profile_avatars) && is_array($profile_avatars) ? $profile_avatars : array();
$selected_profile_avatar = isset($selected_profile_avatar) ? (string) $selected_profile_avatar : '';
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
<body class="portal-page resident-portal profile-page">
	<div class="gov-bar"><div class="gov-bar__inner"><span>Republic of the Philippines · Municipality of Dulag, Leyte</span><span>Municipal Disaster Risk Reduction and Management Office</span></div></div>
	<header class="topbar"><div class="topbar__inner"><?php $this->load->view('partials/resident_mobile_identity'); ?><div class="topbar__actions"><?php $this->load->view('partials/home_language_picker', array('picker_id' => 'ResidentProfile', 'picker_variant' => 'resident')); ?><?php $this->load->view('partials/notifications_bell'); ?><button class="resident-sidebar-toggle" type="button" id="residentSidebarToggle" aria-label="Open resident navigation" aria-controls="residentSidebar" aria-expanded="false"><span></span><span></span><span></span></button></div></div></header>
	<main id="main" class="resident-layout">
		<aside class="resident-sidebar" id="residentSidebar" aria-label="Resident portal navigation"><div class="resident-sidebar__profile"><a class="resident-sidebar__avatar-button" href="<?php echo html_escape(site_url('portal/profile#profilePictureCard')); ?>" aria-label="Change profile picture" title="Change profile picture"><img class="resident-sidebar__avatar" src="<?php echo html_escape(site_url('portal/profile-image')); ?>" alt=""></a><div><strong><?php echo html_escape($auth_name); ?></strong><span>Resident account</span></div></div><nav class="resident-sidebar__nav" aria-label="Resident portal"><a href="<?php echo html_escape($portal_url); ?>">Dashboard</a><a href="<?php echo site_url('portal/go-bag'); ?>">Go Bag</a><a href="<?php echo site_url('portal/evacuation-centers'); ?>">Evacuation Centers</a><a href="<?php echo site_url('portal/announcements'); ?>">Announcements</a><a href="<?php echo site_url('portal/reports'); ?>">Flood / Hazard Reports</a><a class="is-active" href="<?php echo site_url('portal/profile'); ?>" aria-current="page">My Profile</a><a href="<?php echo site_url('portal/help'); ?>">Help / How to Use</a></nav><div class="resident-sidebar__language"><?php $this->load->view('partials/home_language_picker', array('picker_id' => 'ResidentProfileSidebar', 'picker_variant' => 'resident')); ?></div><a class="resident-sidebar__signout" href="<?php echo html_escape($logout_url); ?>">Sign out</a></aside>
		<div class="resident-layout__content">
			<section class="hero profile-page__hero">
				<div class="hero__copy">
					<p class="eyebrow">Resident account</p>
					<h1>My Profile</h1>
					<p class="lede">Manage your resident account details, profile photo or avatar, contact number, and password in one place.</p>
				</div>
			</section>
			<?php if ( ! empty($profile_notice)): ?>
				<div class="profile-message profile-message--success" role="status">
					<span><?php echo html_escape($profile_notice); ?></span>
					<button class="profile-message__close" type="button" aria-label="Dismiss notification">
						<svg viewBox="0 0 24 24" aria-hidden="true" fill="none"><path d="m6 6 12 12M18 6 6 18"/></svg>
					</button>
				</div>
			<?php endif; ?>
			<?php if ( ! empty($profile_error)): ?>
				<div class="profile-message profile-message--error" role="alert">
					<span><?php echo html_escape($profile_error); ?></span>
					<button class="profile-message__close" type="button" aria-label="Dismiss notification">
						<svg viewBox="0 0 24 24" aria-hidden="true" fill="none"><path d="m6 6 12 12M18 6 6 18"/></svg>
					</button>
				</div>
			<?php endif; ?>
			<section class="section section--tight">
				<div class="profile-grid">
					<article class="glass-card profile-card profile-picture-card" id="profilePictureCard">
						<div class="profile-picture-card__identity">
							<img class="profile-picture-card__image" src="<?php echo html_escape(site_url('portal/profile-image')); ?>" alt="Your profile picture">
							<div>
								<p class="card-kicker">Your account</p>
								<h2>Profile picture</h2>
								<p class="profile-card__intro">Choose an illustrated avatar or upload a personal photo. Your profile picture appears throughout the resident portal.</p>
							</div>
						</div>
						<div class="profile-picture-options">
							<form class="profile-picture-form profile-picture-mode" method="post" action="<?php echo html_escape(site_url('portal/profile')); ?>">
								<?php echo csrf_field(); ?>
								<input type="hidden" name="profile_form_token" value="<?php echo html_escape($profile_form_token); ?>">
								<input type="hidden" name="action" value="profile_avatar">
								<fieldset class="profile-avatar-picker">
									<legend>Illustrated avatars</legend>
									<p class="profile-avatar-picker__hint">Select a portrait for your resident account.</p>
									<div class="profile-avatar-picker__grid">
										<?php foreach ($profile_avatars as $avatar_key => $avatar): ?>
											<label class="profile-avatar-choice">
												<input
													type="radio"
													name="profile_avatar"
													value="<?php echo html_escape($avatar_key); ?>"
													data-avatar-preview="<?php echo html_escape($asset_url . 'img/resident-avatars/' . $avatar['file']); ?>"
													<?php echo $selected_profile_avatar === $avatar_key ? 'checked' : ''; ?>
													required
												>
												<span class="profile-avatar-choice__art">
													<img src="<?php echo html_escape($asset_url . 'img/resident-avatars/' . $avatar['file']); ?>" alt="" loading="lazy">
												</span>
												<span class="profile-avatar-choice__name"><?php echo html_escape($avatar['label']); ?></span>
											</label>
										<?php endforeach; ?>
									</div>
								</fieldset>
								<button class="btn btn--primary profile-avatar-picker__save" type="submit">Save avatar</button>
							</form>
							<form class="profile-photo-form profile-picture-mode" method="post" action="<?php echo html_escape(site_url('portal/profile')); ?>" enctype="multipart/form-data">
								<?php echo csrf_field(); ?>
								<input type="hidden" name="profile_form_token" value="<?php echo html_escape($profile_form_token); ?>">
								<input type="hidden" name="action" value="profile_photo">
								<div class="profile-photo-form__heading">
									<p class="profile-photo-form__eyebrow">Personal photo</p>
									<h3>Upload your own</h3>
									<p>Use a clear, recognizable photo of yourself.</p>
								</div>
								<label class="profile-photo-form__field" for="profilePhoto">
									<span class="profile-photo-form__icon" aria-hidden="true">
										<svg viewBox="0 0 24 24" fill="none"><path d="M4 7.5h3l1.5-2h7l1.5 2h3A1.5 1.5 0 0 1 21.5 9v9A1.5 1.5 0 0 1 20 19.5H4A1.5 1.5 0 0 1 2.5 18V9A1.5 1.5 0 0 1 4 7.5Z"/><circle cx="12" cy="13" r="3.5"/></svg>
									</span>
									<span class="profile-photo-form__choose">Choose a photo</span>
									<input id="profilePhoto" name="profile_photo" type="file" accept="image/jpeg,image/png,image/webp" aria-describedby="profilePhotoHelp" required>
									<small id="profilePhotoHelp">JPG, PNG, or WebP · Up to 3 MB</small>
								</label>
								<button class="btn btn--primary" type="submit">Save photo</button>
								<p class="profile-photo-form__note">Your original image is kept as-is and can be changed anytime.</p>
							</form>
						</div>
					</article>
					<article class="glass-card profile-card">
						<p class="card-kicker">Personal information</p>
						<h2>Contact details</h2>
						<form class="profile-form" method="post" action="<?php echo html_escape(site_url('portal/profile')); ?>">
							<?php echo csrf_field(); ?>
							<input type="hidden" name="profile_form_token" value="<?php echo html_escape($profile_form_token); ?>">
							<input type="hidden" name="action" value="profile">
							<label class="profile-form__field" for="profileName">
								<span>Full name</span>
								<input id="profileName" name="name" type="text" value="<?php echo html_escape($profile_name_value); ?>" minlength="2" maxlength="120" autocomplete="name" required>
							</label>
							<label class="profile-form__field" for="profilePhone">
								<span>Mobile number <small>Used for important emergency contact.</small></span>
								<input id="profilePhone" name="phone" type="tel" value="<?php echo html_escape($profile_phone_value); ?>" inputmode="tel" autocomplete="tel" pattern="09[0-9]{9}" maxlength="11" placeholder="09XXXXXXXXX" aria-describedby="profilePhoneHint">
								<small id="profilePhoneHint">Use 09 followed by 9 digits. You may leave this blank.</small>
							</label>
							<label class="profile-form__field" for="profileBarangay">
								<span>Barangay</span>
								<select id="profileBarangay" name="barangay" autocomplete="address-level3" required>
									<option value="">Select your barangay</option>
									<?php foreach ($barangays as $value => $label): ?>
										<option value="<?php echo html_escape($value); ?>"<?php echo $profile_barangay_value === $value ? ' selected' : ''; ?>><?php echo html_escape($label); ?></option>
									<?php endforeach; ?>
								</select>
								<small>Keep your barangay current for local emergency coordination.</small>
							</label>
							<div class="profile-form__actions">
								<button class="btn btn--primary" type="submit">Save contact details</button>
							</div>
						</form>
						<dl class="profile-details profile-details--compact">
							<div><dt>Username</dt><dd><?php echo html_escape($auth_user); ?><small>Username changes are not available.</small></dd></div>
							<div><dt>Account type</dt><dd>Resident</dd></div>
						</dl>
					</article>
					<article class="glass-card profile-card profile-card--security">
						<p class="card-kicker">Account security</p>
						<h2>Change password</h2>
						<p class="profile-card__intro">Enter your current password to confirm it’s you, then choose a new one.</p>
						<form class="profile-form" method="post" action="<?php echo html_escape(site_url('portal/profile')); ?>">
							<?php echo csrf_field(); ?>
							<input type="hidden" name="profile_form_token" value="<?php echo html_escape($profile_form_token); ?>">
							<input type="hidden" name="action" value="password">
							<label class="profile-form__field" for="currentPassword">
								<span>Current password</span>
								<input id="currentPassword" name="current_password" type="password" autocomplete="current-password" required>
							</label>
							<label class="profile-form__field" for="newPassword">
								<span>New password</span>
								<input id="newPassword" name="new_password" type="password" minlength="8" maxlength="4096" autocomplete="new-password" aria-describedby="passwordHint" required>
								<small id="passwordHint">Use at least 8 characters.</small>
							</label>
							<label class="profile-form__field" for="confirmPassword">
								<span>Confirm new password</span>
								<input id="confirmPassword" name="confirm_password" type="password" minlength="8" maxlength="4096" autocomplete="new-password" required>
							</label>
							<div class="profile-form__actions">
								<button class="btn btn--primary" type="submit">Update password</button>
							</div>
						</form>
					</article>
					<article class="glass-card profile-card profile-card--guidance">
						<p class="card-kicker">Resident tools</p>
						<h2>Stay prepared</h2>
						<p class="profile-card__intro">Keep your emergency plan ready and follow official MDRRMO updates.</p>
						<div class="profile-quick-links">
							<a class="profile-quick-link" href="<?php echo html_escape(site_url('portal/go-bag')); ?>"><span><strong>Go Bag checklist</strong><small>Review essential supplies and readiness.</small></span><span aria-hidden="true">→</span></a>
							<a class="profile-quick-link" href="<?php echo html_escape(site_url('portal/evacuation-centers')); ?>"><span><strong>Evacuation centers</strong><small>Find listed centers and directions.</small></span><span aria-hidden="true">→</span></a>
							<a class="profile-quick-link" href="<?php echo html_escape(site_url('portal/announcements')); ?>"><span><strong>Official announcements</strong><small>Read current advisories from MDRRMO.</small></span><span aria-hidden="true">→</span></a>
						</div>
					</article>
				</div>
			</section>
		</div>
	</main>
	<div class="resident-sidebar-backdrop" id="residentSidebarBackdrop" hidden></div>
	<nav class="bottom-nav" aria-label="Profile quick navigation">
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
		<a href="<?php echo site_url('portal/profile'); ?>" class="is-active" aria-current="page">
			<svg viewBox="0 0 24 24" aria-hidden="true" fill="none"><circle cx="12" cy="8" r="4"/><path d="M4.5 21a7.5 7.5 0 0 1 15 0"/></svg>
			<span>Profile</span>
		</a>
	</nav>
	<script>window.DAGUITAN_NOTIFY = <?php echo json_encode($notify_config, JSON_UNESCAPED_SLASHES); ?>;</script>
	<script src="<?php echo html_escape($asset_url); ?>js/notifications.js?v=20261207-push-optin-v2"></script>
	<script src="<?php echo html_escape($asset_url); ?>js/resident-sidebar.js?v=20261121-remove-sidebar-close-v123"></script>
	<script src="<?php echo html_escape($asset_url); ?>js/resident-mobile.js?v=20261007-mobile-plus2"></script>
	<script src="<?php echo html_escape($asset_url); ?>js/resident-profile.js?v=20261201-inclusive-avatars-v1"></script>
	<script src="<?php echo html_escape($asset_url); ?>js/home-language.js?v=20261207-announcement-image-size-v1"></script>
	<script src="<?php echo html_escape($asset_url); ?>js/motion.js?v=20261112-motion"></script>
</body>
</html>
