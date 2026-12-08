<?php defined('BASEPATH') OR exit('No direct script access allowed');
$notify_audience = isset($notify_audience) ? $notify_audience : 'user';
$notify_unread = isset($notify_unread) ? (int) $notify_unread : 0;
?>
<div class="notify-wrap" id="notifyWrap" data-audience="<?php echo html_escape($notify_audience); ?>">
	<button class="icon-btn notify-bell" type="button" id="notifyBellBtn" aria-expanded="false" aria-controls="notifyPanel" aria-haspopup="dialog" aria-label="<?php echo $notify_unread > 0 ? $notify_unread . ' unread notifications' : 'Notifications, none unread'; ?>">
		<svg class="notify-bell__icon" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8">
			<path d="M6 8a6 6 0 1 1 12 0c0 7 3 8 3 8H3s3-1 3-8"/>
			<path d="M10 19a2 2 0 0 0 4 0"/>
		</svg>
		<span class="notify-bell__badge" id="notifyBadge"<?php echo $notify_unread < 1 ? ' hidden' : ''; ?>><?php echo $notify_unread > 99 ? '99+' : $notify_unread; ?></span>
	</button>

	<div class="notify-backdrop" id="notifyBackdrop" hidden aria-hidden="true"></div>

	<div class="notify-panel" id="notifyPanel" hidden role="dialog" aria-modal="true" aria-labelledby="notifyPanelTitle">
		<div class="notify-panel__head">
			<div class="notify-panel__title-wrap">
				<span class="notify-panel__icon" aria-hidden="true">
					<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M6 8a6 6 0 1 1 12 0c0 7 3 8 3 8H3s3-1 3-8"/><path d="M10 19a2 2 0 0 0 4 0"/></svg>
				</span>
				<div>
					<h2 class="notify-panel__title" id="notifyPanelTitle">Notifications</h2>
					<p class="notify-panel__subtitle" id="notifySubtitle"><?php echo $notify_unread > 0 ? $notify_unread . ' unread' : 'You\'re all caught up'; ?></p>
				</div>
			</div>
			<button class="notify-panel__close" type="button" id="notifyCloseBtn" aria-label="Close notifications">
				<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 6l12 12M18 6L6 18"/></svg>
			</button>
		</div>
		<div class="notify-panel__toolbar">
			<div class="notify-tabs" role="tablist" aria-label="Filter notifications">
				<button class="notify-tabs__btn is-active" type="button" role="tab" aria-selected="true" data-filter="all" id="notifyTabAll">All</button>
				<button class="notify-tabs__btn" type="button" role="tab" aria-selected="false" data-filter="unread" id="notifyTabUnread">Unread</button>
			</div>
			<button class="notify-panel__mark" type="button" id="notifySoundButton" aria-pressed="true" aria-label="Turn notification sound off" title="In-page notification sound follows your device volume and browser settings">
				<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M11 5 6 9H3v6h3l5 4z"/><path d="M15 9a5 5 0 0 1 0 6M18 6a9 9 0 0 1 0 12"/></svg>
				<span id="notifySoundLabel">Notification sound on</span>
			</button>
			<button class="notify-panel__mark" type="button" id="notifyMarkAll">
				<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12l4 4L19 6"/></svg>
				Mark all read
			</button>
		</div>
		<div class="notify-push" id="notifyPush">
			<div class="notify-push__copy">
				<strong id="notifyPushTitle">Push notifications</strong>
				<p id="notifyPushStatus" role="status" aria-live="polite">Checking notification support…</p>
			</div>
			<button class="notify-push__button" type="button" id="notifyPushButton" hidden>Enable Push Notifications</button>
		</div>
		<?php if ($notify_audience === 'admin'): ?>
		<div class="notify-push__test-row" id="notifyPushTestRow" hidden>
			<button class="notify-push__button notify-push__test-button" type="button" id="notifyPushTestButton" hidden>Send test notification</button>
			<p id="notifyPushTestStatus" role="status" aria-live="polite" hidden></p>
		</div>
		<?php endif; ?>
		<p class="notify-action-status" id="notifyActionStatus" role="status" aria-live="polite" hidden></p>

		<div class="notify-panel__body">
			<ul class="notify-list" id="notifyList" aria-live="polite">
				<li class="notify-skeleton" aria-hidden="true"><span></span><span></span><span></span></li>
				<li class="notify-skeleton" aria-hidden="true"><span></span><span></span><span></span></li>
				<li class="notify-skeleton" aria-hidden="true"><span></span><span></span><span></span></li>
			</ul>
		</div>

		<div class="notify-panel__foot">
			<span>MDRRMO Dulag · Daguitan Bridge</span>
		</div>
	</div>
</div>
<?php if ($notify_audience === 'user'): ?>
<aside class="push-optin" id="pushOptin" hidden aria-labelledby="pushOptinTitle">
	<div class="push-optin__icon" aria-hidden="true">
		<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M6 8a6 6 0 1 1 12 0c0 7 3 8 3 8H3s3-1 3-8"/><path d="M10 19a2 2 0 0 0 4 0"/></svg>
	</div>
	<div class="push-optin__content">
		<strong id="pushOptinTitle">Get flood alerts on this device</strong>
		<p id="pushOptinMessage" role="status" aria-live="polite">Enable notifications to receive urgent alerts and advisories.</p>
		<button class="push-optin__enable" type="button" id="pushOptinEnable">Enable notifications</button>
	</div>
	<button class="push-optin__close" type="button" id="pushOptinClose" aria-label="Not now">×</button>
</aside>
<?php endif; ?>
<script src="<?php echo html_escape(base_url('assets/js/error-feedback-sound.js?v=20261201-error-sound-v1')); ?>"></script>
