(() => {
  "use strict";

  const data = window.DAGUITAN || {};

  const topbar = document.getElementById("topbar");
  const onScroll = () => topbar?.classList.toggle("is-scrolled", window.scrollY > 8);
  window.addEventListener("scroll", onScroll, { passive: true });
  onScroll();

  const alertDialog = document.getElementById("residentAlertDialog");
  const alertTitle = document.getElementById("residentAlertDialogTitle");
  const alertBody = document.getElementById("residentAlertDialogBody");
  const alertLevel = document.getElementById("residentAlertDialogLevel");
  const alertLevelBadge = document.getElementById("residentAlertDialogLevelBadge");
  const alertTarget = document.getElementById("residentAlertDialogTarget");
  const alertImages = document.getElementById("residentAlertDialogImages");
  let alertTrigger = null;

  const createAlertIcon = (name, className) => {
    const paths = {
      alert: ["M12 3 2.8 20h18.4L12 3Z", "M12 9v5m0 3h.01"],
      check: ["M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18Z", "m8 12 2.5 2.5L16 9"],
      info: ["M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18Z", "M12 11v5m0-8h.01"],
      shield: ["M12 3 19 6v5c0 4.7-2.9 8-7 10-4.1-2-7-5.3-7-10V6l7-3Z", "m9 12 2 2 4-4"],
      document: ["M6 3.5h8l4 4V21H6z", "M14 4v4h4M9 13h6m-6 4h6"],
    };
    const svg = document.createElementNS("http://www.w3.org/2000/svg", "svg");
    svg.setAttribute("viewBox", "0 0 24 24");
    svg.setAttribute("fill", "none");
    svg.setAttribute("stroke", "currentColor");
    svg.setAttribute("stroke-width", "1.8");
    svg.setAttribute("stroke-linecap", "round");
    svg.setAttribute("stroke-linejoin", "round");
    svg.setAttribute("aria-hidden", "true");
    svg.setAttribute("focusable", "false");
    if (className) svg.classList.add(className);

    (paths[name] || paths.info).forEach((pathData) => {
      const path = document.createElementNS("http://www.w3.org/2000/svg", "path");
      path.setAttribute("d", pathData);
      svg.append(path);
    });
    return svg;
  };

  const closeAlertDialog = () => {
    if (alertDialog?.open) alertDialog.close();
  };

  const renderAlertBody = (body) => {
    const fragment = document.createDocumentFragment();
    const lines = String(body || "").replace(/\r\n?/g, "\n").split("\n");
    let paragraphLines = [];
    let list = null;
    let section = "";

    const appendParagraph = () => {
      const text = paragraphLines.join(" ").trim();
      paragraphLines = [];
      if (!text) return;

      const paragraph = document.createElement("p");
      if (/^ATTENTION\b/i.test(text)) {
        paragraph.className = "resident-alert-dialog__lead";
        paragraph.append(createAlertIcon("alert", "resident-alert-dialog__body-icon"));
      } else if (/^MAG-ANDAM\b/i.test(text)) {
        paragraph.className = "resident-alert-dialog__closing";
      } else if (section.includes("important reminder")) {
        paragraph.className = "resident-alert-dialog__note";
        paragraph.append(createAlertIcon("info", "resident-alert-dialog__body-icon"));
      }
      paragraph.append(document.createTextNode(text));
      fragment.append(paragraph);
    };

    lines.forEach((rawLine) => {
      const line = rawLine.trim();
      if (!line) {
        appendParagraph();
        list = null;
        return;
      }

      const bullet = line.match(/^(?:[•▪◦*-]|\d+[.)])\s+(.+)$/);
      if (bullet) {
        appendParagraph();
        if (!list) {
          list = document.createElement("ul");
          list.className = "resident-alert-dialog__list";
          fragment.append(list);
        }
        const item = document.createElement("li");
        item.append(
          createAlertIcon("check", "resident-alert-dialog__list-icon"),
          document.createTextNode(bullet[1])
        );
        list.append(item);
        return;
      }
      list = null;

      const heading = line.replace(/:\s*$/, "").replace(/^[^A-Za-z0-9]*/, "").trim();
      if (line.endsWith(":") && heading.length > 0 && heading.length <= 80 && heading === heading.toUpperCase()) {
        appendParagraph();
        section = heading.toLowerCase();
        const sectionHeading = document.createElement("h3");
        sectionHeading.className = "resident-alert-dialog__section-heading";
        const iconName = section.includes("safety") ? "shield" : section.includes("reminder") ? "info" : "document";
        sectionHeading.append(createAlertIcon(iconName, "resident-alert-dialog__section-icon"), document.createTextNode(
          heading.toLowerCase().replace(/\b[a-z]/g, (letter) => letter.toUpperCase())
        ));
        fragment.append(sectionHeading);
        return;
      }

      paragraphLines.push(line);
    });

    appendParagraph();
    alertBody.replaceChildren(fragment);
  };

  const openAlert = (trigger) => {
    if (!alertDialog || !alertTitle || !alertBody || !alertLevel || !alertTarget) return;
    alertTrigger = trigger;
    alertTitle.textContent = trigger.dataset.alertTitle || "Alert";
    renderAlertBody(trigger.dataset.alertBody || "No additional details are available.");
    alertLevel.textContent = trigger.dataset.alertLabel || "Information";
    alertTarget.textContent = trigger.dataset.alertTarget || "Municipality-wide";
    if (alertLevelBadge) alertLevelBadge.dataset.level = trigger.dataset.alertLevel || "info";
    if (alertImages) {
      alertImages.replaceChildren();
      const template = trigger.querySelector(".resident-alert-images-template");
      if (template?.tagName === "TEMPLATE") {
        alertImages.append(...template.content.cloneNode(true).children);
        alertImages.hidden = alertImages.children.length === 0;
      } else {
        alertImages.hidden = true;
      }
    }
    if (typeof alertDialog.showModal === "function") alertDialog.showModal();
    else alertDialog.setAttribute("open", "");
  };

  document.querySelectorAll("[data-alert-open]").forEach((trigger) => {
    trigger.addEventListener("click", () => openAlert(trigger));
    trigger.addEventListener("keydown", (event) => {
      if (event.key !== "Enter" && event.key !== " ") return;
      event.preventDefault();
      openAlert(trigger);
    });
  });

  document.querySelector("[data-alert-close]")?.addEventListener("click", closeAlertDialog);
  alertDialog?.addEventListener("click", (event) => {
    if (event.target === alertDialog) closeAlertDialog();
  });
  alertDialog?.addEventListener("close", () => {
    alertTrigger?.focus();
    alertTrigger = null;
  });

  const menu = document.getElementById("mobileMenu");
  const menuBtn = document.getElementById("menuBtn");
  const menuClose = document.getElementById("menuClose");

  const setMenu = (open) => {
    if (!menu || !menuBtn) return;
    const wasOpen = !menu.hidden;
    if (wasOpen === open) return;
    menu.hidden = !open;
    menuBtn.setAttribute("aria-expanded", String(open));
    document.body.style.overflow = open ? "hidden" : "";
    if (open) menuClose?.focus();
    else menuBtn.focus();
  };

  menuBtn?.addEventListener("click", () => setMenu(true));
  menuClose?.addEventListener("click", () => setMenu(false));
  menu?.addEventListener("keydown", (event) => {
    if (event.key === "Escape") {
      event.preventDefault();
      setMenu(false);
      return;
    }

    if (event.key !== "Tab") return;
    const focusable = [...menu.querySelectorAll('a[href], button:not([disabled]), [tabindex]:not([tabindex="-1"])')]
      .filter((element) => !element.closest("[hidden]"));
    if (!focusable.length) return;

    const first = focusable[0];
    const last = focusable[focusable.length - 1];
    if (event.shiftKey && document.activeElement === first) {
      event.preventDefault();
      last.focus();
    } else if (!event.shiftKey && document.activeElement === last) {
      event.preventDefault();
      first.focus();
    }
  });
  menu?.addEventListener("click", (event) => {
    if (event.target === menu) setMenu(false);
    if (event.target.closest("a")) setMenu(false);
  });
  menu?.querySelectorAll("a").forEach((link) => {
    link.addEventListener("click", () => setMenu(false));
  });
  const counters = document.querySelectorAll("[data-count]");
  const animateCount = (el) => {
    const target = Number(el.dataset.count);
    const suffix = el.dataset.suffix || "";
    if (Number.isNaN(target) || window.matchMedia("(prefers-reduced-motion: reduce)").matches) {
      el.textContent = `${target.toFixed(2)}${suffix}`;
      return;
    }
    const start = performance.now();
    const tick = (now) => {
      const t = Math.min(1, (now - start) / 900);
      const eased = 1 - (1 - t) ** 3;
      el.textContent = `${(target * eased).toFixed(2)}${suffix}`;
      if (t < 1) requestAnimationFrame(tick);
    };
    requestAnimationFrame(tick);
  };
  counters.forEach(animateCount);

  let deferredPrompt = null;
  const installBtn = document.getElementById("installBtn");
  const installHint = document.getElementById("installHint");

  window.addEventListener("beforeinstallprompt", (event) => {
    event.preventDefault();
    deferredPrompt = event;
  });

  installBtn?.addEventListener("click", async () => {
    if (deferredPrompt) {
      deferredPrompt.prompt();
      await deferredPrompt.userChoice;
      deferredPrompt = null;
      return;
    }
    if (installHint) installHint.hidden = false;
  });

  if ("serviceWorker" in navigator) {
    const manifest = document.querySelector('link[rel="manifest"]');
    const swUrl = data.serviceWorkerUrl || (manifest ? new URL("sw.js", manifest.href).href : "");
    if (swUrl) {
      navigator.serviceWorker.register(swUrl).catch((error) => {
        console.error("Daguitan offline support could not start.", error);
      });
    }
  }

  const arrows = { rising: "↑", falling: "↓", steady: "→" };
  const fmtRate = (n) => `${n > 0 ? "+" : ""}${Number(n).toFixed(2)} cm/min`;

  const closeAnnouncementDialog = (dialog) => {
    if (dialog.open) dialog.close();
    const card = dialog.closest(".announce-item");
    const trigger = card?.querySelector(".announce-item__trigger");
    card?.classList.remove("is-expanded");
    trigger?.setAttribute("aria-expanded", "false");
  };

  document.addEventListener("click", (event) => {
    const closeButton = event.target.closest("[data-close-announcement]");
    if (closeButton) {
      const dialog = closeButton.closest("dialog");
      if (dialog) closeAnnouncementDialog(dialog);
      return;
    }

    const toggle = event.target.closest("[data-toggle-announcement]");
    if (!toggle) return;
    const container = toggle.closest("#announceBody, .announce-item");
    if (!container) return;
    const expanded = container.classList.toggle("is-expanded");
    toggle.setAttribute("aria-expanded", String(expanded));
    if (toggle.classList.contains("announce-item__trigger")) {
      const details = document.getElementById(toggle.getAttribute("aria-controls"));
      if (details?.tagName === "DIALOG" && typeof details.showModal === "function") {
        if (expanded && !details.open) details.showModal();
        if (!expanded && details.open) details.close();
      } else if (details) {
        details.hidden = !expanded;
      }
      return;
    }
    toggle.textContent = expanded
      ? "Show less"
      : toggle.classList.contains("announce-item__toggle")
        ? "Read full announcement"
        : "Read full advisory";
  });

  document.querySelectorAll(".announce-item__details").forEach((dialog) => {
    if (dialog.tagName !== "DIALOG") return;
    dialog.addEventListener("close", () => {
      closeAnnouncementDialog(dialog);
    });
  });

  document.querySelectorAll("[data-toggle-announcement]").forEach((toggle) => {
    if (toggle.classList.contains("announce-item__trigger")) return;
    const copy = document.getElementById(toggle.getAttribute("aria-controls"));
    if (copy) toggle.hidden = copy.textContent.trim().length <= 220;
  });

  const announcementList = document.querySelector("#notices .announce-list");
  const announcementSearch = document.getElementById("announcementSearch");
  const announcementSort = document.getElementById("announcementSort");
  const announcementResults = document.getElementById("announcementResults");
  const announcementNoResults = document.getElementById("announcementNoResults");
  const announcementPagination = document.getElementById("announcementPagination");
  const announcementPageLabel = document.getElementById("announcementPageLabel");
  const announcementPageSize = 6;

  if (
    announcementList &&
    announcementSearch &&
    announcementSort &&
    announcementResults &&
    announcementNoResults &&
    announcementPagination &&
    announcementPageLabel
  ) {
    const announcementCards = Array.from(announcementList.querySelectorAll(".announce-item"));
    const pageButtons = announcementPagination.querySelectorAll("[data-notice-page]");
    const filterButtons = document.querySelectorAll("[data-notice-filter]");
    let activeFilter = "all";
    let activePage = 1;

    const announcementTimestamp = (card) => {
      const value = card.dataset.announcementDate || "";
      const parsed = Date.parse(value.includes(" ") ? value.replace(" ", "T") : value);
      return Number.isNaN(parsed) ? 0 : parsed;
    };

    const renderAnnouncements = () => {
      const query = announcementSearch.value.trim().toLocaleLowerCase();
      const direction = announcementSort.value === "oldest" ? 1 : -1;
      const matches = announcementCards
        .filter((card) => {
          const matchesFilter = activeFilter === "all" || card.dataset.announcementLevel === activeFilter;
          const matchesSearch = !query || card.textContent.toLocaleLowerCase().includes(query);
          return matchesFilter && matchesSearch;
        })
        .sort((left, right) => direction * (announcementTimestamp(left) - announcementTimestamp(right)));
      const pageCount = Math.ceil(matches.length / announcementPageSize);
      activePage = Math.min(Math.max(activePage, 1), Math.max(pageCount, 1));
      const firstIndex = (activePage - 1) * announcementPageSize;
      const visibleCards = new Set(matches.slice(firstIndex, firstIndex + announcementPageSize));

      announcementCards.forEach((card) => {
        card.hidden = !visibleCards.has(card);
      });
      matches.forEach((card) => announcementList.appendChild(card));
      announcementList.scrollTop = 0;

      announcementNoResults.hidden = matches.length > 0;
      announcementResults.textContent = matches.length
        ? `Showing ${firstIndex + 1}-${Math.min(firstIndex + announcementPageSize, matches.length)} of ${matches.length} notices`
        : "No notices match your search or filters. Try changing them.";
      announcementPagination.hidden = pageCount <= 1;
      announcementPageLabel.textContent = pageCount ? `Page ${activePage} of ${pageCount}` : "";
      pageButtons.forEach((button) => {
        button.disabled =
          button.dataset.noticePage === "previous"
            ? activePage <= 1
            : activePage >= pageCount;
      });
    };

    filterButtons.forEach((button) => {
      button.addEventListener("click", () => {
        activeFilter = button.dataset.noticeFilter || "all";
        activePage = 1;
        filterButtons.forEach((filterButton) => {
          const selected = filterButton === button;
          filterButton.classList.toggle("is-active", selected);
          filterButton.setAttribute("aria-pressed", String(selected));
        });
        renderAnnouncements();
      });
    });

    announcementSearch.addEventListener("input", () => {
      activePage = 1;
      renderAnnouncements();
    });
    announcementSort.addEventListener("change", () => {
      activePage = 1;
      renderAnnouncements();
    });
    pageButtons.forEach((button) => {
      button.addEventListener("click", () => {
        activePage += button.dataset.noticePage === "previous" ? -1 : 1;
        renderAnnouncements();
      });
    });

    renderAnnouncements();
  }

  const setText = (id, value) => {
    const el = document.getElementById(id);
    if (el) el.textContent = value;
  };

  const alertLevelLabels = {
    green: "ALERT LEVEL 1",
    yellow: "ALERT LEVEL 2",
    red: "ALERT LEVEL 3",
    normal: "Normal",
  };
  const alertLevelDescriptors = {
    green: "Green Warning",
    yellow: "Yellow Warning",
    red: "Red Warning",
    normal: "Normal conditions",
  };
  const alertLevelGuidance = {
    green: "Stay prepared and monitor official advisories.",
    yellow: "Remain alert and monitor official advisories.",
    red: "Follow evacuation instructions from authorized local officials.",
    normal: "No flood warning is active. Continue monitoring official advisories.",
  };
  const alertLevelNumbers = { green: "1", yellow: "2", red: "3" };
  const warningDetails = document.getElementById("warningDetails");
  let warningDetailsTrigger = null;
  const warningProtocols = {
    green: {
      intro: "Alert Level 1 requires preparedness and monitoring. Barangay announcements should be made through loudspeakers.",
      effects: [
        "Alert Level 1 is an official flood warning.",
        "Barangay announcements should be made through loudspeakers."
      ],
      actions: [
        "Prepare family belongings, especially items that may get wet.",
        "Prepare drinking water and food.",
        "Prepare flashlights or lamps, and matches.",
        "Monitor official updates, keep essential belongings ready, and listen for barangay announcements."
      ]
    },
    yellow: {
      intro: "Alert Level 2 (WARNING) requires pre-emptive evacuation of households in flood-prone areas.",
      effects: [
        "Floodwater has reached the yellow marking.",
        "Barangay announcements should be made through loudspeakers."
      ],
      actions: [
        "Carry out pre-emptive evacuation if your household is in a flood-prone area.",
        "Follow barangay loudspeaker announcements and authorized local instructions."
      ]
    },
    red: {
      intro: "Alert Level 3 (WARNING) requires forced evacuation under the direction of authorized local authorities.",
      effects: [
        "Floodwater has reached the red marking.",
      ],
      actions: [
        "Follow forced evacuation instructions from authorized local authorities immediately.",
        "Stay away from floodwater and use the evacuation route directed by officials."
      ]
    }
  };
  const updateWarningProtocol = (level) => {
    const protocol = warningProtocols[level];
    const fillList = (id, entries) => {
      const list = document.getElementById(id);
      if (!list) return;
      const items = entries.map((text) => {
        const item = document.createElement("li");
        item.textContent = text;
        return item;
      });
      list.replaceChildren(...items);
    };
    if (!protocol) {
      setText("warningDetailsCommunityIntro", "Specific protocol details are unavailable. Follow current barangay and MDRRMO announcements.");
      fillList("warningDetailsEffects", []);
      fillList("warningDetailsActions", []);
      return;
    }
    setText("warningDetailsCommunityIntro", protocol.intro);
    fillList("warningDetailsEffects", protocol.effects);
    fillList("warningDetailsActions", protocol.actions);
  };
  const updateWarningThresholds = (monitor) => {
    [
      ["warningThresholdGreen", monitor?.threshold_green_cm],
      ["warningThresholdYellow", monitor?.threshold_yellow_cm],
      ["warningThresholdRed", monitor?.threshold_red_cm],
      ["heroThresholdGreenLabel", monitor?.threshold_green_cm],
      ["heroThresholdYellowLabel", monitor?.threshold_yellow_cm],
      ["heroThresholdRedLabel", monitor?.threshold_red_cm],
    ].forEach(([id, thresholdCm]) => {
      if (!Number.isFinite(Number(thresholdCm))) return;
      setText(id, `> ${Number(thresholdCm).toFixed(2)} cm`);
    });
  };
  const updateThresholdScale = (monitor, hasReading) => {
    const scale = document.getElementById("heroThresholdScale");
    if (!scale) return;

    const green = Number(monitor?.threshold_green_cm);
    const yellow = Number(monitor?.threshold_yellow_cm);
    const red = Number(monitor?.threshold_red_cm);
    if (![green, yellow, red].every(Number.isFinite) || green < 0 || yellow <= green || red <= yellow) {
      scale.hidden = true;
      return;
    }

    scale.hidden = false;
    const max = Math.max(50, red * 1.2);
    const range = Math.max(0.01, max - green);
    const greenBand = document.getElementById("heroThresholdGreenBand");
    const yellowBand = document.getElementById("heroThresholdYellowBand");
    const redBand = document.getElementById("heroThresholdRedBand");
    const marker = document.getElementById("heroThresholdMarker");
    if (greenBand) greenBand.style.width = `${(yellow - green) / range * 100}%`;
    if (yellowBand) yellowBand.style.width = `${(red - yellow) / range * 100}%`;
    if (redBand) redBand.style.width = `${(max - red) / range * 100}%`;

    scale.setAttribute("aria-valuemin", green.toFixed(2));
    scale.setAttribute("aria-valuemax", max.toFixed(2));
    if (!hasReading || !Number.isFinite(Number(monitor?.water_level_cm))) {
      scale.removeAttribute("aria-valuenow");
      scale.setAttribute("aria-valuetext", "Water level unavailable");
      if (marker) marker.hidden = true;
      return;
    }

    const waterLevel = Number(monitor.water_level_cm);
    const position = Math.max(0, Math.min(100, (waterLevel - green) / range * 100));
    scale.setAttribute("aria-valuenow", Math.max(green, Math.min(max, waterLevel)).toFixed(2));
    scale.setAttribute("aria-valuetext", `${waterLevel.toFixed(2)} cm, ${alertLevelLabels[monitor.warning_level] || "warning level unavailable"}`);
    if (marker) {
      marker.style.left = `${position}%`;
      marker.hidden = false;
    }
  };
  const updateWarningDetails = () => {
    if (warningDetailsTrigger) {
      const selectedLevel = warningDetailsTrigger.dataset.warningDetails;
      setText("warningDetailsRange", alertLevelLabels[selectedLevel] || "Alert level unavailable");
    }
  };
  const closeWarningDetails = () => {
    if (!warningDetails?.open) return;
    warningDetails.close();
  };
  const resetWarningDetailsTrigger = () => {
    warningDetailsTrigger?.setAttribute("aria-expanded", "false");
    warningDetailsTrigger = null;
  };

  if (warningDetails) {
    document.body.append(warningDetails);
    document.addEventListener("click", (event) => {
      const button = event.target.closest("[data-warning-details]");
      if (!button) return;
      if (warningDetailsTrigger === button && warningDetails.open) {
        closeWarningDetails();
        return;
      }
      warningDetailsTrigger?.setAttribute("aria-expanded", "false");
      warningDetailsTrigger = button;
      warningDetailsTrigger.setAttribute("aria-expanded", "true");
      warningDetails.dataset.level = button.dataset.warningDetails;
      const selectedLevel = button.dataset.warningDetails;
      setText("warningDetailsLevel", `ALERT LEVEL ${alertLevelNumbers[selectedLevel] || ""}`);
      const selectedTitle = button.querySelector(".warn-board__phase")?.textContent || button.querySelector("#heroStatusLabel")?.textContent || "Alert-level details";
      setText("warningDetailsTitle", selectedTitle.trim().toLowerCase().replace(/\b\w/g, (character) => character.toUpperCase()));
      updateWarningProtocol(button.dataset.warningDetails);
      updateWarningDetails();
      if (!warningDetails.open) warningDetails.showModal();
    });
    warningDetails.querySelector(".warning-details__close")?.addEventListener("click", closeWarningDetails);
    document.addEventListener("keydown", (event) => {
      if (event.key === "Escape" && warningDetails.open) {
        event.preventDefault();
        closeWarningDetails();
      }
    });
    warningDetails.addEventListener("click", (event) => {
      if (event.target === warningDetails) {
        closeWarningDetails();
      }
    });
    warningDetails.addEventListener("close", resetWarningDetailsTrigger);
  }

  const connectionText = document.getElementById("portalConnectionText");
  let connectionState = navigator.onLine ? "connected" : "offline";
  let lastMonitor = data.monitor || null;
  const updateMonitorAlertSound = (monitor, requestFailed = false) => {
    const current = !requestFailed
      && connectionState === "connected"
      && monitor?.sensor_status === "online"
      && monitor?.source !== "none";
    window.DaguitanAlertSound?.update(monitor, current);
  };

  const renderStatusReliability = (monitor, requestFailed = false) => {
    const current = monitor?.sensor_status === "online" && connectionState === "connected" && !requestFailed;
    const hasReading = Boolean(monitor && monitor.source && monitor.source !== "none");
    const hasWaterMeasurement = hasReading
      && monitor.water_level_cm !== null
      && monitor.water_level_cm !== undefined
      && monitor.water_level_cm !== ""
      && Number.isFinite(Number(monitor.water_level_cm))
      && Number(monitor.water_level_cm) >= 0;
    const alertLabel = alertLevelLabels[monitor?.warning_level] || null;
    updateThresholdScale(monitor, hasWaterMeasurement && current);
    const badge = document.getElementById("heroStatusBadge");
    const label = hasReading
      ? (alertLabel || "ALERT LEVEL UNAVAILABLE")
      : "NO LIVE DATA";
    if (badge) {
      badge.className = `status-badge status-badge--${hasReading && alertLabel ? monitor.warning_level : "unavailable"} status-panel__level-badge`;
      badge.dataset.warningDetails = monitor?.warning_level || "";
      badge.disabled = !current || !alertLevelNumbers[monitor?.warning_level];
      badge.title = current && alertLevelNumbers[monitor?.warning_level]
        ? "View impacts and safety guidance for this level"
        : hasReading
          ? "Station offline; displayed alert level is historical"
          : "Live sensor data is unavailable";
      if (current && !alertLevelNumbers[monitor?.warning_level]) badge.title = "Normal; no official warning level is active";
    }
    const statusPanel = document.querySelector(".status-panel");
    statusPanel?.classList.toggle("is-offline", !current);
    if (statusPanel) {
      statusPanel.dataset.alertLevel = hasReading && alertLabel ? monitor.warning_level : "unavailable";
    }
    setText("heroStatusLabel", label);
    const hideLandingNumericLevel = document.body.classList.contains("landing-home")
      && !document.body.classList.contains("portal-page");
    const waterLevelCm = hasWaterMeasurement ? Number(monitor.water_level_cm).toFixed(2) : "";
    const waterLevelText = hasWaterMeasurement
      ? (hideLandingNumericLevel
        ? `${waterLevelCm} cm${current ? "" : " · last recorded"}`
        : (current && monitor.warning_level === "normal"
          ? "Normal"
          : `${(Number(monitor.water_level_cm) / 100).toFixed(2)} m${current ? "" : " · last recorded"}`))
      : "";
    setText("heroWaterLevel", hasWaterMeasurement
      ? (current ? (hideLandingNumericLevel ? waterLevelCm : waterLevelText) : "Unavailable")
      : "Unavailable");
    const waterLevelUnit = document.getElementById("heroWaterUnit");
    if (waterLevelUnit) waterLevelUnit.hidden = !hasWaterMeasurement || !current;
    setText("heroWaterLevelLabel", hasWaterMeasurement && current ? "Current water level" : "Water level unavailable");
    setText("heroWarningDescriptor", alertLevelDescriptors[monitor?.warning_level] || (hasReading ? "Warning unavailable" : "Unavailable"));
    setText("heroWarningGuidance", alertLevelGuidance[monitor?.warning_level] || "Follow current guidance from local officials.");
    setText("heroStatusSr", current && alertLabel
      ? `Current alert status: ${alertLabel}`
      : hasReading && alertLabel
        ? `Last recorded alert status: ${alertLabel}. This is historical data and may not reflect current river conditions.`
        : "Live alert status cannot be confirmed because no sensor data is available.");
    setText("heroReadingLabel", current ? "Current flood warning" : hasReading ? "Last recorded flood warning" : "Flood warning unavailable");
    setText("heroAlertLevel", hasReading ? (alertLabel || "Alert level unavailable") : "No live alert");
    const alertTrack = document.getElementById("heroAlertTrack");
    const alertMarker = document.getElementById("heroLevelMarker");
    if (alertTrack) {
      alertTrack.dataset.status = current ? "current" : hasReading ? "historical" : "unavailable";
      alertTrack.querySelectorAll("[data-alert-level]").forEach((segment) => {
        segment.classList.toggle("is-active", Boolean(hasReading && alertLabel && segment.dataset.alertLevel === monitor.warning_level));
      });
    }
    if (alertMarker) {
      const levelColumns = { green: "1", yellow: "2", red: "3" };
      alertMarker.hidden = !(hasReading && alertLabel);
      alertMarker.style.gridColumn = levelColumns[monitor?.warning_level] || "";
      alertMarker.textContent = current ? "LIVE" : "LAST SAVED";
    }
    setText("heroLevelScaleSr", hasReading && alertLabel
      ? `${current ? "Current" : "Last saved"} alert level: ${alertLabel}`
      : "No alert level is available.");
    setText("cardWaterLabel", "Alert Level");
    setText("cardWater", hasReading ? (alertLabel || "Alert level unavailable") : "No live data");
    setText("cardWaterReading", hasReading
      ? (current ? waterLevelText : "Live reading unavailable")
      : "No live alert status");
    const adminWaterReading = document.getElementById("adminWaterReading");
    if (adminWaterReading) {
      adminWaterReading.textContent = hasWaterMeasurement
        ? waterLevelText
        : "Unavailable";
    }
    const alertLevelCard = document.querySelector(".alert-level-card, .resident-reading-card--water");
    if (alertLevelCard) {
      alertLevelCard.dataset.alertLevel = hasReading && alertLabel ? monitor.warning_level : "unavailable";
    }
    setText("heroTrendLabel", hasReading && !current ? "Recorded trend" : "Trend");
    setText("cardTrendLabel", "Water Trend");
    setText("cardRateLabel", monitor?.trend === "rising" ? "Rate of Rise" : monitor?.trend === "falling" ? "Rate of Fall" : "Rate of Change");
    setText("heroUpdatedLabel", current ? "Updated" : hasReading ? "Last updated" : "Last update");
    setText("phoneStatusKicker", current ? "CURRENT ALERT LEVEL" : hasReading ? "LAST RECORDED ALERT LEVEL" : "ALERT LEVEL UNAVAILABLE");
    setText("phoneStatus", label);
    const thresholdNote = document.getElementById("portalThresholdNote");
    if (thresholdNote) {
      thresholdNote.textContent = "Alert colors are based on configured station thresholds. Follow official evacuation guidance.";
    }
  };
  const renderConnection = (monitor, requestFailed = false) => {
    updateMonitorAlertSound(monitor, requestFailed);
    renderStatusReliability(monitor, requestFailed);
    const connectionBadge = document.getElementById("heroConnection");
    if (connectionBadge) {
      const current = monitor?.sensor_status === "online" && connectionState === "connected" && !requestFailed;
      connectionBadge.textContent = current
        ? "LIVE"
        : monitor?.sensor_status === "waiting"
          ? "WAITING"
          : monitor?.sensor_status === "invalid"
            ? "INVALID"
          : "OFFLINE";
      connectionBadge.classList.toggle("is-live", current);
    }
    const connection = document.getElementById("portalConnection");
    if (!connection || !connectionText) return;
    const sensorOffline = monitor?.sensor_status === "offline" || monitor?.sensor_status === "waiting" || monitor?.sensor_status === "invalid";
    connection.classList.toggle("is-offline", connectionState === "offline" || sensorOffline || requestFailed);
    if (connectionState === "offline") {
      connectionText.textContent = "Connection unavailable · last saved alert shown";
    } else if (requestFailed) {
      connectionText.textContent = "Sensor update unavailable · last saved alert shown";
    } else if (monitor?.sensor_status === "offline") {
      connectionText.textContent = "Station offline · last saved alert shown";
    } else if (monitor?.sensor_status === "waiting") {
      connectionText.textContent = "Waiting for the station's first alert status";
    } else if (monitor?.sensor_status === "invalid") {
      connectionText.textContent = "Sensor status unavailable";
    } else {
      connectionText.textContent = "Live alert status · refreshes every few seconds";
    }
  };

  const renderMonitor = (payload) => {
    const m = payload.monitor;
    updateWarningThresholds(m);
    const a = payload.announcement;
    if (!m) return;

    const arrow = arrows[m.trend] || "→";
    const qualitativeOnly = document.body.classList.contains("landing-page")
      || document.body.classList.contains("resident-portal");
    const hasReading = m.source !== "none";
    lastMonitor = m;
    renderConnection(m);
    updateWarningDetails(m);

    const current = m?.sensor_status === "online" && connectionState === "connected";
    const trendState = hasReading && ["rising", "falling", "steady"].includes(m.trend) ? m.trend : "unavailable";
    const card = (name) => document.querySelector(`.alert-metric-card--${name}`);
    const trendCard = card("trend");
    const rateCard = card("rate");
    if (trendCard) trendCard.dataset.state = trendState;
    if (rateCard) rateCard.dataset.state = trendState;
    setText("heroTrendLabel", hasReading && !current ? "Recorded trend" : "Trend");
    setText("heroTrend", hasReading ? `${arrow} ${m.trend_label}` : "—");
    const updated = document.getElementById("heroUpdated");
    if (updated) {
      if (m.last_updated_iso) updated.dateTime = m.last_updated_iso;
      else updated.removeAttribute("datetime");
      updated.textContent = m.last_updated || "No reading received";
    }

    setText("cardTrend", hasReading ? `${arrow} ${m.trend_label}` : "Unavailable");
    setText("cardTrendNote", current ? "From the latest station readings" : hasReading ? "Last recorded trend · not live" : "Waiting for station data");
    const hasRateMeasurement = m.rate_cm_min !== null
      && m.rate_cm_min !== undefined
      && m.rate_cm_min !== ""
      && Number.isFinite(Number(m.rate_cm_min));
    setText("cardRate", hasReading
      ? (!qualitativeOnly && hasRateMeasurement ? fmtRate(m.rate_cm_min) : m.rate_summary || "Unavailable")
      : "Unavailable");
    setText("cardRateNote", current ? "Change across recent readings" : hasReading ? "Last recorded pace · not live" : "Waiting for station data");

    const timeSummary = m.ett_summary || "Unavailable";
    const timeStates = { Soon: "soon", "Within hours": "approaching", "Not imminent": "far", "No rising trend": "steady", "No higher alert": "highest" };
    const timeCard = card("time");
    if (timeCard) timeCard.dataset.state = current ? timeStates[timeSummary] || "unavailable" : "unavailable";
    setText("cardEtt", qualitativeOnly ? timeSummary : m.ett_label || timeSummary);
    setText("cardEttNote", !current
      ? hasReading ? "Last alert is not live; confirm current conditions." : "Waiting for valid sensor data."
      : m.warning_level === "red"
        ? "Level 3 is the highest alert. Follow official guidance."
        : timeSummary === "No rising trend"
          ? "No upward movement is currently detected."
          : "Estimate based on recent sensor trends.");
    const level = Number(m.water_level_cm);
    const greenThreshold = Number(m.threshold_green_cm);
    const yellowThreshold = Number(m.threshold_yellow_cm);
    const redThreshold = Number(m.threshold_red_cm);
    let distanceToNextAlert = m.distance_summary || "Unavailable";
    const distanceStages = {
      "Further from next level": "far",
      "Moving toward next level": "approaching",
      "Close to next level": "close",
      "Highest level reached": "highest",
    };
    const distanceStage = current ? distanceStages[distanceToNextAlert] || "unavailable" : "unavailable";
    const distanceCard = card("distance");
    if (distanceCard) distanceCard.dataset.state = distanceStage;
    const distanceIndicator = document.getElementById("cardDistanceIndicator");
    if (distanceIndicator) distanceIndicator.dataset.stage = distanceStage;
    if (
      !qualitativeOnly
      && hasReading
      && m.warning_level !== "red"
      && m.water_level_cm !== null
      && m.water_level_cm !== undefined
      && m.water_level_cm !== ""
      && Number.isFinite(level)
      && Number.isFinite(greenThreshold)
      && Number.isFinite(yellowThreshold)
      && Number.isFinite(redThreshold)
      && level <= redThreshold
    ) {
      const nextThreshold = level > yellowThreshold
        ? redThreshold
        : level > greenThreshold ? yellowThreshold : greenThreshold;
      distanceToNextAlert = `${Math.max(0, nextThreshold - level).toFixed(2)} cm`;
    }
    setText("cardDistance", distanceToNextAlert);
    setText("cardDistanceNote", !current
      ? hasReading ? "Based on the last saved data; not live." : "Waiting for valid sensor data."
      : m.warning_level === "red"
        ? "No higher warning level is configured."
        : "Qualitative proximity to the next alert level.");

    document.querySelectorAll(".warning-track__item").forEach((item) => {
      const isSelected = hasReading && item.dataset.level === m.warning_level;
      item.classList.toggle("is-active", isSelected);
      const button = item.querySelector(".warning-track__button");
      if (isSelected) button?.setAttribute("aria-current", "true");
      else button?.removeAttribute("aria-current");
      const currentLabel = item.querySelector(".warn-board__current");
      if (currentLabel) {
        currentLabel.hidden = !isSelected;
        currentLabel.textContent = current ? "Current level" : "Last recorded";
      }
    });

    setText("phoneMeta", current ? "Follow official guidance" : hasReading ? "Last saved alert · not live" : "Alert status unavailable");
    setText("phoneLevel", hasReading ? (alertLevelLabels[m.warning_level] || "Alert level unavailable") : "NO LIVE DATA");

    if (a) {
      setText("announcePill", a.active ? "Active" : "Quiet");
      const body = document.getElementById("announceBody");
      if (body) {
        const expanded = body.classList.contains("is-expanded");
        const title = document.createElement("p");
        title.className = a.active ? `status-badge status-badge--${a.level || "yellow"}` : "announce-card__empty";
        title.dataset.homeLanguageExclude = "";
        title.textContent = a.title;
        const scope = document.createElement("p");
        scope.id = "announceScope";
        scope.className = "announce-live-scope";
        scope.textContent = a.barangay ? `For Barangay ${a.barangay}` : "Municipality-wide notice";
        const copy = document.createElement("p");
        copy.id = "announceCopy";
        copy.className = "live-advisory__copy";
        copy.dataset.homeLanguageExclude = "";
        copy.textContent = a.body;
        const toggle = document.createElement("button");
        toggle.className = "live-advisory__toggle";
        toggle.type = "button";
        toggle.dataset.toggleAnnouncement = "";
        toggle.setAttribute("aria-controls", "announceCopy");
        toggle.setAttribute("aria-expanded", String(expanded));
        toggle.textContent = expanded ? "Show less" : "Read full advisory";
        toggle.hidden = copy.textContent.trim().length <= 220;
        body.replaceChildren(title, scope, copy, toggle);
      }
      const publicEmergency = document.querySelector(".public-live-advisory");
      if (publicEmergency) publicEmergency.hidden = !(a.active && a.level === "red");
    }

    const actionRoot = document.getElementById("portalActions");
    const actionMap = data.actions || {};
    const actionItems = actionMap[m.warning_level] || (m.warning_level === "normal" ? ["Continue monitoring official updates and keep your household prepared."] : []);
    const titles = data.guidanceTitles || ["Do this first", "Then", "Keep in mind"];
    if (actionRoot && Array.isArray(actionItems)) {
      const signature = `${m.warning_level}|${actionItems.join("|")}`;
      if (actionRoot.dataset.signature !== signature) {
        actionRoot.dataset.signature = signature;
        const next = actionItems.map((text, index) => {
          const li = document.createElement("li");
          li.className = "process__step";
          const num = document.createElement("span");
          num.className = "process__num";
          num.textContent = String(index + 1).padStart(2, "0");
          const heading = document.createElement("h3");
          heading.textContent = titles[index] || "Next";
          const copy = document.createElement("p");
          copy.textContent = text;
          li.append(num, heading, copy);
          return li;
        });
        actionRoot.replaceChildren(...next);
      }
    }
    const kicker = document.getElementById("portalGuidanceKicker");
    if (kicker && m.warning_label) {
      kicker.textContent = `${String(m.warning_label).toUpperCase()} · What to do now`;
    }
  };

  const statusUrl = data.statusUrl;
  const weatherUrl = data.weatherUrl;
  const pollMs = Number(data.pollMs) || 5000;
  let statusRequestInFlight = false;
  let weatherRequestInFlight = false;
  let weatherPollPending = false;
  let locationRequestInFlight = false;
  let weatherCoordinates = null;
  const weatherLocationButton = document.getElementById("wxUseMyLocation");
  const weatherLocationButtonLabel = document.getElementById("wxLocationButtonLabel");
  const weatherLocationStatus = document.getElementById("wxLocationStatus");

  const setWeatherLocationButtonLabel = (label) => {
    if (weatherLocationButtonLabel) weatherLocationButtonLabel.textContent = label;
    else if (weatherLocationButton) weatherLocationButton.textContent = label;
  };

  const setWeatherLocationStatus = (message) => {
    if (weatherLocationStatus) weatherLocationStatus.textContent = message;
  };

  const pollStatus = async () => {
    if (!statusUrl || statusRequestInFlight) return;
    statusRequestInFlight = true;
    try {
      const res = await fetch(statusUrl, { cache: "no-store" });
      if (!res.ok) {
        renderConnection(lastMonitor, true);
        return;
      }
      const payload = await res.json();
      if (payload && payload.ok) {
        renderMonitor(payload);
        window.DaguitanMonitor.sample = payload;
      } else {
        renderConnection(lastMonitor, true);
      }
    } catch (error) {
      renderConnection(lastMonitor, true);
      console.warn("Flood monitor status could not be refreshed.", error);
    } finally {
      statusRequestInFlight = false;
    }
  };

  const pollWeather = async () => {
    if (!weatherUrl || !window.DaguitanWeather) return;
    if (weatherRequestInFlight) {
      weatherPollPending = true;
      return;
    }
    weatherRequestInFlight = true;
    try {
      const request = weatherCoordinates
        ? (() => {
            const body = new URLSearchParams({
              latitude: String(weatherCoordinates.latitude),
              longitude: String(weatherCoordinates.longitude),
            });
            const csrfName = document.querySelector('meta[name="csrf-token-name"]');
            const csrfToken = document.querySelector('meta[name="csrf-token"]');
            if (csrfName && csrfToken) body.set(csrfName.content, csrfToken.content);
            return {
            method: "POST",
            headers: { "Content-Type": "application/x-www-form-urlencoded;charset=UTF-8" },
            body,
            cache: "no-store",
            };
          })()
        : { cache: "no-store" };
      const res = await fetch(weatherUrl, request);
      if (!res.ok) throw new Error(`Weather service returned HTTP ${res.status}`);
      const payload = await res.json();
      if (payload && payload.ok && payload.weather) {
        window.DaguitanWeather.apply(payload.weather);
        const title = document.getElementById("weatherTitle");
        const sectionTitle = document.getElementById("weatherSectionTitle");
        if (weatherCoordinates) {
          if (title) title.textContent = "Weather near you";
          if (sectionTitle) sectionTitle.textContent = "Weather near your location";
          setWeatherLocationStatus("Nearby weather estimate.");
        } else {
          if (title) title.textContent = "Dulag weather";
          if (sectionTitle) sectionTitle.textContent = "Weather in Dulag";
          setWeatherLocationStatus("Showing Daguitan weather.");
        }
      }
    } catch (error) {
      console.warn("Weather data could not be refreshed.", error);
      if (weatherCoordinates) {
        const message = error.message.includes("429")
          ? "Wait a minute before refreshing nearby weather."
          : "Nearby weather unavailable; keeping the last reading.";
        setWeatherLocationStatus(message);
      }
    } finally {
      weatherRequestInFlight = false;
      if (weatherPollPending) {
        weatherPollPending = false;
        pollWeather();
      }
    }
  };

  const requestDeviceWeather = () => {
    if (!weatherLocationButton || locationRequestInFlight) return;
    if (!navigator.geolocation) {
      setWeatherLocationStatus("Location is unavailable in this browser.");
      return;
    }

    locationRequestInFlight = true;
    weatherLocationButton.disabled = true;
    setWeatherLocationStatus("Waiting for device location…");
    navigator.geolocation.getCurrentPosition(
      (position) => {
        weatherCoordinates = {
          latitude: position.coords.latitude,
          longitude: position.coords.longitude,
        };
        setWeatherLocationButtonLabel("Show Daguitan weather");
        weatherLocationButton.disabled = false;
        locationRequestInFlight = false;
        setWeatherLocationStatus("Finding nearby weather… Your location is sent to Open-Meteo for an estimate and is not saved by this app.");
        pollWeather();
      },
      (error) => {
        weatherLocationButton.disabled = false;
        locationRequestInFlight = false;
        const message = error.code === 1
          ? "Location permission was denied."
          : "Could not get location. Check device settings and try again.";
        setWeatherLocationStatus(message);
      },
      { enableHighAccuracy: true, maximumAge: 0, timeout: 15000 }
    );
  };

  if (weatherLocationButton) {
    weatherLocationButton.addEventListener("click", () => {
      if (weatherCoordinates) {
        weatherCoordinates = null;
        setWeatherLocationButtonLabel("Use my location");
        setWeatherLocationStatus("Showing Daguitan weather.");
        const title = document.getElementById("weatherTitle");
        const sectionTitle = document.getElementById("weatherSectionTitle");
        if (title) title.textContent = "Dulag weather";
        if (sectionTitle) sectionTitle.textContent = "Weather in Dulag";
        pollWeather();
        return;
      }

      requestDeviceWeather();
    });

    if (navigator.permissions && typeof navigator.permissions.query === "function") {
      navigator.permissions.query({ name: "geolocation" }).then((permission) => {
        if (permission.state === "granted") requestDeviceWeather();
      }).catch((error) => {
        console.warn("Location permission status could not be checked.", error);
      });
    }
  }

  window.addEventListener("offline", () => {
    connectionState = "offline";
    renderConnection(lastMonitor);
  });
  window.addEventListener("online", () => {
    connectionState = "connected";
    pollStatus();
  });

  if (statusUrl) {
    setInterval(pollStatus, pollMs);
    pollStatus();
  }
  if (weatherUrl && window.DaguitanWeather) {
    pollWeather();
    setInterval(pollWeather, 300000);
  }
  renderConnection(lastMonitor);

  window.DaguitanMonitor = {
    sample: data,
    endpoints: {
      status: statusUrl,
      ingest: data.ingestUrl || ""
    },
    refresh: pollStatus
  };
})();
