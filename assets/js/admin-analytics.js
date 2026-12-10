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
  var tooltipSequence = 0;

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
    var tooltip = document.createElement('div');
    tooltip.id = 'admin-analytics-tooltip-' + (++tooltipSequence);
    tooltip.className = 'admin-analytics-tooltip';
    tooltip.setAttribute('role', 'tooltip');
    tooltip.setAttribute('aria-hidden', 'true');
    container.appendChild(tooltip);
    return svg;
  }

  function attachTooltip(container, mark, detail) {
    var tooltip = container.querySelector('.admin-analytics-tooltip');
    if (!tooltip) return;
    mark.setAttribute('tabindex', container.querySelectorAll('.analytics-interactive-mark').length ? '-1' : '0');
    mark.setAttribute('aria-label', detail);
    mark.setAttribute('aria-describedby', tooltip.id);
    mark.classList.add('analytics-interactive-mark');

    function show(event) {
      tooltip.textContent = detail;
      tooltip.classList.add('is-visible');
      tooltip.setAttribute('aria-hidden', 'false');
      var bounds = container.getBoundingClientRect();
      var left;
      var top;
      if (event && Number.isFinite(event.clientX) && Number.isFinite(event.clientY)) {
        left = event.clientX - bounds.left + 12;
        top = event.clientY - bounds.top - tooltip.offsetHeight - 12;
        if (top < 4) top = event.clientY - bounds.top + 12;
      } else {
        var markBounds = mark.getBoundingClientRect();
        left = markBounds.left - bounds.left + markBounds.width / 2;
        top = markBounds.top - bounds.top - tooltip.offsetHeight - 8;
        if (top < 4) top = markBounds.bottom - bounds.top + 8;
      }
      left = Math.max(6, Math.min(left, bounds.width - tooltip.offsetWidth - 6));
      top = Math.max(6, Math.min(top, bounds.height - tooltip.offsetHeight - 6));
      tooltip.style.left = left + 'px';
      tooltip.style.top = top + 'px';
    }

    function hide() {
      tooltip.classList.remove('is-visible');
      tooltip.setAttribute('aria-hidden', 'true');
    }

    mark.addEventListener('mouseenter', show);
    mark.addEventListener('mousemove', show);
    mark.addEventListener('mouseleave', function () {
      if (!mark.matches(':focus')) hide();
    });
    mark.addEventListener('focus', function () { show(null); });
    mark.addEventListener('blur', hide);
    mark.addEventListener('keydown', function (event) {
      var marks = Array.prototype.slice.call(container.querySelectorAll('.analytics-interactive-mark'));
      var currentIndex = marks.indexOf(mark);
      var nextIndex = currentIndex;
      if (event.key === 'ArrowRight' || event.key === 'ArrowDown') nextIndex = (currentIndex + 1) % marks.length;
      else if (event.key === 'ArrowLeft' || event.key === 'ArrowUp') nextIndex = (currentIndex - 1 + marks.length) % marks.length;
      else if (event.key === 'Home') nextIndex = 0;
      else if (event.key === 'End') nextIndex = marks.length - 1;
      if (nextIndex !== currentIndex) {
        event.preventDefault();
        mark.setAttribute('tabindex', '-1');
        marks[nextIndex].setAttribute('tabindex', '0');
        marks[nextIndex].focus();
        return;
      }
      if (event.key === 'Escape') {
        hide();
        mark.blur();
      }
    });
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

  function waterChange(value, previous) {
    if (!previous) return null;
    var delta = Math.round((value - Number(previous.avg_level_cm)) * 100) / 100;
    if (delta === 0) return { direction: 'steady', text: '0.00 cm', label: 'Steady' };
    return {
      direction: delta > 0 ? 'rising' : 'falling',
      text: (delta > 0 ? '+' : '−') + number(Math.abs(delta), 2) + ' cm',
      label: delta > 0 ? 'Rising' : 'Falling'
    };
  }

  function renderWaterChart(container, points) {
    var field = 'avg_level_cm';
    var valid = points.filter(function (point) {
      return point[field] !== null && point[field] !== undefined && Number.isFinite(Number(point[field]));
    });
    if (!valid.length) {
      showEmpty(container, 'No sensor readings are available for this period.');
      return;
    }

    var width = Math.max(240, Math.floor(container.clientWidth));
    var height = width < 480 ? 250 : 320;
    var plot = { left: 68, top: 22, width: width - 84, height: height - 58 };
    var values = valid.map(function (point) { return Number(point[field]); });
    var lowest = Math.min.apply(null, values);
    var highest = Math.max.apply(null, values);
    var showThresholds = container.dataset.scale === 'thresholds';
    var span = Math.max(1, Number(valid[valid.length - 1].ts) - Number(valid[0].ts));
    var min = Math.min(0, lowest);
    var max = Math.max(1, Number(data.thresholds.red), highest);
    max += (max - min) * 0.12;
    if (!showThresholds) {
      var step = Math.max(0.25, (highest - lowest) / 8);
      min = Math.floor((lowest - step) / step) * step;
      if (lowest >= 0) min = Math.max(0, min);
      max = Math.ceil((highest + step) / step) * step;
      if (max - min < 1) max = min + 1;
    }

    var svg = makeSvg(container, showThresholds ? 'Water level and configuWARNING thresholds' : 'Water level on a scale fitted to the recorded readings', height, width);
    svg.classList.add('analytics-water-plot');
    var toolbar = document.createElement('div');
    toolbar.className = 'analytics-water-toolbar';
    var scaleLabel = document.createElement('span');
    scaleLabel.textContent = 'Vertical scale';
    toolbar.appendChild(scaleLabel);
    [
      { value: 'detail', label: 'Reading detail' },
      { value: 'thresholds', label: 'All thresholds' }
    ].forEach(function (option) {
      var button = document.createElement('button');
      button.type = 'button';
      button.dataset.waterScale = option.value;
      button.textContent = option.label;
      button.setAttribute('aria-pressed', String(option.value === (showThresholds ? 'thresholds' : 'detail')));
      button.addEventListener('click', function () {
        if (button.getAttribute('aria-pressed') === 'true') return;
        container.dataset.scale = option.value;
        renderWaterChart(container, points);
        container.querySelector('[data-water-scale="' + option.value + '"]').focus();
      });
      toolbar.appendChild(button);
    });
    var summary = document.createElement('dl');
    summary.className = 'analytics-water-summary';
    [
      { label: 'Latest interval average', value: values[values.length - 1] },
      { label: 'Highest interval average', value: highest }
    ].forEach(function (metric) {
      var item = document.createElement('div');
      var label = document.createElement('dt');
      var value = document.createElement('dd');
      label.textContent = metric.label;
      value.textContent = number(metric.value, 2) + ' cm';
      item.append(label, value);
      summary.appendChild(item);
    });
    container.prepend(summary);
    svg.before(toolbar);
    var x = function (ts) {
      if (Number(valid[0].ts) === Number(valid[valid.length - 1].ts)) {
        return plot.left + plot.width / 2;
      }
      return plot.left + ((Number(ts) - Number(valid[0].ts)) / span) * plot.width;
    };
    var y = function (value) {
      return plot.top + plot.height - ((Number(value) - min) / (max - min)) * plot.height;
    };
    var segments = [];
    var segment = [];
    var previousTs = null;
    valid.forEach(function (point) {
      var ts = Number(point.ts);
      var gap = previousTs !== null && ts - previousTs > Number(data.step_seconds || 3600) * 1.8;
      if (gap && segment.length) {
        segments.push(segment);
        segment = [];
      }
      segment.push(point);
      previousTs = ts;
    });
    if (segment.length) segments.push(segment);
    var changes = new Map();
    segments.forEach(function (items) {
      items.forEach(function (point, index) {
        changes.set(point, waterChange(Number(point[field]), items[index - 1]));
      });
    });
    var latestChange = changes.get(valid[valid.length - 1]);
    var changeItem = document.createElement('div');
    var changeLabel = document.createElement('dt');
    changeLabel.textContent = 'Latest interval change';
    var changeValue = document.createElement('dd');
    changeValue.textContent = latestChange ? latestChange.text : '—';
    var changeStatus = document.createElement('span');
    changeStatus.className = 'analytics-water-change';
    changeStatus.textContent = latestChange ? latestChange.label : 'Two consecutive intervals needed';
    if (latestChange) changeStatus.classList.add('is-' + latestChange.direction);
    changeItem.append(changeLabel, changeValue, changeStatus);
    summary.appendChild(changeItem);

    if (showThresholds) {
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
        height: Math.max(0, greenYY),
        fill: 'rgba(47, 118, 82, 0.10)'
      }, svg);
      svgElement('rect', {
        x: plot.left,
        y: redY,
        width: plot.width,
        height: Math.max(0, yellowYY),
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

    drawAxes(svg, plot, min, max, 'cm');
    if (segments.some(function (items) { return items.length > 1; })) {
      var defs = svgElement('defs', {}, svg);
      var gradient = svgElement('linearGradient', {
        id: 'analytics-water-fill',
        x1: '0',
        y1: '0',
        x2: '0',
        y2: '1'
      }, defs);
      svgElement('stop', { offset: '0%', 'stop-color': colors.maroon, 'stop-opacity': '0.14' }, gradient);
      svgElement('stop', { offset: '100%', 'stop-color': colors.maroon, 'stop-opacity': '0.015' }, gradient);
      segments.forEach(function (items) {
        if (items.length < 2) return;
        var areaPath = 'M' + x(items[0].ts) + ' ' + y(items[0][field]) + ' ';
        items.slice(1).forEach(function (point) {
          areaPath += 'L' + x(point.ts) + ' ' + y(point[field]) + ' ';
        });
        areaPath += 'L' + x(items[items.length - 1].ts) + ' ' + (plot.top + plot.height)
          + ' L' + x(items[0].ts) + ' ' + (plot.top + plot.height) + ' Z';
        svgElement('path', { d: areaPath, class: 'analytics-water-area' }, svg);
      });
    }

    if (showThresholds) {
      [
        { value: Number(data.thresholds.green), color: colors.green },
        { value: Number(data.thresholds.yellow), color: colors.gold },
        { value: Number(data.thresholds.red), color: colors.burgundy }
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
      });
    }

    segments.forEach(function (items) {
      items.slice(1).forEach(function (point, index) {
        var previous = items[index];
        svgElement('path', {
          d: 'M' + x(previous.ts) + ' ' + y(previous[field]) + ' L' + x(point.ts) + ' ' + y(point[field]),
          class: 'analytics-water-line is-' + changes.get(point).direction
        }, svg);
      });
    });

    valid.forEach(function (point) {
      var value = Number(point[field]);
      var circle = svgElement('circle', {
        cx: x(point.ts),
        cy: y(value),
        r: valid.length > 100 ? 2.8 : (valid.length === 1 ? 5.5 : 4.5),
        fill: colors.maroon,
        class: 'analytics-dot'
      }, svg);
      if (valid.length === 1) {
        addText(svg, x(point.ts), y(value) - 13, number(value, 2) + ' cm', {
          class: 'analytics-point-label',
          'text-anchor': 'middle'
        });
      }
      var detail = fullTimestamp(point.ts) + ' · Average ' + number(value, 2) + ' cm · Range '
        + number(point.min_level_cm, 2) + '–' + number(point.max_level_cm, 2) + ' cm · ' + Number(point.readings) + ' readings';
      var change = changes.get(point);
      if (change) detail += ' · ' + change.label + ' ' + change.text + ' from previous interval';
      var title = svgElement('title', {}, circle);
      title.textContent = detail;
      attachTooltip(container, circle, detail);
    });

    var firstTs = Number(valid[0].ts);
    var lastTs = Number(valid[valid.length - 1].ts);
    if (firstTs === lastTs) {
      addText(svg, plot.left + plot.width / 2, height - 14, formatTimestamp(firstTs, span), { 'text-anchor': 'middle' });
    } else {
      addText(svg, plot.left, height - 14, formatTimestamp(firstTs, span));
      if (width >= 480) {
        addText(svg, plot.left + plot.width / 2, height - 14, formatTimestamp(firstTs + span / 2, span), { 'text-anchor': 'middle' });
      }
      addText(svg, plot.left + plot.width, height - 14, formatTimestamp(lastTs, span), { 'text-anchor': 'end' });
    }

    appendLegend(container, [
        { label: 'Rising', color: '#7540a1' },
        { label: 'Falling', color: '#087e8b' },
        { label: 'Steady', color: '#667085' }
    ]);
    if (showThresholds) {
      appendLegend(container, [
        { label: 'ALERT LEVEL 1 >' + number(data.thresholds.green, 2) + '–≤' + number(data.thresholds.yellow, 2) + ' cm', color: colors.green },
        { label: 'Alert Level 2 >' + number(data.thresholds.yellow, 2) + '–≤' + number(data.thresholds.red, 2) + ' cm', color: colors.gold },
        { label: 'Alert Level 3 > ' + number(data.thresholds.red, 2) + ' cm', color: colors.burgundy }
      ]);
    }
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
      attachTooltip(container, bar, intervalLabel);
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

    var width = Math.max(240, Math.floor(container.clientWidth));
    var height = 240;
    var plot = { left: 84, top: 20, width: width - 100, height: 184 };
    var values = valid.map(function (point) { return Number(point[valueField]); });
    var max = Math.max(1, Math.max.apply(null, values));
    max = kind === 'sensor' ? Math.ceil(max * 1.12) : max * 1.12;
    var svg = makeSvg(container, kind === 'sensor' ? 'Recorded sensor packets by interval' : 'Daily Open-Meteo precipitation totals', height, width);
    svg.classList.add('analytics-bar-plot');
    drawAxes(svg, plot, 0, max, kind === 'sensor' ? 'packets' : 'mm', kind === 'sensor' ? 0 : 1);
    var defs = svgElement('defs', {}, svg);
    var barGradient = svgElement('linearGradient', {
      id: kind === 'sensor' ? 'analytics-sensor-fill' : 'analytics-rain-fill',
      x1: '0',
      y1: '0',
      x2: '0',
      y2: '1'
    }, defs);
    svgElement('stop', {
      offset: '0%',
      'stop-color': kind === 'sensor' ? '#c45b6b' : '#59b4b8'
    }, barGradient);
    svgElement('stop', {
      offset: '100%',
      'stop-color': kind === 'sensor' ? colors.maroon : colors.rain
    }, barGradient);
    var stepWidth = plot.width / valid.length;
    var barWidth = Math.min(30, stepWidth * 0.76);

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
      attachTooltip(container, bar, tooltip);
      if (stepWidth >= 34) {
        addText(svg, plot.left + index * stepWidth + stepWidth / 2, Math.max(plot.top + 13, plot.top + plot.height - barHeight - 8),
          kind === 'sensor' ? number(value, 0) : number(value, 1),
          { class: 'analytics-value-label', 'text-anchor': 'middle' });
      }
    });

    var ticks = valid.length === 1
      ? [{ index: 0, anchor: 'middle', x: plot.left + plot.width / 2 }]
      : [{ index: 0, anchor: 'start', x: plot.left }];
    if (valid.length > 2 && width >= 480) {
      ticks.push({ index: Math.floor((valid.length - 1) / 2), anchor: 'middle', x: plot.left + plot.width / 2 });
    }
    if (valid.length > 1) {
      ticks.push({ index: valid.length - 1, anchor: 'end', x: plot.left + plot.width });
    }
    ticks.forEach(function (tick) {
      var point = valid[tick.index];
      var label = kind === 'rainfall'
        ? String(point.date || formatTimestamp(point.ts, 365 * 86400))
        : formatTimestamp(point.ts, Number(valid[valid.length - 1].ts) - Number(valid[0].ts));
      addText(svg, tick.x, height - 14, label, { 'text-anchor': tick.anchor });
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
        { key: 'red', label: 'Alert Level 3', color: colors.burgundy },
        { key: 'yellow', label: 'Alert Level 2', color: colors.gold },
        { key: 'green', label: 'ALERT LEVEL 1', color: colors.green }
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

    var svg = makeSvg(container, type === 'alerts' ? 'Flood alerts grouped by warning severity' : 'Community reports grouped by current status', 208, 208);
    var layout = document.createElement('div');
    layout.className = 'analytics-distribution';
    container.prepend(layout);
    layout.appendChild(svg);
    var centerX = 104;
    var centerY = 104;
    var radius = 75;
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
        transform: 'rotate(-90 ' + centerX + ' ' + centerY + ')',
        class: 'analytics-donut-segment'
      }, svg);
      var detail = item.label + ': ' + value + ' (' + number((value / total) * 100, 1) + '%)';
      var title = svgElement('title', {}, segment);
      title.textContent = detail;
      attachTooltip(container, segment, detail);
      offset += length;
    });
    addText(svg, centerX, centerY - 1, String(total), { class: 'analytics-donut-total' });
    addText(svg, centerX, centerY + 19, type === 'alerts' ? 'alerts' : 'reports', { class: 'analytics-donut-label' });

    var breakdown = document.createElement('ul');
    breakdown.className = 'analytics-breakdown';
    defs.forEach(function (item) {
      var value = Number(chartData.counts[item.key]) || 0;
      var percentage = 100 * value / total;
      var row = document.createElement('li');
      var label = document.createElement('span');
      label.textContent = item.label;
      var count = document.createElement('strong');
      count.textContent = number(value, 0);
      var share = document.createElement('span');
      share.className = 'analytics-breakdown-share';
      share.textContent = number(percentage, 1) + '%';
      var track = document.createElement('span');
      track.className = 'analytics-breakdown-track';
      track.setAttribute('aria-hidden', 'true');
      var fill = document.createElement('span');
      fill.style.width = Math.min(percentage, 100) + '%';
      fill.style.backgroundColor = item.color;
      track.appendChild(fill);
      row.append(label, count, share, track);
      breakdown.appendChild(row);
    });
    layout.appendChild(breakdown);
  }

  var charts = {
    water: function (container) {
      if (!data.water || !data.water.available) {
        showEmpty(container, 'Water-level data is unavailable because the sensor readings table is not present.');
        return;
      }
      renderWaterChart(container, data.water.points || []);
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

  root.querySelectorAll('[data-chart]').forEach(function (container) {
    var name = container.getAttribute('data-chart');
    if (charts[name]) charts[name](container);
    if (name !== 'water' && name !== 'rainfall' && name !== 'sensor') return;

    var width = container.clientWidth;
    function redrawOnWidthChange() {
      if (container.clientWidth === width) return;
      width = container.clientWidth;
      charts[name](container);
    }

    if ('ResizeObserver' in window) {
      new ResizeObserver(redrawOnWidthChange).observe(container);
    } else {
      window.addEventListener('resize', redrawOnWidthChange);
    }
  });
})();
