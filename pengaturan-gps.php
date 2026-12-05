<?php
$page_title = "Pengaturan GPS & Geofence";
require_once 'includes/auth_check.php';
check_role('admin');
require_once 'config/database.php';

$msg = ''; $error = '';

// 1. Simpan Perubahan Pengaturan GPS
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_lokasi  = trim($_POST['nama_lokasi']);
    $latitude     = trim($_POST['latitude']);
    $longitude    = trim($_POST['longitude']);
    $radius_meter = intval($_POST['radius_meter']);

    if (empty($nama_lokasi) || empty($latitude) || empty($longitude) || $radius_meter <= 0) {
        $error = "Semua bidang formulir wajib diisi dengan benar!";
    } else {
        $stmt_up = $pdo->prepare("UPDATE pengaturan_gps SET nama_lokasi = ?, latitude = ?, longitude = ?, radius_meter = ? WHERE id = 1");
        $stmt_up->execute([$nama_lokasi, $latitude, $longitude, $radius_meter]);
        $msg = "Pengaturan lokasi kantor & radius presensi berhasil diperbarui!";
    }
}

// 2. Ambil Data Pengaturan Saat Ini
$stmt_gps = $pdo->query("SELECT * FROM pengaturan_gps WHERE id = 1 LIMIT 1");
$gps = $stmt_gps ? $stmt_gps->fetch() : null;

$curr_lat    = floatval($gps['latitude'] ?? -6.175392);
$curr_lng    = floatval($gps['longitude'] ?? 106.827153);
$curr_radius = intval($gps['radius_meter'] ?? 100);

require_once 'includes/header.php';
?>

