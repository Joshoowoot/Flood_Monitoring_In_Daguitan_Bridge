<?php defined('BASEPATH') OR exit('No direct script access allowed');
$s = $settings;
$green_cm = number_format((float) $s['monitor_threshold_green_cm'], 2, '.', '');
$yellow_cm = number_format((float) $s['monitor_threshold_yellow_cm'], 2, '.', '');
$red_cm = number_format((float) $s['monitor_threshold_red_cm'], 2, '.', '');
$push_delivery_status = ! empty($push_delivery_configured)
	? 'Server delivery is configured.'
	: 'Server delivery is not configured.';
$auto_sync_enabled = isset($sync['automatic_enabled'])
	? (bool) $sync['automatic_enabled']
	: ! empty($s['sync_auto_enabled']);
$pending_readings = isset($sync['pending_readings']) ? (int) $sync['pending_readings'] : 0;
$pending_users = isset($sync['pending_users']) ? (int) $sync['pending_users'] : 0;
?>
<div class="admin-settings-content admin-settings-page">
<form method="post" action="<?php echo site_url('admin/settings'); ?>" class="admin-settings-grid admin-settings-page" id="adminSettingsForm">
	<?php echo csrf_field(); ?>
	<section class="glass-card admin-settings-card admin-settings-card--thresholds">
		<header class="admin-settings-card__head">
			<span class="admin-settings-card__icon" aria-hidden="true">
				<svg viewBox="0 0 24 24" fill="none"><path d="M3 14c2.2 0 2.2-2 4.5-2s2.3 2 4.5 2 2.3-2 4.5-2 2.3 2 4.5 2M3 18c2.2 0 2.2-2 4.5-2s2.3 2 4.5 2 2.3-2 4.5-2 2.3 2 4.5 2" /><path d="M12 3 8 9h8l-4-6Z" /></svg>
			</span>
			<div>
				<p class="admin-kicker">ALERT LEVELS</p>
				<h2>Flood warning thresholds</h2>
			</div>
		</header>
		<p class="admin-settings-card__intro">Configured levels are based on validated water level in centimeters. These prototype starting thresholds require confirmation against the riverbank markings before operational use.</p>
		<div class="admin-settings-threshold-ranges" aria-label="Current warning ranges">
			<div class="admin-settings-threshold-range">
				<strong>Normal · White</strong>
				<span>0 to <?php echo html_escape($green_cm); ?> cm</span>
			</div>
			<div class="admin-settings-threshold-range admin-settings-threshold-range--green">
				<strong>ALERT LEVEL 1</strong>
				<span>Above <?php echo html_escape($green_cm); ?> through <?php echo html_escape($yellow_cm); ?> cm</span>
			</div>
			<div class="admin-settings-threshold-range admin-settings-threshold-range--yellow">
				<strong>Alert Level 2</strong>
				<span>Above <?php echo html_escape($yellow_cm); ?> through <?php echo html_escape($red_cm); ?> cm</span>
			</div>
			<div class="admin-settings-threshold-range admin-settings-threshold-range--red">
				<strong>Alert Level 3</strong>
				<span>Above <?php echo html_escape($red_cm); ?> cm</span>
			</div>
		</div>
		<div class="admin-settings-fields">
			<label class="admin-settings-field" for="settingsGreenThreshold">
				<span>ALERT LEVEL 1 starting threshold</span>
				<span class="admin-settings-input-wrap">
					<input id="settingsGreenThreshold" type="number" step="0.01" min="13.44" name="monitor_threshold_green_cm" value="<?php echo html_escape($green_cm); ?>" aria-describedby="settingsGreenHelp" required>
					<span>cm</span>
				</span>
				<small id="settingsGreenHelp">Readings above this value enter official Alert Level 1.</small>
			</label>
			<label class="admin-settings-field" for="settingsYellowThreshold">
				<span>Alert Level 2 starting threshold</span>
				<span class="admin-settings-input-wrap">
					<input id="settingsYellowThreshold" type="number" step="0.01" min="0.01" name="monitor_threshold_yellow_cm" value="<?php echo html_escape($yellow_cm); ?>" aria-describedby="settingsYellowHelp" required>
					<span>cm</span>
				</span>
				<small id="settingsYellowHelp">Readings above this value enter official Alert Level 2.</small>
			</label>
			<label class="admin-settings-field" for="settingsRedThreshold">
				<span>Alert Level 3 starting threshold</span>
				<span class="admin-settings-input-wrap">
					<input id="settingsRedThreshold" type="number" step="0.01" min="0.01" name="monitor_threshold_red_cm" value="<?php echo html_escape($red_cm); ?>" aria-describedby="settingsRedHelp" required>
					<span>cm</span>
				</span>
				<small id="settingsRedHelp">Readings above this value enter official Alert Level 3.</small>
			</label>
		</div>
	</section>
	<section class="glass-card admin-settings-card admin-settings-card--monitoring">
		<header class="admin-settings-card__head">
			<span class="admin-settings-card__icon admin-settings-card__icon--sensor" aria-hidden="true">
				<svg viewBox="0 0 24 24" fill="none"><path d="M12 4v10M8.5 14a3.5 3.5 0 1 0 7 0" /><path d="M5 9a10 10 0 0 0 14 0M3 6a13 13 0 0 0 18 0M8 21h8" /></svg>
			</span>
			<div>
				<p class="admin-kicker">SENSOR SETUP</p>
				<h2>Monitoring configuration</h2>
			</div>
		</header>
		<p class="admin-settings-card__intro">The station is on the riverbank beside Daguitan Bridge. Validate its vertical reference against the existing color markings before relying on thresholds.</p>
		<div class="admin-settings-fields">
			<label class="admin-settings-field" for="settingsSensorHeight">
				<span>Vertical reference height</span>
				<span class="admin-settings-input-wrap">
					<input id="settingsSensorHeight" type="number" min="1" name="monitor_sensor_height_cm" value="<?php echo (int) $s['monitor_sensor_height_cm']; ?>" aria-describedby="settingsSensorHeightHelp" required>
					<span>cm</span>
				</span>
				<small id="settingsSensorHeightHelp">Calibrated vertical distance from the sensor face to the measurement datum, in cm.</small>
			</label>
			<label class="admin-settings-field" for="settingsOfflineAfter">
				<span>Mark sensor offline after</span>
				<span class="admin-settings-input-wrap">
					<input id="settingsOfflineAfter" type="number" min="30" name="monitor_offline_after" value="<?php echo (int) $s['monitor_offline_after']; ?>" aria-describedby="settingsOfflineHelp" required>
					<span>sec</span>
				</span>
				<small id="settingsOfflineHelp">Offline status is shown after this period without a reading.</small>
			</label>
		</div>
		<div class="admin-settings-endpoint">
			<span class="admin-settings-endpoint__label">
				<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M8 8 4 12l4 4M16 8l4 4-4 4M14 5l-4 14" /></svg>
				Device ingest endpoint
			</span>
			<code><?php echo html_escape($ingest_url); ?></code>
		</div>
	</section>
	<section class="glass-card admin-settings-card admin-settings-card--notifications">
		<header class="admin-settings-card__head">
			<span class="admin-settings-card__icon admin-settings-card__icon--notifications" aria-hidden="true">
				<svg viewBox="0 0 24 24" fill="none"><path d="M6 9a6 6 0 1 1 12 0c0 6 2.5 7 2.5 7h-15S8.5 15 8.5 9" /><path d="M10 19a2 2 0 0 0 4 0" /></svg>
			</span>
			<div>
				<p class="admin-kicker">DELIVERY PREFERENCES</p>
				<h2>Notifications</h2>
			</div>
		</header>
		<label class="admin-check">
			<input type="checkbox" name="notify_residents_push" value="1"<?php echo ! empty($s['notify_residents_push']) ? ' checked' : ''; ?>>
			<span>Resident push notifications<small>Browser push requires residents to opt in. <?php echo html_escape($push_delivery_status); ?> In-portal notices remain available.</small></span>
		</label>
		<label class="admin-check admin-check--unavailable" aria-describedby="settingsEmailHelp">
			<input type="checkbox" disabled aria-label="Resident email notifications unavailable">
			<span>Resident email notifications<small id="settingsEmailHelp">Unavailable: outbound email is not configured for this installation.</small></span>
		</label>
		<label class="admin-check">
			<input type="checkbox" name="notify_admin_on_red" value="1"<?php echo ! empty($s['notify_admin_on_red']) ? ' checked' : ''; ?>>
			<span>Alert admins on critical threshold<small>Admin alerts are sent when a red-level record is created.</small></span>
		</label>
		<label class="admin-check">
			<input type="checkbox" name="notify_admin_on_offline" value="1"<?php echo ! empty($s['notify_admin_on_offline']) ? ' checked' : ''; ?>>
			<span>Alert admins when sensor offline<small>Admin alerts are sent when the station passes its offline interval.</small></span>
		</label>
	</section>
	<section class="glass-card admin-settings-card admin-settings-card--account">
		<header class="admin-settings-card__head">
			<span class="admin-settings-card__icon admin-settings-card__icon--account" aria-hidden="true">
				<svg viewBox="0 0 24 24" fill="none"><circle cx="12" cy="8" r="3.5" /><path d="M5 20a7 7 0 0 1 14 0M18 4l1.5 1.5L22 3" /></svg>
			</span>
			<div>
				<p class="admin-kicker">ACCESS</p>
				<h2>Admin account</h2>
			</div>
		</header>
		<dl class="dash-dl">
			<div><dt>Signed in as</dt><dd><?php echo html_escape($auth_name); ?> (<?php echo html_escape($auth_user); ?>)</dd></div>
		</dl>
		<p class="admin-settings-account-note">Password changes are managed through the database or seed accounts.</p>
	</section>
	<section class="glass-card admin-settings-card admin-settings-card--storage">
		<header class="admin-settings-card__head">
			<span class="admin-settings-card__icon admin-settings-card__icon--storage" aria-hidden="true">
				<svg viewBox="0 0 24 24" fill="none"><path d="M7 18.5h11a4 4 0 0 0 .4-8A6.5 6.5 0 0 0 6 9a4.8 4.8 0 0 0 1 9.5Z" /><path d="M9 14h6m-2-2 2 2-2 2" /></svg>
			</span>
			<div>
				<p class="admin-kicker">DATA PIPELINE</p>
				<h2>Hybrid storage</h2>
			</div>
		</header>
		<dl class="dash-dl">
			<div><dt>Local database</dt><dd>MDRRMO_DULAG</dd></div>
			<div><dt>Cloud target</dt><dd id="admCloudTarget"><?php echo html_escape($sync['cloud_target']); ?></dd></div>
			<div><dt>Cloud database</dt><dd id="admCloudDatabase"><?php echo html_escape($sync['cloud_database']); ?></dd></div>
			<div><dt>Waiting to copy</dt><dd id="admWaitingCopy"><?php echo (int) $sync['pending_total']; ?> row(s)</dd></div>
			<div><dt>Last cloud copy</dt><dd id="admLastCloudCopy"><?php echo ! empty($sync['last_synced_at']) ? html_escape($sync['last_synced_at']) : 'Not yet'; ?></dd></div>
			<div><dt>Published advisories</dt><dd><?php echo (int) $published_announcements; ?></dd></div>
		</dl>
	</section>
	<section class="glass-card admin-settings-card admin-settings-card--language">
		<header class="admin-settings-card__head">
			<span class="admin-settings-card__icon" aria-hidden="true">
				<svg viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="9" /><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18" /></svg>
			</span>
			<div>
				<p class="admin-kicker">LANGUAGE</p>
				<h2>Admin interface language</h2>
			</div>
		</header>
		<p class="admin-settings-card__intro">Choose the language used across the admin portal. This preference is saved in this browser.</p>
		<?php $this->load->view('partials/home_language_picker', array('picker_id' => 'AdminSettings', 'picker_variant' => 'topbar')); ?>
	</section>
