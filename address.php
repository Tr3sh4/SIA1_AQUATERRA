<?php
session_start();

// Redirect to login if not logged in
if (!isset($_SESSION['loggedIn']) || !$_SESSION['loggedIn']) {
    header("Location: login.php");
    exit;
}

// Database connection
require_once __DIR__ . '/config/db_connect.php';

// Fetch user data
$email = $_SESSION['email'] ?? '';
$userId = $_SESSION['userId'] ?? 0; // <-- define $userId from session

$customer = [
    'first_name' => $_SESSION['first_name'] ?? '',
    'last_name'  => $_SESSION['last_name'] ?? '',
    'email'      => $email,
    'phone'      => $_SESSION['phone'] ?? '',
    'birthday'   => $_SESSION['birthday'] ?? '',
    'city'       => $_SESSION['city'] ?? '',
    'province'   => $_SESSION['province'] ?? '',
];

// Fetch total orders
$orderCount = 0;
if($userId) {
    $stmt = $conn->prepare("SELECT COUNT(*) FROM orders WHERE user_id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $stmt->bind_result($orderCount);
    $stmt->fetch();
    $stmt->close();
}

// Fetch total addresses
$addressCount = 0;
if($userId) {
    $stmt = $conn->prepare("SELECT COUNT(*) FROM addresses WHERE user_id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $stmt->bind_result($addressCount);
    $stmt->fetch();
    $stmt->close();
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Addresses - AquaTerra</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap">
<link rel="stylesheet" href="profile.css?v=<?= time() ?>">
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="" />
<style>
    #addressMap {
        width: 100%;
        min-height: 340px;
        border-radius: 14px;
        margin-top: 8px;
        border: 1px solid rgba(0,0,0,0.08);
    }
    .map-controls {
        display: flex;
        gap: 8px;
        margin-top: 8px;
        flex-wrap: wrap;
    }
    .map-controls input {
        flex: 1;
        min-width: 200px;
    }
    .map-controls button {
        padding: 10px 14px;
        border-radius: 10px;
        border: none;
        cursor: pointer;
        background: var(--blue);
        color: #fff;
        font-weight: 500;
        transition: background 0.2s ease;
    }
    .map-controls button.secondary {
        background: #0f766e;
    }
    .map-controls button:hover {
        filter: brightness(0.92);
    }
    .map-hint {
        display: block;
        margin-top: 6px;
        font-size: 12px;
        color: var(--text-secondary);
    }
</style>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
</head>
<body>

<div class="top-nav">
    <button class="back-btn" onclick="window.location.href='products.php'">
        <i class="fa fa-arrow-left"></i> Back to Shop
    </button>
</div>

<br></br>
<main class="container">
    <div class="profile-header">
        <div class="profile-avatar">
            <?= strtoupper(substr($customer['first_name'] ?: 'U', 0, 1) . substr($customer['last_name'] ?: 'S', 0, 1)) ?>
        </div>
        <div class="profile-info">
            <h2><?= htmlspecialchars(($customer['first_name'] ?: 'User') . ' ' . ($customer['last_name'] ?: 'Account')) ?></h2>
            <div class="info-grid">
                <div class="info-item">
                    <i class="fa fa-envelope"></i>
                    <span><?= htmlspecialchars($customer['email']) ?></span>
                </div>
                <div class="info-item">
                    <i class="fa fa-phone"></i>
                    <span><?= htmlspecialchars($customer['phone'] ?: 'No phone added') ?></span>
                </div>
                <div class="info-item">
                    <i class="fa fa-map-marker-alt"></i>
                    <span><?= htmlspecialchars(($customer['city'] ?: 'City') . ', ' . ($customer['province'] ?: 'Province')) ?></span>
                </div>
                <div class="info-item">
                    <i class="fa fa-birthday-cake"></i>
                    <span><?= $customer['birthday'] ? date('F j, Y', strtotime($customer['birthday'])) : 'No birthday set' ?></span>
                </div>
            </div>
        </div>
        <div class="profile-stats">
            <div class="stat-item">
                <span class="stat-value"><?= $orderCount ?></span>
                <span class="stat-label">Total Orders</span>
            </div>
            <div class="stat-item">
                <span class="stat-value"><?= $addressCount ?></span>
                <span class="stat-label">Addresses</span>
            </div>
        </div>
    </div>

    <div class="profile-dashboard">
        <aside class="profile-nav">
            <h3>MY ACCOUNT</h3>
            <div class="profile-nav-links">
                <a href="profile.php" class="tab-link active"><i class="fa fa-box-open"></i> Orders</a>
                <a href="order_history.php" class="tab-link"><i class="fa fa-history"></i> Order History</a>
                <a href="personal.php" class="tab-link"><i class="fa fa-user"></i> Personal data</a>
                <a href="password.php" class="tab-link"><i class="fa fa-lock"></i> Change password</a>
                <a href="address.php" class="tab-link"><i class="fa fa-home"></i> Addresses</a>
            </div>
            <div class="profile-logout">
                <a href="logout.php"><i class="fa fa-sign-out-alt"></i> Sign out</a>
            </div>
        </aside>

        <section class="profile-content">
            <div class="addresses-header">
                <h3 class="title" style="margin: 0; border: none;">Shipping Addresses</h3>
                <button class="btn-add-address" id="addAddressBtn">
                    <i class="fa fa-plus-circle"></i> Add New Address
                </button>
            </div>
            <div id="addressesList"></div>
        </section>
    </div>
</main>

<!-- Address Modal -->
<div id="addressModal">
    <div id="addressModalContent">
        <button class="modal-close" id="closeAddressModal"><i class="fa fa-times"></i></button>
        <h3 class="modal-title" id="modalAddressTitle">Add New Address</h3>
        <form id="addressForm" class="personal-data-form" style="grid-template-columns: 1fr;">
            <input type="hidden" id="addressIdHidden" name="addressIdHidden">

            <div class="field">
                <label for="addressName">Address Label *</label>
                <input type="text" id="addressName" name="addressName" placeholder="e.g., Home, Office, Parent's House" required>
            </div>
            <div class="field">
                <label for="addressLine">Street Address / House No. *</label>
                <input type="text" id="addressLine" name="addressLine" placeholder="Unit/House No., Building, Street Name" required>
            </div>
            <div class="field">
                <label for="addressCity">City / Municipality *</label>
                <input type="text" id="addressCity" name="addressCity" placeholder="e.g., Quezon City" required>
            </div>
            <div class="field">
                <label for="addressProvince">Province / Region *</label>
                <input type="text" id="addressProvince" name="addressProvince" placeholder="e.g., Metro Manila" required>
            </div>
            <div class="field">
                <label>Pin Location *</label>
                <div id="addressMap"></div>
                <div class="map-controls">
                    <input type="search" id="mapSearchInput" placeholder="Search for a place or barangay">
                    <button type="button" id="mapSearchBtn"><i class="fa fa-search"></i> Search</button>
                    <button type="button" id="mapLocateBtn" class="secondary"><i class="fa fa-location-arrow"></i> Use My Location</button>
                </div>
                <small class="map-hint">Tap the map to drop the pin or drag the marker to adjust your exact location.</small>
            </div>
            <input type="hidden" id="addressLatitude" name="addressLatitude">
            <input type="hidden" id="addressLongitude" name="addressLongitude">
            <div class="field" style="flex-direction:row; align-items:center; gap: 12px;">
                <input type="checkbox" id="addressDefault" name="addressDefault" style="width:20px; height: 20px; margin:0; cursor: pointer;">
                <label for="addressDefault" style="margin:0; font-weight:500; cursor: pointer;">Set as Default Shipping Address</label>
            </div>
            <button type="submit" class="btn-save">
                <i class="fa fa-check-circle"></i> Save Address
            </button>
        </form>
    </div>
</div>

<script>
const addressesList = document.getElementById('addressesList');
const addressModal = document.getElementById('addressModal');
const addAddressBtn = document.getElementById('addAddressBtn');
const closeAddressModal = document.getElementById('closeAddressModal');
const addressForm = document.getElementById('addressForm');
const modalAddressTitle = document.getElementById('modalAddressTitle');
const latInput = document.getElementById('addressLatitude');
const lngInput = document.getElementById('addressLongitude');
const mapSearchInput = document.getElementById('mapSearchInput');
const mapSearchBtn = document.getElementById('mapSearchBtn');
const mapLocateBtn = document.getElementById('mapLocateBtn');
let editAddressId = null;

const defaultLat = 14.599512;
const defaultLng = 120.984219;
let addressMap = null;
let addressMarker = null;
let geocodeAbortController = null;

// 🔹 Fetch addresses from database when page loads
function fetchAddresses() {
    fetch('address_handler.php', {
        method: 'POST',
        body: new URLSearchParams({ action: 'fetch' })
    })
    .then(res => res.json())
    .then(data => {
        addresses = data;
        renderAddresses();
    })
    .catch(err => console.error('Fetch error:', err));
}

function renderAddresses() {
    addressesList.innerHTML = '';
    if (!addresses || addresses.length === 0) {
        addressesList.innerHTML = `
            <div class="orders-empty">
                <i class="fa fa-map-marked-alt"></i>
                <h4>No addresses yet</h4>
                <p>Add a shipping address to get started!</p>
            </div>`;
        return;
    }

    addresses.forEach(addr => {
        const hasCoords = addr.latitude && addr.longitude;
        const card = document.createElement('div');
        card.className = 'address-card' + (addr.is_default == 1 ? ' default' : '');
        card.innerHTML = `
            <div class="address-info">
                <strong><i class="fa fa-map-marker-alt" style="margin-right:10px; color:var(--tan);"></i>${addr.label}</strong>
                <div class="address-line">${addr.address_line}<br>${addr.city}, ${addr.province}</div>
                ${hasCoords ? `<small class="address-coords">Lat: ${parseFloat(addr.latitude).toFixed(5)}, Lng: ${parseFloat(addr.longitude).toFixed(5)} - <a href="https://www.openstreetmap.org/?mlat=${addr.latitude}&mlon=${addr.longitude}#map=18/${addr.latitude}/${addr.longitude}" target="_blank">Open Map</a></small>` : ''}
            </div>
            ${addr.is_default == 1 ? '<span class="default-badge"><i class="fa fa-check-circle"></i> DEFAULT</span>' : ''}
            <div class="address-actions">
                <button class="btn-edit-address" data-id="${addr.id}"><i class="fa fa-edit"></i> Edit</button>
                <button class="btn-delete" data-id="${addr.id}"><i class="fa fa-trash-alt"></i> Delete</button>
                ${addr.is_default == 0 ? `<button class="btn-set-default" data-id="${addr.id}"><i class="fa fa-star"></i> Set Default</button>` : ''}
            </div>`;
        addressesList.appendChild(card);
    });

    document.querySelectorAll('.btn-edit-address').forEach(btn => btn.addEventListener('click', () => openAddressModal(btn.dataset.id)));
    document.querySelectorAll('.btn-delete').forEach(btn => btn.addEventListener('click', () => deleteAddress(btn.dataset.id)));
    document.querySelectorAll('.btn-set-default').forEach(btn => btn.addEventListener('click', () => setDefaultAddress(btn.dataset.id)));
}

function initAddressMap(lat = defaultLat, lng = defaultLng) {
    const mapContainer = document.getElementById('addressMap');
    if (!mapContainer) return;

    const targetLat = parseFloat(lat) || defaultLat;
    const targetLng = parseFloat(lng) || defaultLng;

    if (!addressMap) {
        addressMap = L.map(mapContainer, {
            zoomControl: true,
            attributionControl: false
        });
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '© OpenStreetMap contributors'
        }).addTo(addressMap);
        addressMap.on('click', event => {
            dropMarker(event.latlng.lat, event.latlng.lng, true);
        });
    }

    dropMarker(targetLat, targetLng, false);
    addressMap.setView([targetLat, targetLng], 17);
    setTimeout(() => addressMap.invalidateSize(), 300);
}

