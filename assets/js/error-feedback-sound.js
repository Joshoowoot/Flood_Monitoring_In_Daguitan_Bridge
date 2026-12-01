(function () {
  if (window.DAGUITAN_ERROR_SOUND_INITIALIZED) return;
  window.DAGUITAN_ERROR_SOUND_INITIALIZED = true;

  var scriptElement = document.currentScript || document.querySelector('script[src*="error-feedback-sound.js"]');
  var soundUrl = new URL('../audio/error_alert.wav', scriptElement ? scriptElement.src : window.location.href);
  var errorAudio = new Audio(soundUrl.href);
  var soundPreferenceKey = 'daguitanNotificationSound';
  var soundEnabled = true;
  var soundUnlocked = false;
  var soundUnlocking = false;
  var pendingErrorSound = false;
  var lastPlayedAt = 0;
  var seenMessages = new WeakMap();
  var errorSelector = '[role="alert"], [aria-live="assertive"], .admin-sms-auto-result__error';

  errorAudio.preload = 'auto';
  errorAudio.volume = 0.55;

  try {
    soundEnabled = window.localStorage.getItem(soundPreferenceKey) !== 'off';
  } catch (error) {
    console.warn('Error sound preference could not be loaded.', error);
  }

  function playErrorSound() {
    if (!soundEnabled || document.hidden) return;
    if (soundUnlocking || (!soundUnlocked && pendingErrorSound)) {
      pendingErrorSound = true;
      return;
    }
    if (Date.now() - lastPlayedAt < 900) return;

    lastPlayedAt = Date.now();
    try {
      errorAudio.muted = false;
      errorAudio.pause();
      errorAudio.currentTime = 0;
      var playback = errorAudio.play();
      if (playback && typeof playback.then === 'function') {
        playback.then(function () {
          soundUnlocked = true;
          pendingErrorSound = false;
        }).catch(function (error) {
          if (error.name === 'NotAllowedError') {
            soundUnlocked = false;
            pendingErrorSound = true;
            lastPlayedAt = 0;
            return;
          }
          console.warn('Error sound could not be played.', error);
        });
      } else {
        soundUnlocked = true;
        pendingErrorSound = false;
      }
    } catch (error) {
      console.warn('Error sound could not be played.', error);
    }
  }

  function unlockErrorSound() {
    if (!soundEnabled || soundUnlocked || soundUnlocking) return;
    soundUnlocking = true;
    try {
      errorAudio.muted = true;
      var unlock = errorAudio.play();
      if (unlock && typeof unlock.then === 'function') {
        unlock.then(function () {
          errorAudio.pause();
          errorAudio.currentTime = 0;
          errorAudio.muted = false;
          soundUnlocked = true;
          soundUnlocking = false;
          if (pendingErrorSound && !document.hidden) {
            pendingErrorSound = false;
            playErrorSound();
          }
        }).catch(function (error) {
          errorAudio.muted = false;
          soundUnlocking = false;
          if (error.name !== 'NotAllowedError' && error.name !== 'AbortError') {
            console.warn('Error sound could not be enabled.', error);
          }
        });
      } else {
        errorAudio.pause();
        errorAudio.currentTime = 0;
        errorAudio.muted = false;
        soundUnlocked = true;
        soundUnlocking = false;
      }
    } catch (error) {
      errorAudio.muted = false;
      soundUnlocking = false;
      console.warn('Error sound could not be enabled.', error);
    }
  }

  function isVisible(element) {
    if (element.hidden || element.closest('[hidden], [aria-hidden="true"]')) return false;
    var style = window.getComputedStyle(element);
    return style.display !== 'none'
      && style.visibility !== 'hidden'
      && element.getClientRects().length > 0;
  }

  function checkError(element) {
    if (!element.matches(errorSelector) || !isVisible(element)) return;
    var message = element.textContent.replace(/\s+/g, ' ').trim();
    if (!message || seenMessages.get(element) === message) return;
    seenMessages.set(element, message);
    playErrorSound();
  }

  function scanErrors(root) {
    if (root.nodeType !== 1) return;
    checkError(root);
    root.querySelectorAll(errorSelector).forEach(checkError);
  }

  function observeErrors() {
    if (!document.body) return;
    scanErrors(document.body);

    var observer = new MutationObserver(function (records) {
      records.forEach(function (record) {
        if (record.type === 'characterData') {
          if (record.target.parentElement) checkError(record.target.parentElement);
          return;
        }
        if (record.type === 'attributes') {
          checkError(record.target);
          return;
        }
        record.addedNodes.forEach(scanErrors);
        if (record.target.nodeType === 1) checkError(record.target);
      });
    });
    observer.observe(document.body, {
      subtree: true,
      childList: true,
      characterData: true,
      attributes: true,
      attributeFilter: ['class', 'hidden', 'aria-hidden'],
    });
  }

  document.addEventListener('pointerdown', unlockErrorSound, { capture: true });
  document.addEventListener('keydown', unlockErrorSound, { capture: true });
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', observeErrors, { once: true });
  } else {
    observeErrors();
  }
})();
