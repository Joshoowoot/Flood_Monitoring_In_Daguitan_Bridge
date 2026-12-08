<?php
$drawer_picker_id = isset($drawer_picker_id) ? $drawer_picker_id : 'Drawer';
$drawer_home_url = isset($drawer_home_url) ? $drawer_home_url : site_url();
$drawer_show_language_picker = ! isset($drawer_show_language_picker) || $drawer_show_language_picker;
?>
<div class="drawer" id="mobileMenu" hidden>
	<div class="drawer__panel" role="dialog" aria-modal="true" aria-labelledby="menuTitle">
		<div class="drawer__head">
			<div class="drawer__brand">
				<span class="drawer__brand-mark">
					<img src="<?php echo html_escape($asset_url); ?>img/dulag-logo.png" alt="" width="44" height="44">
				</span>
				<span class="drawer__brand-copy">
					<span class="drawer__brand-name">Daguitan Flood Monitor</span>
					<span class="drawer__brand-location">Dulag, Leyte</span>
				</span>
			</div>
			<button class="icon-btn" type="button" id="menuClose" aria-label="Close menu">
				<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 6l12 12M18 6L6 18"/></svg>
			</button>
		</div>
		<div class="drawer__title">
			<h2 id="menuTitle">Menu</h2>
			<span class="drawer__title-mark" aria-hidden="true"></span>
		</div>
		<nav class="drawer__nav" aria-label="Mobile">
			<?php $this->load->view('partials/public_nav', array('nav_variant' => 'drawer')); ?>
		</nav>
		<div class="drawer__access">
			<?php if ( ! empty($auth_role)): ?>
				<a class="drawer__access-link drawer__access-link--primary" href="<?php echo html_escape($auth_role === 'admin' ? site_url('admin') : site_url('portal')); ?>">
					<svg class="drawer__access-icon" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="8" height="8" rx="2"/><rect x="13" y="3" width="8" height="5" rx="2"/><rect x="13" y="10" width="8" height="11" rx="2"/><rect x="3" y="13" width="8" height="8" rx="2"/></svg>
					<span>Dashboard</span>
				</a>
				<a class="drawer__access-link drawer__access-link--secondary" href="<?php echo html_escape($logout_url); ?>">
					<svg class="drawer__access-icon" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M10 17l5-5-5-5"/><path d="M15 12H3"/><path d="M12 3h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7"/></svg>
					<span>Sign out</span>
				</a>
			<?php else: ?>
				<a class="drawer__access-link drawer__access-link--secondary" href="<?php echo html_escape($login_user); ?>">
					<svg class="drawer__access-icon" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M10 17l5-5-5-5"/><path d="M15 12H3"/><path d="M12 3h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7"/></svg>
					<span>Sign in</span>
				</a>
				<a class="drawer__access-link drawer__access-link--primary" href="<?php echo html_escape($signup_url); ?>">
					<svg class="drawer__access-icon" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="8" r="4"/><path d="M3 21v-2a6 6 0 0 1 6-6h2"/><path d="M19 14v6m-3-3h6"/></svg>
					<span>Sign up</span>
				</a>
			<?php endif; ?>
		</div>
		<div class="drawer__footer">
			<?php if ($drawer_show_language_picker): ?>
				<?php $this->load->view('partials/home_language_picker', array('picker_id' => $drawer_picker_id, 'picker_variant' => 'drawer')); ?>
			<?php endif; ?>
			<a class="btn btn--primary btn--block drawer__live" href="<?php echo html_escape(rtrim($drawer_home_url, '/') . '#monitor'); ?>">
				<svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12h4l3-7 4 14 3-7h4"/></svg>
				<span>View Live Status</span>
			</a>
		</div>
	</div>
</div>