<!-- LIBRARY LEAFLET MAPS (CSS & JS) -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<div class="max-w-5xl mx-auto space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white flex items-center gap-2">
                <span class="material-symbols-outlined text-indigo-600 dark:text-indigo-400">pin_drop</span>
                Pengaturan Lokasi GPS Kantor
            </h1>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Atur titik pusat koordinat dan batasan jarak (radius geofence) untuk presensi karyawan.</p>
        </div>
        <a href="admin-dashboard.php" class="text-xs font-semibold text-indigo-600 dark:text-indigo-400 hover:underline">&larr; Kembali ke Dashboard</a>
    </div>

    <?php if ($msg): ?><div class="p-3 bg-emerald-500/10 border border-emerald-500/20 text-emerald-600 dark:text-emerald-400 text-xs rounded-xl"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="p-3 bg-rose-500/10 border border-rose-500/20 text-rose-600 dark:text-rose-400 text-xs rounded-xl"><?= htmlspecialchars($error) ?></div><?php endif; ?>

    <div class="bg-white dark:bg-slate-900/60 backdrop-blur-xl rounded-2xl border border-slate-200 dark:border-slate-800/80 p-6 md:p-8 shadow-sm space-y-6">
        <form method="POST" action="" class="space-y-5">
            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Nama Lokasi Kantor / Cabang</label>
                <input type="text" name="nama_lokasi" value="<?= htmlspecialchars($gps['nama_lokasi'] ?? 'Kantor Pusat Utama') ?>" required class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-4 py-2.5 text-xs text-slate-900 dark:text-white focus:outline-none focus:border-indigo-500">
            </div>

            <!-- PETA INTERAKTIF SELECTION (LEAFLET) -->
            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5 flex items-center justify-between">
                    <span>Pilih Titik Pusat Kantor dari Peta</span>
                    <span class="text-[11px] text-indigo-600 dark:text-indigo-400 font-normal">Klik/Geser Pin Marker di Peta untuk Menyesuaikan Koordinat</span>
                </label>
                <div id="map" class="w-full h-80 rounded-2xl border border-slate-200 dark:border-slate-800 z-0"></div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Latitude (Lintang)</label>
                    <input type="text" id="input_lat" name="latitude" value="<?= htmlspecialchars($curr_lat) ?>" required readonly class="w-full bg-slate-100 dark:bg-slate-950/80 border border-slate-200 dark:border-slate-800 rounded-xl px-4 py-2.5 text-xs text-slate-900 dark:text-white font-mono focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Longitude (Bujur)</label>
                    <input type="text" id="input_lng" name="longitude" value="<?= htmlspecialchars($curr_lng) ?>" required readonly class="w-full bg-slate-100 dark:bg-slate-950/80 border border-slate-200 dark:border-slate-800 rounded-xl px-4 py-2.5 text-xs text-slate-900 dark:text-white font-mono focus:outline-none">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Maksimum Radius Presensi (Meter)</label>
                <div class="relative">
                    <input type="number" id="input_radius" name="radius_meter" value="<?= htmlspecialchars($curr_radius) ?>" required min="5" max="10000" oninput="updateCircleRadius(this.value)" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-4 py-2.5 text-xs text-slate-900 dark:text-white font-mono focus:outline-none focus:border-indigo-500">
                    <span class="absolute right-4 top-2.5 text-xs text-slate-400 font-mono">Meter</span>
                </div>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">Karyawan yang berada di luar jarak radius ini tidak dapat melakukan Absen Masuk/Keluar.</p>
            </div>

            <!-- TOMBOL AUTO DETEKSI LOKASI SAYA -->
            <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-950/40 border border-slate-200 dark:border-slate-800/60 flex flex-col sm:flex-row items-center justify-between gap-3">
                <div class="text-xs text-slate-600 dark:text-slate-400">
                    <span class="font-semibold text-indigo-600 dark:text-indigo-400">Ingin Menggunakan Lokasi Perangkat Saat Ini?</span>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Klik tombol di samping untuk mengambil koordinat presisi GPS perangkat Anda.</p>
                </div>
                <button type="button" onclick="getCurrentLocationAdmin()" class="bg-indigo-50 dark:bg-slate-800 hover:bg-indigo-100 dark:hover:bg-slate-700 border border-indigo-200 dark:border-slate-700 text-indigo-600 dark:text-indigo-300 text-xs font-semibold px-4 py-2 rounded-xl transition whitespace-nowrap">
                    Gunakan Lokasi Saya
                </button>
            </div>

            <div class="pt-4 flex justify-end">
                <button type="submit" class="bg-indigo-600 hover:bg-indigo-500 text-white font-semibold text-xs px-6 py-3 rounded-xl transition shadow-lg shadow-indigo-600/25">
                    Simpan Pengaturan GPS
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    const defaultLat = <?= $curr_lat ?>;
    const defaultLng = <?= $curr_lng ?>;
    let defaultRadius = <?= $curr_radius ?>;

    // 1. Inisialisasi Peta Leaflet
    const map = L.map('map').setView([defaultLat, defaultLng], 16);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);

    // 2. Tambahkan Marker (Pin) yang bisa digeser (Draggable)
    const marker = L.marker([defaultLat, defaultLng], { draggable: true }).addTo(map);

    // 3. Tambahkan Lingkaran Radius (Circle)
    const circle = L.circle([defaultLat, defaultLng], {
        color: '#6366f1',
        fillColor: '#818cf8',
        fillOpacity: 0.25,
        radius: defaultRadius
    }).addTo(map);

    // Fungsi Update Koordinat dari Marker
    function updatePosition(lat, lng) {
        document.getElementById('input_lat').value = lat.toFixed(6);
        document.getElementById('input_lng').value = lng.toFixed(6);
        circle.setLatLng([lat, lng]);
    }

    // Event Geser Marker (Drag End)
    marker.on('dragend', function (e) {
        const position = marker.getLatLng();
        updatePosition(position.lat, position.lng);
    });

    // Event Klik pada Peta
    map.on('click', function (e) {
        marker.setLatLng(e.latlng);
        updatePosition(e.latlng.lat, e.latlng.lng);
    });

    // Function Dynamic Update Circle Radius saat Input Berubah
    function updateCircleRadius(val) {
        const rad = parseInt(val) || 10;
        circle.setRadius(rad);
    }

    // Function Auto Detect GPS Perangkat Admin
    function getCurrentLocationAdmin() {
        if (!navigator.geolocation) {
            alert('Geolocation tidak didukung oleh browser Anda.');
            return;
        }
        navigator.geolocation.getCurrentPosition(
            (pos) => {
                const userLat = pos.coords.latitude;
                const userLng = pos.coords.longitude;

                map.setView([userLat, userLng], 17);
                marker.setLatLng([userLat, userLng]);
                updatePosition(userLat, userLng);

                alert('Koordinat GPS berhasil disesuaikan dengan posisi perangkat Anda!');
            },
            (err) => {
                alert('Gagal mengambil lokasi GPS. Pastikan izin akses lokasi diizinkan di browser.');
            },
            { enableHighAccuracy: true }
        );
    }
</script>

<?php require_once 'includes/footer.php'; ?>