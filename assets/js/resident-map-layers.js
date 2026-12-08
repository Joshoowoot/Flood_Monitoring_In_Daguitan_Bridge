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

	function addLinkIcon(link, paths) {
		var icon = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
		icon.setAttribute('viewBox', '0 0 24 24');
		icon.setAttribute('width', '18');
		icon.setAttribute('height', '18');
		icon.setAttribute('fill', 'none');
		icon.setAttribute('stroke', 'currentColor');
		icon.setAttribute('stroke-width', '1.8');
		icon.setAttribute('stroke-linecap', 'round');
		icon.setAttribute('stroke-linejoin', 'round');
		icon.setAttribute('aria-hidden', 'true');
		icon.setAttribute('focusable', 'false');
		icon.classList.add('map-google-maps-link__icon');
		paths.forEach(function (pathData) {
			var path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
			path.setAttribute('d', pathData);
			icon.appendChild(path);
		});

		var label = document.createElement('span');
		label.className = 'map-google-maps-link__label';
		label.textContent = link.textContent;
		link.textContent = '';
		link.appendChild(icon);
		link.appendChild(label);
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
		link.textContent = 'Open Street View';
		link.setAttribute('aria-label', 'Open Google Street View at this location in a new tab');
		addLinkIcon(link, [
			'M2.5 12s3.3-6 9.5-6 9.5 6 9.5 6-3.3 6-9.5 6-9.5-6-9.5-6Z',
			'M9 12a3 3 0 1 0 6 0 3 3 0 0 0-6 0Z'
		]);
		return link;
	}

	function createGoogleMapsDirectionsLink(latitude, longitude) {
		var point = validCoordinates(latitude, longitude);
		if (!point) return null;

		var link = document.createElement('a');
		link.className = 'map-google-maps-link map-google-maps-link--directions';
		link.href = 'https://www.google.com/maps/dir/?api=1&destination='
			+ encodeURIComponent(point.latitude.toFixed(6) + ',' + point.longitude.toFixed(6));
		link.target = '_blank';
		link.rel = 'noopener noreferrer';
		link.textContent = 'Get directions';
		link.setAttribute('aria-label', 'Get directions in Google Maps in a new tab');
		addLinkIcon(link, [
			'M6 3v3m0 12v3M18 3v3m0 12v3',
			'M6 6c0 8 12-2 12 6',
			'M14 10l4 2-4 2'
		]);
		return link;
	}

	function appendGoogleMapsLinks(container, latitude, longitude) {
		var streetViewLink = createGoogleMapsLink(latitude, longitude);
		var directionsLink = createGoogleMapsDirectionsLink(latitude, longitude);
		if (streetViewLink) container.appendChild(streetViewLink);
		if (directionsLink) container.appendChild(directionsLink);
	}

	var pendingDirectionsUrl = null;
	var routeWarning = null;
	var routeWarningTitleElement = null;
	var routeWarningMessageElement = null;
	var routeWarningTrigger = null;
	var routeWarningContinueButton = null;
	var routeWarningStayButton = null;

	function translate(text) {
		return typeof window.DAGUITAN_TRANSLATE === 'function'
			? window.DAGUITAN_TRANSLATE(text)
			: text;
	}

	function ensureRouteWarning() {
		if (routeWarning) return;

		routeWarning = document.createElement('section');
		routeWarning.className = 'map-route-hazard-warning';
		routeWarning.hidden = true;
		routeWarning.setAttribute('role', 'alert');
		routeWarning.setAttribute('aria-live', 'assertive');

		var title = document.createElement('strong');
		title.className = 'map-route-hazard-warning__title';
		routeWarningTitleElement = title;
		var message = document.createElement('p');
		message.className = 'map-route-hazard-warning__message';
		routeWarningMessageElement = message;
		var actions = document.createElement('div');
		actions.className = 'map-route-hazard-warning__actions';

		routeWarningContinueButton = document.createElement('button');
		routeWarningContinueButton.type = 'button';
		routeWarningContinueButton.className = 'map-route-hazard-warning__continue';
		routeWarningStayButton = document.createElement('button');
		routeWarningStayButton.type = 'button';
		routeWarningStayButton.className = 'map-route-hazard-warning__stay';

		routeWarningContinueButton.addEventListener('click', function () {
			if (!pendingDirectionsUrl) return;
			var directionsUrl = pendingDirectionsUrl;
			pendingDirectionsUrl = null;
			routeWarning.hidden = true;
			var directionsWindow = window.open(directionsUrl, '_blank');
			if (directionsWindow) {
				directionsWindow.opener = null;
			} else {
				window.location.assign(directionsUrl);
			}
		});
		routeWarningStayButton.addEventListener('click', function () {
			pendingDirectionsUrl = null;
			routeWarning.hidden = true;
			if (routeWarningTrigger && routeWarningTrigger.isConnected) {
				routeWarningTrigger.focus();
			}
		});

		actions.appendChild(routeWarningStayButton);
		actions.appendChild(routeWarningContinueButton);
		routeWarning.appendChild(title);
		routeWarning.appendChild(message);
		routeWarning.appendChild(actions);
		document.body.appendChild(routeWarning);
	}

	function showRouteWarning(link) {
		ensureRouteWarning();
		pendingDirectionsUrl = link.href;
		routeWarningTrigger = link;
		routeWarningTitleElement.textContent = translate('Route safety reminder');
		routeWarningMessageElement.textContent = translate("Google Maps may route you near reported hazards and may not include this map's hazard reports. Review the hazard pins and follow current MDRRMO guidance before continuing.");
		routeWarningStayButton.textContent = translate('Stay on this map');
		routeWarningContinueButton.textContent = translate('Continue to Google Maps');
		routeWarning.hidden = false;
		routeWarningContinueButton.focus();
	}

	document.addEventListener('click', function (event) {
		var target = event.target;
		if (target && target.nodeType === 3) target = target.parentNode;
		var link = target && typeof target.closest === 'function'
			? target.closest('a.map-google-maps-link--directions')
			: null;
		if (!link) return;
		event.preventDefault();
		event.stopPropagation();
		showRouteWarning(link);
	}, true);

	window.DaguitanMapLayers = {
		createGoogleMapsLink: createGoogleMapsLink,
		createGoogleMapsDirectionsLink: createGoogleMapsDirectionsLink,
		appendGoogleMapsLinks: appendGoogleMapsLinks,
		bindGoogleMapsPopup: function (marker) {
			if (!marker || typeof marker.getLatLng !== 'function') {
				throw new Error('A map marker is required for a Google Maps popup.');
			}
			marker.bindPopup(function (layer) {
				var point = layer.getLatLng();
				var popup = document.createElement('div');
				popup.className = 'map-google-maps-popup';
				appendGoogleMapsLinks(popup, point.lat, point.lng);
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
