<?php
$page_title = "Laporan Audit & Analytics";
require_once 'includes/auth_check.php';
check_role('admin');
require_once 'config/database.php';

// 1. Fetch Metrics & Statistik Utama
$total_karyawan = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'karyawan'")->fetchColumn();

$today = date('Y-m-d');
$total_hadir = $pdo->query("SELECT COUNT(*) FROM kehadiran WHERE tanggal = '$today' AND status = 'Hadir'")->fetchColumn();
$total_izin  = $pdo->query("SELECT COUNT(*) FROM kehadiran WHERE tanggal = '$today' AND status = 'Izin'")->fetchColumn();
$total_sakit = $pdo->query("SELECT COUNT(*) FROM kehadiran WHERE tanggal = '$today' AND status = 'Sakit'")->fetchColumn();

$bulan_ini = date('Y-m');
$stmt_cuti_bln = $pdo->prepare("SELECT COUNT(*) FROM cuti WHERE status = 'Disetujui' AND DATE_FORMAT(created_at, '%Y-%m') = :bln");
$stmt_cuti_bln->execute(['bln' => $bulan_ini]);
$cuti_approved = $stmt_cuti_bln->fetchColumn();

// 2. Fetch Log Aktivitas Audit Kepegawaian Terbaru
$stmt_audit = $pdo->query("
    SELECT 'Presensi' as tipe, users.nama_lengkap, users.nip, kehadiran.tanggal as tgl, kehadiran.status, kehadiran.jam_masuk as detail 
    FROM kehadiran 
    JOIN users ON kehadiran.user_id = users.id 
    UNION 
    SELECT 'Pengajuan Cuti' as tipe, users.nama_lengkap, users.nip, cuti.created_at as tgl, cuti.status, cuti.jenis_cuti as detail 
    FROM cuti 
    JOIN users ON cuti.user_id = users.id 
    ORDER BY tgl DESC LIMIT 10
");
$audit_logs = $stmt_audit->fetchAll();

require_once 'includes/header.php';
?>

<div class="max-w-7xl mx-auto space-y-8">
    <!-- Header Page & Action -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-800/80 pb-5">
        <div>
            <h1 class="text-2xl font-bold text-white tracking-tight flex items-center gap-2">
                <span class="material-symbols-outlined text-indigo-400 text-3xl">analytics</span>
                Laporan Audit & Analytics HR
            </h1>
            <p class="text-slate-400 text-xs mt-1">Rekapitulasi performa kepegawaian, audit presensi, dan statistik perizinan SDM.</p>
        </div>
        <div class="flex items-center gap-3">
            <button onclick="window.print()" class="flex items-center gap-2 bg-indigo-600 hover:bg-indigo-500 text-white font-semibold text-xs px-4 py-2.5 rounded-xl shadow-lg shadow-indigo-600/20 transition">
                <span class="material-symbols-outlined text-base">print</span>
                <span>Cetak Laporan Audit</span>
            </button>
        </div>
    </div>

    <!-- METRICS EXECUTIVE SUMMARY CARDS -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        <!-- Card 1 -->
        <div class="bg-slate-900/60 backdrop-blur-xl p-5 rounded-2xl border border-slate-800/80">
            <div class="flex items-center justify-between">
                <span class="text-slate-400 text-[11px] font-bold uppercase tracking-wider">Total Personel</span>
                <div class="w-8 h-8 rounded-lg bg-blue-500/10 text-blue-400 flex items-center justify-center">
                    <span class="material-symbols-outlined text-lg">groups</span>
                </div>
            </div>
            <h3 class="text-2xl font-extrabold text-white mt-3"><?= $total_karyawan ?> <span class="text-xs text-slate-400 font-normal">Orang</span></h3>
            <p class="text-[11px] text-emerald-400 mt-2 font-medium flex items-center gap-1">
                <span class="material-symbols-outlined text-xs">check_circle</span> Karyawan Aktif
            </p>
        </div>

        <!-- Card 2 -->
        <div class="bg-slate-900/60 backdrop-blur-xl p-5 rounded-2xl border border-slate-800/80">
            <div class="flex items-center justify-between">
                <span class="text-slate-400 text-[11px] font-bold uppercase tracking-wider">Hadir Hari Ini</span>
                <div class="w-8 h-8 rounded-lg bg-emerald-500/10 text-emerald-400 flex items-center justify-center">
                    <span class="material-symbols-outlined text-lg">how_to_reg</span>
                </div>
            </div>
            <h3 class="text-2xl font-extrabold text-emerald-400 mt-3"><?= $total_hadir ?> <span class="text-xs text-slate-400 font-normal">Sesi</span></h3>
            <p class="text-[11px] text-slate-400 mt-2">
                Tercatat pada <?= date('d M Y') ?>
            </p>
        </div>

        <!-- Card 3 -->
        <div class="bg-slate-900/60 backdrop-blur-xl p-5 rounded-2xl border border-slate-800/80">
            <div class="flex items-center justify-between">
                <span class="text-slate-400 text-[11px] font-bold uppercase tracking-wider">Izin & Sakit</span>
                <div class="w-8 h-8 rounded-lg bg-amber-500/10 text-amber-400 flex items-center justify-center">
                    <span class="material-symbols-outlined text-lg">medical_services</span>
                </div>
            </div>
            <h3 class="text-2xl font-extrabold text-amber-400 mt-3"><?= ($total_izin + $total_sakit) ?> <span class="text-xs text-slate-400 font-normal">Karyawan</span></h3>
            <p class="text-[11px] text-slate-400 mt-2">
                Izin: <?= $total_izin ?> | Sakit: <?= $total_sakit ?>
            </p>
        </div>

        <!-- Card 4 -->
        <div class="bg-slate-900/60 backdrop-blur-xl p-5 rounded-2xl border border-slate-800/80">
            <div class="flex items-center justify-between">
                <span class="text-slate-400 text-[11px] font-bold uppercase tracking-wider">Cuti Disetujui</span>
                <div class="w-8 h-8 rounded-lg bg-purple-500/10 text-purple-400 flex items-center justify-center">
                    <span class="material-symbols-outlined text-lg">event_available</span>
                </div>
            </div>
            <h3 class="text-2xl font-extrabold text-purple-400 mt-3"><?= $cuti_approved ?> <span class="text-xs text-slate-400 font-normal">Pengajuan</span></h3>
            <p class="text-[11px] text-slate-400 mt-2">
                Periode Bulan <?= date('F Y') ?>
            </p>
        </div>
    </div>

    <!-- SEKSI CHART & ANALYTICS VISUAL -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Diagram Batang Grafik Presensi (Bar Chart) -->
        <div class="lg:col-span-2 bg-slate-900/60 backdrop-blur-xl p-6 rounded-2xl border border-slate-800/80">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="text-base font-bold text-white">Analisis Kehadiran Bulanan</h2>
                    <p class="text-xs text-slate-400">Perbandingan rasio presensi per minggu.</p>
                </div>
                <span class="px-2.5 py-1 rounded-lg bg-slate-800 text-slate-300 text-xs font-mono">Bulan Ini</span>
            </div>
            <div class="h-64">
                <canvas id="auditBarChart"></canvas>
            </div>
        </div>

        <!-- Diagram Lingkaran Status Cuti (Pie Chart) -->
        <div class="bg-slate-900/60 backdrop-blur-xl p-6 rounded-2xl border border-slate-800/80">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="text-base font-bold text-white">Distribusi Perizinan</h2>
                    <p class="text-xs text-slate-400">Rasio status permohonan cuti.</p>
                </div>
            </div>
            <div class="h-64 flex items-center justify-center">
                <canvas id="auditPieChart"></canvas>
            </div>
        </div>
    </div>

    <!-- AUDIT LOG ACTIVITY TABLE -->
    <div class="bg-slate-900/60 backdrop-blur-xl rounded-2xl border border-slate-800/80 overflow-hidden shadow-sm">
        <div class="p-5 border-b border-slate-800/80 flex items-center justify-between">
            <div>
                <h2 class="text-base font-bold text-white">Audit Log Transaksi SDM</h2>
                <p class="text-slate-400 text-xs mt-0.5">Catatan riwayat aktivitas presensi dan pengajuan cuti secara terpusat.</p>
            </div>
            <span class="px-3 py-1 rounded-full text-[11px] font-bold bg-indigo-500/10 text-indigo-400 border border-indigo-500/20">System Audited</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-300">
                <thead class="bg-slate-950/60 text-slate-400 uppercase font-bold tracking-wider border-b border-slate-800/80">
                    <tr>
                        <th class="px-6 py-3.5">Karyawan</th>
                        <th class="px-6 py-3.5">Jenis Transaksi</th>
                        <th class="px-6 py-3.5">Detail Info</th>
                        <th class="px-6 py-3.5">Waktu / Tanggal</th>
                        <th class="px-6 py-3.5 text-center">Status Audit</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60">
                    <?php if (count($audit_logs) > 0): ?>
                        <?php foreach ($audit_logs as $log): ?>
                            <tr class="hover:bg-slate-800/30 transition">
                                <td class="px-6 py-4">
                                    <div class="font-semibold text-white"><?= htmlspecialchars($log['nama_lengkap']) ?></div>
                                    <div class="text-[11px] text-slate-500 font-mono"><?= htmlspecialchars($log['nip']) ?></div>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="font-medium text-slate-200"><?= $log['tipe'] ?></span>
                                </td>
                                <td class="px-6 py-4 text-slate-400 font-mono"><?= htmlspecialchars($log['detail'] ?? '-') ?></td>
                                <td class="px-6 py-4 font-mono text-slate-400"><?= $log['tgl'] ?></td>
                                <td class="px-6 py-4 text-center">
                                    <?php
                                        $badge = 'bg-blue-500/10 text-blue-400 border-blue-500/20';
                                        if ($log['status'] === 'Disetujui' || $log['status'] === 'Hadir') $badge = 'bg-emerald-500/10 text-emerald-400 border-emerald-500/20';
                                        if ($log['status'] === 'Ditolak' || $log['status'] === 'Alpha') $badge = 'bg-rose-500/10 text-rose-400 border-rose-500/20';
                                        if ($log['status'] === 'Pending') $badge = 'bg-amber-500/10 text-amber-400 border-amber-500/20';
                                    ?>
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase border <?= $badge ?>">
                                        <?= $log['status'] ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="px-6 py-8 text-center text-slate-500">Belum ada riwayat audit log.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- SCRIPT RENDERING CHART.JS UNTUK LAPORAN -->
<script>
    document.addEventListener("DOMContentLoaded", function () {
        // 1. Bar Chart (Kehadiran Bulanan)
        const ctxBar = document.getElementById('auditBarChart').getContext('2d');
        new Chart(ctxBar, {
            type: 'bar',
            data: {
                labels: ['Minggu 1', 'Minggu 2', 'Minggu 3', 'Minggu 4'],
                datasets: [
                    {
                        label: 'Hadir',
                        data: [85, 90, 88, 92],
                        backgroundColor: '#10b981',
                        borderRadius: 6
                    },
                    {
                        label: 'Izin/Sakit',
                        data: [10, 6, 8, 5],
                        backgroundColor: '#f59e0b',
                        borderRadius: 6
                    },
                    {
                        label: 'Alpha',
                        data: [5, 4, 4, 3],
                        backgroundColor: '#f43f5e',
                        borderRadius: 6
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { labels: { color: '#94a3b8', font: { size: 11 } } }
                },
                scales: {
                    x: { grid: { color: 'rgba(255,255,255,0.05)' }, ticks: { color: '#94a3b8' } },
                    y: { grid: { color: 'rgba(255,255,255,0.05)' }, ticks: { color: '#94a3b8' } }
                }
            }
        });

        // 2. Pie Chart (Distribusi Perizinan Cuti)
        const ctxPie = document.getElementById('auditPieChart').getContext('2d');
        new Chart(ctxPie, {
            type: 'pie',
            data: {
                labels: ['Disetujui', 'Pending', 'Ditolak'],
                datasets: [{
                    data: [<?= $cuti_approved ?>, 3, 1],
                    backgroundColor: ['#10b981', '#f59e0b', '#f43f5e'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom', labels: { color: '#94a3b8', font: { size: 11 } } }
                }
            }
        });
    });
</script>

<?php require_once 'includes/footer.php'; ?>