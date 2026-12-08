(function (window) {
	'use strict';

	var floodServiceUrl = 'https://controlmap.mgb.gov.ph/arcgis/rest/services/GeospatialDataInventory/GDI_Detailed_Flood_Susceptibility/MapServer';
	var landslideServiceUrl = 'https://controlmap.mgb.gov.ph/arcgis/rest/services/GeospatialDataInventory/GDI_Detailed_Rain_induced_Landslide_Susceptibility/MapServer';
	var overlays = {
		flood: {
			url: floodServiceUrl + '/tile/{z}/{y}/{x}',
			attribution: 'Hazard data: <a href="https://www.mgb.gov.ph/" target="_blank" rel="noopener noreferrer">MGB detailed flood susceptibility</a>'
		},
		landslide: {
			url: landslideServiceUrl + '/tile/{z}/{y}/{x}',
			attribution: 'Hazard data: <a href="https://www.mgb.gov.ph/" target="_blank" rel="noopener noreferrer">MGB detailed rain-induced landslide susceptibility</a>'
		}
	};

	function translate(text) {
		return typeof window.DAGUITAN_TRANSLATE === 'function'
			? window.DAGUITAN_TRANSLATE(text)
			: text;
	}

	function bind(map, panel) {
		if (!window.L || !map || !panel) {
			throw new Error('A Leaflet map and hazard overlay panel are required.');
		}

		var status = panel.querySelector('[data-hazard-overlay-status]');
		var controls = panel.querySelectorAll('input[data-hazard-overlay]');
		if (!status || !controls.length) {
			throw new Error('The official hazard overlay controls are incomplete.');
		}

		controls.forEach(function (control) {
			var overlay = overlays[control.getAttribute('data-hazard-overlay')];
			if (!overlay) {
				throw new Error('An unknown official hazard overlay was requested.');
			}

			var tileError = false;
			var layer = window.L.tileLayer(overlay.url, {
				minZoom: 6,
				maxZoom: 19,
				maxNativeZoom: 14,
				opacity: 0.68,
				attribution: overlay.attribution
			});

			layer.on('loading', function () {
				if (control.checked) status.textContent = translate('Loading official hazard map tiles...');
			});
			layer.on('load', function () {
				if (control.checked && !tileError) {
					status.textContent = translate('Official hazard map overlay loaded.');
				}
			});
			layer.on('tileerror', function (event) {
				if (!control.checked || tileError) return;
				tileError = true;
				status.textContent = translate('Could not load the official hazard map. Check your connection and try again.');
				console.error('Unable to load an MGB ' + control.getAttribute('data-hazard-overlay') + ' map tile.', event.error || event.tile);
			});

			control.addEventListener('change', function () {
				if (control.checked) {
					tileError = false;
					status.textContent = translate('Loading official hazard map tiles...');
					layer.addTo(map);
				} else {
					map.removeLayer(layer);
					status.textContent = translate('Official hazard map overlay is off.');
				}
			});
		});
	}

	window.DulagHazardOverlays = { bind: bind };
})(window);