function dropMarker(lat, lng, center = false) {
    const latNum = parseFloat(lat);
    const lngNum = parseFloat(lng);
    if (!addressMarker) {
        addressMarker = L.marker([latNum, lngNum], { draggable: true }).addTo(addressMap);
        addressMarker.on('dragend', e => {
            const coords = e.target.getLatLng();
            updateCoordinateFields(coords.lat, coords.lng);
        });
    } else {
        addressMarker.setLatLng([latNum, lngNum]);
    }
    updateCoordinateFields(latNum, lngNum);
    if (center) addressMap.panTo([latNum, lngNum]);
}

function updateCoordinateFields(lat, lng) {
    const latFormatted = lat.toFixed(6);
    const lngFormatted = lng.toFixed(6);
    latInput.value = latFormatted;
    lngInput.value = lngFormatted;

    const lineField = addressForm.addressLine;
    const cityField = addressForm.addressCity;
    const provinceField = addressForm.addressProvince;

    fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${latFormatted}&lon=${lngFormatted}&zoom=18&addressdetails=1&email=support@aquaterra1.shop`, {
        headers: { 'Accept-Language': 'en' }
    })
        .then(res => res.json())
        .then(data => {
            if (!data || !data.address) return;
            const address = data.address;

            const streetParts = [address.house_number, address.road, address.neighbourhood, address.suburb]
                .filter(Boolean);
            if (streetParts.length) {
                lineField.value = streetParts.join(', ');
            }

            const cityCandidateKeys = ['city', 'town', 'municipality', 'city_district', 'village', 'suburb', 'state_district', 'county'];
            for (const key of cityCandidateKeys) {
                if (address[key]) {
                    cityField.value = address[key];
                    break;
                }
            }

            const provinceCandidateKeys = ['state', 'province', 'region', 'state_district'];
            for (const key of provinceCandidateKeys) {
                if (address[key]) {
                    provinceField.value = address[key];
                    break;
                }
            }
        })
        .catch(err => console.warn('Reverse geocoding failed:', err));
}

async function searchLocation(query) {
    if (!query) return;
    try {
        if (geocodeAbortController) geocodeAbortController.abort();
        geocodeAbortController = new AbortController();
        const response = await fetch(`https://nominatim.openstreetmap.org/search?format=json&limit=1&countrycodes=ph&q=${encodeURIComponent(query)}`, {
            headers: { 'Accept-Language': 'en' },
            signal: geocodeAbortController.signal
        });
        const results = await response.json();
        if (results && results.length) {
            const { lat, lon } = results[0];
            initAddressMap(lat, lon);
        } else {
            alert('No location found. Try refining your search terms.');
        }
    } catch (error) {
        if (error.name !== 'AbortError') {
            console.error(error);
            alert('Unable to search for that location right now.');
        }
    }
}