</form>
<section class="glass-card admin-settings-card admin-settings-card--sync" aria-labelledby="adminCloudSyncTitle">
	<header class="admin-settings-card__head">
		<span class="admin-settings-card__icon admin-settings-card__icon--storage" aria-hidden="true">
			<svg viewBox="0 0 24 24" fill="none"><path d="M7 18.5h11a4 4 0 0 0 .4-8A6.5 6.5 0 0 0 6 9a4.8 4.8 0 0 0 1 9.5Z" /><path d="M12 14v6m-2.5-2.5L12 20l2.5-2.5" /></svg>
		</span>
		<div>
			<p class="admin-kicker">DATA PIPELINE</p>
			<h2 id="adminCloudSyncTitle">Cloud synchronization</h2>
		</div>
	</header>
	<p class="admin-settings-card__intro">Control background cloud sending and choose what to copy during a manual sync.</p>
	<div class="admin-settings-auto-sync">
		<div class="admin-settings-auto-sync__status">
			<div>
				<strong>Automatic cloud sync</strong>
				<p><?php echo $auto_sync_enabled
					? 'On · New and pending data can be sent during normal background sync.'
					: 'Off · Pending data stays local until you manually sync it.'; ?></p>
			</div>
			<span class="admin-settings-auto-sync__badge <?php echo $auto_sync_enabled ? 'is-on' : 'is-off'; ?>">
				<?php echo $auto_sync_enabled ? 'ON' : 'OFF'; ?>
			</span>
		</div>
		<form method="post" action="<?php echo site_url('admin/auto_sync'); ?>" class="admin-settings-auto-sync__form">
			<?php echo csrf_field(); ?>
			<div class="admin-settings-auto-sync__buttons" role="group" aria-label="Automatic cloud sync">
				<button class="admin-settings-auto-sync__button <?php echo $auto_sync_enabled ? 'is-active is-on' : ''; ?>"
					type="submit" name="sync_auto_enabled" value="1" aria-pressed="<?php echo $auto_sync_enabled ? 'true' : 'false'; ?>">
					Turn automatic sync on
				</button>
				<button class="admin-settings-auto-sync__button <?php echo ! $auto_sync_enabled ? 'is-active is-off' : ''; ?>"
					type="submit" name="sync_auto_enabled" value="0" aria-pressed="<?php echo ! $auto_sync_enabled ? 'true' : 'false'; ?>">
					Turn automatic sync off
				</button>
			</div>
		</form>
	</div>
	<p class="admin-settings-card__intro">Send queued local data to the cloud or import missing water-level readings and resident accounts from the cloud to this database.</p>
	<form method="post" action="<?php echo site_url('admin/sync'); ?>" class="admin-settings-sync-form" id="adminSettingsSyncForm">
		<?php echo csrf_field(); ?>
		<input type="hidden" name="return_to" value="<?php echo html_escape(site_url('admin/settings')); ?>">
		<fieldset class="admin-settings-sync-options">
			<legend>Choose data to sync</legend>
			<label class="admin-settings-sync-option">
				<input type="radio" name="sync_scope" value="water_level" required>
				<span><strong>Water level only</strong><small>Send queued water-level readings; leave account changes and removals queued.</small></span>
			</label>
			<label class="admin-settings-sync-option">
				<input type="radio" name="sync_scope" value="user_accounts" required>
				<span><strong>User accounts only</strong><small>Send eligible account changes and queued resident removals; leave readings queued.</small></span>
			</label>
			<label class="admin-settings-sync-option">
				<input type="radio" name="sync_scope" value="both" checked required>
				<span><strong>Both</strong><small>Send queued water-level readings, account changes, and resident removals.</small></span>
			</label>
		</fieldset>
		<div class="admin-settings-sync-summary" aria-label="Pending data">
			<span>Water-level readings <strong><?php echo number_format($pending_readings); ?> pending</strong></span>
			<span>User accounts and removals <strong><?php echo number_format($pending_users); ?> pending</strong></span>
		</div>
		<div class="admin-settings-sync-actions">
			<div class="admin-settings-sync-actions__intro">
				<strong>Manual data actions</strong>
				<p>Sync sends pending or failed rows. Cloud imports add missing readings and resident accounts without replacing existing local records. Admin accounts are not imported.</p>
			</div>
			<div class="admin-settings-sync-action-buttons" role="group" aria-label="Cloud data actions">
				<button class="btn btn--primary" type="submit">
					<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M7 18H5.5a3.5 3.5 0 0 1-.2-7A6.5 6.5 0 0 1 18 9.5a4.25 4.25 0 0 1 .5 8.5H17" /><path d="M12 21v-9m-3 3 3-3 3 3" /></svg>
					<span>Sync selected data</span>
				</button>
				<button class="btn btn--ghost admin-settings-sync-delete" type="submit"
					formaction="<?php echo site_url('admin/delete_pending_readings'); ?>"
					onclick="return confirm('Delete <?php echo number_format($pending_readings); ?> pending or failed water-level reading(s) from the local database? This cannot be undone.');"<?php echo $pending_readings < 1 ? ' disabled' : ''; ?>>
					<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 7h16M10 11v6m4-6v6M5 7l1 14h12l1-14M9 7V4h6v3" /></svg>
					<span>Delete pending readings</span>
				</button>
				<button class="btn btn--ghost admin-settings-sync-pull" type="submit"
					formaction="<?php echo site_url('admin/pull_cloud_readings'); ?>"
					onclick="return confirm('Import missing water-level readings from the cloud to this local database? Existing local readings will not be replaced.');">
					<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3v12m-4-4 4 4 4-4" /><path d="M5 17v3h14v-3" /></svg>
					<span>Get readings from cloud</span>
				</button>
				<button class="btn btn--ghost admin-settings-sync-pull" type="submit"
					formaction="<?php echo site_url('admin/pull_cloud_users'); ?>"
					onclick="return confirm('Import missing resident accounts from the cloud to this local website? Existing local accounts will not be replaced. Imported accounts keep their cloud email-verification status.');">
					<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3v12m-4-4 4 4 4-4" /><path d="M5 17v3h14v-3" /></svg>
					<span>Get users from cloud</span>
				</button>
			</div>
		</div>
	</form>
</section>
<div class="admin-settings-actions">
	<p>Changes take effect after you save these settings.</p>
	<button class="btn btn--primary" type="submit" form="adminSettingsForm">
		<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 4h12l3 3v13H4V4h1Z" /><path d="M8 4v6h8V4M8 20v-6h8v6" /></svg>
		<span>Save settings</span>
	</button>
</div>
</div>
