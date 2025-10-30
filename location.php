<?php
require 'config.php';
if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: login.php');
    exit;
}

$admin_id = $_SESSION['user_id'];

// Fetch saved location if exists
$stmt = $pdo->prepare("SELECT * FROM locations WHERE admin_id = ?");
$stmt->execute([$admin_id]);
$savedLocation = $stmt->fetch(PDO::FETCH_ASSOC);

// Convert codes to names for display
$regionName = $savedLocation['region'] ?? '';
$provinceName = $savedLocation['province'] ?? '';
$municipalityName = $savedLocation['municipality'] ?? '';

if ($savedLocation) {
    // Get region name
    $regionData = @file_get_contents("https://psgc.gitlab.io/api/regions/{$savedLocation['region']}.json");
    if ($regionData) {
        $regionJson = json_decode($regionData, true);
        $regionName = $regionJson['name'] ?? $regionName;
    }

    // Get province name
    $provinceData = @file_get_contents("https://psgc.gitlab.io/api/provinces/{$savedLocation['province']}.json");
    if ($provinceData) {
        $provinceJson = json_decode($provinceData, true);
        $provinceName = $provinceJson['name'] ?? $provinceName;
    }

    // Get municipality name
    $muniData = @file_get_contents("https://psgc.gitlab.io/api/municipalities/{$savedLocation['municipality']}.json");
    if ($muniData) {
        $muniJson = json_decode($muniData, true);
        $municipalityName = $muniJson['name'] ?? $municipalityName;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $region = $_POST['region'] ?? '';
    $province = $_POST['province'] ?? '';
    $municipality = $_POST['municipality'] ?? '';
    $barangay = $_POST['barangay'] ?? '';
    $latitude = $_POST['latitude'] ?? '';
    $longitude = $_POST['longitude'] ?? '';

    $pdo->prepare("DELETE FROM locations WHERE admin_id = ?")->execute([$admin_id]);
    $stmt = $pdo->prepare("INSERT INTO locations (admin_id, region, province, municipality, barangay, latitude, longitude)
                           VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$admin_id, $region, $province, $municipality, $barangay, $latitude, $longitude]);

    $success = "✅ Location saved successfully!";

    // Refresh savedLocation for immediate display
    $savedLocation = [
        'region' => $region,
        'province' => $province,
        'municipality' => $municipality,
        'barangay' => $barangay,
        'latitude' => $latitude,
        'longitude' => $longitude
    ];

    // Convert codes to names immediately
    $regionName = $region;
    $provinceName = $province;
    $municipalityName = $municipality;

    $regionData = @file_get_contents("https://psgc.gitlab.io/api/regions/{$region}.json");
    if ($regionData) {
        $regionJson = json_decode($regionData, true);
        $regionName = $regionJson['name'] ?? $regionName;
    }

    $provinceData = @file_get_contents("https://psgc.gitlab.io/api/provinces/{$province}.json");
    if ($provinceData) {
        $provinceJson = json_decode($provinceData, true);
        $provinceName = $provinceJson['name'] ?? $provinceName;
    }

    $muniData = @file_get_contents("https://psgc.gitlab.io/api/municipalities/{$municipality}.json");
    if ($muniData) {
        $muniJson = json_decode($muniData, true);
        $municipalityName = $muniJson['name'] ?? $municipalityName;
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Set Shop Location — Ukay Shop</title>
<link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css"/>
<link rel="stylesheet" href="https://unpkg.com/leaflet-control-geocoder/dist/Control.Geocoder.css" />
<script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
<script src="https://unpkg.com/leaflet-control-geocoder/dist/Control.Geocoder.js"></script>
<script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
<style>
body { font-family: Arial, sans-serif; background: #f6f5f3; padding: 20px; }
.container { max-width: 700px; margin: auto; background: #fff; padding: 20px; border-radius: 10px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
h2 { text-align: center; margin-bottom: 20px; }
label { display: block; margin-top: 10px; font-weight: 600; }
select, input { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 8px; }
button { margin-top: 15px; padding: 10px 15px; background: #4caf50; border: none; border-radius: 8px; color: white; font-weight: 600; cursor: pointer; width: 100%; }
#map { height: 350px; border-radius: 10px; margin-top: 15px; }
.success { color: green; text-align: center; margin-bottom: 10px; }
.saved-location { background: #e8f5e9; padding: 15px; border-radius: 8px; margin-bottom: 15px; }
</style>
</head>
<body>
<div class="container">
    <h2>📍 Set Your Shop Location</h2>
    <a href="dashboard.php" 
       style="display:inline-block; margin-bottom:15px; padding:10px 15px; background:#2196F3; color:white; border-radius:8px; text-decoration:none; font-weight:600;">
       ← Back to Dashboard
    </a>

    <?php if (!empty($success)) echo "<div class='success'>$success</div>"; ?>

    <?php if($savedLocation && empty($_POST)): ?>
    <div class="saved-location">
        <strong>Saved Location:</strong><br>
        Region: <?= htmlspecialchars($regionName) ?><br>
        Province: <?= htmlspecialchars($provinceName) ?><br>
        Municipality: <?= htmlspecialchars($municipalityName) ?><br>
        Barangay: <?= htmlspecialchars($savedLocation['barangay']) ?><br>
        <br>
        <div id="savedMap" style="height: 300px; border-radius: 10px;"></div>
        <button id="editLocationBtn" style="margin-top:15px;">✏️ Edit Location</button>
    </div>
    <?php endif; ?>

    <form method="POST" id="locationForm" <?= $savedLocation && empty($_POST) ? 'style="display:none;"' : '' ?>>
        <label>Region:</label>
        <select name="region" id="region" required>
            <option value="">Select Region</option>
        </select>

        <label>Province:</label>
        <select name="province" id="province" required>
            <option value="">Select Province</option>
        </select>

        <label>Municipality / City:</label>
        <select name="municipality" id="municipality" required>
            <option value="">Select Municipality</option>
        </select>

        <label>Barangay:</label>
        <select name="barangay" id="barangay" required>
            <option value="">Select Barangay</option>
        </select>

        <div id="map"></div>

        <input type="hidden" name="latitude" id="latitude">
        <input type="hidden" name="longitude" id="longitude">

        <button type="submit">Save Location</button>
    </form>
</div>

<script>
<?php if ($savedLocation && empty($_POST)): ?>
const savedLat = <?= json_encode($savedLocation['latitude']) ?>;
const savedLng = <?= json_encode($savedLocation['longitude']) ?>;
if (savedLat && savedLng) {
    const savedMap = L.map('savedMap').setView([savedLat, savedLng], 15);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19 }).addTo(savedMap);
    L.marker([savedLat, savedLng]).addTo(savedMap).bindPopup("Your Shop Location").openPopup();
}
<?php endif; ?>

document.addEventListener('DOMContentLoaded', () => {
    const regionSelect = document.getElementById('region');
    const provinceSelect = document.getElementById('province');
    const municipalitySelect = document.getElementById('municipality');
    const barangaySelect = document.getElementById('barangay');
    const latitudeInput = document.getElementById('latitude');
    const longitudeInput = document.getElementById('longitude');

    const savedLocation = {
        region: "<?= $savedLocation['region'] ?? '' ?>",
        province: "<?= $savedLocation['province'] ?? '' ?>",
        municipality: "<?= $savedLocation['municipality'] ?? '' ?>",
        barangay: "<?= $savedLocation['barangay'] ?? '' ?>",
        latitude: "<?= $savedLocation['latitude'] ?? '' ?>",
        longitude: "<?= $savedLocation['longitude'] ?? '' ?>"
    };

    // Edit button toggle
    const editBtn = document.getElementById('editLocationBtn');
    if(editBtn){
        editBtn.addEventListener('click', () => {
            document.getElementById('locationForm').style.display = 'block';
            editBtn.parentElement.style.display = 'none';
        });
    }

    // Populate regions
    axios.get('https://psgc.gitlab.io/api/regions/').then(res => {
        res.data.forEach(region => {
            const opt = document.createElement('option');
            opt.value = region.code;
            opt.textContent = region.name;
            if(savedLocation.region === region.code) opt.selected = true;
            regionSelect.appendChild(opt);
        });
        if(savedLocation.region) loadProvinces(savedLocation.region);
    });

    function loadProvinces(regionCode){
        provinceSelect.innerHTML = '<option value="">Select Province</option>';
        municipalitySelect.innerHTML = '<option value="">Select Municipality</option>';
        barangaySelect.innerHTML = '<option value="">Select Barangay</option>';

        axios.get(`https://psgc.gitlab.io/api/regions/${regionCode}/provinces/`).then(res => {
            res.data.forEach(prov => {
                const opt = document.createElement('option');
                opt.value = prov.code;
                opt.textContent = prov.name;
                if(savedLocation.province === prov.code) opt.selected = true;
                provinceSelect.appendChild(opt);
            });
            if(savedLocation.province) loadMunicipalities(savedLocation.province);
        });
    }

    function loadMunicipalities(provCode){
        municipalitySelect.innerHTML = '<option value="">Select Municipality</option>';
        barangaySelect.innerHTML = '<option value="">Select Barangay</option>';

        axios.get(`https://psgc.gitlab.io/api/provinces/${provCode}/municipalities/`).then(res => {
            res.data.forEach(m => {
                const opt = document.createElement('option');
                opt.value = m.code;
                opt.textContent = m.name;
                if(savedLocation.municipality === m.code) opt.selected = true;
                municipalitySelect.appendChild(opt);
            });
            if(savedLocation.municipality) loadBarangays(savedLocation.municipality);
        });
    }

    function loadBarangays(muniCode){
        barangaySelect.innerHTML = '<option value="">Select Barangay</option>';
        axios.get(`https://psgc.gitlab.io/api/municipalities/${muniCode}/barangays/`).then(res => {
            res.data.forEach(b => {
                const opt = document.createElement('option');
                opt.value = b.name;
                opt.textContent = b.name;
                if(savedLocation.barangay === b.name) opt.selected = true;
                barangaySelect.appendChild(opt);
            });
        });
    }

    regionSelect.addEventListener('change', () => { if(regionSelect.value) loadProvinces(regionSelect.value); });
    provinceSelect.addEventListener('change', () => { if(provinceSelect.value) loadMunicipalities(provinceSelect.value); });
    municipalitySelect.addEventListener('change', () => { if(municipalitySelect.value) loadBarangays(municipalitySelect.value); });

    const map = L.map('map').setView([savedLocation.latitude || 14.5995, savedLocation.longitude || 120.9842], 10);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19 }).addTo(map);

    const geocoder = L.Control.geocoder({ defaultMarkGeocode: false })
    .on('markgeocode', function(e) {
        const { center, name } = e.geocode;
        if (marker) map.removeLayer(marker);
        marker = L.marker(center).addTo(map).bindPopup(name).openPopup();
        map.setView(center, 15);
        latitudeInput.value = center.lat;
        longitudeInput.value = center.lng;
    })
    .addTo(map);

    let marker;
    if(savedLocation.latitude && savedLocation.longitude){
        marker = L.marker([savedLocation.latitude, savedLocation.longitude]).addTo(map);
    }

    map.on('click', function(e) {
        const { lat, lng } = e.latlng;
        if(marker) map.removeLayer(marker);
        marker = L.marker([lat, lng]).addTo(map);
        latitudeInput.value = lat;
        longitudeInput.value = lng;
    });
});
</script>
</body>
</html>
