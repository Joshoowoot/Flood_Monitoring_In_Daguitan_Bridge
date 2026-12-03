(() => {
  "use strict";

  const guide = document.querySelector(".help-action-guide");
  if (!guide) return;

  const tabs = [...guide.querySelectorAll('[role="tab"][data-level]')];
  const panels = [...guide.querySelectorAll("[data-level-panel]")];
  const currentStatus = guide.querySelector(".help-current-status");
  const currentLevel = document.getElementById("helpCurrentLevel");
  const sensorStatus = document.getElementById("helpSensorStatus");
  const lastUpdated = document.getElementById("helpLastUpdated");
  const statusMessage = document.getElementById("helpStatusMessage");
  const refreshButton = document.getElementById("helpRefreshStatus");
  const printButton = document.getElementById("helpPrint");
  const labels = {
    green: "Alert Level 1 · Green Warning",
    yellow: "Alert Level 2 · Yellow Warning",
    red: "Alert Level 3 · Red Warning",
    below_alert_1: "Below Alert Level 1"
  };

  const selectLevel = (level, moveFocus) => {
    tabs.forEach((tab) => {
      const selected = tab.dataset.level === level;
      tab.setAttribute("aria-selected", String(selected));
      tab.tabIndex = selected ? 0 : -1;
      if (selected && moveFocus) tab.focus();
    });
    panels.forEach((panel) => {
      panel.hidden = panel.dataset.levelPanel !== level;
    });
  };

  tabs.forEach((tab, index) => {
    tab.addEventListener("click", () => selectLevel(tab.dataset.level, false));
    tab.addEventListener("keydown", (event) => {
      let nextIndex = index;
      if (event.key === "ArrowRight") nextIndex = (index + 1) % tabs.length;
      else if (event.key === "ArrowLeft") nextIndex = (index + tabs.length - 1) % tabs.length;
      else if (event.key === "Home") nextIndex = 0;
      else if (event.key === "End") nextIndex = tabs.length - 1;
      else return;
      event.preventDefault();
      selectLevel(tabs[nextIndex].dataset.level, true);
    });
  });

  refreshButton?.addEventListener("click", async () => {
    const statusUrl = guide.dataset.statusUrl;
    if (!statusUrl) {
      statusMessage.textContent = "The monitor status address is unavailable. Open the dashboard for the latest information.";
      return;
    }

    refreshButton.disabled = true;
    statusMessage.textContent = "Refreshing monitor status…";
    try {
      const response = await fetch(statusUrl, { headers: { Accept: "application/json" }, cache: "no-store" });
      if (!response.ok) throw new Error(`Monitor status request failed (${response.status}).`);
      const payload = await response.json();
      const monitor = payload && payload.monitor;
      const level = monitor && monitor.warning_level;
      if (!payload.ok || !monitor) throw new Error("The monitor returned an invalid status.");
      const hasReading = monitor.water_level_cm !== null
        && monitor.water_level_cm !== undefined
        && monitor.water_level_cm !== ""
        && Number.isFinite(Number(monitor.water_level_cm))
        && Number(monitor.water_level_cm) >= 0;
      const isLive = hasReading && monitor.sensor_status === "online";
      const levelLabel = hasReading && labels[level]
        ? `${isLive ? "" : "Last recorded: "}${labels[level]}`
        : "Alert level unavailable";

      currentStatus.dataset.level = hasReading ? level : "unavailable";
      currentLevel.textContent = levelLabel;
      sensorStatus.textContent = `Sensor: ${isLive ? "Live · " : hasReading ? "Historical · " : ""}${monitor.sensor_label || "Status unavailable"}`;
      lastUpdated.textContent = monitor.last_updated || "Not available";
      statusMessage.textContent = isLive
        ? "Current monitor status refreshed."
        : hasReading
          ? "Showing the last recorded status; it may not reflect current conditions."
          : "No valid reading is available. Follow official announcements.";
      if (["green", "yellow", "red"].includes(level)) selectLevel(level, false);
      guide.dataset.currentLevel = hasReading ? level : "unavailable";
    } catch (error) {
      statusMessage.textContent = "Could not refresh monitor status. Check the dashboard and official announcements for updates.";
    } finally {
      refreshButton.disabled = false;
    }
  });

  printButton?.addEventListener("click", () => window.print());
})();
