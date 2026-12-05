<?php
date_default_timezone_set('Asia/Jakarta');

$page_title = "Presensi GPS & Geofence";
require_once 'includes/auth_check.php';
require_once 'config/database.php';

$user_id = $_SESSION['user_id'];
$role    = $_SESSION['role'];
$today   = date('Y-m-d');
$msg = ''; $error = '';

// 1. AMBIL KOORDINAT KANTOR & RADIUS DINAMIS DARI DATABASE
$stmt_gps_cfg = $pdo->query("SELECT * FROM pengaturan_gps ORDER BY id ASC LIMIT 1");
$gps_cfg = $stmt_gps_cfg ? $stmt_gps_cfg->fetch() : null;

$kantor_lat       = floatval($gps_cfg['latitude'] ?? -6.175392);
$kantor_lng       = floatval($gps_cfg['longitude'] ?? 106.827153);
$max_radius_meter = !empty($gps_cfg['radius_meter']) ? intval($gps_cfg['radius_meter']) : 100;

// 2. PROSES ABSEN MASUK / KELUAR (KARYAWAN)
if ($role === 'karyawan' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $action   = $_POST['action'] ?? '';
    $user_lat = $_POST['latitude'] ?? null;
    $user_lng = $_POST['longitude'] ?? null;
    $now_time = date('H:i:s');

    if (empty($user_lat) || empty($user_lng)) {
        $error = "Lokasi GPS tidak terdeteksi! Mohon izinkan akses lokasi pada browser Anda.";
    } else {
        $stmt_check = $pdo->prepare("SELECT * FROM kehadiran WHERE user_id = :uid AND tanggal = :tgl");
        $stmt_check->execute(['uid' => $user_id, 'tgl' => $today]);
        $presensi_today = $stmt_check->fetch();

        if ($action === 'masuk') {
            if (!$presensi_today) {
                $stmt_in = $pdo->prepare("INSERT INTO kehadiran (user_id, tanggal, jam_masuk, status, latitude, longitude) VALUES (?, ?, ?, 'Hadir', ?, ?)");
                $stmt_in->execute([$user_id, $today, $now_time, $user_lat, $user_lng]);$msg = "Absen Masuk Berhasil pada jam $now_time WIB";
            } else {
                $error = "Anda sudah melakukan absen masuk hari ini!";
            }
        } elseif ($action === 'keluar') {
            if ($presensi_today && empty($presensi_today['jam_keluar'])) {
                $stmt_out =$pdo->prepare("UPDATE kehadiran SET jam_keluar = :jam, latitude = :lat, longitude = :lng WHERE id = :id");
                $stmt_out->execute(['jam' =>$now_time, 'lat' => $user_lat, 'lng' =>$user_lng, 'id' => $presensi_today['id']]);$msg = "Absen Keluar Berhasil pada jam $now_time WIB";
            } else {
                $error = "Gagal melakukan absen keluar!";
            }
        }
    }
}

// 3. PARAMETER FILTER TANGGAL & PENCARIAN LOG
$start_date =$_GET['start_date'] ?? date('Y-m-d', strtotime('-7 days'));
$end_date   = $_GET['end_date'] ?? $today;
$search     = trim($_GET['search'] ?? '');

$preset =$_GET['preset'] ?? '';
if ($preset === 'today') {
    $start_date =$today; $end_date =$today;
} elseif ($preset === 'yesterday') {$start_date = date('Y-m-d', strtotime('-1 day')); $end_date =$start_date;
} elseif ($preset === '7days') {$start_date = date('Y-m-d', strtotime('-6 days')); $end_date =$today;
} elseif ($preset === 'month') {
    $start_date = date('Y-01-01');$end_date = date('Y-m-t');
}

// 4. QUERY LOG KEHADIRAN
$sql = "SELECT kehadiran.*, users.nama_lengkap, users.nip, users.jabatan, users.departemen 
        FROM kehadiran 
        JOIN users ON kehadiran.user_id = users.id 
        WHERE kehadiran.tanggal BETWEEN :start_date AND :end_date";

$params = [
    'start_date' => $start_date,
    'end_date'   => $end_date
];

if ($role === 'karyawan') {$sql .= " AND kehadiran.user_id = :uid";
    $params['uid'] =$user_id;
}

