(function () {
  var cfg = window.DAGUITAN_ADMIN || {};
  var statusNotices = document.querySelectorAll('[data-admin-notice]');
  var canvas = document.getElementById('adminWaterChart');
  var historyCanvas = document.getElementById('adminHistoryChart');
  var historyExport = document.getElementById('adminHistoryExport');
  var historyPngButton = document.getElementById('adminHistoryChartDownload');
  var historyPdfLink = document.getElementById('adminHistoryPdfDownload');
  var liveChartState = null;
  var livePeriodButtons = document.querySelectorAll('[data-live-period]');

  function translateChartText(text) {
    return typeof window.DAGUITAN_TRANSLATE === 'function' ? window.DAGUITAN_TRANSLATE(text) : text;
  }

  for (var noticeIndex = 0; noticeIndex < statusNotices.length; noticeIndex += 1) {
    (function (notice) {
      var dismissNotice = function () {
        if (notice.classList.contains('is-dismissing')) return;
        notice.classList.add('is-dismissing');
        window.setTimeout(function () {
          notice.remove();
        }, 240);
      };
      var dismissButton = notice.querySelector('[data-admin-notice-dismiss]');
      if (dismissButton) dismissButton.addEventListener('click', dismissNotice);
      if (notice.hasAttribute('data-admin-notice-scroll')) {
        window.setTimeout(function () {
          notice.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }, 0);
      }
      if ( ! notice.hasAttribute('data-admin-notice-persistent')) {
        window.setTimeout(dismissNotice, 5000);
      }
    })(statusNotices[noticeIndex]);
  }

  function drawChart() {
    if (!canvas || !cfg.chart || !cfg.chart.points) return;
    var windowSeconds = Number(canvas.getAttribute('data-window-seconds')) || 3600;
    var now = Math.floor(Date.now() / 1000);
    var start = now - windowSeconds;
    var points = cfg.chart.points.filter(function (point) {
      return Number(point.ts) >= start && Number(point.ts) <= now && Number.isFinite(Number(point.water_level_cm));
    });
    var empty = document.getElementById('admChartEmpty');
    if (!empty) empty = document.getElementById('adminAnalyticsChartEmpty');
    canvas.hidden = points.length === 0;
    if (empty) empty.hidden = points.length > 0;
    var chartWrap = canvas.closest('.admin-chart-wrap');
    if (chartWrap) chartWrap.classList.toggle('is-empty', points.length === 0);
    liveChartState = null;
    var tooltip = document.getElementById('admChartTooltip');
    if (tooltip) tooltip.hidden = true;
    if (!points.length) return;
    var pointStart = Math.min.apply(null, points.map(function (point) { return Number(point.ts); }));
    if (canvas.getAttribute('data-window-labels') === 'analytics') {
      start = Math.min(start, pointStart);
      windowSeconds = Math.max(3600, now - start);
    }
    var ctx = canvas.getContext('2d');
    var dpr = window.devicePixelRatio || 1;
    var rect = canvas.getBoundingClientRect();
    if (!rect.width || !rect.height) return;
    canvas.width = rect.width * dpr;
    canvas.height = rect.height * dpr;
    ctx.scale(dpr, dpr);
    var w = rect.width;
    var h = rect.height;
    var isLivePage = Boolean(document.querySelector('.admin-live-page'));
    var pad = { t: 20, r: 18, b: 38, l: 55 };
    var green = parseFloat(cfg.chart.green || cfg.thresholds.green || 13.44);
    var yellow = parseFloat(cfg.chart.yellow || cfg.thresholds.yellow || 24.12);
    var red = parseFloat(cfg.chart.red || cfg.thresholds.red || 35.26);
    var maxValue = Math.max.apply(null, points.map(function (point) { return Number(point.water_level_cm); }));
    var maxY = Math.max(red * 1.18, maxValue * 1.15, 50);
    var innerW = w - pad.l - pad.r;
    var innerH = h - pad.t - pad.b;
    function yScale(v) {
      return pad.t + innerH - (v / maxY) * innerH;
    }
    function xScale(ts) {
      return pad.l + ((ts - start) / windowSeconds) * innerW;
    }

    ctx.clearRect(0, 0, w, h);
    ctx.fillStyle = '#fffdfa';
    ctx.fillRect(pad.l, pad.t, innerW, innerH);

    [
      { to: green, color: 'rgba(120, 124, 132, 0.07)' },
      { from: green, to: yellow, color: 'rgba(46, 125, 82, 0.09)' },
      { from: yellow, to: red, color: 'rgba(201, 151, 41, 0.12)' },
      { from: red, to: maxY, color: 'rgba(155, 41, 53, 0.10)' }
    ].forEach(function (z) {
      var y1 = yScale(z.from || 0);
      var y2 = yScale(z.to != null ? z.to : maxY);
      ctx.fillStyle = z.color;
      ctx.fillRect(pad.l, Math.min(y1, y2), innerW, Math.abs(y2 - y1));
    });

    ctx.strokeStyle = 'rgba(91, 48, 52, 0.11)';
    ctx.lineWidth = 1;
    ctx.font = '10px system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif';
    ctx.fillStyle = '#76696b';
    ctx.textAlign = 'right';
    for (var tick = 0; tick <= 4; tick += 1) {
      var tickValue = maxY * tick / 4;
      var tickY = yScale(tickValue);
      ctx.beginPath();
      ctx.moveTo(pad.l, tickY);
      ctx.lineTo(w - pad.r, tickY);
      ctx.stroke();
      ctx.fillText(tickValue.toFixed(2) + ' cm', pad.l - 8, tickY + 3);
    }
    ctx.textAlign = 'left';

    ctx.setLineDash([5, 4]);
    [
      { value: green, color: '#287a50' },
      { value: yellow, color: '#a87616' },
      { value: red, color: '#98283b' }
    ].forEach(function (threshold) {
      var y = yScale(threshold.value);
      ctx.strokeStyle = threshold.color;
      ctx.lineWidth = 1.5;
      ctx.beginPath();
      ctx.moveTo(pad.l, y);
      ctx.lineTo(w - pad.r, y);
      ctx.stroke();
    });
    ctx.setLineDash([]);

    ctx.strokeStyle = '#79172b';
    ctx.lineWidth = 2.5;
    ctx.lineJoin = 'round';
    ctx.lineCap = 'round';
    ctx.beginPath();
    var previousTs = null;
    var gapLimit = Math.max(120, Number(cfg.chart.step_seconds || 60) * 2);
    points.forEach(function (p, i) {
      var ts = Number(p.ts);
      var x = xScale(ts);
      var y = yScale(p.water_level_cm);
      if (i === 0 || (previousTs !== null && ts - previousTs > gapLimit)) ctx.moveTo(x, y);
      else ctx.lineTo(x, y);
      previousTs = ts;
    });
    ctx.stroke();

    var analyticsRange = canvas.getAttribute('data-window-labels') === 'analytics';
    ctx.fillStyle = '#6b5558';
    ctx.font = '10px system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif';
    if (analyticsRange) {
      var span = now - start;
      var dateFormat = span <= 2 * 86400 ? { day: 'numeric', month: 'short', hour: 'numeric' }
        : (span <= 120 * 86400 ? { day: 'numeric', month: 'short' } : { month: 'short', year: 'numeric' });
      function formatDate(ts) {
        return new Date(ts * 1000).toLocaleDateString(undefined, dateFormat);
      }
      ctx.fillText(formatDate(start), pad.l, h - 7);
      ctx.textAlign = 'center';
      ctx.fillText(formatDate(start + span / 2), pad.l + innerW / 2, h - 7);
      ctx.textAlign = 'right';
      ctx.fillText(formatDate(now), w - pad.r, h - 7);
      ctx.textAlign = 'left';
    } else if (isLivePage) {
      var chartTimeFormat = windowSeconds >= 86400
        ? { month: 'short', day: 'numeric', hour: 'numeric' }
        : { hour: 'numeric', minute: '2-digit' };
      chartTimeFormat.timeZone = 'Asia/Manila';
      function formatChartTime(ts) {
        return new Date(ts * 1000).toLocaleString('en-PH', chartTimeFormat);
      }
      ctx.fillText(formatChartTime(start), pad.l, h - 8);
      ctx.textAlign = 'center';
      ctx.fillText(formatChartTime(start + windowSeconds / 2), pad.l + innerW / 2, h - 8);
      ctx.textAlign = 'right';
      ctx.fillText(translateChartText('Now'), w - pad.r, h - 8);
      ctx.textAlign = 'left';
    } else {
      ctx.fillText(translateChartText('60 min ago'), pad.l, h - 7);
      ctx.textAlign = 'right';
      ctx.fillText(translateChartText('Now'), w - pad.r, h - 7);
      ctx.textAlign = 'left';
    }

    var latest = points[points.length - 1];
    var lastX = xScale(Number(latest.ts));
    var lastY = yScale(latest.water_level_cm);
    var latestColor = Number(latest.water_level_cm) > red ? '#98283b'
      : (Number(latest.water_level_cm) > yellow ? '#a87616' : (Number(latest.water_level_cm) > green ? '#287a50' : '#7b838c'));
    ctx.beginPath();
    ctx.arc(lastX, lastY, 8, 0, Math.PI * 2);
    ctx.fillStyle = 'rgba(121, 23, 43, 0.16)';
    ctx.fill();
    ctx.beginPath();
    ctx.arc(lastX, lastY, 4.5, 0, Math.PI * 2);
    ctx.fillStyle = latestColor;
    ctx.fill();
    ctx.strokeStyle = '#fff';
    ctx.lineWidth = 2;
    ctx.stroke();
    ctx.fillStyle = '#1a1012';
    ctx.font = '700 11px system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif';
    ctx.fillText(Number(latest.water_level_cm).toFixed(2) + ' cm', Math.max(pad.l, Math.min(w - pad.r - 54, lastX - 18)), Math.max(14, lastY - 12));
    liveChartState = { points: points, start: start, windowSeconds: windowSeconds, pad: pad, innerW: innerW };
  }

  if (canvas) {
    canvas.addEventListener('pointermove', function (event) {
      var tooltip = document.getElementById('admChartTooltip');
      var plot = canvas.closest('.admin-live-chart__plot');
      if (!tooltip || !plot || !liveChartState) return;
      var rect = canvas.getBoundingClientRect();
      var x = event.clientX - rect.left;
      var pad = liveChartState.pad;
      if (x < pad.l || x > pad.l + liveChartState.innerW) {
        tooltip.hidden = true;
        return;
      }
      var targetTs = liveChartState.start + ((x - pad.l) / liveChartState.innerW) * liveChartState.windowSeconds;
      var nearest = liveChartState.points[0];
      liveChartState.points.forEach(function (point) {
        if (Math.abs(Number(point.ts) - targetTs) < Math.abs(Number(nearest.ts) - targetTs)) nearest = point;
      });
      var level = Number(nearest.water_level_cm);
      var low = Number.isFinite(Number(nearest.min_level_cm)) ? Number(nearest.min_level_cm) : level;
      var high = Number.isFinite(Number(nearest.max_level_cm)) ? Number(nearest.max_level_cm) : level;
      var count = Math.max(1, Number(nearest.readings) || 1);
      var time = new Date(Number(nearest.ts) * 1000).toLocaleString('en-PH', {
        timeZone: 'Asia/Manila',
        year: 'numeric', month: 'short', day: 'numeric',
        hour: 'numeric', minute: '2-digit', second: '2-digit'
      });
      tooltip.textContent = time + ' · ' + translateChartText('Average') + ' ' + level.toFixed(2) + ' cm · '
        + translateChartText('Range') + ' ' + low.toFixed(2) + '–' + high.toFixed(2) + ' cm · ' + count
        + ' ' + translateChartText(count === 1 ? 'reading' : 'readings');
      tooltip.hidden = false;
      var plotRect = plot.getBoundingClientRect();
      var left = event.clientX - plotRect.left + 12;
      var top = event.clientY - plotRect.top - tooltip.offsetHeight - 10;
      tooltip.style.left = Math.max(8, Math.min(plot.clientWidth - tooltip.offsetWidth - 8, left)) + 'px';
      tooltip.style.top = Math.max(8, top) + 'px';
    });
    canvas.addEventListener('pointerleave', function () {
      var tooltip = document.getElementById('admChartTooltip');
      if (tooltip) tooltip.hidden = true;
    });
  }

  function drawHistoryChart(periodKey) {
    if (!historyCanvas || !cfg.historyChart || !cfg.historyChart.periods) return;
    var period = cfg.historyChart.periods[periodKey];
    if (!period) return;
    var points = period.points || [];
    if (historyPngButton) historyPngButton.disabled = points.length === 0;
    var empty = document.getElementById('adminHistoryChartEmpty');
    historyCanvas.hidden = points.length === 0;
    if (empty) empty.hidden = points.length > 0;
    if (!points.length) return;

    var ctx = historyCanvas.getContext('2d');
    var dpr = window.devicePixelRatio || 1;
    var rect = historyCanvas.getBoundingClientRect();
    if (!rect.width || !rect.height) return;
    historyCanvas.width = Math.round(rect.width * dpr);
    historyCanvas.height = Math.round(rect.height * dpr);
    ctx.scale(dpr, dpr);

    var w = rect.width;
    var h = rect.height;
    var pad = { t: 18, r: 20, b: 38, l: 52 };
    var green = Number(cfg.historyChart.green) || 13.44;
    var yellow = Number(cfg.historyChart.yellow) || 24.12;
    var red = Number(cfg.historyChart.red) || 35.26;
    var start = Number(period.start);
    var end = Number(period.end);
    var values = [];
    points.forEach(function (point) {
      ['green', 'yellow', 'red'].forEach(function (key) {
        if (point[key] != null && Number.isFinite(Number(point[key]))) values.push(Number(point[key]));
      });
    });
    var maxValue = values.length ? Math.max.apply(null, values) : red;
    var maxY = Math.max(red * 1.12, Math.ceil(maxValue * 1.12 * 2) / 2, 0.5);
    var innerW = w - pad.l - pad.r;
    var innerH = h - pad.t - pad.b;
    function xScale(ts) {
      return pad.l + ((ts - start) / Math.max(1, end - start)) * innerW;
    }
    function yScale(value) {
      return pad.t + innerH - (value / maxY) * innerH;
    }

    ctx.clearRect(0, 0, w, h);
    ctx.font = '11px system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif';
    ctx.lineWidth = 1;
    ctx.textAlign = 'right';
    ctx.textBaseline = 'middle';
    for (var tick = 0; tick <= 4; tick += 1) {
      var value = (maxY / 4) * tick;
      var y = yScale(value);
      ctx.strokeStyle = 'rgba(39, 53, 69, 0.1)';
      ctx.beginPath();
      ctx.moveTo(pad.l, y);
      ctx.lineTo(w - pad.r, y);
      ctx.stroke();
      ctx.fillStyle = '#687585';
      ctx.fillText(value.toFixed(1) + ' cm', pad.l - 9, y);
    }

    ctx.textAlign = 'center';
    ctx.textBaseline = 'top';
    var labelCount = Math.min(6, points.length);
    var seenLabels = {};
    for (var labelIndex = 0; labelIndex < labelCount; labelIndex += 1) {
      var pointIndex = labelCount === 1 ? 0 : Math.round(labelIndex * (points.length - 1) / (labelCount - 1));
      var point = points[pointIndex];
      if (!point || !point.label || seenLabels[point.label]) continue;
      seenLabels[point.label] = true;
      ctx.fillStyle = '#687585';
      ctx.fillText(point.label, xScale(Number(point.ts)), h - pad.b + 12);
    }

    [
      { key: 'green', color: '#16834a' },
      { key: 'yellow', color: '#c48a00' },
      { key: 'red', color: '#c3323c' }
    ].forEach(function (line) {
      ctx.strokeStyle = line.color;
      ctx.fillStyle = line.color;
      ctx.lineWidth = 2.5;
      ctx.lineJoin = 'round';
      ctx.lineCap = 'round';
      var active = false;
      ctx.beginPath();
      points.forEach(function (point) {
        var value = point[line.key];
        if (value == null || !Number.isFinite(Number(value))) {
          active = false;
          return;
        }
        var x = xScale(Number(point.ts));
        var y = yScale(Number(value));
        if (active) ctx.lineTo(x, y);
        else ctx.moveTo(x, y);
        active = true;
      });
      ctx.stroke();

      points.forEach(function (point) {
        var value = point[line.key];
        if (value == null || !Number.isFinite(Number(value))) return;
        ctx.beginPath();
        ctx.arc(xScale(Number(point.ts)), yScale(Number(value)), points.length > 80 ? 1.8 : 3, 0, Math.PI * 2);
        ctx.fill();
      });
    });
  }

  function setText(id, text) {
    var el = document.getElementById(id);
    if (el) el.textContent = text;
  }

  function formatPacketAge(seconds) {
    var age = Number(seconds);
    if (!Number.isFinite(age) || age < 0) return '—';
    age = Math.floor(age);
    if (age < 60) return age + ' sec';
    if (age < 3600) return Math.floor(age / 60) + ' min';
    if (age < 86400) return Math.floor(age / 3600) + ' hr';
    return Math.floor(age / 86400) + ' days';
  }

  function updateFreshness(m) {
    var hero = document.querySelector('.admin-live-metric--level');
    var fresh = document.getElementById('admFreshness');
    var label = document.getElementById('admReadingLabel');
    var isLive = m.sensor_status === 'online';
    var isWaiting = m.sensor_status === 'waiting';
    var isInvalid = m.sensor_status === 'invalid';
    var age = m.age_seconds == null ? null : Math.max(0, Number(m.age_seconds));
    var ageLabel = age == null ? 'No telemetry received' : (age < 60 ? Math.floor(age) + ' sec ago' : Math.floor(age / 60) + ' min ago');
    if (hero) hero.classList.toggle('is-stale', !isLive);
    if (hero) hero.classList.toggle('is-waiting', isWaiting);
    var condition = document.querySelector('.admin-live-condition');
    if (condition) {
      condition.classList.toggle('is-stale', !isLive && !isWaiting);
      condition.classList.toggle('is-waiting', isWaiting);
    }
    var liveDot = document.getElementById('admLiveDot');
    if (liveDot) {
      liveDot.classList.toggle('is-offline', !isLive && !isWaiting);
      liveDot.classList.toggle('is-waiting', isWaiting);
    }
    if (label) label.textContent = isLive ? 'River level' : (isWaiting ? 'Waiting for a reading' : 'Last known river level');
    if (fresh) {
      fresh.className = 'admin-freshness admin-freshness--' + (isLive ? 'live' : (isWaiting ? 'waiting' : 'stale'));
      fresh.textContent = isLive ? 'Live telemetry · packet received ' + ageLabel : (isWaiting ? 'Waiting for first telemetry' : (isInvalid ? 'Invalid measurement · packet received ' + ageLabel : 'Station offline · last packet ' + ageLabel));
    }
    setText('admLevelMetricLabel', isLive ? 'Current water level' : (isWaiting ? 'Water level' : 'Last known water level'));
    setText('admMonitoringStatus', isLive ? 'Live monitoring active' : (isWaiting ? 'Waiting for station data' : (isInvalid ? 'Invalid sensor measurement' : 'Station offline')));
    setText('admStationAvailability', isLive ? 'Available' : (isWaiting ? 'Awaiting first reading' : (isInvalid ? 'Invalid measurement' : 'Unavailable · offline')));
    var conditionReading = document.getElementById('admConditionReading');
    if (conditionReading) conditionReading.textContent = m.water_level_cm == null
      ? (isWaiting ? 'Awaiting a current reading' : 'Water level unavailable')
      : (isLive ? 'Latest: ' : 'Last known: ') + Number(m.water_level_cm).toFixed(2) + ' cm';
    setText('admPrimaryAlertData', m.water_level_cm == null
      ? (isWaiting ? 'Awaiting sensor data' : 'No valid sensor reading is available')
      : Number(m.water_level_cm).toFixed(2) + ' cm' + (isLive ? '' : ' · historical, not live'));
  }

  function updateThreshold(m) {
    var level = Number(m.water_level_cm);
    var hasReading = m.water_level_cm != null && Number.isFinite(level);
    var green = Number(m.threshold_green_cm || cfg.thresholds.green || 13.44);
    var yellow = Number(m.threshold_yellow_cm || cfg.thresholds.yellow || 24.12);
    var red = Number(m.threshold_red_cm || cfg.thresholds.red || 35.26);
    var context = !hasReading
      ? (m.sensor_status === 'waiting' ? 'Waiting for telemetry' : 'Water level unavailable')
      : (level > red ? 'Alert Level 3 threshold reached'
        : (level > yellow ? (red - level).toFixed(2) + ' cm to Alert Level 3'
          : (level > green ? (yellow - level).toFixed(2) + ' cm to Alert Level 2' : (green - level).toFixed(2) + ' cm to Alert Level 1')));
    var distance = '—';
    var distanceTarget = hasReading ? context : 'Waiting for telemetry';
    if (!hasReading) {
      distanceTarget = m.sensor_status === 'waiting' ? 'Waiting for telemetry' : 'Water level unavailable';
    } else if (level > red) {
      distanceTarget = 'Alert Level 3 threshold reached';
    } else if (level > yellow) {
      distance = Math.max(0, red - level).toFixed(2) + ' cm';
      distanceTarget = 'to Alert Level 3';
    } else if (level > green) {
      distance = Math.max(0, yellow - level).toFixed(2) + ' cm';
      distanceTarget = 'to Alert Level 2';
    } else {
      distance = Math.max(0, green - level).toFixed(2) + ' cm';
      distanceTarget = 'to Alert Level 1';
    }
    var meter = document.getElementById('admThresholdMeter');
    var fill = document.getElementById('admThresholdFill');
    var warning = m.warning_level || 'unavailable';
    setText('admThresholdContext', context);
    setText('admThresholdDistance', distance);
    setText('admThresholdTarget', distanceTarget);
    if (meter) {
      var meterMax = Math.max(red * 1.25, 0.01);
      meter.setAttribute('aria-valuemax', meterMax.toFixed(2));
      meter.setAttribute('aria-valuenow', hasReading ? level.toFixed(2) : '0');
      meter.setAttribute('aria-valuetext', hasReading ? level.toFixed(2) + ' cm' : distanceTarget);
      meter.style.setProperty('--green-position', Math.max(0, Math.min(100, green / meterMax * 100)) + '%');
      meter.style.setProperty('--yellow-position', Math.max(0, Math.min(100, yellow / meterMax * 100)) + '%');
      meter.style.setProperty('--red-position', Math.max(0, Math.min(100, red / meterMax * 100)) + '%');
      var markers = meter.querySelectorAll('.admin-threshold-track__marker');
      if (markers.length > 0) markers[0].style.left = Math.max(0, Math.min(100, green / meterMax * 100)) + '%';
      if (markers.length > 1) markers[1].style.left = Math.max(0, Math.min(100, yellow / meterMax * 100)) + '%';
      if (markers.length > 2) markers[2].style.left = Math.max(0, Math.min(100, red / meterMax * 100)) + '%';
    }
    if (fill) {
      fill.style.width = !hasReading ? '0%' : Math.max(0, Math.min(100, level / Math.max(red * 1.25, 0.01) * 100)) + '%';
      fill.className = 'admin-threshold-track__fill admin-threshold-track__fill--' + warning;
    }
  }

  function appendReading(m) {
    if (!cfg.chart || !cfg.chart.points || m.sensor_status !== 'online'
      || m.water_level_cm == null || !Number.isFinite(Number(m.water_level_cm)) || Number(m.water_level_cm) < 0
      || !m.last_updated_iso) return;
    var ts = Math.floor(Date.parse(m.last_updated_iso) / 1000);
    if (!Number.isFinite(ts)) return;
    var points = cfg.chart.points;
    var last = points.length ? points[points.length - 1] : null;
    var latestTs = cfg.chart.latest_ts == null && last ? Number(last.ts) : Number(cfg.chart.latest_ts || 0);
    if (ts <= latestTs) return;
    if (!document.querySelector('.admin-live-page')) {
      points.push({ ts: ts, water_level_cm: Number(m.water_level_cm) });
      var dashboardCutoff = Math.floor(Date.now() / 1000) - (Number(canvas && canvas.getAttribute('data-window-seconds')) || 3600);
      cfg.chart.points = points.filter(function (point) { return Number(point.ts) >= dashboardCutoff; });
      cfg.chart.points = cfg.chart.points.slice(-(Number(cfg.chart.max_points) || 800));
      drawChart();
      return;
    }
    var step = Math.max(1, Number(cfg.chart.step_seconds) || 60);
    var startTs = Number(cfg.chart.start_ts) || (Math.floor(Date.now() / 1000) - 86400);
    var bucketTs = startTs + Math.floor((ts - startTs) / step) * step;
    var level = Number(m.water_level_cm);
    if (!Number.isFinite(level)) return;
    if (last && Number(last.ts) === bucketTs) {
      var count = Math.max(1, Number(last.readings) || 1);
      last.water_level_cm = ((Number(last.water_level_cm) * count) + level) / (count + 1);
      last.avg_level_cm = last.water_level_cm;
      last.min_level_cm = Math.min(Number(last.min_level_cm), level);
      last.max_level_cm = Math.max(Number(last.max_level_cm), level);
      last.readings = count + 1;
    } else {
      points.push({
        ts: bucketTs,
        water_level_cm: level,
        avg_level_cm: level,
        min_level_cm: level,
        max_level_cm: level,
        readings: 1
      });
    }
    cfg.chart.latest_ts = ts;
    var cutoff = Math.floor(Date.now() / 1000) - 86400;
    cfg.chart.points = points.filter(function (point) { return Number(point.ts) >= cutoff; });
    cfg.chart.points = cfg.chart.points.slice(-(Number(cfg.chart.max_points) || 800));
    drawChart();
  }

  function updateLiveSummary(periodKey) {
    var summary = cfg.liveSummaries && cfg.liveSummaries[periodKey];
    if (!summary) return;
    var hasReadings = Boolean(summary.available && Number(summary.readings) > 0);
    setText('admStatsPeriod', (summary.label || periodKey) + ' · database snapshot at page load');
    setText('admLiveStatCount', summary.available ? Number(summary.readings).toLocaleString() : 'Unavailable');
    setText('admLiveStatMax', hasReadings ? Number(summary.max_level).toFixed(2) + ' cm' : '—');
    setText('admLiveStatMin', hasReadings ? Number(summary.min_level).toFixed(2) + ' cm' : '—');
    setText('admLiveStatAvg', hasReadings ? Number(summary.avg_level).toFixed(2) + ' cm' : '—');
    setText('admLiveStatPeak', summary.peak_rise_cm_min == null
      ? '—'
      : Number(summary.peak_rise_cm_min).toFixed(2) + ' cm/min');
  }

  function selectLivePeriod(button) {
    if (!button || !canvas) return;
    livePeriodButtons.forEach(function (periodButton) {
      var selected = periodButton === button;
      periodButton.classList.toggle('is-active', selected);
      periodButton.setAttribute('aria-pressed', selected ? 'true' : 'false');
    });
    var periodKey = button.getAttribute('data-live-period');
    var secondsByPeriod = { '15m': 900, '30m': 1800, '60m': 3600, '24h': 86400 };
    var seconds = secondsByPeriod[periodKey];
    if (!seconds) return;
    var summary = cfg.liveSummaries && cfg.liveSummaries[periodKey];
    canvas.setAttribute('data-window-seconds', String(seconds));
    canvas.setAttribute('aria-label', 'Water level history for the past ' + ((summary && summary.label) || periodKey));
    updateLiveSummary(periodKey);
    var empty = document.getElementById('admChartEmpty');
    if (empty && cfg.chart && cfg.chart.available) {
      var title = empty.querySelector('strong');
      var message = empty.querySelector('span:last-child');
      if (title) title.textContent = 'No readings in this period';
      if (message) message.textContent = 'No stored sensor readings were found for ' + (((summary && summary.label) || periodKey).toLowerCase()) + '.';
    }
    drawChart();
  }

  function updateWarningBadge(el, m) {
    if (!el) return;
    if (el.classList && el.classList.contains('status-badge')) {
      var isWaiting = m.sensor_status === 'waiting';
      var warningLabels = { green: 'ALERT LEVEL 1', yellow: 'ALERT LEVEL 2', red: 'ALERT LEVEL 3' };
      var warningLabel = warningLabels[m.warning_level] || m.warning_label || 'Alert level unavailable';
      el.textContent = isWaiting ? 'Awaiting telemetry' : warningLabel;
      el.className = 'status-badge status-badge--' + (m.water_level_cm == null ? (isWaiting ? 'waiting' : 'unavailable') : (m.warning_level || 'unavailable'));
      return;
    }
    el.textContent = m.warning_label;
  }

  var statusRequestInFlight = false;
  function poll() {
    if (!cfg.statusUrl || statusRequestInFlight) return;
    statusRequestInFlight = true;
    fetch(cfg.statusUrl, { credentials: 'same-origin' })
      .then(function (r) {
        if (!r.ok) throw new Error('Monitor service returned HTTP ' + r.status);
        return r.json();
      })
      .then(function (data) {
        if (!data || !data.monitor) {
          if (window.DaguitanAlertSound) window.DaguitanAlertSound.update(null, false);
          return;
        }
        var m = data.monitor;
        if (window.DaguitanAlertSound) {
          window.DaguitanAlertSound.update(m, navigator.onLine && m.sensor_status === 'online');
        }
        updateFreshness(m);
        updateThreshold(m);
        var banner = document.getElementById('adminLiveAlertBanner');
        if (banner) {
          var hasCurrentReading = m.water_level_cm != null && Number.isFinite(Number(m.water_level_cm));
          banner.className = 'admin-live-alert-banner admin-live-alert-banner--' + (hasCurrentReading ? m.warning_level : (m.sensor_status === 'waiting' ? 'waiting' : 'unavailable'))
            + (m.sensor_status === 'online' ? '' : ' is-historical');
          setText('admPrimaryAlertLevel', hasCurrentReading ? m.warning_label : (m.sensor_status === 'waiting' ? 'Awaiting telemetry' : 'Alert level unavailable'));
          setText('admPrimaryAlertData', hasCurrentReading
            ? Number(m.water_level_cm).toFixed(2) + ' cm' + (m.sensor_status === 'online' ? '' : ' · historical, not live')
            : (m.sensor_status === 'waiting' ? 'Awaiting sensor data' : 'No valid sensor reading is available'));
          var segments = banner.querySelectorAll('.admin-live-alert-track__segment');
          segments.forEach(function (segment) {
            segment.classList.toggle('is-active', Boolean(hasCurrentReading && segment.getAttribute('data-level') === m.warning_level));
          });
        }
        var waterEl = document.getElementById('admWater');
        if (waterEl) {
          var waterText = m.water_level_cm == null ? '— ' : Number(m.water_level_cm).toFixed(2) + ' ';
          if (waterEl.dataset.reading !== undefined && waterEl.dataset.reading !== waterText.trim()) {
            waterEl.classList.remove('admin-reading-updated');
            requestAnimationFrame(function () {
              waterEl.classList.add('admin-reading-updated');
            });
          }
          waterEl.dataset.reading = waterText.trim();
          if (waterEl.querySelector('span')) {
            waterEl.childNodes[0].textContent = waterText;
          } else {
            waterEl.textContent = waterText + 'cm';
          }
        }
        updateWarningBadge(document.getElementById('admWarning'), m);
        var hasReading = m.water_level_cm != null && Number.isFinite(Number(m.water_level_cm));
        var hasRate = hasReading && m.rate_cm_min != null && Number.isFinite(Number(m.rate_cm_min));
        setText('admRate', hasRate ? (m.rate_cm_min > 0 ? '+' : '') + Number(m.rate_cm_min).toFixed(2) + ' cm/min' : '—');
        setText('admTrend', hasReading ? m.trend_label : '—');
        setText('admUpdated', m.last_updated);
        setText('admEtt', m.ett_label || '—');
        setText('admSensorLabel', m.sensor_label);
        if (data.sync && data.sync.internet_label) {
          setText('admInternet', data.sync.internet_label);
          setText('admConnectionStatus', data.sync.internet_label);
          var internetPill = document.getElementById('admInternetPill');
          if (internetPill) {
            var internetOnline = Boolean(data.sync.internet);
            internetPill.textContent = internetOnline ? 'Online' : 'Offline';
            internetPill.className = 'admin-pill admin-pill--' + (internetOnline ? 'online' : 'offline');
          }
          setText('admInternetDetail', data.sync.internet_label);
        }
        if (m.age_seconds != null) {
          setText('admPacketAge', formatPacketAge(m.age_seconds));
        }
        if (data.sync && data.sync.pending_total != null) {
          setText('admPendingSync', String(data.sync.pending_total) + (Number(data.sync.pending_total) === 1 ? ' row' : ' rows'));
          setText('admWaitingCopy', String(data.sync.pending_total) + ' row(s)');
          setText('admCloudSync', Number(data.sync.pending_total) > 0
            ? String(data.sync.pending_total) + ' pending'
            : 'Queue clear');
        }
        if (data.sync) {
          if (data.sync.cloud_target) setText('admCloudTarget', data.sync.cloud_target);
          if (data.sync.cloud_database) setText('admCloudDatabase', data.sync.cloud_database);
          setText('admLastCloudCopy', data.sync.last_synced_at || 'Not yet');
        }
        var sensor = document.getElementById('admSensor');
        if (sensor) {
          sensor.classList.toggle('metric--online', m.sensor_status === 'online');
          sensor.classList.toggle('metric--offline', m.sensor_status !== 'online' && m.sensor_status !== 'waiting');
          sensor.classList.toggle('metric--waiting', m.sensor_status === 'waiting');
        }
        document.querySelectorAll('[data-adm-sensor-pill]').forEach(function (pill) {
          var key = pill.getAttribute('data-adm-sensor-pill');
          var online = m.sensor_status === 'online';
          if (key === 'esp32' || key === 'ultrasonic') {
            pill.textContent = online ? 'Online' : 'Offline';
            pill.className = 'admin-pill admin-pill--' + (online ? 'online' : 'offline');
          }
        });
        document.querySelectorAll('[data-infra-key]').forEach(function (card) {
          var key = card.getAttribute('data-infra-key');
          var status = card.querySelector('.admin-sensor-status');
          var detail = card.querySelector('p:not(.admin-sensor-status)');
          if (!status || !detail) return;
          if (key === 'esp32' || key === 'ultrasonic') {
            var sensorState = m.sensor_status === 'online' ? 'online' : 'offline';
            status.textContent = sensorState === 'online' ? 'Online' : 'Offline';
            status.className = 'admin-sensor-status admin-sensor-status--' + sensorState;
            card.classList.remove('admin-sensor-card--online', 'admin-sensor-card--offline', 'admin-sensor-card--warning');
            card.classList.add('admin-sensor-card--' + sensorState);
            detail.textContent = sensorState === 'online'
              ? (key === 'esp32' ? 'Receiving packets' : 'Distance readings OK')
              : (key === 'esp32' ? 'No recent telemetry' : 'Check sensor wiring & face');
          }
        });
        var sensorCards = document.querySelectorAll('[data-infra-key]');
        var onlineSensors = document.querySelectorAll('[data-infra-key] .admin-sensor-status--online').length;
        setText('admSensorOnlineCount', onlineSensors);
        setText('admSensorAttentionCount', Math.max(0, sensorCards.length - onlineSensors));
        var recentBody = document.getElementById('admRecentBody');
        if (recentBody && m.water_level_cm != null && m.last_updated) {
          var first = recentBody.querySelector('tr');
          var level = Number(m.water_level_cm).toFixed(2) + ' cm';
          var warnHtml = document.getElementById('admWarning');
          var warnLabel = warnHtml ? warnHtml.textContent : m.warning_label;
          var warnLevel = m.warning_level || 'unavailable';
          var trend = m.trend_label || '—';
          if (first) {
            var cells = first.querySelectorAll('td');
            if (cells.length >= 4 && cells[1].textContent.indexOf(level) !== 0) {
              var tr = document.createElement('tr');
              tr.innerHTML =
                '<td>' + m.last_updated + '</td>' +
                '<td>' + level + '</td>' +
                '<td><span class="status-badge status-badge--' + warnLevel + '">' + warnLabel + '</span></td>' +
                '<td>' + trend + '</td>';
              recentBody.insertBefore(tr, first);
              while (recentBody.rows.length > 12) {
                recentBody.removeChild(recentBody.lastElementChild);
              }
            }
          }
        }
        appendReading(m);
      })
      .catch(function (error) {
        if (window.DaguitanAlertSound) window.DaguitanAlertSound.update(null, false);
        var hero = document.querySelector('.admin-live-metric--level');
        var condition = document.querySelector('.admin-live-condition');
        var freshness = document.getElementById('admFreshness');
        var readingLabel = document.getElementById('admReadingLabel');
        if (hero) hero.classList.add('is-stale');
        if (condition) {
          condition.classList.add('is-stale');
          condition.classList.remove('is-waiting');
        }
        var liveDot = document.getElementById('admLiveDot');
        if (liveDot) {
          liveDot.classList.add('is-offline');
          liveDot.classList.remove('is-waiting');
        }
        if (readingLabel) readingLabel.textContent = 'Last known reading';
        setText('admLevelMetricLabel', 'Last known water level');
        setText('admSensorLabel', 'Status unavailable');
        setText('admMonitoringStatus', 'Monitoring connection unavailable');
        setText('admStationAvailability', 'Status unavailable · checking connection');
        var sensorCard = document.getElementById('admSensor');
        if (sensorCard) {
          sensorCard.classList.remove('metric--online', 'metric--waiting');
          sensorCard.classList.add('metric--offline');
        }
        var conditionReading = document.getElementById('admConditionReading');
        if (conditionReading && conditionReading.textContent.indexOf('Last known:') !== 0) {
          conditionReading.textContent = conditionReading.textContent.replace('Latest:', 'Last known:');
        }
        if (freshness) {
          freshness.className = 'admin-freshness admin-freshness--stale';
          freshness.textContent = 'Station API unavailable · showing last received data';
        }
        console.warn('Admin monitor status could not be refreshed.', error);
      })
      .finally(function () {
        statusRequestInFlight = false;
      });
  }

  var weatherRequestInFlight = false;
  function pollWeather() {
    if (!cfg.weatherUrl ||
        !document.getElementById('admWeatherCondition') ||
        weatherRequestInFlight) return;
    weatherRequestInFlight = true;
    fetch(cfg.weatherUrl, { credentials: 'same-origin' })
      .then(function (r) {
        if (!r.ok) throw new Error('Weather service returned HTTP ' + r.status);
        return r.json();
      })
      .then(function (data) {
        if (!data || !data.weather) return;
        var weather = data.weather;
        var available = Boolean(weather.retrieved_at_iso && String(weather.source || '').indexOf('Open-Meteo') !== -1);
        setText('admWeatherCondition', available ? weather.condition : 'Unavailable');
        setText('admWeatherTemperature', available ? Number(weather.temp_c) + ' °C' : 'Unavailable');
        setText('admWeatherHumidity', available ? Number(weather.humidity) + '%' : 'Unavailable');
        setText('admWeatherRainfall', available ? Number(weather.rainfall_mm).toFixed(1) + ' mm' : 'Unavailable');
        setText('admWeatherStatus', available ? weather.source : 'Weather unavailable');
        setText('admWeatherUpdated', available ? weather.retrieved_at : 'Unavailable');
      })
      .catch(function (error) {
        var updatedAt = document.getElementById('admWeatherUpdated');
        setText('admWeatherStatus', updatedAt && updatedAt.textContent !== 'Unavailable'
          ? 'Refresh failed · showing last retrieved weather'
          : 'Weather service unavailable');
        console.warn('Admin weather could not be refreshed.', error);
      })
      .finally(function () {
        weatherRequestInFlight = false;
      });
  }

  drawChart();
  livePeriodButtons.forEach(function (button) {
    button.addEventListener('click', function () {
      selectLivePeriod(button);
    });
  });
  var selectedLivePeriod = document.querySelector('[data-live-period][aria-pressed="true"]');
  if (selectedLivePeriod) updateLiveSummary(selectedLivePeriod.getAttribute('data-live-period'));
  var historyPeriodButtons = document.querySelectorAll('[data-history-period]');
  function selectedHistoryPeriod() {
    var selected = document.querySelector('[data-history-period][aria-pressed="true"]');
    return selected ? selected.getAttribute('data-history-period') : 'week';
  }
  window.addEventListener('daguitan-language-change', function () {
    drawChart();
    drawHistoryChart(selectedHistoryPeriod());
  });
  function updateHistoryPdfPeriod(periodKey) {
    if (!historyPdfLink) return;
    var url = new URL(historyPdfLink.href, window.location.href);
    url.searchParams.set('period', periodKey);
    historyPdfLink.href = url.toString();
  }
  function downloadHistoryChartPng() {
    if (!historyCanvas || historyCanvas.hidden) return;
    var periodKey = selectedHistoryPeriod();
    var period = cfg.historyChart && cfg.historyChart.periods[periodKey];
    if (!period) return;

    var scale = 2;
    var exportWidth = 640;
    var graphWidth = exportWidth - 48;
    var graphHeight = Math.round(graphWidth * historyCanvas.height / historyCanvas.width);
    var graphTop = 118;
    var exportHeight = graphTop + graphHeight + 44;
    var exportCanvas = document.createElement('canvas');
    exportCanvas.width = exportWidth * scale;
    exportCanvas.height = exportHeight * scale;
    var context = exportCanvas.getContext('2d');
    context.scale(scale, scale);
    context.fillStyle = '#ffffff';
    context.fillRect(0, 0, exportWidth, exportHeight);

    context.fillStyle = '#651b2a';
    context.fillRect(0, 0, exportWidth, 8);
    context.fillStyle = '#651b2a';
    context.font = '700 19px system-ui, sans-serif';
    context.fillText('Daguitan Bridge Water Level History', 24, 39);
    context.fillStyle = '#647081';
    context.font = '12px system-ui, sans-serif';
    context.fillText((period.label || 'Selected period') + ' | Average water level by warning category', 24, 61);

    var legend = [
      { label: 'ALERT LEVEL 1', color: '#16834a', x: 24 },
      { label: 'Alert Level 2', color: '#c48a00', x: 190 },
      { label: 'Alert Level 3', color: '#c3323c', x: 390 }
    ];
    legend.forEach(function (item) {
      context.fillStyle = item.color;
      context.fillRect(item.x, 79, 20, 3);
      context.beginPath();
      context.arc(item.x + 10, 80.5, 3, 0, Math.PI * 2);
      context.fill();
      context.fillStyle = '#455160';
      context.font = '600 11px system-ui, sans-serif';
      context.fillText(item.label, item.x + 27, 84);
    });

    context.drawImage(historyCanvas, 24, graphTop, graphWidth, graphHeight);
    context.fillStyle = '#647081';
    context.font = '11px system-ui, sans-serif';
    context.fillText(
      'Starting thresholds: Green ' + Number(cfg.historyChart.green).toFixed(2) + ' cm | Yellow '
        + Number(cfg.historyChart.yellow).toFixed(2) + ' cm | Red ' + Number(cfg.historyChart.red).toFixed(2) + ' cm',
      24,
      graphTop + graphHeight + 24
    );
    context.fillText('Generated: ' + new Date().toISOString(), 24, graphTop + graphHeight + 40);

    var link = document.createElement('a');
    link.download = 'dulag-water-level-chart-' + periodKey + '-generated-' + new Date().toISOString().slice(0, 10) + '.png';
    link.href = exportCanvas.toDataURL('image/png');
    document.body.appendChild(link);
    link.click();
    link.remove();
  }
  historyPeriodButtons.forEach(function (button) {
    button.addEventListener('click', function () {
      historyPeriodButtons.forEach(function (periodButton) {
        var isSelected = periodButton === button;
        periodButton.classList.toggle('is-active', isSelected);
        periodButton.setAttribute('aria-pressed', isSelected ? 'true' : 'false');
      });
      var periodKey = button.getAttribute('data-history-period');
      drawHistoryChart(periodKey);
      updateHistoryPdfPeriod(periodKey);
      var period = cfg.historyChart && cfg.historyChart.periods[periodKey];
      if (historyCanvas && period) {
        historyCanvas.setAttribute('aria-label', 'Average water level by warning category for ' + period.label.toLowerCase());
      }
    });
  });
  var initialHistoryPeriod = selectedHistoryPeriod();
  drawHistoryChart(initialHistoryPeriod);
  updateHistoryPdfPeriod(initialHistoryPeriod);
  if (historyPngButton) historyPngButton.addEventListener('click', downloadHistoryChartPng);
  if (historyExport) {
    historyExport.addEventListener('click', function (event) {
      if (event.target.closest('.admin-history-export__option')) historyExport.open = false;
    });
    document.addEventListener('click', function (event) {
      if (historyExport.open && !historyExport.contains(event.target)) historyExport.open = false;
    });
    document.addEventListener('keydown', function (event) {
      if (event.key === 'Escape' && historyExport.open) {
        historyExport.open = false;
        var exportTrigger = historyExport.querySelector('summary');
        if (exportTrigger) exportTrigger.focus();
      }
    });
  }
  window.addEventListener('resize', drawChart);
  window.addEventListener('resize', function () { drawHistoryChart(selectedHistoryPeriod()); });
  if (cfg.statusUrl) {
    poll();
    setInterval(poll, cfg.pollMs || 5000);
  }
  if (cfg.weatherUrl && document.getElementById('admWeatherCondition')) {
    pollWeather();
    setInterval(pollWeather, 300000);
  }

  var refreshBtn = document.getElementById('admRefreshNow');
  if (refreshBtn) {
    refreshBtn.addEventListener('click', poll);
  }

  var toggle = document.getElementById('adminNavToggle');
  var sidebar = document.getElementById('adminSidebar');
  var backdrop = document.getElementById('adminBackdrop');

  function setNavOpen(open) {
    if (!sidebar) return;
    sidebar.classList.toggle('is-open', open);
    document.body.classList.toggle('admin-nav-open', open);
    if (toggle) {
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      toggle.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
    }
    if (backdrop) backdrop.hidden = !open;
  }

  if (toggle && sidebar) {
    toggle.addEventListener('click', function () {
      setNavOpen(!sidebar.classList.contains('is-open'));
    });
  }

  if (backdrop) {
    backdrop.addEventListener('click', function () {
      setNavOpen(false);
    });
  }

  if (sidebar) {
    sidebar.querySelectorAll('.admin-nav__link').forEach(function (link) {
      link.addEventListener('click', function () {
        if (window.matchMedia('(max-width: 1023px)').matches) {
          setNavOpen(false);
        }
      });
    });
  }

  document.querySelectorAll('.admin-residents-page .admin-residents-sort, .admin-reports-page .admin-reports-sort').forEach(function (control) {
    var tableWrap = control.closest('.dash-table-wrap');
    var grid = tableWrap.querySelector('[data-sort-grid]');
    var table = tableWrap.querySelector('.dash-table');
    var body = table && table.tBodies[0];
    var sortContainer = grid || body;
    if (!sortContainer) return;
    var residentGrid = Boolean(grid && control.closest('.admin-residents-page'));
    var originalRows = grid
      ? Array.prototype.slice.call(grid.children)
      : Array.prototype.slice.call(body.rows);
    var visibleLimit = table ? (Number(table.getAttribute('data-sort-visible-limit')) || 0) : 0;
    var pageSize = residentGrid ? 10 : 0;
    var currentPage = 1;
    var pagination = residentGrid ? tableWrap.querySelector('#residentPagination') : null;
    var pageSummary = pagination ? pagination.querySelector('#residentPageSummary') : null;
    var currentPageLabel = pagination ? pagination.querySelector('#residentCurrentPage') : null;
    var pageCountLabel = pagination ? pagination.querySelector('#residentPageCount') : null;
    var previousPageButton = pagination ? pagination.querySelector('#residentPrevious') : null;
    var nextPageButton = pagination ? pagination.querySelector('#residentNext') : null;
    var showMore = tableWrap.querySelector('[data-sort-toggle]');
    var expanded = false;

    function updateVisibleRows(rows) {
      var pageCount = pageSize > 0 ? Math.max(1, Math.ceil(rows.length / pageSize)) : 1;
      currentPage = Math.min(currentPage, pageCount);
      var firstIndex = pageSize > 0 ? (currentPage - 1) * pageSize : 0;
      var lastIndex = pageSize > 0 ? Math.min(firstIndex + pageSize, rows.length) : rows.length;
      rows.forEach(function (row, index) {
        var exceedsVisibleLimit = visibleLimit > 0 && !expanded && index >= visibleLimit;
        var outsideCurrentPage = pageSize > 0 && (index < firstIndex || index >= lastIndex);
        row.hidden = exceedsVisibleLimit || outsideCurrentPage;
      });
      if (showMore) {
        showMore.hidden = visibleLimit <= 0 || rows.length <= visibleLimit;
        showMore.textContent = expanded ? 'Show fewer' : 'Show all ' + rows.length + ' alerts';
        showMore.setAttribute('aria-expanded', expanded ? 'true' : 'false');
      }
      if (pagination) {
        pagination.hidden = rows.length <= pageSize;
        pageSummary.textContent = rows.length
          ? 'Showing ' + (firstIndex + 1).toLocaleString() + '–' + lastIndex.toLocaleString() + ' of ' + rows.length.toLocaleString() + ' residents'
          : '';
        currentPageLabel.textContent = currentPage.toLocaleString();
        pageCountLabel.textContent = pageCount.toLocaleString();
        previousPageButton.disabled = currentPage <= 1;
        nextPageButton.disabled = currentPage >= pageCount;
      }
    }

    updateVisibleRows(originalRows);

    if (pagination) {
      previousPageButton.addEventListener('click', function () {
        if (currentPage <= 1) return;
        currentPage -= 1;
        updateVisibleRows(Array.prototype.slice.call(sortContainer.children));
      });
      nextPageButton.addEventListener('click', function () {
        var rows = Array.prototype.slice.call(sortContainer.children);
        if (currentPage >= Math.ceil(rows.length / pageSize)) return;
        currentPage += 1;
        updateVisibleRows(rows);
      });
    }

    if (showMore) {
      showMore.addEventListener('click', function () {
        expanded = !expanded;
        updateVisibleRows(Array.prototype.slice.call(body.rows));
      });
    }

    control.addEventListener('change', function () {
      if (!control.value) {
        currentPage = 1;
        originalRows.forEach(function (row) { sortContainer.appendChild(row); });
        updateVisibleRows(originalRows);
        return;
      }
      currentPage = 1;
      var settings = control.value.split(':');
      var column = Number(settings[0]);
      var direction = settings[1] === 'asc' ? 1 : -1;
      var type = settings[2];
      var rows = grid
        ? Array.prototype.slice.call(grid.children)
        : Array.prototype.slice.call(body.rows);

      rows.sort(function (rowA, rowB) {
        var cellA = rowA.cells ? rowA.cells[column] : null;
        var cellB = rowB.cells ? rowB.cells[column] : null;
        var valueA = grid
          ? (rowA.getAttribute('data-sort-' + column) || '')
          : (cellA ? (cellA.getAttribute('data-sort-value') || cellA.textContent.trim()) : '');
        var valueB = grid
          ? (rowB.getAttribute('data-sort-' + column) || '')
          : (cellB ? (cellB.getAttribute('data-sort-value') || cellB.textContent.trim()) : '');
        var emptyA = valueA === '' || valueA === '—';
        var emptyB = valueB === '' || valueB === '—';

        if (emptyA || emptyB) return emptyA === emptyB ? 0 : (emptyA ? 1 : -1);

        if (type === 'number') {
          valueA = Number(valueA);
          valueB = Number(valueB);
        } else {
          valueA = /^\d+$/.test(valueA) ? Number(valueA) : Date.parse(valueA.replace(' ', 'T'));
          valueB = /^\d+$/.test(valueB) ? Number(valueB) : Date.parse(valueB.replace(' ', 'T'));
        }

        if (valueA === valueB) return 0;
        return (valueA < valueB ? -1 : 1) * direction;
      });

      rows.forEach(function (row) { sortContainer.appendChild(row); });
      updateVisibleRows(rows);
    });
  });

  var residentDialog = document.getElementById('residentDetailsDialog');
  if (residentDialog && typeof residentDialog.showModal === 'function') {
    var residentDialogTrigger = null;
    var setResidentDetail = function (id, value) {
      var element = document.getElementById(id);
      if (element) element.textContent = value;
    };

    document.querySelectorAll('[data-resident-detail]').forEach(function (trigger) {
      trigger.addEventListener('click', function () {
        var data = trigger.dataset;
        var name = data.residentName || 'Resident details';
        var loginCount = Number(data.residentLoginCount);
        var notify = data.residentNotify || 'Unavailable';
        var initials = name.trim().split(/\s+/).slice(0, 2).map(function (part) {
          return part.charAt(0);
        }).join('').toUpperCase();
        var notifyElement = document.getElementById('residentDetailsNotify');

        residentDialogTrigger = trigger;
        setResidentDetail('residentDetailsTitle', name);
        setResidentDetail('residentDetailsInitials', initials || 'R');
        setResidentDetail('residentDetailsBarangay', data.residentBarangay || 'Not specified');
        setResidentDetail('residentDetailsEmail', data.residentEmail || '—');
        setResidentDetail('residentDetailsUsername', data.residentUsername || '—');
        setResidentDetail('residentDetailsPhone', data.residentPhone || '—');
        setResidentDetail('residentDetailsRegistered', data.residentRegistered || '—');
        setResidentDetail('residentDetailsLastLogin', data.residentLastLogin || '—');
        setResidentDetail('residentDetailsLoginCount', Number.isFinite(loginCount) ? String(loginCount) : '0');
        if (notifyElement) {
          notifyElement.textContent = notify;
          notifyElement.className = 'admin-pill admin-pill--' + (notify === 'Ready' ? 'online' : 'warning');
        }

        residentDialog.showModal();
        residentDialog.focus();
      });
    });

    residentDialog.querySelectorAll('[data-resident-dialog-close]').forEach(function (button) {
      button.addEventListener('click', function () {
        residentDialog.close();
      });
    });

    residentDialog.addEventListener('click', function (event) {
      if (event.target === residentDialog) residentDialog.close();
    });

    residentDialog.addEventListener('cancel', function (event) {
      event.preventDefault();
      residentDialog.close();
    });

    residentDialog.addEventListener('keydown', function (event) {
      if (event.key === 'Escape' && residentDialog.open) {
        event.preventDefault();
        residentDialog.close();
      }
    });

    residentDialog.addEventListener('close', function () {
      if (residentDialogTrigger && document.documentElement.contains(residentDialogTrigger)) {
        residentDialogTrigger.focus();
      }
      residentDialogTrigger = null;
    });
  }

  window.addEventListener('resize', function () {
    if (window.matchMedia('(min-width: 1024px)').matches) {
      setNavOpen(false);
    }
  });
})();
