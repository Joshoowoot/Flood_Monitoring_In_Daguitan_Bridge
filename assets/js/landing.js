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
    menu.hidden = !open;
    menuBtn.setAttribute("aria-expanded", String(open));
    document.body.style.overflow = open ? "hidden" : "";
    if (open) menuClose?.focus();
  };

  menuBtn?.addEventListener("click", () => setMenu(true));
  menuClose?.addEventListener("click", () => setMenu(false));
  document.addEventListener("keydown", (event) => {
    if (event.key === "Escape" && menu && !menu.hidden) setMenu(false);
  });
  menu?.addEventListener("click", (event) => {
    if (event.target === menu) setMenu(false);
    if (event.target.closest("a")) setMenu(false);
  });
  menu?.querySelectorAll("a").forEach((link) => {
    link.addEventListener("click", () => setMenu(false));
  });
  document.addEventListener("keydown", (event) => {
    if (event.key === "Escape") setMenu(false);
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

  document.getElementById("notifyBtn")?.addEventListener("click", () => {
    if (isAnnouncePage || isAboutPage) {
      window.location.href = `${data.homeUrl || ""}#alerts`;
      return;
    }
    window.location.hash = "alerts";
  });

  const arrows = { rising: "↑", falling: "↓", steady: "→" };
  const fmtLevel = (n) => `${Number(n).toFixed(2)} m`;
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

  const warningDetails = document.getElementById("warningDetails");
  const warningDetailsMeter = document.getElementById("warningDetailsMeter");
  let warningDetailsTrigger = null;
  const communityImpacts = {
    green: {
      intro: "The water is below the advisory threshold. Flood impacts are less likely at this level, but heavy rain or changing river conditions can raise the risk.",
      effects: [
        "No immediate flood impact is indicated by this reading."
      ],
      actions: [
        "Continue normal activities and keep an eye on official updates.",
        "Know your household’s evacuation route and keep drains clear."
      ]
    },
    yellow: {
      intro: "The water is within the caution range. Flooding is not certain, but risk can increase in low-lying areas if levels continue rising or heavy rain persists.",
      effects: [
        "Water may collect along riverbanks or on low-lying roads.",
        "Roads near affected areas may become slippery or harder to travel."
      ],
      actions: [
        "Keep essential items ready and monitor MDRRMO and barangay advisories.",
        "Check on children, older adults, and neighbors who may need help.",
        "Stay away from the river; never walk or drive through floodwater."
      ]
    },
    red: {
      intro: "The critical threshold has been reached. Flooding may affect low-lying homes, roads, and nearby areas. Fast-moving water and debris can be dangerous.",
      effects: [
        "Flooding may reach homes and roads in low-lying areas.",
        "Fast or deep water can make travel life-threatening."
      ],
      actions: [
        "Move to higher ground if water is rising near you.",
        "Follow MDRRMO or barangay evacuation instructions promptly.",
        "Never walk or drive through floodwater. Contact local emergency services if someone is in immediate danger."
      ]
    }
  };
  const formatMeters = (value) => `${Number(value).toFixed(2)} m`;
  const updateCommunityImpacts = (level) => {
    const impacts = communityImpacts[level] || communityImpacts.green;
    setText("warningDetailsCommunityIntro", impacts.intro);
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
    fillList("warningDetailsEffects", impacts.effects);
    fillList("warningDetailsActions", impacts.actions);
  };
  const updateWarningDetails = (monitor) => {
    const yellow = Number(monitor?.threshold_yellow_m ?? data.thresholds?.yellow ?? 0.1);
    const red = Number(monitor?.threshold_red_m ?? data.thresholds?.red ?? 0.2);
    const level = Number(monitor?.water_level_m ?? 0);
    const max = Math.max(red * 1.2, red + 0.5);
    const yellowStop = `${Math.min(100, Math.max(0, (yellow / max) * 100))}%`;
    const redStop = `${Math.min(100, Math.max(0, (red / max) * 100))}%`;
    const readingPosition = `${Math.min(100, Math.max(0, (level / max) * 100))}%`;

    setText("warningDetailsCurrent", formatMeters(level));
    setText("warningDetailsYellow", formatMeters(yellow));
    setText("warningDetailsRed", formatMeters(red));
    warningDetailsMeter?.setAttribute("aria-valuenow", String(level));
    warningDetailsMeter?.setAttribute("aria-valuemax", String(max));
    warningDetailsMeter?.setAttribute("aria-valuetext", `Current water level ${formatMeters(level)}; advisory threshold ${formatMeters(yellow)}; critical threshold ${formatMeters(red)}`);
    warningDetailsMeter?.style.setProperty("--yellow-stop", yellowStop);
    warningDetailsMeter?.style.setProperty("--red-stop", redStop);
    warningDetailsMeter?.style.setProperty("--reading-position", readingPosition);
    if (warningDetailsTrigger) {
      const selectedLevel = warningDetailsTrigger.dataset.warningDetails;
      const range = selectedLevel === "green"
        ? `Below ${formatMeters(yellow)} (advisory threshold).`
        : selectedLevel === "yellow"
          ? `From ${formatMeters(yellow)} to below ${formatMeters(red)}.`
          : `At or above ${formatMeters(red)}.`;
      setText("warningDetailsRange", range);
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
      setText("warningDetailsLevel", `${button.dataset.warningDetails.toUpperCase()} warning level`);
      const selectedTitle = button.querySelector(".warn-board__spec strong")?.textContent || button.querySelector("#heroStatusLabel")?.textContent || "Water-level details";
      setText("warningDetailsTitle", selectedTitle.trim().toLowerCase().replace(/\b\w/g, (character) => character.toUpperCase()));
      updateCommunityImpacts(button.dataset.warningDetails);
      updateWarningDetails(lastMonitor);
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
    const badge = document.getElementById("heroStatusBadge");
    const label = current ? String(monitor.warning_label || "").toUpperCase() : "NO LIVE DATA";
    if (badge) {
      badge.className = `status-badge status-badge--${current ? monitor.warning_level : "unavailable"}`;
      badge.dataset.warningDetails = monitor?.warning_level || "";
      badge.disabled = !current;
      badge.title = current ? "View impacts and safety guidance for this level" : "Live sensor data is unavailable";
    }
    const badgeHint = document.querySelector(".portal-status-badge__hint");
    if (badgeHint) badgeHint.hidden = !current;
    document.querySelector(".status-panel")?.classList.toggle("is-offline", !current);
    const gauge = document.getElementById("heroGauge");
    if (gauge) {
      gauge.className = `gauge gauge--${current ? monitor.warning_level : "unavailable"}`;
      gauge.hidden = !current;
    }
    setText("heroStatusLabel", label);
    setText("heroStatusSr", current
      ? `Warning level: ${monitor.warning_label}`
      : "Live warning status cannot be confirmed because current sensor data is unavailable.");
    setText("heroGuidanceLabel", current ? "Current warning guidance" : "Status notice");
    setText("heroGuidance", current
      ? (data.actions?.[monitor.warning_level] || data.actions?.green || [])[0] || "Follow official MDRRMO and barangay guidance."
      : "A live flood warning cannot be confirmed right now. The measurements below are from the last saved sensor update and may not reflect current river conditions. Follow current MDRRMO and barangay guidance.");
    const hasReading = monitor?.source !== "none";
    const readingLabel = hasReading && !current ? "Recorded level" : "Water level";
    setText("heroWaterLabel", readingLabel);
    setText("cardWaterLabel", readingLabel);
    setText("heroTrendLabel", hasReading && !current ? "Last trend" : "Water trend");
    setText("cardTrendLabel", hasReading && !current ? "Last trend" : "Water trend");
    setText("cardRateLabel", hasReading && !current ? "Last rise rate" : "Rise rate");
    setText("heroUpdatedLabel", current ? "Updated at" : hasReading ? "Last recorded" : "Last update");
    setText("phoneStatus", label);
    const thresholdNote = document.getElementById("portalThresholdNote");
    if (thresholdNote) {
      const yellow = Number(monitor?.threshold_yellow_m ?? data.thresholds?.yellow);
      const red = Number(monitor?.threshold_red_m ?? data.thresholds?.red);
      if (Number.isFinite(yellow) && Number.isFinite(red)) {
        thresholdNote.textContent = `Reference thresholds: Advisory ${yellow.toFixed(2)} m · Critical ${red.toFixed(2)} m. Follow official evacuation guidance.`;
      }
    }
  };
  const renderConnection = (monitor, requestFailed = false) => {
    updateMonitorAlertSound(monitor, requestFailed);
    renderStatusReliability(monitor, requestFailed);
    const connection = document.getElementById("portalConnection");
    if (!connection || !connectionText) return;
    const sensorOffline = monitor?.sensor_status === "offline" || monitor?.sensor_status === "waiting";
    connection.classList.toggle("is-offline", connectionState === "offline" || sensorOffline || requestFailed);
    if (connectionState === "offline") {
      connectionText.textContent = "Connection unavailable · last saved reading shown";
    } else if (requestFailed) {
      connectionText.textContent = "Sensor update unavailable · last saved reading shown";
    } else if (monitor?.sensor_status === "offline") {
      connectionText.textContent = "Station offline · last saved reading shown";
    } else if (monitor?.sensor_status === "waiting") {
      connectionText.textContent = "Waiting for the station's first reading";
    } else {
      connectionText.textContent = "Live station data · refreshes every few seconds";
    }
  };

  const renderMonitor = (payload) => {
    const m = payload.monitor;
    const a = payload.announcement;
    if (!m) return;

    const arrow = arrows[m.trend] || "→";
    const ratePrefix = m.rate_cm_min > 0 ? "+" : "";
    const hasReading = m.source !== "none";
    lastMonitor = m;
    renderConnection(m);
    updateWarningDetails(m);

    setText("heroWaterLevel", hasReading ? fmtLevel(m.water_level_m) : "No reading");
    setText("heroTrend", hasReading ? `${arrow} ${m.trend_label}` : "—");
    const updated = document.getElementById("heroUpdated");
    if (updated) {
      if (m.last_updated_iso) updated.dateTime = m.last_updated_iso;
      else updated.removeAttribute("datetime");
      updated.textContent = m.last_updated || "No reading received";
    }

    const gauge = document.getElementById("heroGauge");
    const fill = document.getElementById("heroGaugeFill");
    if (fill) fill.style.setProperty("--level", `${m.gauge_pct || 8}%`);

    setText("cardWater", hasReading ? fmtLevel(m.water_level_m) : "No reading");
    setText("cardTrend", hasReading ? `${arrow} ${m.trend_label}` : "—");
    setText("cardRate", hasReading ? fmtRate(m.rate_cm_min) : "—");

    setText("cardEtt", m.ett_label || "—");

    document.querySelectorAll(".warning-track__item").forEach((item) => {
      const isCurrent = item.dataset.level === m.warning_level;
      item.classList.toggle("is-active", isCurrent);
      const button = item.querySelector(".warning-track__button");
      if (isCurrent) button?.setAttribute("aria-current", "true");
      else button?.removeAttribute("aria-current");
    });

    setText("phoneMeta", hasReading ? `${Number(m.water_level_m).toFixed(2)} m · ${m.trend_label}` : "No sensor reading");
    setText("phoneWater", hasReading ? fmtLevel(m.water_level_m) : "No reading");
    setText("phoneTrend", hasReading ? `${arrow} ${m.trend_label}` : "—");
    setText("phoneRate", hasReading ? `${ratePrefix}${Number(m.rate_cm_min).toFixed(2)}` : "—");
    setText("phoneEtt", m.ett_label || "—");

    if (a) {
      setText("announcePill", a.active ? "Active" : "Quiet");
      const body = document.getElementById("announceBody");
      if (body) {
        const expanded = body.classList.contains("is-expanded");
        const title = document.createElement("p");
        title.className = a.active ? `status-badge status-badge--${a.level || "yellow"}` : "announce-card__empty";
        title.textContent = a.title;
        const scope = document.createElement("p");
        scope.id = "announceScope";
        scope.className = "announce-live-scope";
        scope.textContent = a.barangay ? `For Barangay ${a.barangay}` : "Municipality-wide notice";
        const copy = document.createElement("p");
        copy.id = "announceCopy";
        copy.className = "live-advisory__copy";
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
    const actionItems = actionMap[m.warning_level] || actionMap.green;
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
  const pollMs = Number(data.pollMs) || 2000;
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
