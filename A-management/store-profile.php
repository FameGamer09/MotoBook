<?php

declare(strict_types=1);

require_once __DIR__.'/includes/functions.php';
requireOpsLogin();

if (! isStoreStaff()) {
    redirectOps('/stores.php');
}

$storeId = currentUserStoreId() ?? 0;
if ($storeId < 1) {
    flash('error', 'Your account is not assigned to a store.');
    redirectOps('/menu.php');
}

$pdo = getOpsDB();
$storeQuery = $pdo->prepare(
    'SELECT id, store_name, branch_address, contact_phone, contact_email, operating_hours, latitude, longitude
     FROM partnership_stores WHERE id = ? LIMIT 1'
);
$storeQuery->execute([$storeId]);
$store = $storeQuery->fetch();

if (! $store) {
    flash('error', 'Your store profile could not be found. Contact Motobook support.');
    redirectOps('/menu.php');
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (! verifyCsrf($_POST['csrf_token'] ?? null)) {
        http_response_code(419);
        exit('Your session changed. Refresh the page and try again.');
    }

    $branchAddress = trim((string) ($_POST['branch_address'] ?? ''));
    $contactPhone = trim((string) ($_POST['contact_phone'] ?? ''));
    $contactEmail = trim((string) ($_POST['contact_email'] ?? ''));
    $operatingHours = trim((string) ($_POST['operating_hours'] ?? ''));
    $latitudeInput = trim((string) ($_POST['latitude'] ?? ''));
    $longitudeInput = trim((string) ($_POST['longitude'] ?? ''));
    $errors = [];

    if ($branchAddress === '' || mb_strlen($branchAddress) > 500) {
        $errors[] = 'Enter a store address up to 500 characters.';
    }
    if ($contactPhone !== '' && preg_match('/^\+?[0-9()\s.-]{7,30}$/', $contactPhone) !== 1) {
        $errors[] = 'Enter a valid contact phone number.';
    }
    if ($contactEmail !== '' && (! filter_var($contactEmail, FILTER_VALIDATE_EMAIL) || mb_strlen($contactEmail) > 150)) {
        $errors[] = 'Enter a valid contact email address.';
    }
    if (mb_strlen($operatingHours) > 100) {
        $errors[] = 'Operating hours must be 100 characters or fewer.';
    }
    if (! is_numeric($latitudeInput) || ! is_numeric($longitudeInput)
        || (float) $latitudeInput < -90 || (float) $latitudeInput > 90
        || (float) $longitudeInput < -180 || (float) $longitudeInput > 180) {
        $errors[] = 'Choose a valid map pin for your store.';
    }

    if ($errors !== []) {
        flash('error', $errors[0]);
        redirectOps('/store-profile.php');
    }

    $update = $pdo->prepare(
        'UPDATE partnership_stores
         SET branch_address = ?, contact_phone = ?, contact_email = ?, operating_hours = ?, latitude = ?, longitude = ?, updated_at = NOW()
         WHERE id = ?'
    );
    $update->execute([
        $branchAddress,
        $contactPhone !== '' ? $contactPhone : null,
        $contactEmail !== '' ? $contactEmail : null,
        $operatingHours !== '' ? $operatingHours : null,
        (float) $latitudeInput,
        (float) $longitudeInput,
        $storeId,
    ]);

    flash('success', 'Store profile and pickup map pin saved.');
    redirectOps('/store-profile.php');
}

$pageMode = 'store';
$pageTitle = 'Store Profile';
include __DIR__.'/includes/header.php';
?>

<div class="card store-profile-card">
    <div class="card-header">
        <div>
            <h2><?= e($store['store_name']) ?> Store Profile</h2>
            <small class="text-muted">Update the customer-facing address and the exact pickup point riders should visit.</small>
        </div>
    </div>
    <div class="card-body">
        <form method="POST" class="store-profile-form">
            <?= csrfField() ?>
            <div class="form-group">
                <label for="branch_address">Store address</label>
                <textarea class="form-control" id="branch_address" name="branch_address" rows="2" maxlength="500" required><?= e($store['branch_address'] ?? '') ?></textarea>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="contact_phone">Contact phone</label>
                    <input class="form-control" id="contact_phone" name="contact_phone" type="tel" maxlength="30" value="<?= e($store['contact_phone'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label for="contact_email">Contact email</label>
                    <input class="form-control" id="contact_email" name="contact_email" type="email" maxlength="150" value="<?= e($store['contact_email'] ?? '') ?>">
                </div>
            </div>
            <div class="form-group">
                <label for="operating_hours">Operating hours</label>
                <input class="form-control" id="operating_hours" name="operating_hours" maxlength="100" placeholder="Example: 8:00 AM – 10:00 PM" value="<?= e($store['operating_hours'] ?? '') ?>">
            </div>

            <section class="store-pin-section" aria-labelledby="store-pin-title">
                <div class="store-pin-heading">
                    <div>
                        <h3 id="store-pin-title">Pickup map pin</h3>
                        <p>Tap the map or drag the marker to your actual branch entrance.</p>
                    </div>
                    <button class="btn btn-outline btn-sm" type="button" id="useCurrentLocation">Use this device’s location</button>
                </div>
                <div id="storeProfileMap" class="store-profile-map" aria-label="Choose the store pickup location on the map"></div>
                <div class="form-row store-coordinate-fields">
                    <div class="form-group">
                        <label for="latitude">Latitude</label>
                        <input class="form-control" id="latitude" name="latitude" type="number" step="0.00000001" min="-90" max="90" required value="<?= e((string) $store['latitude']) ?>">
                    </div>
                    <div class="form-group">
                        <label for="longitude">Longitude</label>
                        <input class="form-control" id="longitude" name="longitude" type="number" step="0.00000001" min="-180" max="180" required value="<?= e((string) $store['longitude']) ?>">
                    </div>
                </div>
                <p id="storePinStatus" class="store-pin-status" role="status" aria-live="polite">Confirm that the pin matches your branch before saving.</p>
            </section>

            <button class="btn btn-primary" type="submit">Save Store Profile</button>
        </form>
    </div>
