<?php
$page_title = "Employee Portal";
require_once 'includes/auth_check.php';
check_role('karyawan');
require_once 'config/database.php';

$user_id = $_SESSION['user_id'];
$today   = date('Y-m-d');

// 1. Ambil Detail Profil Karyawan
$stmt_user = $pdo->prepare("SELECT * FROM users WHERE id = :id");
$stmt_user->execute(['id' => $user_id]);
$profile = $stmt_user->fetch();

// 2. Status Presensi Hari Ini
$stmt_presensi = $pdo->prepare("SELECT * FROM kehadiran WHERE user_id = :uid AND tanggal = :tgl");
$stmt_presensi->execute(['uid' => $user_id, 'tgl' => $today]);
$presensi_today = $stmt_presensi->fetch();

// 3. Rekap Statistik Karyawan
$stmt_cuti = $pdo->prepare("SELECT COUNT(*) FROM cuti WHERE user_id = :uid AND status = 'Disetujui'");
$stmt_cuti->execute(['uid' => $user_id]);
$total_cuti_approved = $stmt_cuti->fetchColumn();

$stmt_total_hadir = $pdo->prepare("SELECT COUNT(*) FROM kehadiran WHERE user_id = :uid AND status = 'Hadir'");
$stmt_total_hadir->execute(['uid' => $user_id]);
$total_hadir_count = $stmt_total_hadir->fetchColumn();

require_once 'includes/header.php';
?>