if (!empty($search) && $role === 'admin') {$sql .= " AND (users.nama_lengkap LIKE :search OR users.nip LIKE :search)";
    $params['search'] = "%$search%";
}

$sql .= " ORDER BY kehadiran.tanggal DESC, kehadiran.jam_masuk DESC";

$stmt_list = $pdo->prepare($sql);
$stmt_list->execute($params);
$kehadiran_list =$stmt_list->fetchAll();

// Presensi Hari Ini Khusus Karyawan
$presensi_hari_ini = null;
if ($role === 'karyawan') {
    $stmt_curr =$pdo->prepare("SELECT * FROM kehadiran WHERE user_id = :uid AND tanggal = :tgl");
    $stmt_curr->execute(['uid' => $user_id, 'tgl' =>$today]);
    $presensi_hari_ini =$stmt_curr->fetch();
}

require_once 'includes/header.php';
?>

<div class="max-w-7xl mx-auto space-y-6">
    <!-- Header Title -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight flex items-center gap-2">
                <span class="material-symbols-outlined text-indigo-600 dark:text-indigo-400">event_available</span>
                Presensi & Log Kehadiran
            </h1>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                Lokasi Kantor: <span class="text-indigo-600 dark:text-indigo-400 font-semibold"><?= htmlspecialchars($gps_cfg['nama_lokasi'] ?? 'Kantor Pusat Utama') ?></span> 
                (Batas Radius: <span class="font-mono text-indigo-600 dark:text-indigo-400 font-bold"><?= $max_radius_meter ?> Meter</span>)
            </p>
        </div>
    </div>

    <?php if ($msg): ?><div class="p-3 bg-emerald-500/10 border border-emerald-500/20 text-emerald-600 dark:text-emerald-400 text-xs rounded-xl"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="p-3 bg-rose-500/10 border border-rose-500/20 text-rose-600 dark:text-rose-400 text-xs rounded-xl"><?= htmlspecialchars($error) ?></div><?php endif; ?>

    <!-- WIDGET ABSENSI KARYAWAN (GEOLOCATION GPS) -->
    <?php if ($role === 'karyawan'): ?>
        <div class="bg-white dark:bg-slate-900/60 backdrop-blur-xl p-6 rounded-2xl border border-slate-200 dark:border-slate-800/80 shadow-sm space-y-6">
            <div id="gps-status-card" class="p-4 rounded-xl bg-slate-50 dark:bg-slate-950/60 border border-slate-200 dark:border-slate-800 flex flex-col md:flex-row items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <div id="gps-icon-bg" class="w-10 h-10 rounded-xl bg-amber-500/10 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-xl">sync</span>
                    </div>
                    <div>
                        <p id="gps-status-text" class="text-xs font-semibold text-slate-800 dark:text-slate-200">Mendeteksi Lokasi Perangkat...</p>
                        <p id="gps-distance-text" class="text-[11px] text-slate-500 dark:text-slate-400 font-mono mt-0.5">Menghubungkan ke satelit GPS & jaringan seluler...</p>
                    </div>
                </div>
                <!-- TOMBOL REFRESH GPS DENGAN DYNAMIC RE-FETCH -->
                <button type="button" onclick="getExactLocation()" class="text-xs text-indigo-600 dark:text-indigo-400 hover:underline font-semibold shrink-0 flex items-center gap-1.5 bg-indigo-50 dark:bg-indigo-950/50 px-3 py-1.5 rounded-xl border border-indigo-200 dark:border-indigo-800/50 transition">
                    <span class="material-symbols-outlined text-sm">refresh</span>
                    Refresh GPS
                </button>
            </div>

            <div class="flex flex-col md:flex-row items-center justify-between gap-4 border-t border-slate-200 dark:border-slate-800/80 pt-4">
                <div>
                    <h2 class="text-base font-bold text-slate-900 dark:text-white">Presensi Hari Ini</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Tanggal: <span class="font-mono text-indigo-600 dark:text-indigo-400"><?= date('d F Y') ?></span></p>
                    <div class="mt-2 text-xs space-x-4">
                        <span>Jam Masuk: <b class="font-mono text-emerald-600 dark:text-emerald-400"><?= $presensi_hari_ini['jam_masuk'] ?? '--:--:--' ?></b></span>
                        <span>Jam Keluar: <b class="font-mono text-amber-600 dark:text-amber-400"><?= $presensi_hari_ini['jam_keluar'] ?? '--:--:--' ?></b></span>
                    </div>
                </div>

                <form method="POST" action="" id="presensi-form" class="flex gap-3">
                    <input type="hidden" name="latitude" id="user_lat">
                    <input type="hidden" name="longitude" id="user_lng">

                    <button type="submit" name="action" value="masuk" id="btn-masuk" disabled class="bg-emerald-600 hover:bg-emerald-500 disabled:opacity-30 disabled:cursor-not-allowed text-white font-semibold text-xs px-5 py-2.5 rounded-xl transition shadow-lg shadow-emerald-600/20">
                        Absen Masuk
                    </button>
                    <button type="submit" name="action" value="keluar" id="btn-keluar" disabled class="bg-amber-600 hover:bg-amber-500 disabled:opacity-30 disabled:cursor-not-allowed text-white font-semibold text-xs px-5 py-2.5 rounded-xl transition shadow-lg shadow-amber-600/20">
                        Absen Keluar
                    </button>
                </form>
            </div>
        </div>
    <?php endif; ?>

    <!-- FILTER TANGGAL & PENCARIAN -->
    <div class="bg-white dark:bg-slate-900/60 backdrop-blur-xl p-5 rounded-2xl border border-slate-200 dark:border-slate-800/80 shadow-sm space-y-4">
        <div class="flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-4">
            
            <div class="flex items-center gap-1.5 overflow-x-auto pb-1 lg:pb-0 scrollbar-none">
                <span class="text-xs font-bold text-slate-400 uppercase tracking-wider mr-2 hidden sm:inline">Pintas:</span>
                <a href="?preset=today" class="px-3 py-1.5 rounded-xl text-xs font-semibold border transition shrink-0 <?= $preset === 'today' ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700 hover:bg-indigo-50 dark:hover:bg-slate-700' ?>">
                    Hari Ini
                </a>
                <a href="?preset=yesterday" class="px-3 py-1.5 rounded-xl text-xs font-semibold border transition shrink-0 <?= $preset === 'yesterday' ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700 hover:bg-indigo-50 dark:hover:bg-slate-700' ?>">
                    Kemarin
                </a>
                <a href="?preset=7days" class="px-3 py-1.5 rounded-xl text-xs font-semibold border transition shrink-0 <?= $preset === '7days' || empty($preset) ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700 hover:bg-indigo-50 dark:hover:bg-slate-700' ?>">
                    7 Hari Terakhir
                </a>
                <a href="?preset=month" class="px-3 py-1.5 rounded-xl text-xs font-semibold border transition shrink-0 <?= $preset === 'month' ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700 hover:bg-indigo-50 dark:hover:bg-slate-700' ?>">
                    Bulan Ini
                </a>
            </div>

            <form method="GET" action="" class="flex flex-wrap items-center gap-2 text-xs">
                <input type="date" name="start_date" value="<?= htmlspecialchars($start_date) ?>" class="bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-3 py-1.5 text-slate-800 dark:text-slate-200 focus:outline-none focus:border-indigo-500">
                <span class="text-slate-400">s/d</span>
                <input type="date" name="end_date" value="<?= htmlspecialchars($end_date) ?>" class="bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-3 py-1.5 text-slate-800 dark:text-slate-200 focus:outline-none focus:border-indigo-500">
                
                <?php if ($role === 'admin'): ?>
                    <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Cari Pegawai / NIP..." class="bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-3 py-1.5 text-slate-800 dark:text-slate-200 focus:outline-none focus:border-indigo-500">
                <?php endif; ?>

                <button type="submit" class="bg-indigo-600 hover:bg-indigo-500 text-white font-semibold px-4 py-1.5 rounded-xl transition shadow-md shadow-indigo-600/20">
                    Filter
                </button>
            </form>
        </div>
    </div>

    <!-- TABEL LOG KEHADIRAN -->
    <div class="bg-white dark:bg-slate-900/60 backdrop-blur-xl rounded-2xl border border-slate-200 dark:border-slate-800/80 overflow-hidden shadow-sm">
        <div class="p-4 border-b border-slate-200 dark:border-slate-800/80 flex items-center justify-between">
            <h2 class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">
                Menampilkan Log: <span class="text-indigo-600 dark:text-indigo-400 font-mono"><?= date('d M Y', strtotime($start_date)) ?></span> s/d <span class="text-indigo-600 dark:text-indigo-400 font-mono"><?= date('d M Y', strtotime($end_date)) ?></span>
            </h2>
            <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">Total: <b class="text-slate-900 dark:text-white"><?= count($kehadiran_list) ?></b> Record</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-700 dark:text-slate-300">
                <thead class="bg-slate-50 dark:bg-slate-950/60 text-slate-500 dark:text-slate-400 uppercase font-bold tracking-wider border-b border-slate-200 dark:border-slate-800/80">
                    <tr>
                        <th class="px-6 py-3.5">Tanggal</th>
                        <?php if ($role === 'admin'): ?>
                            <th class="px-6 py-3.5">Pegawai</th>
                        <?php endif; ?>
                        <th class="px-6 py-3.5">Jam Masuk</th>
                        <th class="px-6 py-3.5">Jam Keluar</th>
                        <th class="px-6 py-3.5">Lokasi GPS</th>
                        <th class="px-6 py-3.5 text-center">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800/60">
                    <?php if (count($kehadiran_list) > 0): ?>
                        <?php foreach ($kehadiran_list as$row): ?>
                            <?php 
                                $day_name = date('D', strtotime($row['tanggal']));$days_map = ['Mon'=>'Sen', 'Tue'=>'Sel', 'Wed'=>'Rab', 'Thu'=>'Kam', 'Fri'=>'Jum', 'Sat'=>'Sab', 'Sun'=>'Ming'];
                                $short_day =$days_map[$day_name] ?? $day_name;
                            ?>
                            <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/30 transition">
                                <td class="px-6 py-4 font-semibold text-slate-900 dark:text-white font-mono">
                                    <span class="px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-[10px] text-indigo-600 dark:text-indigo-400 mr-1.5"><?= $short_day ?></span>
                                    <?= date('d M Y', strtotime($row['tanggal'])) ?>
                                </td>

                                <?php if ($role === 'admin'): ?>
                                    <td class="px-6 py-4">
                                        <div class="font-semibold text-slate-900 dark:text-white"><?= htmlspecialchars($row['nama_lengkap']) ?></div>
                                        <div class="text-[10px] text-slate-400 font-mono"><?= htmlspecialchars($row['nip']) ?> • <?= htmlspecialchars($row['departemen'] ?? 'Umum') ?></div>
                                    </td>
                                <?php endif; ?>

                                <td class="px-6 py-4 font-mono text-emerald-600 dark:text-emerald-400 font-bold">
                                    <?= $row['jam_masuk'] ?? '-' ?>
                                </td>
                                <td class="px-6 py-4 font-mono text-amber-600 dark:text-amber-400 font-bold">
                                    <?= $row['jam_keluar'] ?? '-' ?>
                                </td>
                                <td class="px-6 py-4 font-mono text-slate-500 dark:text-slate-400">
                                    <?php if (!empty($row['latitude']) && !empty($row['longitude'])): ?>
                                        <a href="https://www.google.com/maps?q=<?= $row['latitude'] ?>,<?=$row['longitude'] ?>" target="_blank" class="text-indigo-600 dark:text-indigo-400 hover:underline flex items-center gap-1">
                                            <span class="material-symbols-outlined text-sm">location_on</span>
                                            <span><?= round($row['latitude'], 4) ?>, <?= round($row['longitude'], 4) ?></span>
                                        </a>
                                    <?php else: ?>
                                        <span class="text-slate-400">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20">
                                        <?= $row['status'] ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="<?= $role === 'admin' ? '6' : '5' ?>" class="px-6 py-8 text-center text-slate-400 dark:text-slate-500">
                                Tidak ada catatan log presensi pada rentang tanggal ini.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- SCRIPT GEOLOCATION GPS (NO CACHE & FORCE FETCH JARINGAN) -->
