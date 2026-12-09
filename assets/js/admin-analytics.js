(function () {
  var config = window.DAGUITAN_ADMIN || {};
  var data = config.analytics;
  var root = document.querySelector('.admin-analytics-page');
  if (!root) return;

  var rangeForm = root.querySelector('.admin-analytics-filter');
  var rangeSelect = root.querySelector('#analyticsRange');
  var customDates = root.querySelector('#analyticsCustomDates');
  var rangeFrom = root.querySelector('#analyticsFrom');
  var rangeTo = root.querySelector('#analyticsTo');
  var rangeHint = root.querySelector('#analyticsRangeHint');
  if (rangeSelect && customDates && rangeFrom && rangeTo) {
    function updateRangeControls() {
      var isCustom = rangeSelect.value === 'custom';
      customDates.hidden = !isCustom;
      if (rangeForm) rangeForm.classList.toggle('has-custom-range', isCustom);
      rangeFrom.disabled = !isCustom;
      rangeTo.disabled = !isCustom;
      rangeFrom.required = isCustom;
      rangeTo.required = isCustom;
      if (rangeHint) rangeHint.hidden = isCustom;
      if (rangeFrom.value) rangeTo.min = rangeFrom.value;
      else rangeTo.removeAttribute('min');
    }

    rangeSelect.addEventListener('change', updateRangeControls);
    rangeFrom.addEventListener('change', updateRangeControls);
    updateRangeControls();
  }

  if (!data) return;

  var colors = {
    maroon: '#79172b',
    burgundy: '#98283b',
    gold: '#91620f',
    rain: '#287887',
    cream: '#fff8df',
    green: '#2f7652',
    muted: '#62575a',
    grid: '#e8dfdc'
  };
  var svgNs = 'http://www.w3.org/2000/svg';

  function svgElement(name, attrs, parent) {
    var node = document.createElementNS(svgNs, name);
    Object.keys(attrs || {}).forEach(function (key) {
      node.setAttribute(key, attrs[key]);
    });
    if (parent) parent.appendChild(node);
    return node;
  }

  function addText(parent, x, y, text, attrs) {
    var node = svgElement('text', Object.assign({ x: x, y: y }, attrs || {}), parent);
    node.textContent = text;
    return node;
  }

  function clearChart(container) {
    container.replaceChildren();
    container.classList.remove('is-empty');
  }

  function showEmpty(container, message) {
    clearChart(container);
    container.classList.add('is-empty');
    var empty = document.createElement('div');
    empty.className = 'admin-analytics-chart-empty';
    var icon = svgElement('svg', {
      viewBox: '0 0 32 32',
      class: 'admin-analytics-chart-empty__icon',
      'aria-hidden': 'true',
      focusable: 'false'
    }, empty);
    svgElement('rect', { x: 3.5, y: 4.5, width: 25, height: 23, rx: 5 }, icon);
    svgElement('path', { d: 'M8 21h16M9 18l4-4 3 3 6-7' }, icon);
    var copy = document.createElement('p');
    copy.textContent = message;
    empty.appendChild(copy);
    container.appendChild(empty);
  }

  function number(value, digits) {
    var parsed = Number(value);
    return Number.isFinite(parsed) ? parsed.toFixed(digits) : '—';
  }

  function formatTimestamp(ts, spanSeconds) {
    var options = spanSeconds <= 86400
      ? { month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit' }
      : (spanSeconds <= 90 * 86400
        ? { month: 'short', day: 'numeric' }
        : { month: 'short', year: 'numeric' });
    options.timeZone = 'Asia/Manila';
    return new Intl.DateTimeFormat('en-PH', options).format(new Date(Number(ts) * 1000));
  }

  function fullTimestamp(ts) {
    return new Intl.DateTimeFormat('en-PH', {
      timeZone: 'Asia/Manila',
      year: 'numeric',
      month: 'short',
      day: 'numeric',
      hour: 'numeric',
      minute: '2-digit'
    }).format(new Date(Number(ts) * 1000));
  }

  function makeSvg(container, label, height, width) {
    clearChart(container);
    var svg = svgElement('svg', {
      viewBox: '0 0 ' + (width || 860) + ' ' + height,
      role: 'img',
      'aria-label': label,
      preserveAspectRatio: 'xMidYMid meet'
    }, container);
    return svg;
  }

  function drawAxes(svg, plot, min, max, unit, digits) {
    digits = digits === undefined ? 2 : digits;
    for (var i = 0; i <= 4; i++) {
      var value = min + ((max - min) * i / 4);
      var y = plot.top + plot.height - (plot.height * i / 4);
      svgElement('line', {
        x1: plot.left,
        y1: y,
        x2: plot.left + plot.width,
        y2: y,
        class: 'analytics-grid-line'
      }, svg);
      addText(svg, plot.left - 10, y + 4, number(value, digits) + (unit ? ' ' + unit : ''), {
        'text-anchor': 'end'
      });
    }
    svgElement('line', {
      x1: plot.left,
      y1: plot.top,
      x2: plot.left,
      y2: plot.top + plot.height,
      class: 'analytics-axis-line'
    }, svg);
    svgElement('line', {
      x1: plot.left,
      y1: plot.top + plot.height,
      x2: plot.left + plot.width,
      y2: plot.top + plot.height,
      class: 'analytics-axis-line'
    }, svg);
  }

  function appendLegend(container, items) {
    if (!items || !items.length) return;
    var list = document.createElement('ul');
    list.className = 'analytics-legend';
    items.forEach(function (item) {
      var entry = document.createElement('li');
      var swatch = document.createElement('span');
      swatch.className = 'analytics-legend-swatch';
      swatch.style.backgroundColor = item.color;
      var label = document.createElement('span');
      label.textContent = item.label;
      entry.appendChild(swatch);
      entry.appendChild(label);
      list.appendChild(entry);
    });
    container.appendChild(list);
  }

  function renderLineChart(container, points, field, kind) {
    var valid = points.filter(function (point) {
      return point[field] !== null && point[field] !== undefined && Number.isFinite(Number(point[field]));
    });
    if (!valid.length) {
      showEmpty(container, kind === 'trend'
        ? 'At least two recorded intervals are needed to calculate a level-change rate.'
        : 'No sensor readings are available for this period.');
      return;
    }

    var width = 760;
    var height = 330;
    var plot = { left: 72, top: 22, width: 660, height: 242 };
    var values = valid.map(function (point) { return Number(point[field]); });
    var span = Math.max(1, Number(valid[valid.length - 1].ts) - Number(valid[0].ts));
    var min = kind === 'trend' ? Math.min(0, Math.min.apply(null, values)) : Math.min(0, Math.min.apply(null, values));
    var max = kind === 'water'
      ? Math.max(Number(data.thresholds.red), Math.max.apply(null, values))
      : Math.max(0, Math.max.apply(null, values));
    if (max === min) {
      max += 0.1;
      min -= kind === 'trend' ? 0.1 : 0;
    }
    var padding = (max - min) * 0.12;
    min -= padding;
    max += padding;
    if (kind === 'water' && min < 0 && Math.min.apply(null, values) >= 0) min = 0;

    var svg = makeSvg(container, kind === 'water' ? 'Water level history with configured warning thresholds' : 'Water level rate of change over time', height);
    var x = function (ts) {
      return plot.left + ((Number(ts) - Number(valid[0].ts)) / span) * plot.width;
    };
    var y = function (value) {
      return plot.top + plot.height - ((Number(value) - min) / (max - min)) * plot.height;
    };

    if (kind === 'water') {
      var green = Number(data.thresholds.green);
      var yellow = Number(data.thresholds.yellow);
      var red = Number(data.thresholds.red);
      var greenY = y(Math.max(min, Math.min(max, green)));
      var yellowY = y(Math.max(min, Math.min(max, yellow)));
      var redY = y(Math.max(min, Math.min(max, red)));
      svgElement('rect', {
        x: plot.left,
        y: greenY,
        width: plot.width,
        height: Math.max(0, plot.top + plot.height - greenY),
        fill: 'rgba(120, 124, 132, 0.07)'
      }, svg);
      svgElement('rect', {
        x: plot.left,
        y: yellowY,
        width: plot.width,
        height: Math.max(0, greenY - yellowY),
        fill: 'rgba(47, 118, 82, 0.10)'
      }, svg);
      svgElement('rect', {
        x: plot.left,
        y: redY,
        width: plot.width,
        height: Math.max(0, yellowY - redY),
        fill: 'rgba(145, 98, 15, 0.10)'
      }, svg);
      svgElement('rect', {
        x: plot.left,
        y: plot.top,
        width: plot.width,
        height: Math.max(0, redY - plot.top),
        fill: 'rgba(152, 40, 59, 0.08)'
      }, svg);
    }

    drawAxes(svg, plot, min, max, kind === 'water' ? 'cm' : 'cm/min');
    if (kind === 'water') {
      [
        { value: Number(data.thresholds.green), label: 'Alert Level 1 · Green ' + number(data.thresholds.green, 2) + ' cm', color: colors.green },
        { value: Number(data.thresholds.yellow), label: 'Alert Level 2 · Yellow ' + number(data.thresholds.yellow, 2) + ' cm', color: colors.gold },
        { value: Number(data.thresholds.red), label: 'Alert Level 3 · Red ' + number(data.thresholds.red, 2) + ' cm', color: colors.burgundy }
      ].forEach(function (threshold) {
        if (threshold.value < min || threshold.value > max) return;
        var thresholdY = y(threshold.value);
        svgElement('line', {
          x1: plot.left,
          y1: thresholdY,
          x2: plot.left + plot.width,
          y2: thresholdY,
          stroke: threshold.color,
          class: 'analytics-threshold'
        }, svg);
        addText(svg, plot.left + plot.width - 4, thresholdY - 5, threshold.label, {
          fill: threshold.color,
          'text-anchor': 'end'
        });
      });
    } else {
      var zeroLine = y(0);
      svgElement('line', {
        x1: plot.left,
        y1: zeroLine,
        x2: plot.left + plot.width,
        y2: zeroLine,
        stroke: colors.muted,
        class: 'analytics-threshold'
      }, svg);
    }

    var path = '';
    var previousTs = null;
    valid.forEach(function (point) {
      var ts = Number(point.ts);
      var gap = previousTs !== null && ts - previousTs > Number(data.step_seconds || 3600) * 1.8;
      path += (path === '' || gap ? 'M' : 'L') + x(ts) + ' ' + y(point[field]) + ' ';
      previousTs = ts;
    });
    svgElement('path', {
      d: path.trim(),
      class: kind === 'water' ? 'analytics-water-line' : 'analytics-trend-line'
    }, svg);

    valid.forEach(function (point) {
      var value = Number(point[field]);
      var circle = svgElement('circle', {
        cx: x(point.ts),
        cy: y(value),
        r: valid.length > 100 ? 2.8 : 4.5,
        fill: kind === 'water' ? colors.maroon : colors.rain,
        class: 'analytics-dot'
      }, svg);
      var detail = kind === 'water'
        ? fullTimestamp(point.ts) + ' · Average ' + number(value, 2) + ' cm · Range ' + number(point.min_level_cm, 2) + '–' + number(point.max_level_cm, 2) + ' cm · ' + Number(point.readings) + ' readings'
        : fullTimestamp(point.ts) + ' · ' + number(value, 3) + ' cm/min';
      var title = svgElement('title', {}, circle);
      title.textContent = detail;
    });

    var firstTs = Number(valid[0].ts);
    var lastTs = Number(valid[valid.length - 1].ts);
    addText(svg, plot.left, height - 14, formatTimestamp(firstTs, span));
    addText(svg, plot.left + plot.width / 2, height - 14, formatTimestamp(firstTs + span / 2, span), { 'text-anchor': 'middle' });
    addText(svg, plot.left + plot.width, height - 14, formatTimestamp(lastTs, span), { 'text-anchor': 'end' });

    appendLegend(container, kind === 'water'
      ? [
        { label: 'Recorded water level', color: colors.maroon },
        { label: 'Alert Level 1 · Green >' + number(data.thresholds.green, 2) + '–≤' + number(data.thresholds.yellow, 2) + ' cm', color: colors.green },
        { label: 'Alert Level 2 · Yellow >' + number(data.thresholds.yellow, 2) + '–≤' + number(data.thresholds.red, 2) + ' cm', color: colors.gold },
        { label: 'Alert Level 3 · Red > ' + number(data.thresholds.red, 2) + ' cm', color: colors.burgundy }
      ]
      : [{ label: 'Change between recorded interval averages', color: colors.rain }]);
  }

  function renderTrendBarChart(container, points) {
    var valid = [];
    var previousTs = null;
    var stepSeconds = Math.max(1, Number(data.step_seconds) || 3600);

    points.forEach(function (point) {
      var ts = Number(point.ts);
      if (!Number.isFinite(ts)) return;
      var hasRate = point.rate_cm_min !== null && point.rate_cm_min !== undefined && Number.isFinite(Number(point.rate_cm_min));
      if (hasRate) {
        var gapSeconds = previousTs === null ? 0 : ts - previousTs;
        valid.push({
          point: point,
          value: Number(point.rate_cm_min),
          gapSeconds: gapSeconds,
          hasGap: previousTs !== null && gapSeconds > stepSeconds * 1.8
        });
      }
      previousTs = ts;
    });

    if (!valid.length) {
      showEmpty(container, 'At least two recorded intervals are needed to calculate a level-change rate.');
      return;
    }

    var maxMagnitude = Math.max.apply(null, valid.map(function (item) { return Math.abs(item.value); }));
    maxMagnitude = Math.max(0.001, maxMagnitude * 1.15);
    var width = 860;
    var left = 190;
    var right = 32;
    var top = 22;
    var bottom = 48;
    var rowHeight = 26;
    var plot = {
      left: left,
      top: top,
      width: width - left - right,
      height: valid.length * rowHeight
    };
    var height = top + plot.height + bottom;
    var svg = makeSvg(container, 'Water level change rate by interval; positive bars indicate rising levels and negative bars indicate falling levels', height, width);
    var x = function (value) {
      return plot.left + ((Number(value) + maxMagnitude) / (maxMagnitude * 2)) * plot.width;
    };
    var zeroX = x(0);

    for (var tick = 0; tick <= 4; tick++) {
      var tickValue = -maxMagnitude + (maxMagnitude * 2 * tick / 4);
      var tickX = x(tickValue);
      svgElement('line', {
        x1: tickX,
        y1: plot.top,
        x2: tickX,
        y2: plot.top + plot.height,
        class: 'analytics-grid-line'
      }, svg);
      addText(svg, tickX, height - 14, (tickValue > 0 ? '+' : '') + number(tickValue, 3), {
        'text-anchor': tick === 0 ? 'start' : (tick === 4 ? 'end' : 'middle')
      });
    }

    svgElement('line', {
      x1: zeroX,
      y1: plot.top,
      x2: zeroX,
      y2: plot.top + plot.height,
      class: 'analytics-trend-zero'
    }, svg);

    valid.forEach(function (item, index) {
      var centerY = plot.top + index * rowHeight + rowHeight / 2;
      var valueX = x(item.value);
      var bar = svgElement('rect', {
        x: Math.min(zeroX, valueX),
        y: centerY - 7,
        width: Math.max(2, Math.abs(valueX - zeroX)),
        height: 14,
        class: 'analytics-trend-bar ' + (item.value > 0
          ? 'analytics-trend-bar--rising'
          : (item.value < 0 ? 'analytics-trend-bar--falling' : 'analytics-trend-bar--stable'))
      }, svg);
      var intervalLabel = fullTimestamp(item.point.ts) + ' · ' + (item.value > 0 ? '+' : '') + number(item.value, 3) + ' cm/min';
      if (item.hasGap) {
        intervalLabel += ' · Gap of ' + number(item.gapSeconds / 60, 0) + ' minutes since previous interval';
        svgElement('line', {
          x1: plot.left,
          y1: centerY - rowHeight / 2,
          x2: plot.left + plot.width,
          y2: centerY - rowHeight / 2,
          class: 'analytics-trend-gap'
        }, svg);
        addText(svg, 12, centerY + 4, 'GAP', { class: 'analytics-trend-gap-label' });
      }
      addText(svg, plot.left - 12, centerY + 4, fullTimestamp(item.point.ts), {
        'text-anchor': 'end',
        class: 'analytics-trend-time-label'
      });
      var title = svgElement('title', {}, bar);
      title.textContent = intervalLabel;
    });

    appendLegend(container, [
      { label: 'Rising', color: colors.burgundy },
      { label: 'Falling', color: colors.rain },
      { label: 'No change', color: colors.muted }
    ]);
  }

  function renderBarChart(container, points, valueField, kind) {
    var valid = points.filter(function (point) {
      return Number.isFinite(Number(point[valueField]));
    });
    if (!valid.length) {
      showEmpty(container, kind === 'sensor'
        ? 'No sensor packets are stored for this period.'
        : 'No Open-Meteo precipitation observations are available for this period.');
      return;
    }

    var width = 760;
    var height = 320;
    var plot = { left: 72, top: 20, width: 660, height: 240 };
    var values = valid.map(function (point) { return Number(point[valueField]); });
    var max = Math.max(1, Math.max.apply(null, values));
    max = kind === 'sensor' ? Math.ceil(max * 1.12) : max * 1.12;
    var svg = makeSvg(container, kind === 'sensor' ? 'Recorded sensor packets by interval' : 'Daily Open-Meteo precipitation totals', height);
    drawAxes(svg, plot, 0, max, kind === 'sensor' ? 'packets' : 'mm', kind === 'sensor' ? 0 : 1);
    var stepWidth = plot.width / valid.length;
    var barWidth = Math.max(2, Math.min(30, stepWidth * 0.64));

    valid.forEach(function (point, index) {
      var value = Number(point[valueField]);
      var barHeight = Math.max(0, (value / max) * plot.height);
      var bar = svgElement('rect', {
        x: plot.left + index * stepWidth + (stepWidth - barWidth) / 2,
        y: plot.top + plot.height - barHeight,
        width: barWidth,
        height: barHeight,
        class: kind === 'sensor' ? 'analytics-bar' : 'analytics-bar analytics-bar--rain'
      }, svg);
      var tooltip = kind === 'sensor'
        ? fullTimestamp(point.ts) + ' · ' + value + ' stored sensor packets'
        : String(point.date || formatTimestamp(point.ts, 365 * 86400)) + ' · ' + number(value, 1) + ' mm precipitation';
      var title = svgElement('title', {}, bar);
      title.textContent = tooltip;
    });

    [
      { index: 0, anchor: 'start' },
      { index: Math.floor((valid.length - 1) / 2), anchor: 'middle' },
      { index: valid.length - 1, anchor: 'end' }
    ].forEach(function (tick, index, ticks) {
      if (index > 0 && tick.index === ticks[index - 1].index) return;
      var point = valid[tick.index];
      var label = kind === 'rainfall'
        ? String(point.date || formatTimestamp(point.ts, 365 * 86400))
        : formatTimestamp(point.ts, Number(valid[valid.length - 1].ts) - Number(valid[0].ts));
      var tickX = plot.left + tick.index * stepWidth + stepWidth / 2;
      addText(svg, tickX, height - 14, label, { 'text-anchor': tick.anchor });
    });

    appendLegend(container, [{
      label: kind === 'sensor' ? 'Recorded packets per interval' : 'Daily precipitation · Open-Meteo',
      color: kind === 'sensor' ? colors.burgundy : colors.rain
    }]);
  }

  function renderDonutChart(container, chartData, type) {
    if (!chartData.available) {
      showEmpty(container, type === 'alerts'
        ? 'Alert data is unavailable because the flood-alert table is not present.'
        : 'Community-report data is unavailable because the report table is not present.');
      return;
    }

    var defs = type === 'alerts'
      ? [
        { key: 'red', label: 'Alert Level 3 · Red', color: colors.burgundy },
        { key: 'yellow', label: 'Alert Level 2 · Yellow', color: colors.gold },
        { key: 'green', label: 'Alert Level 1 · Green', color: colors.green }
      ]
      : [
        { key: 'received', label: 'Received', color: colors.burgundy },
        { key: 'reviewing', label: 'Under review', color: colors.gold },
        { key: 'action_taken', label: 'Action taken', color: '#7d5367' },
        { key: 'resolved', label: 'Resolved', color: colors.green }
      ];
    var total = Number(chartData.total) || 0;
    if (total <= 0) {
      showEmpty(container, type === 'alerts'
        ? 'No flood alerts were recorded for this period.'
        : 'No community reports were recorded for this period.');
      return;
    }

    var svg = makeSvg(container, type === 'alerts' ? 'Flood alerts grouped by warning severity' : 'Community reports grouped by current status', 280, 500);
    var centerX = 250;
    var centerY = 135;
    var radius = 76;
    var circumference = 2 * Math.PI * radius;
    svgElement('circle', {
      cx: centerX,
      cy: centerY,
      r: radius,
      fill: 'none',
      stroke: '#f0e9e6',
      'stroke-width': 25
    }, svg);
    var offset = 0;
    defs.forEach(function (item) {
      var value = Number(chartData.counts[item.key]) || 0;
      if (!value) return;
      var length = (value / total) * circumference;
      var segment = svgElement('circle', {
        cx: centerX,
        cy: centerY,
        r: radius,
        fill: 'none',
        stroke: item.color,
        'stroke-width': 25,
        'stroke-dasharray': length + ' ' + (circumference - length),
        'stroke-dashoffset': -offset,
        transform: 'rotate(-90 ' + centerX + ' ' + centerY + ')'
      }, svg);
      var title = svgElement('title', {}, segment);
      title.textContent = item.label + ': ' + value + ' (' + number((value / total) * 100, 1) + '%)';
      offset += length;
    });
    addText(svg, centerX, centerY - 1, String(total), { class: 'analytics-donut-total' });
    addText(svg, centerX, centerY + 19, type === 'alerts' ? 'alerts' : 'reports', { class: 'analytics-donut-label' });

    var legend = defs.map(function (item) {
      return {
        color: item.color,
        label: item.label + ' · ' + (Number(chartData.counts[item.key]) || 0)
      };
    });
    appendLegend(container, legend);
  }

  var charts = {
    water: function (container) {
      if (!data.water || !data.water.available) {
        showEmpty(container, 'Water-level data is unavailable because the sensor readings table is not present.');
        return;
      }
      renderLineChart(container, data.water.points || [], 'avg_level_cm', 'water');
    },
    rainfall: function (container) {
      if (!data.rainfall || !data.rainfall.available) {
        showEmpty(container, data.rainfall && data.rainfall.message
          ? data.rainfall.message
          : 'Open-Meteo rainfall data is unavailable.');
        return;
      }
      renderBarChart(container, data.rainfall.points || [], 'precipitation_mm', 'rainfall');
    },
    alerts: function (container) {
      renderDonutChart(container, data.alerts || { available: false }, 'alerts');
    },
    trend: function (container) {
      if (!data.trend || !data.trend.available) {
        showEmpty(container, 'Water-level trend data is unavailable because the sensor readings table is not present.');
        return;
      }
      renderTrendBarChart(container, data.trend.points || []);
    },
    sensor: function (container) {
      if (!data.sensor || !data.sensor.available) {
        showEmpty(container, 'Sensor data is unavailable because the readings table is not present.');
        return;
      }
      renderBarChart(container, data.sensor.points || [], 'readings', 'sensor');
    },
    reports: function (container) {
      renderDonutChart(container, data.reports || { available: false }, 'reports');
    }
  };

  function drawAll() {
    root.querySelectorAll('[data-chart]').forEach(function (container) {
      var name = container.getAttribute('data-chart');
      if (charts[name]) charts[name](container);
    });
  }

  drawAll();
  if ('ResizeObserver' in window) {
    var observer = new ResizeObserver(drawAll);
    observer.observe(root);
  } else {
    window.addEventListener('resize', drawAll);
  }
})();
