<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

$current_page = basename($_SERVER['PHP_SELF']);
$page_title   = $page_title ?? 'HRMS Enterprise';
$role         = $_SESSION['role'] ?? 'karyawan';
$nama_user    = $_SESSION['nama_lengkap'] ?? 'User';
$nip_user     = $_SESSION['nip'] ?? '-';
$user_id      = $_SESSION['user_id'] ?? 0;

// Fetch Notifikasi Unread
$unread_count = 0;
$notifications = [];

if (isset($pdo) && isset($_SESSION['user_id'])) {
    if ($role === 'admin') {
        $stmt_notif = $pdo->query("SELECT * FROM notifikasi WHERE user_id IS NULL AND is_read = 0 ORDER BY id DESC LIMIT 5");
        $notifications = $stmt_notif->fetchAll();
        $unread_count = count($notifications);
    } else {
        $stmt_notif = $pdo->prepare("SELECT * FROM notifikasi WHERE user_id = :uid AND is_read = 0 ORDER BY id DESC LIMIT 5");
        $stmt_notif->execute(['uid' => $user_id]);
        $notifications = $stmt_notif->fetchAll();
        $unread_count = count($notifications);
    }
}
?>
<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title) ?> - HRMS Enterprise</title>

    <!-- Script Pencegah Flash / Flickering Tema saat Reload -->
    <script>
        if (localStorage.getItem('theme') === 'light' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: light)').matches)) {
            document.documentElement.classList.remove('dark');
        } else {
            document.documentElement.classList.add('dark');
        }
    </script>

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        brand: {
                            500: '#6366f1',
                            600: '#4f46e5',
                            700: '#4338ca',
                        }
                    },
                    keyframes: {
                        toastIn: {
                            '0%': { transform: 'translateY(100%) scale(0.9)', opacity: '0' },
                            '100%': { transform: 'translateY(0) scale(1)', opacity: '1' }
                        },
                        toastOut: {
                            '0%': { transform: 'translateY(0) scale(1)', opacity: '1' },
                            '100%': { transform: 'translateY(20px) scale(0.95)', opacity: '0' }
                        }
                    },
                    animation: {
                        'toast-in': 'toastIn 0.4s cubic-bezier(0.16, 1, 0.3, 1) forwards',
                        'toast-out': 'toastOut 0.4s cubic-bezier(0.16, 1, 0.3, 1) forwards'
                    }
                }
            }
        }
    </script>

    <!-- Google Material Symbols & Fonts -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" />
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" />

    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        ::-webkit-scrollbar { width: 5px; }
        ::-webkit-scrollbar-track { background: #0f172a; }
        ::-webkit-scrollbar-thumb { background: #334155; border-radius: 4px; }
    </style>
</head>
<body class="bg-slate-50 dark:bg-slate-950 text-slate-800 dark:text-slate-100 min-h-screen flex antialiased transition-colors duration-300">

    <!-- SIDEBAR NAVIGASI KIRI -->
    <aside id="sidebar" class="w-64 bg-white/95 dark:bg-slate-900/95 border-r border-slate-200 dark:border-slate-800 flex flex-col fixed inset-y-0 left-0 z-40 transition-transform duration-300 md:translate-x-0 -translate-x-full backdrop-blur-xl">
        <div class="h-16 flex items-center px-6 border-b border-slate-200 dark:border-slate-800/80 justify-between">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-indigo-600 to-blue-500 flex items-center justify-center text-white shadow-lg shadow-indigo-500/30 font-extrabold text-xl">
                    H
                </div>
                <div>
                    <h1 class="font-bold text-base tracking-wide text-slate-900 dark:text-white leading-none">HRMS <span class="text-indigo-600 dark:text-indigo-400 font-normal">Pro</span></h1>
                    <span class="text-[10px] text-slate-500 dark:text-slate-400 tracking-wider uppercase font-semibold">Enterprise Edition</span>
                </div>
            </div>
            <button onclick="toggleSidebar()" class="md:hidden text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>

        <div class="flex-1 overflow-y-auto custom-scrollbar p-4 space-y-1.5">
            <div class="px-3 py-2 text-[11px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500">Menu Utama</div>

            <?php if ($role === 'admin'): ?>
                <a href="admin-dashboard.php" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition <?= $current_page === 'admin-dashboard.php' ? 'bg-indigo-600/10 text-indigo-600 dark:text-indigo-400 border border-indigo-500/20 font-semibold' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800/60 hover:text-slate-900 dark:hover:text-slate-200' ?>">
                    <span class="material-symbols-outlined text-xl">dashboard</span> Dashboard & Analytics
                </a>
                <a href="data-pegawai.php" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition <?= in_array($current_page, ['data-pegawai.php', 'form-pegawai.php']) ? 'bg-indigo-600/10 text-indigo-600 dark:text-indigo-400 border border-indigo-500/20 font-semibold' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800/60 hover:text-slate-900 dark:hover:text-slate-200' ?>">
                    <span class="material-symbols-outlined text-xl">group</span> Data Pegawai
                </a>
                <a href="kehadiran.php" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition <?= $current_page === 'kehadiran.php' ? 'bg-indigo-600/10 text-indigo-600 dark:text-indigo-400 border border-indigo-500/20 font-semibold' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800/60 hover:text-slate-900 dark:hover:text-slate-200' ?>">
                    <span class="material-symbols-outlined text-xl">fact_check</span> Log Kehadiran
                </a>
                <a href="pengajuan-cuti.php" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition <?= $current_page === 'pengajuan-cuti.php' ? 'bg-indigo-600/10 text-indigo-600 dark:text-indigo-400 border border-indigo-500/20 font-semibold' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800/60 hover:text-slate-900 dark:hover:text-slate-200' ?>">
                    <span class="material-symbols-outlined text-xl">event_note</span> Persetujuan Cuti
                </a>
                <a href="pengaturan-gps.php" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition <?= $current_page === 'pengaturan-gps.php' ? 'bg-indigo-600/10 text-indigo-600 dark:text-indigo-400 border border-indigo-500/20 font-semibold' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800/60 hover:text-slate-900 dark:hover:text-slate-200' ?>">
                    <span class="material-symbols-outlined text-xl">settings_suggest</span> Setting GPS
                </a>
                <a href="laporan.php" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition <?= $current_page === 'laporan.php' ? 'bg-indigo-600/10 text-indigo-600 dark:text-indigo-400 border border-indigo-500/20 font-semibold' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800/60 hover:text-slate-900 dark:hover:text-slate-200' ?>">
                    <span class="material-symbols-outlined text-xl">analytics</span> Laporan Audit
                </a>
            <?php else: ?>
                <a href="employee-dashboard.php" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition <?= $current_page === 'employee-dashboard.php' ? 'bg-indigo-600/10 text-indigo-600 dark:text-indigo-400 border border-indigo-500/20 font-semibold' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800/60 hover:text-slate-900 dark:hover:text-slate-200' ?>">
                    <span class="material-symbols-outlined text-xl">grid_view</span> ESS Portal
                </a>
                <a href="kehadiran.php" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition <?= $current_page === 'kehadiran.php' ? 'bg-indigo-600/10 text-indigo-600 dark:text-indigo-400 border border-indigo-500/20 font-semibold' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800/60 hover:text-slate-900 dark:hover:text-slate-200' ?>">
                    <span class="material-symbols-outlined text-xl">timer</span> Presensi Saya
                </a>
                <a href="pengajuan-cuti.php" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition <?= $current_page === 'pengajuan-cuti.php' ? 'bg-indigo-600/10 text-indigo-600 dark:text-indigo-400 border border-indigo-500/20 font-semibold' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800/60 hover:text-slate-900 dark:hover:text-slate-200' ?>">
                    <span class="material-symbols-outlined text-xl">time_to_leave</span> Permohonan Cuti
                </a>
            <?php endif; ?>
        </div>

        <div class="p-4 border-t border-slate-200 dark:border-slate-800/80 bg-slate-50/50 dark:bg-slate-900/50">
            <div class="flex items-center gap-3 p-2 rounded-xl bg-slate-200/50 dark:bg-slate-800/40 border border-slate-300/50 dark:border-slate-700/50">
                <div class="w-9 h-9 rounded-lg bg-indigo-500/20 text-indigo-600 dark:text-indigo-400 flex items-center justify-center font-bold text-sm border border-indigo-500/30">
                    <?= strtoupper(substr($nama_user, 0, 2)) ?>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-xs font-semibold text-slate-900 dark:text-white truncate"><?= htmlspecialchars($nama_user) ?></p>
                    <p class="text-[10px] text-slate-500 dark:text-slate-400 font-mono truncate"><?= htmlspecialchars($nip_user) ?></p>
                </div>
                <a href="logout.php" onclick="return confirm('Yakin ingin keluar?')" class="text-slate-500 hover:text-rose-500 transition" title="Keluar">
                    <span class="material-symbols-outlined text-lg">logout</span>
                </a>
            </div>
        </div>
    </aside>

    <div class="flex-1 md:ml-64 flex flex-col min-w-0">
        <!-- TOP HEADER BAR -->
        <header class="h-16 bg-white/80 dark:bg-slate-900/80 backdrop-blur-md border-b border-slate-200 dark:border-slate-800/80 sticky top-0 z-30 px-4 md:px-8 flex items-center justify-between transition-colors duration-300">
            <div class="flex items-center gap-4">
                <button onclick="toggleSidebar()" class="md:hidden text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white p-1 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800">
                    <span class="material-symbols-outlined text-2xl">menu</span>
                </button>
                <div class="hidden sm:flex items-center gap-2 text-slate-500 dark:text-slate-400 text-xs">
                    <span class="material-symbols-outlined text-sm text-indigo-600 dark:text-indigo-400">schedule</span>
                    <span id="realtime-clock" class="font-mono text-slate-700 dark:text-slate-300">00:00:00 WIB</span>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <!-- TOGGLE SWITCH TEMA (LIGHT / DARK MODE) -->
                <button type="button" onclick="toggleTheme()" class="p-2 rounded-xl text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-800/80 transition" title="Ubah Tema Display">
                    <span id="theme-icon" class="material-symbols-outlined text-xl">dark_mode</span>
                </button>

                <!-- DROPDOWN NOTIFIKASI BEL -->
                <div class="relative">
                    <button id="notif-bell-btn" onclick="toggleNotifDropdown()" class="relative p-2 rounded-xl text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-800/80 transition">
                        <span class="material-symbols-outlined text-xl">notifications</span>
                        <span id="notif-ping" class="<?= $unread_count > 0 ? '' : 'hidden' ?> absolute top-1.5 right-1.5 w-2.5 h-2.5 bg-rose-500 rounded-full animate-ping"></span>
                        <span id="notif-badge" class="<?= $unread_count > 0 ? '' : 'hidden' ?> absolute top-1.5 right-1.5 w-2.5 h-2.5 bg-rose-500 rounded-full"></span>
                    </button>

                    <div id="notif-dropdown" class="hidden absolute right-0 mt-2 w-80 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-2xl p-4 z-50">
                        <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-3 mb-3">
                            <h3 class="text-xs font-bold text-slate-900 dark:text-white uppercase tracking-wider flex items-center gap-1.5">
                                <span class="material-symbols-outlined text-indigo-600 dark:text-indigo-400 text-sm">notifications_active</span> Notifikasi
                            </h3>
                            <span id="notif-count-badge" class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 border border-indigo-500/20">
                                <?= $unread_count ?> Baru
                            </span>
                        </div>
                        <div class="space-y-2 max-h-64 overflow-y-auto custom-scrollbar">
                            <?php if (count($notifications) > 0): ?>
                                <?php foreach ($notifications as $n): ?>
                                    <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-800 text-xs">
                                        <p class="font-semibold text-indigo-600 dark:text-indigo-300"><?= htmlspecialchars($n['judul']) ?></p>
                                        <p class="text-slate-600 dark:text-slate-400 mt-1 text-[11px] leading-relaxed"><?= htmlspecialchars($n['pesan']) ?></p>
                                        <span class="text-[10px] text-slate-400 dark:text-slate-500 font-mono mt-1 block"><?= $n['created_at'] ?></span>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p class="text-xs text-slate-400 text-center py-4">Belum ada notifikasi baru.</p>
                            <?php endif; ?>
                        </div>
                        <a href="pengajuan-cuti.php" class="block text-center text-[11px] text-indigo-600 dark:text-indigo-400 hover:underline mt-3 pt-2 border-t border-slate-100 dark:border-slate-800 font-medium">
                            Lihat Semua Kegiatan &rarr;
                        </a>
                    </div>
                </div>

                <span class="px-2.5 py-1 rounded-full text-[11px] font-bold uppercase tracking-wider <?= $role === 'admin' ? 'bg-purple-500/10 text-purple-600 dark:text-purple-400 border border-purple-500/20' : 'bg-blue-500/10 text-blue-600 dark:text-blue-400 border border-blue-500/20' ?>">
                    <?= $role ?>
                </span>

                <div class="h-4 w-[1px] bg-slate-200 dark:bg-slate-800"></div>

                <a href="logout.php" onclick="return confirm('Yakin ingin keluar?')" class="flex items-center gap-1.5 text-xs font-semibold text-rose-500 dark:text-rose-400 bg-rose-500/10 hover:bg-rose-500/20 border border-rose-500/20 px-3 py-1.5 rounded-lg transition">
                    <span class="material-symbols-outlined text-sm">power_settings_new</span>
                    <span class="hidden sm:inline">Logout</span>
                </a>
            </div>
        </header>

        <!-- FLOATING TOAST POP-UP CONTAINER -->
        <div id="toast-container" class="fixed bottom-5 right-5 z-50 flex flex-col gap-3 max-w-sm pointer-events-none"></div>

        <main class="p-4 md:p-8 flex-1">