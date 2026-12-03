<?php defined('BASEPATH') OR exit('No direct script access allowed');
$edit = isset($edit_row) && is_array($edit_row) ? $edit_row : NULL;
$form_values = isset($form_values) && is_array($form_values) ? $form_values : NULL;
$form = $form_values !== NULL ? $form_values : $edit;
$current_image = ($edit && isset($edit['image']) && is_string($edit['image'])
	&& preg_match('/^[a-f0-9]{32}\.(jpg|jpeg|png|webp)$/', $edit['image']))
	? $edit['image']
	: '';
$current_image_url = $current_image !== ''
	? site_url('evacuation-center-image/' . $current_image)
	: '';
$centers = isset($centers) && is_array($centers) ? $centers : array();
$visible_count = 0;
foreach ($centers as $center)
{
	if ( ! empty($center['active'])) $visible_count++;
}
$hidden_count = count($centers) - $visible_count;
?>
<div class="admin-evacuation-page">
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<div class="admin-split admin-split--wide">
	<?php if ($edit): ?><dialog class="admin-evacuation-edit-dialog" id="evacuationEditDialog" aria-labelledby="evacuationFormHeading"><?php endif; ?>
	<section class="glass-card admin-evacuation-card">
		<header class="admin-evacuation-card__head">
			<p class="admin-kicker"><?php echo $edit ? 'Update directory listing' : 'Directory management'; ?></p>
			<h2 id="evacuationFormHeading"><?php echo $edit ? 'Edit evacuation center' : 'Add evacuation center'; ?></h2>
			<p class="admin-muted">Enter verified center details, then mark its location on the map so residents can find it.</p>
			<?php if ($edit): ?><a class="admin-evacuation-edit-close" href="<?php echo site_url('admin/evacuation'); ?>" aria-label="Close edit form" title="Close edit form">&times;</a><?php endif; ?>
		</header>
		<?php if ( ! empty($evacuation_error)): ?><p class="admin-evacuation-error" role="alert"><?php echo html_escape($evacuation_error); ?></p><?php endif; ?>
		<form method="post" enctype="multipart/form-data" action="<?php echo site_url('admin/evacuation'); ?>" class="admin-form">
			<?php echo csrf_field(); ?>
			<input type="hidden" name="id" value="<?php echo $edit ? (int) $edit['id'] : 0; ?>">
			<label class="admin-evacuation-field--name" for="evacuationCenterName">Center name <input id="evacuationCenterName" type="text" name="name" required maxlength="160" value="<?php echo $form && isset($form['name']) ? html_escape($form['name']) : ''; ?>" placeholder="Barangay evacuation center"></label>
			<label class="admin-evacuation-field--barangay" for="evacuationBarangay">Barangay <input id="evacuationBarangay" type="text" name="barangay" required maxlength="80" value="<?php echo $form && isset($form['barangay']) ? html_escape($form['barangay']) : ''; ?>" placeholder="Barangay name"></label>
			<label class="admin-evacuation-field--address" for="evacuationAddress">Street address or landmark <input id="evacuationAddress" type="text" name="address" required maxlength="220" value="<?php echo $form && isset($form['address']) ? html_escape($form['address']) : ''; ?>" placeholder="Street or landmark, Dulag, Leyte"></label>
			<div class="admin-form-row admin-evacuation-coordinates">
				<label for="evacuationLatitude">Latitude <input type="number" id="evacuationLatitude" name="latitude" required step="0.000001" min="9" max="12" value="<?php echo $form && isset($form['latitude']) ? html_escape($form['latitude']) : ''; ?>" placeholder="10.952500"></label>
				<label for="evacuationLongitude">Longitude <input type="number" id="evacuationLongitude" name="longitude" required step="0.000001" min="123" max="127" value="<?php echo $form && isset($form['longitude']) ? html_escape($form['longitude']) : ''; ?>" placeholder="125.032200"></label>
			</div>
			<p class="admin-muted admin-evacuation-map-note" id="evacuationMapHelp">A pin is required. Click the map to set the location, or enter latitude (9–12) and longitude (123–127).</p>
			<div id="evacuationAdminMap" class="evacuation-admin-map" aria-label="Map for selecting evacuation center coordinates" aria-describedby="evacuationMapHelp"></div>
			<p class="admin-evacuation-pin-status" id="evacuationPinStatus" role="status" aria-live="polite">Choose a point on the map to place the center pin.</p>
			<label class="admin-evacuation-field--capacity" for="evacuationCapacity">Capacity note <input id="evacuationCapacity" type="text" name="capacity" maxlength="120" value="<?php echo $form_values !== NULL ? html_escape(isset($form_values['capacity']) ? $form_values['capacity'] : '') : ($edit ? html_escape($edit['capacity']) : 'Confirm current capacity with MDRRMO'); ?>" placeholder="Confirm current capacity with MDRRMO"></label>
			<label class="admin-evacuation-field--phone" for="evacuationPhone">Public contact number <input id="evacuationPhone" type="text" name="phone" maxlength="30" value="<?php echo $form_values !== NULL ? html_escape(isset($form_values['phone']) ? $form_values['phone'] : '') : ($edit ? html_escape($edit['phone']) : '053 325 0000'); ?>" placeholder="053 325 0000"></label>
			<div class="admin-evacuation-photo">
				<label for="evacuationCenterPhoto">Center photo (optional)
					<input id="evacuationCenterPhoto" type="file" name="image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" aria-describedby="evacuationPhotoHelp">
				</label>
				<p id="evacuationPhotoHelp" class="admin-evacuation-photo__help">Upload a real photo of this facility (JPG, PNG, or WebP; up to 3 MB). Residents can view it with the center details.</p>
				<div class="admin-evacuation-photo__preview">
					<img data-evacuation-photo-preview data-current-src="<?php echo html_escape($current_image_url); ?>" data-current-alt="<?php echo $current_image !== '' ? 'Current photo of ' . html_escape($edit['name']) : ''; ?>" alt="<?php echo $current_image !== '' ? 'Current photo of ' . html_escape($edit['name']) : ''; ?>" src="<?php echo html_escape($current_image_url); ?>"<?php echo $current_image === '' ? ' hidden' : ''; ?>>
					<span data-evacuation-photo-empty<?php echo $current_image !== '' ? ' hidden' : ''; ?>>No center photo uploaded</span>
				</div>
			</div>
			<label class="admin-check admin-evacuation-field--active"><input type="checkbox" name="active" value="1"<?php echo $form_values !== NULL ? (! empty($form_values['active']) ? ' checked' : '') : ((!$edit || ! empty($edit['active'])) ? ' checked' : ''); ?>> <span><strong>Visible in resident directory</strong><small>Turn this off to keep the center saved but hide it from residents.</small></span></label>
			<div class="admin-evacuation-form-actions">
				<button class="btn btn--primary" type="submit"><?php echo $edit ? 'Save center changes' : 'Add evacuation center'; ?></button>
				<?php if ($edit): ?><a class="btn btn--ghost" href="<?php echo site_url('admin/evacuation'); ?>">Cancel editing</a><?php endif; ?>
			</div>
		</form>
	</section>
	<?php if ($edit): ?></dialog><?php endif; ?>
	<section class="glass-card admin-evacuation-card">
		<header class="admin-evacuation-card__head">
			<p class="admin-kicker">Location directory</p>
			<h2>Managed evacuation centers <span class="admin-evacuation-count"><?php echo count($centers); ?></span></h2>
			<p class="admin-muted">Manage the locations residents can use for directions and emergency planning.</p>
		</header>
		<div class="admin-evacuation-summary" aria-label="Evacuation center visibility">
			<span><strong><?php echo number_format($visible_count); ?></strong> visible to residents</span>
			<span><strong><?php echo number_format($hidden_count); ?></strong> hidden</span>
		</div>
		<?php if (empty($centers)): ?>
			<div class="admin-evacuation-empty"><strong>No centers added yet</strong><p>Add an evacuation center to make its verified location available in the resident directory.</p></div>
		<?php else: ?>
			<div class="admin-evacuation-directory-tools">
				<label class="admin-evacuation-search">
					<span class="admin-evacuation-visually-hidden">Search evacuation centers</span>
					<input type="search" id="evacuationCenterSearch" placeholder="Search by center, barangay, or address" autocomplete="off" aria-controls="evacuationCenterList">
				</label>
				<p id="evacuationCenterSearchStatus" class="admin-evacuation-search-status" role="status">Showing all <?php echo count($centers); ?> centers</p>
			</div>
			<ul class="admin-announce-list admin-evacuation-list" id="evacuationCenterList">
				<?php foreach ($centers as $center): ?>
					<li class="glass-card admin-announce-item" data-evacuation-center>
						<button class="admin-evacuation-center__open" type="button" aria-haspopup="dialog" aria-controls="evacuationCenterDialog<?php echo (int) $center['id']; ?>">
							<div class="admin-evacuation-center__details">
							<div class="admin-evacuation-center__top">
								<span class="admin-evacuation-center__visibility<?php echo ! empty($center['active']) ? ' is-visible' : ''; ?>"><?php echo ! empty($center['active']) ? 'Visible to residents' : 'Hidden from residents'; ?></span>
								<span class="admin-evacuation-center__barangay"><?php echo html_escape($center['barangay']); ?></span>
							</div>
								<strong><?php echo html_escape($center['name']); ?></strong>
								<span class="admin-evacuation-center__address"><?php echo html_escape($center['address']); ?></span>
								<span class="admin-evacuation-center__view">View center details <span aria-hidden="true">→</span></span>
							</div>
						</button>
						<div class="admin-evacuation-card-actions" role="group" aria-label="Actions for <?php echo html_escape($center['name']); ?>">
							<a class="btn btn--ghost btn--compact" href="<?php echo site_url('admin/evacuation?edit=' . (int) $center['id']); ?>">Edit</a>
							<button class="btn btn--ghost btn--compact admin-evacuation-card-actions__delete" type="button" data-evacuation-delete-open aria-haspopup="dialog" aria-controls="evacuationDeleteDialog<?php echo (int) $center['id']; ?>">Delete</button>
						</div>
						<dialog class="admin-evacuation-delete-dialog" id="evacuationDeleteDialog<?php echo (int) $center['id']; ?>" aria-labelledby="evacuationDeleteTitle<?php echo (int) $center['id']; ?>">
							<div class="admin-evacuation-delete-dialog__icon" aria-hidden="true">!</div>
							<h3 id="evacuationDeleteTitle<?php echo (int) $center['id']; ?>">Delete evacuation center?</h3>
							<p><strong><?php echo html_escape($center['name']); ?></strong> will be removed from the directory. This cannot be undone.</p>
							<form method="post" action="<?php echo site_url('admin/evacuation'); ?>">
								<?php echo csrf_field(); ?>
								<input type="hidden" name="action" value="delete">
								<input type="hidden" name="id" value="<?php echo (int) $center['id']; ?>">
								<div class="admin-evacuation-delete-dialog__actions">
									<button class="btn btn--ghost btn--compact" type="button" data-evacuation-delete-close>Cancel</button>
									<button class="btn btn--ghost btn--compact admin-evacuation-card-actions__delete" type="submit">Delete center</button>
								</div>
							</form>
						</dialog>
						<dialog class="admin-evacuation-center__dialog" id="evacuationCenterDialog<?php echo (int) $center['id']; ?>" aria-labelledby="evacuationCenterDialogTitle<?php echo (int) $center['id']; ?>">
							<header class="admin-evacuation-center__dialog-head">
								<div>
									<p class="admin-kicker">Evacuation center</p>
									<h3 id="evacuationCenterDialogTitle<?php echo (int) $center['id']; ?>"><?php echo html_escape($center['name']); ?></h3>
								</div>
								<button class="admin-evacuation-center__close" type="button" aria-label="Close center details">&times;</button>
							</header>
							<div class="admin-evacuation-center__dialog-content">
								<div class="admin-evacuation-center__top">
									<span class="admin-evacuation-center__visibility<?php echo ! empty($center['active']) ? ' is-visible' : ''; ?>"><?php echo ! empty($center['active']) ? 'Visible to residents' : 'Hidden from residents'; ?></span>
									<span class="admin-evacuation-center__barangay"><?php echo html_escape($center['barangay']); ?></span>
								</div>
								<?php if (isset($center['image']) && is_string($center['image']) && preg_match('/^[a-f0-9]{32}\.(jpg|jpeg|png|webp)$/', $center['image'])): ?>
								<img class="admin-evacuation-center__photo" src="<?php echo html_escape(site_url('evacuation-center-image/' . $center['image'])); ?>" alt="Photo of <?php echo html_escape($center['name']); ?>" loading="lazy">
								<?php endif; ?>
								<div class="admin-evacuation-center__location">
									<div class="admin-evacuation-center__location-head">
										<div>
											<strong>Saved pin location</strong>
											<span>Map preview from this center’s coordinates</span>
										</div>
										<a href="https://www.google.com/maps/search/?api=1&amp;query=<?php echo rawurlencode($center['latitude'] . ',' . $center['longitude']); ?>" target="_blank" rel="noopener">Open in Google Maps</a>
									</div>
									<div
										class="admin-evacuation-center__map-preview"
										data-lat="<?php echo html_escape((string) (float) $center['latitude']); ?>"
										data-lng="<?php echo html_escape((string) (float) $center['longitude']); ?>"
										aria-label="Map preview showing the saved pin for <?php echo html_escape($center['name']); ?>"
										role="region"
										tabindex="0"></div>
									<p class="admin-evacuation-center__map-status" data-map-status role="status" aria-live="polite">Map preview uses the saved coordinates shown below.</p>
								</div>
								<div class="admin-evacuation-center__detail-row">
									<strong>Address or landmark</strong>
									<p><?php echo html_escape($center['address']); ?></p>
								</div>
								<div class="admin-evacuation-center__detail-row">
									<strong>Map coordinates</strong>
									<p><code><?php echo html_escape($center['latitude']); ?>, <?php echo html_escape($center['longitude']); ?></code></p>
								</div>
								<?php if ( ! empty($center['capacity'])): ?>
								<div class="admin-evacuation-center__detail-row">
									<strong>Capacity information</strong>
									<p><?php echo html_escape($center['capacity']); ?></p>
								</div>
								<?php endif; ?>
								<?php if ( ! empty($center['phone'])): ?>
								<div class="admin-evacuation-center__detail-row">
									<strong>Public contact number</strong>
									<p><?php echo html_escape($center['phone']); ?></p>
								</div>
								<?php endif; ?>
							</div>
						</dialog>
					</li>
				<?php endforeach; ?>
			</ul>
			<p class="admin-evacuation-search-empty" id="evacuationCenterSearchEmpty" role="status" hidden>No centers match your search. Try a different name, barangay, or address.</p>
		<?php endif; ?>
	</section>