<script>
    const KANTOR_LAT = <?= $kantor_lat ?>;
    const KANTOR_LNG = <?= $kantor_lng ?>;
    const MAX_RADIUS = <?= $max_radius_meter ?>;

    function calculateDistance(lat1, lon1, lat2, lon2) {
        const R = 6371000;
        const dLat = (lat2 - lat1) * Math.PI / 180;
        const dLon = (lon2 - lon1) * Math.PI / 180;
        const a = 
            Math.sin(dLat/2) * Math.sin(dLat/2) +
            Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) * 
            Math.sin(dLon/2) * Math.sin(dLon/2);
        const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
        return Math.round(R * c);
    }

    function getExactLocation() {
        const statusText = document.getElementById('gps-status-text');
        const distanceText = document.getElementById('gps-distance-text');
        const iconBg = document.getElementById('gps-icon-bg');
        const btnMasuk = document.getElementById('btn-masuk');
        const btnKeluar = document.getElementById('btn-keluar');

        if (!statusText) return;

        if (!navigator.geolocation) {
            statusText.innerText = "Fitur GPS tidak didukung oleh browser Anda.";
            return;
        }

        statusText.innerText = "Mendeteksi Ulang Lokasi Perangkat...";
        statusText.className = "text-xs font-semibold text-amber-600 dark:text-amber-400";
        distanceText.innerText = "Menghubungkan ke satelit GPS & jaringan seluler...";
        
        if (iconBg) {
            iconBg.className = "w-10 h-10 rounded-xl bg-amber-500/10 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0 animate-spin";
        }

        // Opsi Memaksa Pengambilan Lokasi Baru Tanpa Cache
        const geoOptions = {
            enableHighAccuracy: true,
            timeout: 10000,
            maximumAge: 0
        };

        navigator.geolocation.getCurrentPosition(
            (position) => {
                const userLat = position.coords.latitude;
                const userLng = position.coords.longitude;

                document.getElementById('user_lat').value = userLat;
                document.getElementById('user_lng').value = userLng;

                const distance = calculateDistance(userLat, userLng, KANTOR_LAT, KANTOR_LNG);

                if (iconBg) iconBg.classList.remove('animate-spin');

                if (distance <= MAX_RADIUS) {
                    statusText.innerText = "Lokasi Valid (Di Dalam Radius Kantor)";
                    statusText.className = "text-xs font-semibold text-emerald-600 dark:text-emerald-400";
                    distanceText.innerText = `Jarak Anda: ${distance} meter dari kantor (Batas Max: ${MAX_RADIUS}m)`;
                    if (iconBg) iconBg.className = "w-10 h-10 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0";
                    
                    if (btnMasuk) btnMasuk.disabled = false;
                    if (btnKeluar) btnKeluar.disabled = false;
                } else {
                    statusText.innerText = "Di Luar Radius Kantor!";
                    statusText.className = "text-xs font-semibold text-rose-600 dark:text-rose-400";
                    distanceText.innerText = `Jarak Anda: ${distance} meter dari kantor (Batas Max: ${MAX_RADIUS}m)`;
                    if (iconBg) iconBg.className = "w-10 h-10 rounded-xl bg-rose-500/10 text-rose-600 dark:text-rose-400 flex items-center justify-center shrink-0";
                    
                    if (btnMasuk) btnMasuk.disabled = true;
                    if (btnKeluar) btnKeluar.disabled = true;
                }
            },
            (error) => {
                if (iconBg) iconBg.classList.remove('animate-spin');
                
                let errMsg = "Mohon aktifkan izin lokasi/GPS pada browser Anda.";
                if (error.code === error.PERMISSION_DENIED) errMsg = "Izin lokasi ditolak di browser HP Anda.";
                if (error.code === error.POSITION_UNAVAILABLE) errMsg = "Sinyal GPS/Jaringan lemah, coba pindah ke area terbuka.";
                if (error.code === error.TIMEOUT) errMsg = "Waktu deteksi GPS habis, silakan klik Refresh GPS lagi.";

                statusText.innerText = "GPS Terblokir / Tidak Aktif";
                statusText.className = "text-xs font-semibold text-rose-600 dark:text-rose-400";
                distanceText.innerText = errMsg;
                if (iconBg) iconBg.className = "w-10 h-10 rounded-xl bg-rose-500/10 text-rose-600 dark:text-rose-400 flex items-center justify-center shrink-0";
                
                if (btnMasuk) btnMasuk.disabled = true;
                if (btnKeluar) btnKeluar.disabled = true;
            },
            geoOptions
        );
    }

    document.addEventListener("DOMContentLoaded", getExactLocation);
</script>

<?php require_once 'includes/footer.php'; ?>