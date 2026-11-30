<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="resident-mobile-identity">
	<img class="resident-mobile-identity__logo" src="<?php echo html_escape($asset_url); ?>img/dulag-logo.png" alt="">
	<div class="resident-mobile-identity__text">
		<strong class="resident-mobile-identity__name"><?php echo html_escape($auth_name); ?></strong>
		<span class="resident-mobile-identity__role">Resident account</span>
	</div>
</div>