</div>
</div>
<script>
(function () {
	var editDialog = document.getElementById('evacuationEditDialog');
	if (editDialog && typeof editDialog.showModal === 'function') editDialog.showModal();

	var photoInput = document.getElementById('evacuationCenterPhoto');
	var photoPreview = document.querySelector('[data-evacuation-photo-preview]');
	var photoEmpty = document.querySelector('[data-evacuation-photo-empty]');
	var previewUrl = '';
	var currentPhotoUrl = photoPreview ? photoPreview.getAttribute('data-current-src') : '';
	var currentPhotoAlt = photoPreview ? photoPreview.getAttribute('data-current-alt') : '';
	if (photoInput && photoPreview && photoEmpty) {
		photoInput.addEventListener('change', function () {
			var previousPreviewUrl = previewUrl;
			var file = photoInput.files && photoInput.files[0];
			if (!file) {
				if (currentPhotoUrl) {
					photoPreview.src = currentPhotoUrl;
					photoPreview.alt = currentPhotoAlt;
					photoPreview.hidden = false;
					photoEmpty.hidden = true;
				} else {
					photoPreview.removeAttribute('src');
					photoPreview.hidden = true;
					photoEmpty.hidden = false;
				}
				previewUrl = '';
				if (previousPreviewUrl) URL.revokeObjectURL(previousPreviewUrl);
				return;
			}
			previewUrl = URL.createObjectURL(file);
			photoPreview.src = previewUrl;
			photoPreview.alt = 'Selected evacuation center photo';
			photoPreview.hidden = false;
			photoEmpty.hidden = true;
			if (previousPreviewUrl) URL.revokeObjectURL(previousPreviewUrl);
		});
	}

	Array.prototype.forEach.call(document.querySelectorAll('[data-evacuation-delete-open]'), function (button) {
		var dialog = document.getElementById(button.getAttribute('aria-controls'));
		if (!dialog || typeof dialog.showModal !== 'function') return;
		button.addEventListener('click', function () { dialog.showModal(); });
		var cancelButton = dialog.querySelector('[data-evacuation-delete-close]');
		if (cancelButton) cancelButton.addEventListener('click', function () { dialog.close(); });
		dialog.addEventListener('click', function (event) {
			if (event.target === dialog) dialog.close();
		});
	});

	var search = document.getElementById('evacuationCenterSearch');
	var status = document.getElementById('evacuationCenterSearchStatus');
	var empty = document.getElementById('evacuationCenterSearchEmpty');
	var directory = document.querySelector('.admin-evacuation-list');
	if (!search || !directory || !status || !empty) return;

	var centers = Array.prototype.slice.call(directory.querySelectorAll('[data-evacuation-center]'));
	function initializeMapPreview(dialog) {
		var preview = dialog.querySelector('.admin-evacuation-center__map-preview');
		var status = dialog.querySelector('[data-map-status]');
		if (!preview || preview.getAttribute('data-map-ready') === 'true') return;
		if (!window.L) {
			if (status) status.textContent = 'The map preview is unavailable. Use the saved coordinates below.';
			return;
		}

		var lat = Number(preview.getAttribute('data-lat'));
		var lng = Number(preview.getAttribute('data-lng'));
		if (!isFinite(lat) || !isFinite(lng) || lat < 9 || lat > 12 || lng < 123 || lng > 127) {
			if (status) status.textContent = 'The saved coordinates are invalid, so a map preview cannot be shown.';
			return;
		}

		var point = [lat, lng];
		var map = L.map(preview, {
			zoomControl: false,
			scrollWheelZoom: false,
			doubleClickZoom: false,
			dragging: false,
			keyboard: false,
			touchZoom: false,
			boxZoom: false
		}).setView(point, 16);
		var tiles = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
			attribution: '&copy; OpenStreetMap contributors',
			maxZoom: 19
		});
		tiles.on('load', function () {
			if (status) status.textContent = 'Map preview centered on the saved pin location.';
		});
		tiles.on('tileerror', function () {
			if (status) status.textContent = 'Map tiles could not be loaded. The saved coordinates are still available below.';
		});
		tiles.addTo(map);
		var previewMarker = L.marker(point).addTo(map);
		if (window.DaguitanMapLayers) window.DaguitanMapLayers.bindGoogleMapsPopup(previewMarker);
		preview.setAttribute('data-map-ready', 'true');
		window.setTimeout(function () { map.invalidateSize(); }, 100);
	}

	function filterCenters() {
		var query = search.value.trim().toLocaleLowerCase();
		var visibleCount = 0;
		centers.forEach(function (center) {
			var matches = !query || center.textContent.toLocaleLowerCase().indexOf(query) !== -1;
			center.hidden = !matches;
			if (matches) visibleCount++;
		});
		status.textContent = query
			? 'Showing ' + visibleCount + ' of ' + centers.length + ' centers'
			: 'Showing all ' + centers.length + ' centers';
		empty.hidden = visibleCount !== 0;
	}
	search.addEventListener('input', filterCenters);

	centers.forEach(function (center) {
		var trigger = center.querySelector('.admin-evacuation-center__open');
		var dialog = center.querySelector('.admin-evacuation-center__dialog');
		var close = center.querySelector('.admin-evacuation-center__close');
		if (!trigger || !dialog || typeof dialog.showModal !== 'function') return;

		trigger.addEventListener('click', function () {
			dialog.showModal();
			initializeMapPreview(dialog);
			if (close) close.focus();
		});
		if (close) close.addEventListener('click', function () { dialog.close(); });
		dialog.addEventListener('cancel', function (event) {
			event.preventDefault();
			dialog.close();
		});
		dialog.addEventListener('click', function (event) {
			if (event.target === dialog) dialog.close();
		});
	});
	document.addEventListener('keydown', function (event) {
		if (event.key !== 'Escape') return;
		centers.forEach(function (center) {
			var dialog = center.querySelector('.admin-evacuation-center__dialog');
			if (dialog && dialog.open) {
				event.preventDefault();
				dialog.close();
			}
		});
	}, true);
})();
</script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="<?php echo html_escape($asset_url); ?>js/resident-map-layers.js?v=google-street-view-v2"></script>
<script>
(function () {
	var mapElement = document.getElementById('evacuationAdminMap');
	var latitude = document.getElementById('evacuationLatitude');
	var longitude = document.getElementById('evacuationLongitude');
	var pinStatus = document.getElementById('evacuationPinStatus');
	if (!mapElement || !latitude || !longitude) return;
	if (!window.L) {
		if (pinStatus) pinStatus.textContent = 'The map picker is unavailable. Enter valid coordinates manually.';
		return;
	}
	var initial = [Number(latitude.value) || 10.9525, Number(longitude.value) || 125.0322];
	var map = L.map(mapElement).setView(initial, latitude.value ? 16 : 13);
	L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '&copy; OpenStreetMap contributors', maxZoom: 19 }).addTo(map);
	function bindGoogleMaps(marker) {
		if (window.DaguitanMapLayers) window.DaguitanMapLayers.bindGoogleMapsPopup(marker);
	}
	var marker = latitude.value && longitude.value ? L.marker(initial).addTo(map) : null;
	if (marker) bindGoogleMaps(marker);
	map.on('click', function (event) {
		var point = event.latlng;
		latitude.value = point.lat.toFixed(6);
		longitude.value = point.lng.toFixed(6);
		if (marker) marker.setLatLng(point);
		else {
			marker = L.marker(point).addTo(map);
			bindGoogleMaps(marker);
		}
		updatePinStatus(point.lat, point.lng);
	});
	function updatePinStatus(lat, lng) {
		if (!pinStatus) return;
		if (lat < 9 || lat > 12 || lng < 123 || lng > 127) {
			pinStatus.textContent = 'This pin is outside the supported Dulag coordinate range. Choose a location within latitude 9–12 and longitude 123–127.';
			return;
		}
		pinStatus.textContent = 'Pin set at ' + lat.toFixed(6) + ', ' + lng.toFixed(6) + '.';
	}
	function updateMarkerFromCoordinates() {
		var lat = Number(latitude.value);
		var lng = Number(longitude.value);
		if (latitude.value === '' || longitude.value === '' || !isFinite(lat) || !isFinite(lng) || lat < 9 || lat > 12 || lng < 123 || lng > 127) {
			if (marker) {
				map.removeLayer(marker);
				marker = null;
			}
			if (pinStatus) {
				pinStatus.textContent = latitude.value === '' || longitude.value === ''
					? 'Pin not set. Click the map or enter both coordinates to continue.'
					: 'Enter coordinates within latitude 9–12 and longitude 123–127.';
			}
			return;
		}
		var point = L.latLng(lat, lng);
		if (marker) marker.setLatLng(point);
		else {
			marker = L.marker(point).addTo(map);
			bindGoogleMaps(marker);
		}
		map.panTo(point);
		updatePinStatus(lat, lng);
	}
	latitude.addEventListener('change', updateMarkerFromCoordinates);
	longitude.addEventListener('change', updateMarkerFromCoordinates);
	updateMarkerFromCoordinates();
})();
</script>