</div>

<style>
.store-profile-card { max-width: 1100px; }
.store-profile-form { max-width: 820px; }
.store-profile-form .form-group { flex: 1; min-width: 220px; }
.store-pin-section { margin: 1.5rem 0; padding-top: 1.25rem; border-top: 1px solid #e2e8f0; }
.store-pin-heading { display: flex; justify-content: space-between; align-items: center; gap: 1rem; margin-bottom: .8rem; }
.store-pin-heading h3 { margin: 0 0 .25rem; font-size: 1rem; }
.store-pin-heading p, .store-pin-status { color: #64748b; font-size: .85rem; }
.store-profile-map { height: 360px; min-height: 280px; overflow: hidden; border: 1px solid #cbd5e1; border-radius: 14px; background: #e2e8f0; }
.store-coordinate-fields { margin-top: .9rem; }
.topbar-logout-form { margin: 0; }
@media (max-width: 640px) { .store-pin-heading { align-items: flex-start; flex-direction: column; } .store-profile-map { height: 300px; } }
</style>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" defer></script>
<script>
window.addEventListener('DOMContentLoaded', function () {
    const mapElement = document.getElementById('storeProfileMap');
    const latitude = document.getElementById('latitude');
    const longitude = document.getElementById('longitude');
    const status = document.getElementById('storePinStatus');
    const locationButton = document.getElementById('useCurrentLocation');
    let map = null;
    let marker = null;

    function coordinatesFromInputs() {
        const lat = Number.parseFloat(latitude.value);
        const lng = Number.parseFloat(longitude.value);
        return Number.isFinite(lat) && Number.isFinite(lng) && lat >= -90 && lat <= 90 && lng >= -180 && lng <= 180
            ? [lat, lng]
            : null;
    }

    function setPin(lat, lng, center) {
        latitude.value = Number(lat).toFixed(8);
        longitude.value = Number(lng).toFixed(8);
        const point = [Number(lat), Number(lng)];
        if (map) {
            if (marker) marker.setLatLng(point);
            else marker = L.marker(point, { draggable: true }).addTo(map);
            if (center) map.setView(point, Math.max(16, map.getZoom()));
        }
        status.textContent = 'Map pin selected. Check that it matches the actual store entrance.';
    }

    function addMarker(point) {
        marker = L.marker(point, { draggable: true }).addTo(map);
        marker.on('dragend', function () {
            const point = marker.getLatLng();
            setPin(point.lat, point.lng, false);
        });
    }

    if (!window.L) {
        status.textContent = 'The map did not load. You can still enter latitude and longitude above.';
        return;
    }

    const savedCoordinates = coordinatesFromInputs();
    const current = savedCoordinates || [12.8797, 121.7740];
    map = L.map(mapElement, { scrollWheelZoom: false }).setView(current, savedCoordinates ? 15 : 6);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);
    if (savedCoordinates) addMarker(current);
    map.on('click', function (event) { setPin(event.latlng.lat, event.latlng.lng, false); });
    window.setTimeout(function () { map.invalidateSize(); }, 0);

    [latitude, longitude].forEach(function (input) {
        input.addEventListener('change', function () {
            const point = coordinatesFromInputs();
            if (point) setPin(point[0], point[1], true);
        });
    });

    locationButton.addEventListener('click', function () {
        if (!navigator.geolocation) {
            status.textContent = 'Location is unavailable on this device. Choose a point on the map instead.';
            return;
        }
        status.textContent = 'Requesting this device’s location…';
        navigator.geolocation.getCurrentPosition(function (position) {
            setPin(position.coords.latitude, position.coords.longitude, true);
        }, function () {
            status.textContent = 'Could not get this device’s location. Allow location access or choose a point on the map.';
        }, { enableHighAccuracy: true, timeout: 10000 });
    });
});
</script>

<?php include __DIR__.'/includes/footer.php'; ?>
