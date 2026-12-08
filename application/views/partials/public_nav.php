<?php defined('BASEPATH') OR exit('No direct script access allowed');
$home_url = isset($home_url) ? $home_url : site_url();
$announcements_url = isset($announcements_url) ? $announcements_url : site_url('announcements');
$about_url = isset($about_url) ? $about_url : site_url('about');
$nav_page = isset($nav_page) ? $nav_page : 'home';
$nav_variant = isset($nav_variant) ? $nav_variant : 'desktop';
$home_active = ($nav_page === 'home');
$ann_active = ($nav_page === 'announcements');
$about_active = ($nav_page === 'about');
?>
<a href="<?php echo html_escape($home_url); ?>"<?php echo $home_active ? ' class="is-current" aria-current="page"' : ''; ?>>
	<?php if ($nav_variant === 'drawer'): ?><span class="drawer__nav-icon"><svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m3 10 9-7 9 7"/><path d="M5 9v12h14V9M9 21v-7h6v7"/></svg></span><span class="drawer__nav-label"><?php endif; ?>
	Home
	<?php if ($nav_variant === 'drawer'): ?></span><?php endif; ?>
</a>
<a href="<?php echo html_escape($announcements_url); ?>"<?php echo $ann_active ? ' class="is-current" aria-current="page"' : ''; ?>>
	<?php if ($nav_variant === 'drawer'): ?><span class="drawer__nav-icon"><svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16v16H4z"/><path d="M8 8h8M8 12h8M8 16h5"/></svg></span><span class="drawer__nav-label"><?php endif; ?>
	Announcements
	<?php if ($nav_variant === 'drawer'): ?></span><?php endif; ?>
</a>
<a href="<?php echo html_escape($about_url); ?>"<?php echo $about_active ? ' class="is-current" aria-current="page"' : ''; ?>>
	<?php if ($nav_variant === 'drawer'): ?><span class="drawer__nav-icon"><svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 11v5"/><path d="M12 8h.01"/></svg></span><span class="drawer__nav-label"><?php endif; ?>
	About
	<?php if ($nav_variant === 'drawer'): ?></span><?php endif; ?>
</a>
