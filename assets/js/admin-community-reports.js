(function () {
  var chart = document.querySelector('[data-community-report-chart]');
  var legend = document.querySelector('[data-community-report-legend]');
  var dataElement = document.getElementById('communityReportTrendData');
  if (!chart || !legend || !dataElement) return;

  var data;
  try {
    data = JSON.parse(dataElement.textContent || '{}');
  } catch (error) {
    chart.classList.add('is-empty');
    chart.textContent = 'Report trend data could not be displayed.';
    return;
  }

  var types = data.types || {};
  var points = Array.isArray(data.points) ? data.points : [];
  var totals = data.totals || {};
  var colors = {
    flooding: '#9b2439',
    blocked_drainage: '#bd7a17',
    rising_water: '#287f99',
    other_hazard: '#7563a8'
  };
  var svg = chart.querySelector('svg');
  var ns = 'http://www.w3.org/2000/svg';
  var width = 820;
  var height = 300;
  var plot = { left: 62, top: 20, right: 20, bottom: 46 };
  plot.width = width - plot.left - plot.right;
  plot.height = height - plot.top - plot.bottom;

  function addSvg(name, attrs, parent) {
    var node = document.createElementNS(ns, name);
    Object.keys(attrs).forEach(function (key) {
      node.setAttribute(key, attrs[key]);
    });
    parent.appendChild(node);
    return node;
  }

  function addText(parent, x, y, text, className, anchor) {
    var node = addSvg('text', { x: x, y: y, class: className, 'text-anchor': anchor || 'middle' }, parent);
    node.textContent = text;
    return node;
  }

  function formatDate(date) {
    var parsed = new Date(date + 'T12:00:00');
    return new Intl.DateTimeFormat('en-PH', {
      timeZone: 'Asia/Manila',
      month: 'short',
      day: 'numeric'
    }).format(parsed);
  }

  if (!svg || !points.length) {
    chart.classList.add('is-empty');
    chart.textContent = 'Report trend data is unavailable.';
    return;
  }

  var maxCount = 0;
  points.forEach(function (point) {
    Object.keys(types).forEach(function (key) {
      maxCount = Math.max(maxCount, Number(point.counts && point.counts[key]) || 0);
    });
  });
  if (maxCount === 0) {
    chart.classList.add('is-empty');
    addText(svg, width / 2, height / 2, 'No community reports in the last 90 days.', 'community-report-chart__empty');
  } else {
    var maxY = Math.max(4, Math.ceil(maxCount / 4) * 4);
    for (var tick = 0; tick <= 4; tick++) {
      var value = (maxY / 4) * tick;
      var y = plot.top + plot.height - (plot.height * tick / 4);
      addSvg('line', {
        x1: plot.left,
        y1: y,
        x2: plot.left + plot.width,
        y2: y,
        class: 'community-report-chart__grid'
      }, svg);
      addText(svg, plot.left - 10, y + 4, String(value), 'community-report-chart__axis-label', 'end');
    }

    addSvg('line', {
      x1: plot.left,
      y1: plot.top,
      x2: plot.left,
      y2: plot.top + plot.height,
      class: 'community-report-chart__axis'
    }, svg);
    addSvg('line', {
      x1: plot.left,
      y1: plot.top + plot.height,
      x2: plot.left + plot.width,
      y2: plot.top + plot.height,
      class: 'community-report-chart__axis'
    }, svg);

    for (var labelIndex = 0; labelIndex < points.length; labelIndex += 15) {
      var labelX = plot.left + (labelIndex / (points.length - 1)) * plot.width;
      addText(svg, labelX, height - 14, formatDate(points[labelIndex].date), 'community-report-chart__axis-label');
    }
    if ((points.length - 1) % 15 !== 0) {
      addText(svg, plot.left + plot.width, height - 14, formatDate(points[points.length - 1].date), 'community-report-chart__axis-label');
    }

    Object.keys(types).forEach(function (key) {
      var total = Number(totals[key]) || 0;
      if (!total) return;
      var pathData = points.map(function (point, index) {
        var count = Number(point.counts && point.counts[key]) || 0;
        var x = plot.left + (index / (points.length - 1)) * plot.width;
        var y = plot.top + plot.height - (count / maxY) * plot.height;
        return (index === 0 ? 'M' : 'L') + x.toFixed(2) + ' ' + y.toFixed(2);
      }).join(' ');
      addSvg('path', {
        d: pathData,
        class: 'community-report-chart__line',
        stroke: colors[key] || '#62575a'
      }, svg);
      points.forEach(function (point, index) {
        var count = Number(point.counts && point.counts[key]) || 0;
        if (!count) return;
        var x = plot.left + (index / (points.length - 1)) * plot.width;
        var y = plot.top + plot.height - (count / maxY) * plot.height;
        var circle = addSvg('circle', {
          cx: x,
          cy: y,
          r: 3.5,
          class: 'community-report-chart__point',
          fill: colors[key] || '#62575a'
        }, svg);
        var title = addSvg('title', {}, circle);
        title.textContent = types[key] + ': ' + count + ' report' + (count === 1 ? '' : 's') + ' on ' + formatDate(point.date);
      });
    });
  }

  Object.keys(types).forEach(function (key) {
    var item = document.createElement('li');
    var swatch = document.createElement('span');
    swatch.className = 'community-report-trend__swatch';
    swatch.style.backgroundColor = colors[key] || '#62575a';
    swatch.setAttribute('aria-hidden', 'true');
    var label = document.createElement('span');
    label.textContent = types[key] + ' · ' + (Number(totals[key]) || 0);
    item.appendChild(swatch);
    item.appendChild(label);
    legend.appendChild(item);
  });
})();
