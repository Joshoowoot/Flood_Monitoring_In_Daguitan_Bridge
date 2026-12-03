(function (window) {
	'use strict';

	function validCoordinates(latitude, longitude) {
		var lat = Number(latitude);
		var lng = Number(longitude);
		if (!Number.isFinite(lat) || !Number.isFinite(lng) || lat < -90 || lat > 90 || lng < -180 || lng > 180) {
			return null;
		}
		return { latitude: lat, longitude: lng };
	}

	function createGoogleMapsLink(latitude, longitude) {
		var point = validCoordinates(latitude, longitude);
		if (!point) return null;

		var link = document.createElement('a');
		link.className = 'map-google-maps-link';
		link.href = 'https://www.google.com/maps/@?api=1&map_action=pano&viewpoint='
			+ encodeURIComponent(point.latitude.toFixed(6) + ',' + point.longitude.toFixed(6));
		link.target = '_blank';
		link.rel = 'noopener noreferrer';
		link.textContent = 'Open Google Street View';
		link.setAttribute('aria-label', 'Open Google Street View at this location in a new tab');
		return link;
	}

	window.DaguitanMapLayers = {
		createGoogleMapsLink: createGoogleMapsLink,
		bindGoogleMapsPopup: function (marker) {
			if (!marker || typeof marker.getLatLng !== 'function') {
				throw new Error('A map marker is required for a Google Maps popup.');
			}
			marker.bindPopup(function (layer) {
				var point = layer.getLatLng();
				var popup = document.createElement('div');
				popup.className = 'map-google-maps-popup';
				var link = createGoogleMapsLink(point.lat, point.lng);
				if (link) popup.appendChild(link);
				return popup;
			});
		},
		add: function (map, picker) {
			var street = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
				attribution: '&copy; OpenStreetMap contributors',
				maxZoom: 19
			});
			var satellite = L.layerGroup([
				L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
					attribution: 'Imagery &copy; Esri, Maxar, Earthstar Geographics, and the GIS User Community',
					maxZoom: 19
				}),
				L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/Reference/World_Boundaries_and_Places/MapServer/tile/{z}/{y}/{x}', {
					attribution: 'Labels &copy; Esri',
					maxZoom: 19
				})
			]);
			var terrain = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Topo_Map/MapServer/tile/{z}/{y}/{x}', {
				attribution: 'Tiles &copy; Esri, Garmin, USGS, NOAA',
				maxZoom: 19
			});
			var options = [
				{ label: 'Street', layer: street, icon: ['M6 3 3.5 21', 'M18 3l2.5 18', 'M12 5v2m0 4v2m0 4v2'] },
				{ label: 'Satellite', layer: satellite, icon: ['M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18Z', 'M3 12h18', 'M12 3a15 15 0 0 1 0 18', 'M12 3a15 15 0 0 0 0 18'] },
				{ label: 'Terrain', layer: terrain, icon: ['m3 19 6-10 4 6 3-4 5 8H3Z', 'M8 12l1.5 1.5L11 12'] }
			];
			var buttons = [];
			if (!picker) {
				throw new Error('Map style picker element is required.');
			}
			picker.setAttribute('role', 'group');
			picker.setAttribute('aria-label', 'Map style');
			options.forEach(function (option, index) {
				var button = document.createElement('button');
				button.type = 'button';
				button.className = 'map-style-switcher__option';
				var icon = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
				icon.setAttribute('viewBox', '0 0 24 24');
				icon.setAttribute('width', '16');
				icon.setAttribute('height', '16');
				icon.setAttribute('fill', 'none');
				icon.setAttribute('stroke', 'currentColor');
				icon.setAttribute('stroke-width', '1.8');
				icon.setAttribute('stroke-linecap', 'round');
				icon.setAttribute('stroke-linejoin', 'round');
				icon.setAttribute('aria-hidden', 'true');
				icon.setAttribute('focusable', 'false');
				icon.classList.add('map-style-switcher__icon');
				option.icon.forEach(function (pathData) {
					var path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
					path.setAttribute('d', pathData);
					icon.appendChild(path);
				});
				button.appendChild(icon);
				button.appendChild(document.createTextNode(option.label));
				button.setAttribute('aria-pressed', index === 0 ? 'true' : 'false');
				button.addEventListener('click', function () {
					options.forEach(function (item) {
						if (map.hasLayer(item.layer)) map.removeLayer(item.layer);
					});
					option.layer.addTo(map);
					buttons.forEach(function (item) {
						item.setAttribute('aria-pressed', item === button ? 'true' : 'false');
					});
				});
				buttons.push(button);
				picker.appendChild(button);
			});
			street.addTo(map);
			return options.map(function (option) { return option.layer; });
		}
	};
})(window);