<div class="max-w-7xl mx-auto space-y-8">
    <!-- BANNER WELCOMING PROFIL KARYAWAN -->
    <div class="relative overflow-hidden rounded-3xl bg-gradient-to-r from-indigo-900/90 via-slate-900 to-indigo-950 dark:from-indigo-950 dark:via-slate-900 dark:to-slate-950 p-6 md:p-8 border border-indigo-500/30 dark:border-indigo-500/20 shadow-xl transition-all duration-300">
        <div class="absolute -right-10 -bottom-10 w-60 h-60 bg-indigo-500/20 rounded-full blur-3xl pointer-events-none"></div>
        
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-6 relative z-10">
            <div class="flex items-center gap-5">
                <div class="w-20 h-20 rounded-2xl bg-gradient-to-tr from-indigo-600 to-blue-500 text-white flex items-center justify-center text-3xl font-extrabold shadow-lg shadow-indigo-500/30 border border-indigo-400/30 shrink-0">
                    <?= strtoupper(substr($profile['nama_lengkap'] ?? 'User', 0, 2)) ?>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h1 class="text-2xl md:text-3xl font-extrabold text-white tracking-tight"><?= htmlspecialchars($profile['nama_lengkap'] ?? 'Karyawan') ?></h1>
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 uppercase tracking-wider">Aktif</span>
                    </div>
                    <p class="text-slate-300 dark:text-slate-400 text-xs mt-2 font-mono">
                        NIP: <span class="text-indigo-300 dark:text-indigo-400 font-bold"><?= htmlspecialchars($profile['nip'] ?? '-') ?></span> • 
                        <span class="text-slate-100 dark:text-slate-200 font-sans font-semibold"><?= htmlspecialchars($profile['jabatan'] ?? 'Staff') ?></span> 
                        (<?= htmlspecialchars($profile['departemen'] ?? 'Umum') ?>)
                    </p>
                </div>
            </div>
            
            <div class="flex items-center gap-3">
                <a href="kehadiran.php" class="bg-indigo-600 hover:bg-indigo-500 text-white font-semibold text-xs px-5 py-3 rounded-xl transition flex items-center gap-2 shadow-lg shadow-indigo-600/30 hover:scale-105">
                    <span class="material-symbols-outlined text-lg">timer</span>
                    <span>Presensi GPS Hari Ini</span>
                </a>
            </div>
        </div>
    </div>

    <!-- WIDGET DAILY WORK PLAN & TASKS BOARD -->
    <?php require_once 'includes/widget-tugas.php'; ?>

    <!-- WIDGET PRESENSI REAL-TIME & STATISTIK -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <!-- Status Jam Masuk -->
        <div class="bg-white dark:bg-slate-900/60 backdrop-blur-xl p-6 rounded-2xl border border-slate-200 dark:border-slate-800/80 shadow-sm relative overflow-hidden transition-colors duration-300">
            <div class="flex items-center justify-between">
                <span class="text-slate-500 dark:text-slate-400 text-xs font-bold uppercase tracking-wider">Jam Masuk Hari Ini</span>
                <div class="w-10 h-10 rounded-xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-600 dark:text-emerald-400 flex items-center justify-center">
                    <span class="material-symbols-outlined text-xl">login</span>
                </div>
            </div>
            <div class="text-3xl font-extrabold mt-4 font-mono text-emerald-600 dark:text-emerald-400 tracking-tight">
                <?= $presensi_today['jam_masuk'] ?? '--:--:--' ?>
            </div>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-2 flex items-center gap-1.5">
                <span class="material-symbols-outlined text-sm text-emerald-600 dark:text-emerald-400">check_circle</span>
                <?= $presensi_today ? 'Presensi masuk terkonfirmasi' : 'Belum melakukan absen masuk' ?>
            </p>
        </div>

        <!-- Status Jam Keluar -->
        <div class="bg-white dark:bg-slate-900/60 backdrop-blur-xl p-6 rounded-2xl border border-slate-200 dark:border-slate-800/80 shadow-sm relative overflow-hidden transition-colors duration-300">
            <div class="flex items-center justify-between">
                <span class="text-slate-500 dark:text-slate-400 text-xs font-bold uppercase tracking-wider">Jam Keluar Hari Ini</span>
                <div class="w-10 h-10 rounded-xl bg-amber-500/10 border border-amber-500/20 text-amber-600 dark:text-amber-400 flex items-center justify-center">
                    <span class="material-symbols-outlined text-xl">logout</span>
                </div>
            </div>
            <div class="text-3xl font-extrabold mt-4 font-mono text-amber-600 dark:text-amber-400 tracking-tight">
                <?= $presensi_today['jam_keluar'] ?? '--:--:--' ?>
            </div>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-2 flex items-center gap-1.5">
                <span class="material-symbols-outlined text-sm text-amber-600 dark:text-amber-400">schedule</span>
                <?= !empty($presensi_today['jam_keluar']) ? 'Presensi keluar selesai' : 'Siap absen saat jam pulang' ?>
            </p>
        </div>

        <!-- Total Cuti Disetujui -->
        <div class="bg-white dark:bg-slate-900/60 backdrop-blur-xl p-6 rounded-2xl border border-slate-200 dark:border-slate-800/80 shadow-sm relative overflow-hidden transition-colors duration-300">
            <div class="flex items-center justify-between">
                <span class="text-slate-500 dark:text-slate-400 text-xs font-bold uppercase tracking-wider">Cuti Disetujui</span>
                <div class="w-10 h-10 rounded-xl bg-indigo-500/10 border border-indigo-500/20 text-indigo-600 dark:text-indigo-400 flex items-center justify-center">
                    <span class="material-symbols-outlined text-xl">event_available</span>
                </div>
            </div>
            <div class="text-3xl font-extrabold mt-4 text-indigo-600 dark:text-indigo-400 tracking-tight font-mono">
                <?= $total_cuti_approved ?> <span class="text-xs text-slate-500 dark:text-slate-400 font-sans font-normal">Permohonan</span>
            </div>
            <a href="pengajuan-cuti.php" class="text-xs text-indigo-600 dark:text-indigo-400 hover:underline inline-flex items-center gap-1 mt-2 font-semibold">
                Buat Pengajuan Cuti Baru &rarr;
            </a>
        </div>
    </div>

    <!-- DETAIL INFORMASI DATA DIRI KARYAWAN -->
    <div class="bg-white dark:bg-slate-900/60 backdrop-blur-xl rounded-2xl border border-slate-200 dark:border-slate-800/80 p-6 md:p-8 shadow-sm transition-colors duration-300">
        <div class="flex items-center justify-between border-b border-slate-200 dark:border-slate-800 pb-4 mb-6">
            <div>
                <h2 class="text-lg font-bold text-slate-900 dark:text-white flex items-center gap-2">
                    <span class="material-symbols-outlined text-indigo-600 dark:text-indigo-400">badge</span>
                    Informasi Data Diri Karyawan
                </h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Detail identitas resmi pegawai yang terdaftar pada sistem HRMS.</p>
            </div>
            <span class="px-3 py-1 rounded-full text-[11px] font-bold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700 hidden sm:inline-block">Verified Personnel</span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-xs">
            <!-- Kolom Kiri -->
            <div class="space-y-4">
                <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-950/50 border border-slate-200 dark:border-slate-800/60 flex justify-between items-center transition-colors">
                    <span class="text-slate-500 dark:text-slate-400 font-medium">Nomor Induk Pegawai (NIP)</span>
                    <span class="font-mono text-indigo-600 dark:text-indigo-400 font-bold text-sm"><?= htmlspecialchars($profile['nip'] ?? '-') ?></span>
                </div>

                <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-950/50 border border-slate-200 dark:border-slate-800/60 flex justify-between items-center transition-colors">
                    <span class="text-slate-500 dark:text-slate-400 font-medium">Nama Lengkap</span>
                    <span class="text-slate-900 dark:text-white font-semibold text-sm"><?= htmlspecialchars($profile['nama_lengkap'] ?? '-') ?></span>
                </div>

                <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-950/50 border border-slate-200 dark:border-slate-800/60 flex justify-between items-center transition-colors">
                    <span class="text-slate-500 dark:text-slate-400 font-medium">Alamat Email</span>
                    <span class="text-slate-700 dark:text-slate-200 font-mono"><?= htmlspecialchars($profile['email'] ?? '-') ?></span>
                </div>

                <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-950/50 border border-slate-200 dark:border-slate-800/60 flex justify-between items-center transition-colors">
                    <span class="text-slate-500 dark:text-slate-400 font-medium">Nomor Telepon / WhatsApp</span>
                    <span class="text-slate-700 dark:text-slate-200 font-mono"><?= htmlspecialchars($profile['no_telepon'] ?? '-') ?></span>
                </div>
            </div>

            <!-- Kolom Kanan -->
            <div class="space-y-4">
                <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-950/50 border border-slate-200 dark:border-slate-800/60 flex justify-between items-center transition-colors">
                    <span class="text-slate-500 dark:text-slate-400 font-medium">Jabatan</span>
                    <span class="text-slate-900 dark:text-white font-semibold"><?= htmlspecialchars($profile['jabatan'] ?? 'Staff') ?></span>
                </div>

                <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-950/50 border border-slate-200 dark:border-slate-800/60 flex justify-between items-center transition-colors">
                    <span class="text-slate-500 dark:text-slate-400 font-medium">Departemen / Divisi</span>
                    <span class="text-indigo-600 dark:text-indigo-300 font-semibold"><?= htmlspecialchars($profile['departemen'] ?? 'Umum') ?></span>
                </div>

                <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-950/50 border border-slate-200 dark:border-slate-800/60 flex justify-between items-center transition-colors">
                    <span class="text-slate-500 dark:text-slate-400 font-medium">Hak Akses Peran</span>
                    <span class="uppercase font-bold text-blue-600 dark:text-blue-400 font-mono px-2 py-0.5 rounded bg-blue-500/10 border border-blue-500/20"><?= htmlspecialchars($profile['role'] ?? 'karyawan') ?></span>
                </div>

                <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-950/50 border border-slate-200 dark:border-slate-800/60 flex justify-between items-center transition-colors">
                    <span class="text-slate-500 dark:text-slate-400 font-medium">Alamat Domisili</span>
                    <span class="text-slate-700 dark:text-slate-300 text-right truncate max-w-[200px]"><?= htmlspecialchars($profile['alamat'] ?? '-') ?></span>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>