(function () {
  var cfg = window.DAGUITAN_NOTIFY || {};
  if (!cfg.listUrl) return;

  var wrap = document.getElementById('notifyWrap');
  var btn = document.getElementById('notifyBellBtn');
  var panel = document.getElementById('notifyPanel');
  var backdrop = document.getElementById('notifyBackdrop');
  var list = document.getElementById('notifyList');
  var badge = document.getElementById('notifyBadge');
  var markAll = document.getElementById('notifyMarkAll');
  var soundButton = document.getElementById('notifySoundButton');
  var soundLabel = document.getElementById('notifySoundLabel');
  var closeBtn = document.getElementById('notifyCloseBtn');
  var subtitle = document.getElementById('notifySubtitle');
  var actionStatus = document.getElementById('notifyActionStatus');
  var pushStatus = document.getElementById('notifyPushStatus');
  var pushButton = document.getElementById('notifyPushButton');
  var pushTestButton = document.getElementById('notifyPushTestButton');
  var pushTestRow = document.getElementById('notifyPushTestRow');
  var pushTestStatus = document.getElementById('notifyPushTestStatus');
  var pushOptin = document.getElementById('pushOptin');
  var pushOptinMessage = document.getElementById('pushOptinMessage');
  var pushOptinEnable = document.getElementById('pushOptinEnable');
  var pushOptinClose = document.getElementById('pushOptinClose');
  var pushOptinDismissed = false;
  if (pushOptin && document.body) {
    document.body.appendChild(pushOptin);
  }
  if (pushOptin) {
    try {
      pushOptinDismissed = window.sessionStorage.getItem('daguitanPushOptinDismissed') === '1';
    } catch (error) {
      console.warn('Push prompt dismissal could not be restored.', error);
    }
  }
  var open = false;
  var filter = 'all';
  var itemsCache = [];
  var loading = false;
  var fetchFailureCount = 0;
  var nextFetchAllowedAt = 0;
  var knownNotificationIds = Object.create(null);
  var notificationListInitialized = false;
  var alertedNotificationIds = Object.create(null);
  var notificationScript = document.currentScript || document.querySelector('script[src*="notifications.js"]');
  var notificationAudioUrl = new URL('../audio/ding_ding.mp3', notificationScript ? notificationScript.src : window.location.href);
  var notificationAudio = new Audio(notificationAudioUrl.href);
  var notificationAudioUnlocked = false;
  var notificationAudioUnlocking = false;
  var soundPreferenceKey = 'daguitanNotificationSound';
  var soundEnabled = true;
  notificationAudio.preload = 'auto';
  notificationAudio.volume = 0.75;

  try {
    soundEnabled = window.localStorage.getItem(soundPreferenceKey) !== 'off';
  } catch (error) {
    console.warn('Notification sound preference could not be loaded.', error);
  }

  function updateSoundButton() {
    if (!soundButton) return;
    soundButton.setAttribute('aria-pressed', soundEnabled ? 'true' : 'false');
    soundButton.setAttribute('aria-label', soundEnabled ? 'Turn notification sound off' : 'Turn notification sound on');
    if (soundLabel) soundLabel.textContent = soundEnabled ? 'Notification sound on' : 'Notification sound off';
  }

  function playNotificationSound() {
    if (!soundEnabled) return;

    try {
      notificationAudio.muted = false;
      notificationAudio.pause();
      notificationAudio.currentTime = 0;
      var playback = notificationAudio.play();
      if (playback && typeof playback.then === 'function') {
        playback.then(function () {
          notificationAudioUnlocked = true;
        }).catch(function (error) {
          console.warn('Notification sound could not be played.', error);
        });
      } else {
        notificationAudioUnlocked = true;
      }
    } catch (error) {
      console.warn('Notification sound could not be played.', error);
    }
  }

  notificationAudio.addEventListener('error', function () {
    if (notificationAudio.error) {
      console.warn('The notification sound file could not be loaded.', notificationAudio.error);
    }
  });

  function alertNewNotification(id, playSound) {
    var key = String(id || '');
    if (!key || alertedNotificationIds[key]) return false;
    alertedNotificationIds[key] = true;
    if (playSound !== false && !document.hidden) playNotificationSound();
    return true;
  }

  function unlockNotificationAudio() {
    if (!soundEnabled || notificationAudioUnlocked || notificationAudioUnlocking) return;
    notificationAudioUnlocking = true;
    try {
      notificationAudio.muted = true;
      var unlock = notificationAudio.play();
      if (unlock && typeof unlock.then === 'function') {
        unlock.then(function () {
          notificationAudio.pause();
          notificationAudio.currentTime = 0;
          notificationAudio.muted = false;
          notificationAudioUnlocked = true;
          notificationAudioUnlocking = false;
        }).catch(function (error) {
          notificationAudio.muted = false;
          notificationAudioUnlocking = false;
          if (error.name !== 'AbortError') {
            console.warn('Notification audio could not be enabled.', error);
          }
        });
      } else {
        notificationAudio.pause();
        notificationAudio.currentTime = 0;
        notificationAudio.muted = false;
        notificationAudioUnlocked = true;
        notificationAudioUnlocking = false;
      }
    } catch (error) {
      notificationAudio.muted = false;
      notificationAudioUnlocking = false;
      console.warn('Notification audio could not be enabled.', error);
    }
  }

  updateSoundButton();

  var typeMeta = {
    user_login:        { label: 'Sign-in', tone: 'info' },
    user_signup:       { label: 'New account', tone: 'success' },
    announcement:      { label: 'Advisory', tone: 'announce' },
    flood_alert:       { label: 'Flood alert', tone: 'critical' },
    admin_flood_alert: { label: 'Operations', tone: 'warning' },
    community_report:  { label: 'Resident report', tone: 'warning' },
    report_update:     { label: 'Report update', tone: 'info' },
    family_plan:       { label: 'Family plan shared', tone: 'success' },
    family_plan_revoked: { label: 'Family plan access', tone: 'info' },
  };

  function iconSvg(tone) {
    var paths = {
      info: '<path d="M12 16v-4M12 8h.01"/><circle cx="12" cy="12" r="9"/>',
      success: '<path d="M8 12l2.5 2.5L16 9"/><circle cx="12" cy="12" r="9"/>',
      announce: '<path d="M4 10v4M7 8v8M10 6v12M13 9v6M16 7v10M19 10v4"/>',
      critical: '<path d="M12 9v4M12 16h.01"/><path d="M10.3 4.7h3.4L21 19H3L10.3 4.7z"/>',
      warning: '<path d="M6 8a6 6 0 1 1 12 0c0 7 3 8 3 8H3s3-1 3-8"/><path d="M10 19a2 2 0 0 0 4 0"/>',
    };
    return '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">' + (paths[tone] || paths.info) + '</svg>';
  }

  function setBadge(count) {
    if (!badge || !btn) return;
    var n = Math.max(0, parseInt(count, 10) || 0);
    badge.hidden = n < 1;
    badge.textContent = n > 99 ? '99+' : String(n);
    btn.setAttribute('aria-label', n > 0 ? n + ' unread notifications' : 'Notifications, none unread');
    if (subtitle) {
      subtitle.textContent = n > 0 ? n + ' unread · tap to review' : "You're all caught up";
    }
    if (markAll) {
      markAll.disabled = n < 1;
    }
  }

  function escapeHtml(s) {
    return String(s)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  function filteredItems() {
    if (filter === 'unread') {
      return itemsCache.filter(function (item) { return !item.is_read; });
    }
    return itemsCache;
  }

  function renderEmpty() {
    if (!list) return;
    list.innerHTML =
      '<li class="notify-empty">' +
        '<span class="notify-empty__icon" aria-hidden="true">' +
          '<svg viewBox="0 0 24 24" width="32" height="32" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M6 8a6 6 0 1 1 12 0c0 7 3 8 3 8H3s3-1 3-8"/><path d="M10 19a2 2 0 0 0 4 0"/></svg>' +
        '</span>' +
        '<strong>' + (filter === 'unread' ? 'No unread notifications' : 'No notifications yet') + '</strong>' +
        '<p>' + (filter === 'unread' ? 'Switch to All to see earlier updates.' : 'Alerts and advisories will appear here.') + '</p>' +
      '</li>';
  }

  function renderSkeleton() {
    if (!list) return;
    list.innerHTML =
      '<li class="notify-skeleton" aria-hidden="true"><span></span><span></span><span></span></li>' +
      '<li class="notify-skeleton" aria-hidden="true"><span></span><span></span><span></span></li>' +
      '<li class="notify-skeleton" aria-hidden="true"><span></span><span></span><span></span></li>';
  }

  function renderItems() {
    if (!list) return;
    var items = filteredItems().slice().sort(function (left, right) {
      var leftUrgent = left.type === 'flood_alert' || left.type === 'admin_flood_alert';
      var rightUrgent = right.type === 'flood_alert' || right.type === 'admin_flood_alert';
      return Number(rightUrgent) - Number(leftUrgent);
    });
    if (!items.length) {
      renderEmpty();
      return;
    }
    list.innerHTML = items.map(function (item, idx) {
      var meta = typeMeta[item.type] || { label: 'Update', tone: 'info' };
      var cls = 'notify-item' + (item.is_read ? ' notify-item--read' : ' notify-item--unread');
      var link = item.link ? ' data-link="' + escapeHtml(item.link) + '"' : '';
      var action = item.link ? '<span class="notify-item__action">' + (item.type === 'flood_alert' ? 'View urgent alert' : 'Open update') + '</span>' : '';
      var chevron = item.link
        ? '<span class="notify-item__chev" aria-hidden="true"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 6l6 6-6 6"/></svg></span>'
        : '';
      return (
        '<li class="' + cls + '"' + link + ' data-id="' + item.id + '"' + (item.link ? ' role="link" tabindex="0" aria-label="' + escapeHtml(item.title + ', ' + (item.type === 'flood_alert' ? 'view urgent alert' : 'open update')) + '"' : '') + ' style="--notify-delay:' + Math.min(idx, 8) * 40 + 'ms">' +
          '<span class="notify-item__icon notify-item__icon--' + meta.tone + '">' + iconSvg(meta.tone) + '</span>' +
          '<div class="notify-item__content">' +
            '<div class="notify-item__row">' +
              '<span class="notify-item__tag">' + escapeHtml(meta.label) + '</span>' +
              '<time class="notify-item__time">' + escapeHtml(item.time_ago || '') + '</time>' +
            '</div>' +
            '<p class="notify-item__title">' + escapeHtml(item.title) + '</p>' +
            '<p class="notify-item__body">' + escapeHtml(item.body) + '</p>' +
            action +
          '</div>' +
          chevron +
        '</li>'
      );
    }).join('');
  }

  function notificationLoadMessage(error) {
    if (!navigator.onLine) return 'You appear to be offline. Reconnect and retry to load notifications.';
    if (error && error.status === 401) return 'Your session may have expired. Refresh the page and sign in again.';
    if (error && error.status === 404) return 'The notification service could not be found. Refresh the page and try again.';
    if (error && error.status >= 500) return 'The notification service is temporarily unavailable. Please retry in a moment.';
    if (error && error.name === 'AbortError') return 'The notification request timed out. Check your connection and retry.';
    if (error && error.invalidResponse) return 'The server returned an unexpected response. Refresh the page and try again.';
    return 'Could not load notifications. Check your connection and try again.';
  }

  function fetchList(showSkeleton) {
    if (loading) return Promise.resolve(false);
    if (!showSkeleton && Date.now() < nextFetchAllowedAt) return Promise.resolve(false);
    loading = true;
    if (showSkeleton) renderSkeleton();
    var controller = window.AbortController ? new window.AbortController() : null;
    var timeout = controller ? window.setTimeout(function () { controller.abort(); }, 12000) : null;
    var request = {
      credentials: 'same-origin',
      cache: 'no-store',
      headers: { Accept: 'application/json' },
    };
    if (controller) request.signal = controller.signal;
    return fetch(cfg.listUrl, request)
      .then(function (r) {
        if (!r.ok) {
          var responseError = new Error('Notification service returned HTTP ' + r.status);
          responseError.status = r.status;
          throw responseError;
        }
        return r.json().catch(function () {
          var responseError = new Error('Notification service returned invalid JSON');
          responseError.invalidResponse = true;
          throw responseError;
        });
      })
      .then(function (data) {
        if (!data || data.ok !== true || !Array.isArray(data.items)
          || typeof data.unread !== 'number' || !Number.isInteger(data.unread) || data.unread < 0) {
          var responseError = new Error('Notification response was not successful');
          responseError.invalidResponse = true;
          throw responseError;
        }
        var nextItems = data.items;
        var freshUnread = [];
        nextItems.forEach(function (item) {
          var key = String(item.id || '');
          if (!key) return;
          if (notificationListInitialized && !knownNotificationIds[key] && !item.is_read) {
            freshUnread.push(item.id);
          }
          knownNotificationIds[key] = true;
        });
        notificationListInitialized = true;
        itemsCache = nextItems;
        var shouldPlayAlert = false;
        freshUnread.forEach(function (id) {
          shouldPlayAlert = alertNewNotification(id, false) || shouldPlayAlert;
        });
        if (shouldPlayAlert && !document.hidden) playNotificationSound();
        setBadge(data.unread);
        renderItems();
        fetchFailureCount = 0;
        nextFetchAllowedAt = 0;
        return true;
      })
      .catch(function (error) {
        fetchFailureCount++;
        var retryDelay = Math.min(60000, 5000 * Math.pow(2, Math.min(fetchFailureCount - 1, 4)));
        nextFetchAllowedAt = Date.now() + retryDelay;
        if (list) {
          list.innerHTML =
            '<li class="notify-empty notify-empty--error">' +
              '<strong>Could not load notifications</strong>' +
              '<p>' + escapeHtml(notificationLoadMessage(error)) + '</p>' +
              '<button type="button" class="notify-retry" id="notifyRetry">Retry</button>' +
            '</li>';
          var retry = document.getElementById('notifyRetry');
          if (retry) retry.addEventListener('click', function () { fetchList(true); });
        }
        console.warn('Notifications could not be loaded.', error);
        return false;
      })
      .finally(function () {
        if (timeout !== null) window.clearTimeout(timeout);
        loading = false;
      });
  }

  function postJson(url, body) {
    var csrfName = document.querySelector('meta[name="csrf-token-name"]');
    var csrfToken = document.querySelector('meta[name="csrf-token"]');
    var requestBody = new URLSearchParams(body);
    if (csrfName && csrfToken) requestBody.set(csrfName.content, csrfToken.content);

    return fetch(url, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: requestBody.toString(),
    }).then(function (r) {
      if (!r.ok) throw new Error('Notification service returned HTTP ' + r.status);
      return r.json();
    });
  }

  function pushPost(body) {
    return fetch(cfg.pushSubscriptionUrl, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(body),
    }).then(function (r) {
      return r.json().catch(function () { return {}; }).then(function (data) {
        if (!r.ok || !data.ok) {
          var message = data.error === 'push_not_configured'
            ? 'Push alerts are not configured on this server.'
            : 'Push subscription could not be saved. Please try again.';
          throw new Error(message);
        }
        return data;
      });
    });
  }

  function setPushTestAvailable(available) {
    if (pushTestButton) pushTestButton.hidden = !available;
    if (pushTestRow) pushTestRow.hidden = !available;
  }

  function setPushStatus(message, buttonLabel, showButton) {
    if (pushStatus) pushStatus.textContent = message;
    if (pushButton) {
      pushButton.textContent = buttonLabel || '';
      pushButton.hidden = !showButton;
      pushButton.disabled = false;
      pushButton.classList.remove('is-busy');
    }
  }

  function setPushOptin(message, buttonLabel, action) {
    if (!pushOptin || !pushOptinMessage || !pushOptinEnable) return;
    if (pushOptinDismissed || !message || !buttonLabel) {
      pushOptin.hidden = true;
      return;
    }
    pushOptinMessage.textContent = message;
    pushOptinEnable.textContent = buttonLabel;
    pushOptinEnable.dataset.label = buttonLabel;
    pushOptinEnable.dataset.action = action || 'enable';
    pushOptin.hidden = false;
  }

  function applicationServerKey(value) {
    var padding = '='.repeat((4 - value.length % 4) % 4);
    var binary = window.atob((value + padding).replace(/-/g, '+').replace(/_/g, '/'));
    var bytes = new Uint8Array(binary.length);
    for (var i = 0; i < binary.length; i++) bytes[i] = binary.charCodeAt(i);
    return bytes;
  }

  function getPushRegistration() {
    if (!window.isSecureContext) {
      return Promise.reject(new Error('Push notifications require HTTPS. Open this site using its secure HTTPS address.'));
    }
    if (!navigator.serviceWorker || !window.PushManager) {
      return Promise.reject(new Error('This browser does not support web push alerts.'));
    }
    if (cfg.serviceWorkerUrl) {
      return navigator.serviceWorker.register(cfg.serviceWorkerUrl).then(function () {
        return navigator.serviceWorker.ready;
      });
    }
    return navigator.serviceWorker.ready;
  }

  function saveCurrentSubscription(subscription) {
    return pushPost({ action: 'subscribe', subscription: subscription.toJSON() })
      .then(function () {
        setPushStatus('Push notifications are enabled on this device. Keep browser notifications allowed and internet access available for background delivery.', 'Turn off on this device', true);
        setPushTestAvailable(true);
        setPushOptin('', '', '');
      });
  }

  function refreshPushStatus() {
    if (!pushStatus || !pushButton) return;
    if (!('Notification' in window) || !navigator.serviceWorker || !window.PushManager) {
      setPushStatus('This browser does not support web push. In-app notifications remain available.', '', false);
      setPushTestAvailable(false);
      setPushOptin('', '', '');
      return;
    }
    if (!window.isSecureContext) {
      setPushStatus('Push notifications require HTTPS. Open this site using its secure HTTPS address.', '', false);
      setPushTestAvailable(false);
      setPushOptin('', '', '');
      return;
    }
    if (!cfg.pushStatusUrl || !cfg.pushSubscriptionUrl) {
      setPushStatus('Push alerts are unavailable. In-app notifications remain available.', '', false);
      setPushTestAvailable(false);
      setPushOptin('', '', '');
      return;
    }

    fetch(cfg.pushStatusUrl, { credentials: 'same-origin' })
      .then(function (response) {
        if (!response.ok) throw new Error('Push status returned HTTP ' + response.status);
        return response.json();
      })
      .then(function (data) {
        if (!data || !data.ok || !data.push || !data.push.configured) {
          setPushStatus('Push delivery is not configured on this server. In-app notifications remain available.', '', false);
          setPushTestAvailable(false);
          setPushOptin('', '', '');
          return;
        }
        if (Notification.permission === 'denied') {
          setPushStatus('Notifications are blocked. In Chrome, open this site’s permissions (site controls beside the address bar), set Notifications to Allow, then tap Check again. In-page alerts still work while this tab is open.', 'Check again', true);
          setPushTestAvailable(false);
          setPushOptin('Notifications are blocked for this site. Change this site’s notification permission in your browser settings, then check again.', 'Check again', 'check');
          return;
        }
        return getPushRegistration().then(function (registration) {
          return registration.pushManager.getSubscription().then(function (subscription) {
            if (subscription) return saveCurrentSubscription(subscription);
            if (Notification.permission === 'granted') {
              setPushStatus('Permission is allowed. Enable Push Notifications on this device to register it for alerts.', 'Enable Push Notifications', true);
              setPushTestAvailable(false);
              setPushOptin('Finish setting up this device to receive flood alerts and urgent advisories when the portal is closed.', 'Finish setup', 'enable');
              return;
            }
            setPushStatus('Enable notifications to receive flood alerts and important advisories when this portal is closed. Your browser and device must allow background notifications.', 'Enable Push Notifications', true);
            setPushTestAvailable(false);
            setPushOptin('Get flood alerts and important advisories even when the portal is closed. Tap below, then choose Allow in your browser.', 'Enable notifications', 'enable');
          });
        });
      })
      .catch(function (error) {
        setPushStatus(error.message || 'Push alerts could not be checked. In-app notifications remain available.', 'Try again', true);
        setPushTestAvailable(false);
        setPushOptin('', '', '');
        console.warn('Push notification status could not be loaded.', error);
      });
  }

  function enablePush() {
    if (!pushButton || pushButton.disabled) return;
    pushButton.disabled = true;
    pushButton.classList.add('is-busy');
    pushButton.textContent = 'Working…';
    if (pushOptinEnable) {
      pushOptinEnable.disabled = true;
      pushOptinEnable.textContent = 'Working…';
    }

    var permission = Notification.permission === 'granted'
      ? Promise.resolve('granted')
      : Notification.requestPermission();
    permission.then(function (result) {
      if (result !== 'granted') {
        setPushStatus(result === 'denied'
          ? 'Notifications are blocked. In Chrome, open this site’s permissions (site controls beside the address bar), set Notifications to Allow, then tap Check again. In-page alerts still work while this tab is open.'
          : 'Push alerts were not enabled. You can choose to enable them later.',
        result === 'denied' ? 'Check again' : 'Enable Push Notifications', true);
        setPushOptin(
          result === 'denied'
            ? 'Notifications are blocked for this site. Change this site’s notification permission in your browser settings, then check again.'
            : 'Notifications were not enabled. You can allow them later to receive alerts when the portal is closed.',
          result === 'denied' ? 'Check again' : 'Enable notifications',
          result === 'denied' ? 'check' : 'enable'
        );
        return;
      }

      return fetch(cfg.pushStatusUrl, { credentials: 'same-origin' })
        .then(function (response) {
          if (!response.ok) throw new Error('Push status returned HTTP ' + response.status);
          return response.json();
        })
        .then(function (data) {
          if (!data || !data.ok || !data.push || !data.push.configured || !data.push.publicKey) {
            throw new Error('Push delivery is not configured on this server.');
          }
          return getPushRegistration().then(function (registration) {
            return registration.pushManager.getSubscription().then(function (subscription) {
              return subscription || registration.pushManager.subscribe({
                userVisibleOnly: true,
                applicationServerKey: applicationServerKey(data.push.publicKey),
              });
            }).then(function (subscription) {
              return saveCurrentSubscription(subscription);
            });
          });
        });
    }).catch(function (error) {
      setPushStatus(error.message || 'Push alerts could not be enabled. Please try again.', 'Try again', true);
      setPushOptin(error.message || 'Push alerts could not be enabled. Try again.', 'Try again', 'enable');
      console.warn('Push alerts could not be enabled.', error);
    }).finally(function () {
      if (pushButton) {
        pushButton.disabled = false;
        pushButton.classList.remove('is-busy');
      }
      if (pushOptinEnable) {
        pushOptinEnable.disabled = false;
        pushOptinEnable.textContent = pushOptinEnable.dataset.label || 'Enable notifications';
      }
    });
  }

  function disablePush() {
    if (!pushButton || pushButton.disabled) return;
    pushButton.disabled = true;
    pushButton.classList.add('is-busy');
    pushButton.textContent = 'Turning off…';
    getPushRegistration().then(function (registration) {
      return registration.pushManager.getSubscription().then(function (subscription) {
        if (!subscription) {
          setPushStatus('Push alerts are off for this device.', 'Enable Push Notifications', true);
          setPushTestAvailable(false);
          return;
        }
        return pushPost({ action: 'unsubscribe', endpoint: subscription.endpoint })
          .then(function () { return subscription.unsubscribe(); })
          .then(function (removed) {
            if (!removed) throw new Error('The browser could not turn off this subscription.');
            setPushStatus('Push alerts are off for this device.', 'Enable Push Notifications', true);
            setPushTestAvailable(false);
          });
      });
    }).catch(function (error) {
      setPushStatus(error.message || 'Push alerts could not be turned off. Please try again.', 'Try again', true);
      console.warn('Push alerts could not be turned off.', error);
    }).finally(function () {
      if (pushButton) {
        pushButton.disabled = false;
        pushButton.classList.remove('is-busy');
      }
    });
  }

  if (pushButton) {
    pushButton.addEventListener('click', function () {
      var label = pushButton.textContent.toLowerCase();
      if (label === 'check again') {
        refreshPushStatus();
      } else if (label.indexOf('turn off') !== -1) {
        disablePush();
      } else {
        enablePush();
      }
    });
    refreshPushStatus();
  }

  if (pushOptinEnable) {
    pushOptinEnable.addEventListener('click', function () {
      if (pushOptinEnable.disabled) return;
      if (pushOptinEnable.dataset.action === 'check') {
        refreshPushStatus();
      } else {
        enablePush();
      }
    });
  }

  if (pushOptinClose) {
    pushOptinClose.addEventListener('click', function () {
      pushOptinDismissed = true;
      pushOptin.hidden = true;
      try {
        window.sessionStorage.setItem('daguitanPushOptinDismissed', '1');
      } catch (error) {
        console.warn('Push prompt dismissal could not be saved.', error);
      }
    });
  }

  if (pushTestButton) {
    pushTestButton.addEventListener('click', function () {
      if (pushTestButton.disabled || !cfg.pushTestUrl) return;
      pushTestButton.disabled = true;
      pushTestButton.classList.add('is-busy');
      pushTestButton.textContent = 'Sending…';
      if (pushTestStatus) {
        pushTestStatus.hidden = false;
        pushTestStatus.textContent = 'Sending a test to this administrator’s subscribed devices…';
      }
      fetch(cfg.pushTestUrl, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: '{}'
      }).then(function (response) {
        return response.json().catch(function () { return {}; }).then(function (data) {
          if (!response.ok || !data.ok) {
            var message = data.error === 'no_active_subscription'
              ? 'No subscribed administrator device was found. Enable Push Notifications on the device first.'
              : data.error === 'test_rate_limited'
                ? 'Please wait one minute before sending another test.'
                : data.error === 'push_not_configured'
                  ? 'Push delivery is not configured on this server.'
                  : 'The test could not be delivered. Check the server logs and VAPID configuration.';
            throw new Error(message);
          }
          if (pushTestStatus) {
            pushTestStatus.hidden = false;
            pushTestStatus.textContent = 'Test push sent to ' + data.sent + ' subscribed device(s). Check the device notification panel.';
          }
        });
      }).catch(function (error) {
        if (pushTestStatus) {
          pushTestStatus.hidden = false;
          pushTestStatus.textContent = error.message || 'The test notification could not be sent.';
        }
        console.warn('Administrator push test failed.', error);
      }).finally(function () {
        pushTestButton.disabled = false;
        pushTestButton.classList.remove('is-busy');
        pushTestButton.textContent = 'Send test notification';
      });
    });
  }

  function markRead(id) {
    if (!cfg.readUrl || !id) return Promise.resolve();
    return postJson(cfg.readUrl, 'id=' + encodeURIComponent(id)).then(function (data) {
      if (!data || !data.ok) throw new Error('Notification could not be marked as read');
      return data;
    });
  }

  function setOpen(next) {
    open = next;
    if (!panel || !btn) return;
    if (open) {
      if (actionStatus) {
        actionStatus.hidden = true;
        actionStatus.textContent = '';
      }
      document.body.classList.add('resident-notifications-open');
      panel.hidden = false;
      if (backdrop) backdrop.hidden = false;
      requestAnimationFrame(function () {
        panel.classList.add('notify-panel--open');
        if (backdrop) backdrop.classList.add('notify-backdrop--open');
        btn.classList.add('notify-bell--active');
        if (closeBtn && window.matchMedia('(max-width: 640px)').matches) closeBtn.focus();
      });
      fetchList(true);
    } else {
      document.body.classList.remove('resident-notifications-open');
      panel.classList.remove('notify-panel--open');
      if (backdrop) backdrop.classList.remove('notify-backdrop--open');
      btn.classList.remove('notify-bell--active');
      window.setTimeout(function () {
        if (!open) {
          panel.hidden = true;
          if (backdrop) backdrop.hidden = true;
          btn.focus();
        }
      }, 220);
    }
    btn.setAttribute('aria-expanded', open ? 'true' : 'false');
  }

  function setFilter(next) {
    filter = next;
    wrap.querySelectorAll('.notify-tabs__btn').forEach(function (tab) {
      var active = tab.getAttribute('data-filter') === filter;
      tab.classList.toggle('is-active', active);
      tab.setAttribute('aria-selected', active ? 'true' : 'false');
    });
    renderItems();
  }

  if (btn) {
    btn.addEventListener('click', function (e) {
      unlockNotificationAudio();
      e.stopPropagation();
      setOpen(!open);
    });
  }

  if (soundButton) {
    soundButton.addEventListener('click', function () {
      soundEnabled = !soundEnabled;
      try {
        window.localStorage.setItem(soundPreferenceKey, soundEnabled ? 'on' : 'off');
      } catch (error) {
        console.warn('Notification sound preference could not be saved.', error);
      }
      updateSoundButton();
      if (soundEnabled) {
        playNotificationSound();
      }
    });
  }

  document.addEventListener('pointerdown', function (event) {
    if (!soundButton || !soundButton.contains(event.target)) unlockNotificationAudio();
  }, { once: true, capture: true });
  document.addEventListener('keydown', unlockNotificationAudio, { once: true, capture: true });

  if (navigator.serviceWorker) {
    navigator.serviceWorker.addEventListener('message', function (event) {
      var message = event.data;
      if (!message || message.type !== 'daguitan:push' || !message.notificationId) return;
      alertNewNotification(message.notificationId);
      fetchList(false);
    });
  }

  if (closeBtn) {
    closeBtn.addEventListener('click', function () { setOpen(false); });
  }

  if (backdrop) {
    backdrop.addEventListener('click', function () { setOpen(false); });
  }

  if (markAll) {
    markAll.addEventListener('click', function (e) {
      e.stopPropagation();
      if (!cfg.readAllUrl || markAll.disabled) return;
      markAll.classList.add('is-busy');
      postJson(cfg.readAllUrl, '').then(function (data) {
        if (!data || !data.ok) throw new Error('Notifications could not be marked as read');
        return fetchList(false);
      }).catch(function (error) {
        if (actionStatus) {
          actionStatus.hidden = false;
          actionStatus.textContent = 'Could not mark notifications as read. Please try again.';
        }
        console.warn('Notifications could not be marked as read.', error);
      }).finally(function () {
        markAll.classList.remove('is-busy');
      });
    });
  }

  wrap.querySelectorAll('.notify-tabs__btn').forEach(function (tab) {
    tab.addEventListener('click', function (e) {
      e.stopPropagation();
      setFilter(tab.getAttribute('data-filter') || 'all');
    });
  });

  if (list) {
    list.addEventListener('click', function (e) {
      var li = e.target.closest('.notify-item');
      if (!li) return;
      var id = li.getAttribute('data-id');
      var link = li.getAttribute('data-link');
      li.classList.add('notify-item--pressed');
      markRead(id).then(function () {
        var item = itemsCache.find(function (x) { return String(x.id) === String(id); });
        if (item) item.is_read = true;
        li.classList.remove('notify-item--unread');
        li.classList.add('notify-item--read');
        setBadge(itemsCache.filter(function (x) { return !x.is_read; }).length);
        window.setTimeout(function () {
          setOpen(false);
          if (link) window.location.href = link;
        }, link ? 180 : 0);
      }).catch(function (error) {
        li.classList.remove('notify-item--pressed');
        if (actionStatus) {
          actionStatus.hidden = false;
          actionStatus.textContent = 'Could not update this notification. Please try again.';
        }
        console.warn('Notification could not be marked as read.', error);
      });
    });
    list.addEventListener('keydown', function (event) {
      var li = event.target.closest('.notify-item[role="link"]');
      if (li && (event.key === 'Enter' || event.key === ' ')) {
        event.preventDefault();
        li.click();
      }
    });
  }

  document.addEventListener('click', function (e) {
    if (open && wrap && !wrap.contains(e.target)) {
      setOpen(false);
    }
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && open) setOpen(false);
  });

  fetchList(false);
  setInterval(function () {
    if (!document.hidden && navigator.onLine) fetchList(false);
  }, cfg.pollMs || 10000);
  document.addEventListener('visibilitychange', function () {
    if (!document.hidden && navigator.onLine) fetchList(false);
  });
  window.addEventListener('focus', function () {
    if (navigator.onLine) fetchList(false);
  });
  window.addEventListener('online', function () {
    nextFetchAllowedAt = 0;
    fetchList(false);
  });
})();
