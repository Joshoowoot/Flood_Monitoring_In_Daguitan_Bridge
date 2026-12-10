(function () {
  "use strict";

  const scriptElement = document.currentScript || document.querySelector('script[src*="monitor-alert-sound.js"]');
  const audioBaseUrl = new URL("../audio/", scriptElement ? scriptElement.src : window.location.href);
  const alertAudio = new Audio();
  const panel = document.createElement("aside");
  const header = document.createElement("div");
  const headingCopy = document.createElement("div");
  const icon = document.createElement("span");
  const severity = document.createElement("span");
  const title = document.createElement("strong");
  const message = document.createElement("span");
  const status = document.createElement("span");
  const playButton = document.createElement("button");
  const pauseButton = document.createElement("button");
  const stopButton = document.createElement("button");
  const actions = document.createElement("div");
  const stopReminderDelay = 15 * 60 * 1000;
  const dashboardStatusPanel = document.querySelector(".resident-dashboard .status-panel");
  let level = null;
  let running = false;
  let starting = false;
  let playing = false;
  let pausedByUser = false;
  let stoppedByUser = false;
  let timer = 0;
  let reminderTimer = 0;
  let session = 0;

  alertAudio.preload = "auto";

  const clearAcknowledgedLevel = function () {
    if (!dashboardStatusPanel) return;
    dashboardStatusPanel.classList.remove("is-alert-acknowledged");
    delete dashboardStatusPanel.dataset.acknowledgedAlertLevel;
  };

  const showAcknowledgedLevel = function () {
    if (!level || !dashboardStatusPanel) return;
    dashboardStatusPanel.dataset.acknowledgedAlertLevel = level;
    dashboardStatusPanel.classList.add("is-alert-acknowledged");
  };

  panel.className = "monitor-audio-alert";
  panel.hidden = true;
  panel.setAttribute("role", "region");
  panel.setAttribute("aria-label", "Flood warning sound controls");
  header.className = "monitor-audio-alert__header";
  headingCopy.className = "monitor-audio-alert__heading-copy";
  icon.className = "monitor-audio-alert__icon";
  icon.setAttribute("aria-hidden", "true");
  icon.textContent = "!";
  severity.className = "monitor-audio-alert__severity";
  title.className = "monitor-audio-alert__title";
  title.setAttribute("role", "alert");
  title.setAttribute("aria-live", "assertive");
  message.className = "monitor-audio-alert__message";
  message.id = "monitorAudioAlertMessage";
  status.className = "monitor-audio-alert__status";
  status.setAttribute("role", "status");
  status.setAttribute("aria-live", "polite");
  playButton.className = "monitor-audio-alert__play";
  playButton.type = "button";
  playButton.textContent = "Play alarm";
  playButton.setAttribute("aria-describedby", message.id);
  pauseButton.className = "monitor-audio-alert__pause";
  pauseButton.type = "button";
  pauseButton.textContent = "Pause alarm";
  stopButton.className = "monitor-audio-alert__stop";
  stopButton.type = "button";
  stopButton.textContent = "Stop alarm";
  actions.className = "monitor-audio-alert__actions";
  actions.append(playButton, pauseButton, stopButton);
  headingCopy.append(severity, title);
  header.append(icon, headingCopy);
  panel.append(header, message, status, actions);
  document.body.append(panel);

  const updateControls = function () {
    const active = running || starting;
    playButton.disabled = !level || active;
    playButton.textContent = pausedByUser ? "Resume alarm" : "Play alarm";
    pauseButton.disabled = !active;
    stopButton.disabled = !active && !pausedByUser;
    panel.dataset.audioState = active
      ? (playing ? "playing" : "waiting")
      : (pausedByUser ? "paused" : "stopped");
  };

  const stop = function () {
    clearAcknowledgedLevel();
    session++;
    window.clearTimeout(timer);
    timer = 0;
    window.clearTimeout(reminderTimer);
    reminderTimer = 0;
    running = false;
    starting = false;
    playing = false;
    pausedByUser = false;
    alertAudio.pause();
    alertAudio.currentTime = 0;
    updateControls();
  };

  const playCycle = function (activeSession) {
    if ((!running && !starting) || !level || playing || activeSession !== session) return;
    playing = true;
    status.textContent = "Alarm is sounding. Select Stop alarm to silence it.";
    updateControls();
    if (!pausedByUser) alertAudio.currentTime = 0;
    alertAudio.play().then(function () {
      if (activeSession !== session) return;
      running = true;
      starting = false;
      pausedByUser = false;
      updateControls();
    }).catch(function (error) {
      if (activeSession !== session) return;
      running = false;
      starting = false;
      playing = false;
      pausedByUser = false;
      status.textContent = "Automatic playback was blocked or the sound could not be played. Select Play alarm to try again.";
      updateControls();
      console.warn("Flood alert sound could not be played.", error);
    });
  };

  alertAudio.addEventListener("ended", function () {
    if (!running) return;
    playing = false;
    status.textContent = "Brief pause · the alarm will repeat.";
    updateControls();
    const activeSession = session;
    timer = window.setTimeout(function () {
      if (activeSession === session && running) playCycle(activeSession);
    }, 1000);
  });

  alertAudio.addEventListener("error", function () {
    if (!level || !alertAudio.error) return;
    running = false;
    starting = false;
    playing = false;
    window.clearTimeout(timer);
    timer = 0;
    status.textContent = "The alert sound file could not be loaded. Check that it exists in assets/audio.";
    updateControls();
    console.warn("Flood alert sound file could not be loaded.", alertAudio.error);
  });

  const start = function () {
    if (!level || running || starting) return;
    clearAcknowledgedLevel();
    panel.hidden = false;
    window.clearTimeout(reminderTimer);
    reminderTimer = 0;
    stoppedByUser = false;
    const activeSession = ++session;
    starting = true;
    status.textContent = pausedByUser
      ? "Resuming alarm…"
      : "Starting sound…";
    updateControls();
    playCycle(activeSession);
  };

  const pause = function () {
    if (!running && !starting) return;
    session++;
    window.clearTimeout(timer);
    timer = 0;
    running = false;
    starting = false;
    playing = false;
    pausedByUser = true;
    alertAudio.pause();
    status.textContent = "Alarm paused. Select Resume alarm to continue.";
    updateControls();
  };

  const stopAlarm = function () {
    stop();
    stoppedByUser = true;
    status.textContent = "Alarm stopped. It will sound again in 15 minutes if the warning is still at this level.";
    panel.hidden = true;
    showAcknowledgedLevel();
    reminderTimer = window.setTimeout(function () {
      reminderTimer = 0;
      if (!stoppedByUser || !level) return;
      status.textContent = "The warning is still at this level. Sounding the alarm again.";
      start();
    }, stopReminderDelay);
    updateControls();
  };

  const update = function (monitor, isCurrent) {
    const nextLevel = isCurrent
      && monitor
      && monitor.sensor_status === "online"
      && monitor.source !== "none"
      && (monitor.warning_level === "yellow" || monitor.warning_level === "red")
      ? monitor.warning_level
      : null;
    if (nextLevel === level) return;

    stop();
    level = nextLevel;
    stoppedByUser = false;
    if (!level) {
      panel.hidden = true;
      status.textContent = "";
      return;
    }

    alertAudio.src = new URL(level === "red" ? "RED.mp3" : "YELLOW.mp3", audioBaseUrl).href;
    alertAudio.load();
    panel.dataset.level = level;
    severity.textContent = level === "red" ? "ALERT LEVEL 3" : "ALERT LEVEL 2";
    title.textContent = level === "red" ? "Alert Level 3" : "Alert Level 2";
    message.textContent = level === "red"
      ? "Forced evacuation is under the direction of authorized local authorities. Follow official instructions and stay away from floodwater."
      : "Pre-emptive evacuation is required for households in flood-prone areas. Barangay announcements should be made through loudspeakers.";
    status.textContent = "Trying to play the alert. If your browser blocks it, select Play alarm.";
    panel.hidden = false;
    updateControls();
    start();
  };

  playButton.addEventListener("click", start);
  pauseButton.addEventListener("click", pause);
  stopButton.addEventListener("click", stopAlarm);
  document.addEventListener("visibilitychange", function () {
    if (document.hidden || !running || !alertAudio.paused) return;
    running = false;
    starting = false;
    playing = false;
    pausedByUser = true;
    window.clearTimeout(timer);
    timer = 0;
    status.textContent = "Audio was paused by the browser. Select Play alarm to resume.";
    updateControls();
  });

  window.DaguitanAlertSound = { update: update };
})();