function useCurrentLocation() {
    if (!navigator.geolocation) {
        alert('Geolocation is not supported in this browser.');
        return;
    }
    navigator.geolocation.getCurrentPosition(pos => {
        initAddressMap(pos.coords.latitude, pos.coords.longitude);
    }, err => {
        console.error(err);
        alert('Unable to access your location. Please allow permission or drop the pin manually.');
    }, {
        enableHighAccuracy: true,
        timeout: 10000
    });
}

mapSearchBtn.addEventListener('click', () => searchLocation(mapSearchInput.value.trim()));
mapSearchInput.addEventListener('keyup', e => {
    if (e.key === 'Enter') {
        e.preventDefault();
        searchLocation(mapSearchInput.value.trim());
    }
});
mapLocateBtn.addEventListener('click', useCurrentLocation);

function openAddressModal(id = null) {
    editAddressId = id;
    addressForm.addressIdHidden.value = id || '';
    let lat = defaultLat;
    let lng = defaultLng;

    if (id) {
        modalAddressTitle.textContent = 'Edit Address';
        const addr = addresses.find(a => a.id == id);
        addressForm.addressName.value = addr.label;
        addressForm.addressLine.value = addr.address_line;
        addressForm.addressCity.value = addr.city;
        addressForm.addressProvince.value = addr.province;
        addressForm.addressDefault.checked = addr.is_default == 1;
        if (addr.latitude && addr.longitude) {
            lat = parseFloat(addr.latitude) || defaultLat;
            lng = parseFloat(addr.longitude) || defaultLng;
        }
    } else {
        modalAddressTitle.textContent = 'Add New Address';
        addressForm.reset();
        lat = defaultLat;
        lng = defaultLng;
        latInput.value = '';
        lngInput.value = '';
    }
    mapSearchInput.value = '';

    addressModal.style.display = 'flex';
    setTimeout(() => {
        initAddressMap(lat, lng);
        if (!latInput.value || !lngInput.value) {
            updateCoordinateFields(lat, lng);
        }
    }, 250);
}

addAddressBtn.addEventListener('click', () => openAddressModal());
closeAddressModal.addEventListener('click', () => addressModal.style.display = 'none');
window.addEventListener('click', e => { if (e.target === addressModal) addressModal.style.display = 'none'; });

addressModal.addEventListener('transitionend', () => {
    if (addressModal.style.display === 'flex' && !addressMap) {
        initAddressMap();
    }
});

// 🔹 Save or update address
addressForm.addEventListener('submit', e => {
    e.preventDefault();
    if (!latInput.value || !lngInput.value) {
        alert('Please pin your location on the map before saving.');
        return;
    }
    const formData = new FormData(addressForm);
    formData.append('action', editAddressId ? 'update' : 'add');

    fetch('address_handler.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(result => {
        if (result.success) {
            alert(result.message);
            addressModal.style.display = 'none';
            fetchAddresses();
        } else {
            alert('❌ ' + result.message);
        }
    })
    .catch(err => console.error('Save error:', err));
});

// 🔹 Delete address
function deleteAddress(id) {
    if (!confirm('Are you sure you want to delete this address?')) return;
    fetch('address_handler.php', {
        method: 'POST',
        body: new URLSearchParams({ action: 'delete', id })
    })
    .then(res => res.json())
    .then(result => {
        alert(result.message);
        fetchAddresses();
    });
}

// 🔹 Set as default
function setDefaultAddress(id) {
    fetch('address_handler.php', {
        method: 'POST',
        body: new URLSearchParams({ action: 'set_default', id })
    })
    .then(res => res.json())
    .then(result => {
        alert(result.message);
        fetchAddresses();
    });
}

// ✅ Load addresses from database on page load
let addresses = [];
fetchAddresses();
</script>

</body>
</html>