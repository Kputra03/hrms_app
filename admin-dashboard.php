<?php
$page_title = "Admin Dashboard Analytics";
require_once 'includes/auth_check.php';
check_role('admin');
require_once 'config/database.php';

$today = date('Y-m-d');

// 1. FETCH METRICS UTAMA
$total_karyawan     =$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'karyawan'")->fetchColumn();
$total_hadir_today  =$pdo->query("SELECT COUNT(*) FROM kehadiran WHERE tanggal = '$today' AND status = 'Hadir'")->fetchColumn();
$total_cuti_pending =$pdo->query("SELECT COUNT(*) FROM cuti WHERE status = 'Pending'")->fetchColumn();

// 2. QUERY REAL: Tren Kehadiran 7 Hari Terakhir
$labels_mingguan = [];$data_hadir_mingguan = [];

for ($i = 6; $i >= 0; $i--) {
    $tgl_scan  = date('Y-m-d', strtotime("-$i days"));
    $nama_hari = date('d M', strtotime($tgl_scan));
    
    $stmt_scan =$pdo->prepare("SELECT COUNT(*) FROM kehadiran WHERE tanggal = :tgl AND status = 'Hadir'");
    $stmt_scan->execute(['tgl' =>$tgl_scan]);
    $count =$stmt_scan->fetchColumn();

    $labels_mingguan[]     =$nama_hari;
    $data_hadir_mingguan[] = intval($count);
}

// 3. QUERY REAL: Distribusi Karyawan per Departemen (Gunakan IFNULL/NULLIF agar tidak error saat NULL)
$stmt_dept =$pdo->query("SELECT IFNULL(NULLIF(departemen, ''), 'Belum Diatur') AS dept, COUNT(*) AS total FROM users WHERE role = 'karyawan' GROUP BY dept");
$dept_rows = $stmt_dept ? $stmt_dept->fetchAll() : [];

$labels_dept = [];$data_dept   = [];

foreach ($dept_rows as$row) {
    $labels_dept[] =$row['dept'];
    $data_dept[]   = intval($row['total']);
}

// Fallback jika tidak ada data departemen
if (empty($labels_dept)) {
    $labels_dept = ['Belum Ada Karyawan'];$data_dept   = [1];
}

// 4. FETCH 5 PENGAJUAN CUTI TERBARU
$stmt_cuti_latest =$pdo->query("SELECT cuti.*, users.nama_lengkap, users.nip FROM cuti JOIN users ON cuti.user_id = users.id ORDER BY cuti.id DESC LIMIT 5");
$cuti_latest = $stmt_cuti_latest ? $stmt_cuti_latest->fetchAll() : [];

require_once 'includes/header.php';
?>

<!-- LIBRARY CHART.JS CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<div class="max-w-7xl mx-auto space-y-8">
    <!-- Header Page -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900 dark:text-white tracking-tight flex items-center gap-2">
                <span class="material-symbols-outlined text-indigo-600 dark:text-indigo-400 text-3xl">analytics</span>
                Executive HR Analytics
            </h1>
            <p class="text-slate-500 dark:text-slate-400 text-xs mt-1">Metrik dan statistik real-time terkoneksi langsung dengan database <code class="text-indigo-600 dark:text-indigo-400 font-mono">hrms_db</code>.</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="form-pegawai.php" class="flex items-center gap-2 bg-indigo-600 hover:bg-indigo-500 text-white font-semibold text-xs px-4 py-2.5 rounded-xl shadow-lg shadow-indigo-600/25 transition">
                <span class="material-symbols-outlined text-base">person_add</span>
                <span>Tambah Pegawai</span>
            </a>
        </div>
    </div>

    <!-- CARDS STATISTIK UTAMA -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
        <div class="bg-white dark:bg-slate-900/60 backdrop-blur-xl p-6 rounded-2xl border border-slate-200 dark:border-slate-800/80 flex items-center justify-between shadow-sm transition-colors duration-300">
            <div>
                <p class="text-slate-500 dark:text-slate-400 text-[11px] font-bold uppercase tracking-wider">Total Karyawan</p>
                <h3 id="stat-total-karyawan" class="text-3xl font-extrabold text-slate-900 dark:text-white mt-2"><?= $total_karyawan ?> <span class="text-xs font-normal text-slate-500 dark:text-slate-400">Orang</span></h3>
                <span class="inline-flex items-center gap-1 text-[11px] text-emerald-600 dark:text-emerald-400 mt-2 font-medium">
                    <span class="material-symbols-outlined text-xs">check_circle</span> Terdaftar di Sistem
                </span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-indigo-500/10 border border-indigo-500/20 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-2xl">group</span>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-900/60 backdrop-blur-xl p-6 rounded-2xl border border-slate-200 dark:border-slate-800/80 flex items-center justify-between shadow-sm transition-colors duration-300">
            <div>
                <p class="text-slate-500 dark:text-slate-400 text-[11px] font-bold uppercase tracking-wider">Hadir Hari Ini</p>
                <h3 id="stat-total-hadir" class="text-3xl font-extrabold text-emerald-600 dark:text-emerald-400 mt-2"><?= $total_hadir_today ?> <span class="text-xs font-normal text-slate-500 dark:text-slate-400">Presensi</span></h3>
                <span class="inline-flex items-center gap-1 text-[11px] text-slate-500 dark:text-slate-400 mt-2 font-medium">
                    Tanggal: <b class="font-mono text-slate-700 dark:text-slate-300"><?= date('d M Y') ?></b>
                </span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-2xl">fact_check</span>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-900/60 backdrop-blur-xl p-6 rounded-2xl border border-slate-200 dark:border-slate-800/80 flex items-center justify-between shadow-sm transition-colors duration-300">
            <div>
                <p class="text-slate-500 dark:text-slate-400 text-[11px] font-bold uppercase tracking-wider">Pengajuan Cuti Pending</p>
                <h3 id="stat-cuti-pending" class="text-3xl font-extrabold text-amber-600 dark:text-amber-400 mt-2"><?= $total_cuti_pending ?> <span class="text-xs font-normal text-slate-500 dark:text-slate-400">Berkas</span></h3>
                <a href="pengajuan-cuti.php" class="inline-flex items-center gap-1 text-[11px] text-indigo-600 dark:text-indigo-400 hover:underline mt-2 font-medium">
                    Tinjau Cuti Sekarang &rarr;
                </a>
            </div>
            <div class="w-12 h-12 rounded-xl bg-amber-500/10 border border-amber-500/20 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-2xl">pending_actions</span>
            </div>
        </div>
    </div>

    <!-- SEKSI GRAFIK & DIAGRAM REAL (CHART.JS) -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Line Chart: Tren Kehadiran Real 7 Hari -->
        <div class="lg:col-span-2 bg-white dark:bg-slate-900/60 backdrop-blur-xl p-6 rounded-2xl border border-slate-200 dark:border-slate-800/80 shadow-sm flex flex-col justify-between transition-colors duration-300">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="text-base font-bold text-slate-900 dark:text-white flex items-center gap-2">
                        <span class="material-symbols-outlined text-indigo-600 dark:text-indigo-400 text-lg">show_chart</span>
                        Tren Kehadiran (7 Hari Terakhir)
                    </h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Statistik jumlah karyawan hadir per hari.</p>
                </div>
                <span class="px-2.5 py-1 rounded-lg bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 border border-indigo-500/20 text-[10px] font-mono font-bold uppercase tracking-wider">DATABASE SYNC</span>
            </div>
            <div class="relative w-full h-72">
                <canvas id="attendanceLineChart"></canvas>
            </div>
        </div>

        <!-- Donut Chart: Distribusi Departemen Real -->
        <div class="bg-white dark:bg-slate-900/60 backdrop-blur-xl p-6 rounded-2xl border border-slate-200 dark:border-slate-800/80 shadow-sm flex flex-col justify-between transition-colors duration-300">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="text-base font-bold text-slate-900 dark:text-white flex items-center gap-2">
                        <span class="material-symbols-outlined text-indigo-600 dark:text-indigo-400 text-lg">pie_chart</span>
                        Distribusi Departemen
                    </h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Proporsi karyawan per divisi.</p>
                </div>
            </div>
            <div class="relative w-full h-72 flex items-center justify-center">
                <canvas id="departmentDonutChart"></canvas>
            </div>
        </div>
    </div>

    <!-- SEKSI RINGKASAN PENGAJUAN CUTI TERBARU -->
    <div class="bg-white dark:bg-slate-900/60 backdrop-blur-xl rounded-2xl border border-slate-200 dark:border-slate-800/80 overflow-hidden shadow-sm transition-colors duration-300">
        <div class="p-5 border-b border-slate-200 dark:border-slate-800/80 flex items-center justify-between">
            <div>
                <h2 class="text-base font-bold text-slate-900 dark:text-white flex items-center gap-2">
                    <span class="material-symbols-outlined text-indigo-600 dark:text-indigo-400">event_note</span>
                    Pengajuan Cuti Terbaru
                </h2>
                <p class="text-slate-500 dark:text-slate-400 text-xs mt-0.5">5 permohonan terakhir yang perlu ditinjau oleh HR Admin.</p>
            </div>
            <a href="pengajuan-cuti.php" class="text-xs font-semibold text-indigo-600 dark:text-indigo-400 hover:underline">Lihat Semua Cuti &rarr;</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-700 dark:text-slate-300">
                <thead class="bg-slate-50 dark:bg-slate-950/60 text-slate-500 dark:text-slate-400 uppercase font-bold tracking-wider border-b border-slate-200 dark:border-slate-800/80">
                    <tr>
                        <th class="px-6 py-3.5">Pegawai</th>
                        <th class="px-6 py-3.5">Jenis Cuti</th>
                        <th class="px-6 py-3.5">Periode</th>
                        <th class="px-6 py-3.5">Status</th>
                        <th class="px-6 py-3.5 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody id="table-cuti-body" class="divide-y divide-slate-100 dark:divide-slate-800/60">
                    <?php if (count($cuti_latest) > 0): ?>
                        <?php foreach ($cuti_latest as$c): ?>
                            <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/30 transition">
                                <td class="px-6 py-4">
                                    <div class="font-semibold text-slate-900 dark:text-white"><?= htmlspecialchars($c['nama_lengkap']) ?></div>
                                    <div class="text-[11px] text-slate-400 dark:text-slate-500 font-mono"><?= htmlspecialchars($c['nip']) ?></div>
                                </td>
                                <td class="px-6 py-4 font-medium text-slate-800 dark:text-slate-200"><?= htmlspecialchars($c['jenis_cuti']) ?></td>
                                <td class="px-6 py-4 font-mono text-slate-500 dark:text-slate-400"><?= $c['tanggal_mulai'] ?> s/d <?=$c['tanggal_selesai'] ?></td>
                                <td class="px-6 py-4">
                                    <?php
                                        $badge = 'bg-amber-500/10 text-amber-600 dark:text-amber-400 border-amber-500/20';
                                        if ($c['status'] === 'Disetujui')$badge = 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/20';
                                        if ($c['status'] === 'Ditolak')$badge = 'bg-rose-500/10 text-rose-600 dark:text-rose-400 border-rose-500/20';
                                    ?>
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold border <?= $badge ?>">
                                        <?= $c['status'] ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <a href="pengajuan-cuti.php" class="text-xs font-semibold text-indigo-600 dark:text-indigo-400 hover:underline">Tinjau</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="5" class="px-6 py-8 text-center text-slate-400 dark:text-slate-500">Belum ada pengajuan cuti yang tercatat.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- SCRIPT RENDER CHART.JS DENGAN DATA REAL -->
<script>
    document.addEventListener("DOMContentLoaded", function () {
        const lineLabels  = <?= json_encode($labels_mingguan) ?>;
        const lineData    = <?= json_encode($data_hadir_mingguan) ?>;
        const donutLabels = <?= json_encode($labels_dept) ?>;
        const donutData   = <?= json_encode($data_dept) ?>;

        const isDark    = document.documentElement.classList.contains('dark');
        const gridColor = isDark ? 'rgba(255,255,255,0.05)' : 'rgba(0,0,0,0.05)';
        const textColor = isDark ? '#94a3b8' : '#64748b';

        // 1. Line Chart (Tren Kehadiran)
        const elLine = document.getElementById('attendanceLineChart');
        if (elLine) {
            new Chart(elLine.getContext('2d'), {
                type: 'line',
                data: {
                    labels: lineLabels,
                    datasets: [{
                        label: 'Jumlah Karyawan Hadir',
                        data: lineData,
                        borderColor: '#6366f1',
                        backgroundColor: 'rgba(99, 102, 241, 0.15)',
                        borderWidth: 3,
                        fill: true,
                        tension: 0.35,
                        pointBackgroundColor: '#818cf8',
                        pointRadius: 4,
                        pointHoverRadius: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        x: { grid: { color: gridColor }, ticks: { color: textColor, font: { size: 10 } } },
                        y: { 
                            grid: { color: gridColor }, 
                            ticks: { color: textColor, font: { size: 10 }, stepSize: 1 },
                            beginAtZero: true 
                        }
                    }
                }
            });
        }

        // 2. Donut Chart (Distribusi Departemen)
        const elDonut = document.getElementById('departmentDonutChart');
        if (elDonut) {
            new Chart(elDonut.getContext('2d'), {
                type: 'doughnut',
                data: {
                    labels: donutLabels,
                    datasets: [{
                        data: donutData,
                        backgroundColor: ['#6366f1', '#10b981', '#f59e0b', '#ec4899', '#8b5cf6', '#06b6d4'],
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: { color: textColor, font: { size: 11 }, padding: 15 }
                        }
                    },
                    cutout: '68%'
                }
            });
        }
    });
</script>

<!-- SCRIPT AUTO-SYNC REAL-TIME (POLLING SEETIAP 3 DETIK) -->
<script>
    let lastHadirCount = null;
    let lastCutiCount = null;

    function checkLiveUpdates() {
        fetch('ajax-check-updates.php')
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    // Update Counter Statistik
                    const hadirElem = document.getElementById('stat-total-hadir');
                    const cutiElem = document.getElementById('stat-cuti-pending');

                    if (hadirElem) hadirElem.innerHTML = `${data.total_hadir} <span class="text-xs font-normal text-slate-500 dark:text-slate-400">Presensi</span>`;
                    if (cutiElem) cutiElem.innerHTML = `${data.total_cuti_pending} <span class="text-xs font-normal text-slate-500 dark:text-slate-400">Berkas</span>`;

                    // Notifikasi Toast
                    if (lastHadirCount !== null && data.total_hadir > lastHadirCount) {
                        showToast('Presensi Baru!', 'Karyawan baru saja melakukan absen.', 'emerald');
                    }
                    if (lastCutiCount !== null && data.total_cuti_pending > lastCutiCount) {
                        showToast('Pengajuan Cuti Baru!', 'Ada permohonan cuti baru yang masuk.', 'amber');
                    }

                    lastHadirCount = data.total_hadir;
                    lastCutiCount = data.total_cuti_pending;

                    // Update Tabel Cuti Terbaru
                    const cutiTableBody = document.getElementById('table-cuti-body');
                    if (cutiTableBody && data.cuti_latest.length > 0) {
                        let html = '';
                        data.cuti_latest.forEach(c => {
                            let badgeClass = 'bg-amber-500/10 text-amber-600 dark:text-amber-400 border-amber-500/20';
                            if (c.status === 'Disetujui') badgeClass = 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/20';
                            if (c.status === 'Ditolak') badgeClass = 'bg-rose-500/10 text-rose-600 dark:text-rose-400 border-rose-500/20';

                            html += `
                                <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/30 transition">
                                    <td class="px-6 py-4">
                                        <div class="font-semibold text-slate-900 dark:text-white">${escapeHtml(c.nama_lengkap)}</div>
                                        <div class="text-[11px] text-slate-400 dark:text-slate-500 font-mono">${escapeHtml(c.nip)}</div>
                                    </td>
                                    <td class="px-6 py-4 font-medium text-slate-800 dark:text-slate-200">${escapeHtml(c.jenis_cuti)}</td>
                                    <td class="px-6 py-4 font-mono text-slate-500 dark:text-slate-400">${c.tanggal_mulai} s/d ${c.tanggal_selesai}</td>
                                    <td class="px-6 py-4">
                                        <span class="px-2.5 py-1 rounded-full text-[10px] font-bold border ${badgeClass}">
                                            ${c.status}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        <a href="pengajuan-cuti.php" class="text-xs font-semibold text-indigo-600 dark:text-indigo-400 hover:underline">Tinjau</a>
                                    </td>
                                </tr>
                            `;
                        });
                        cutiTableBody.innerHTML = html;
                    }
                }
            })
            .catch(err => console.error("Auto-sync error:", err));
    }

    function escapeHtml(text) {
        return text ? text.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;") : '';
    }

    function showToast(title, message, color) {
        const toast = document.createElement('div');
        toast.className = `fixed bottom-5 right-5 z-50 p-4 rounded-2xl bg-white dark:bg-slate-900 border border-${color}-500/30 shadow-2xl flex items-center gap-3 animate-bounce`;
        toast.innerHTML = `
            <div class="w-3 h-3 rounded-full bg-${color}-500 animate-ping"></div>
            <div>
                <p class="text-xs font-bold text-slate-900 dark:text-white">${title}</p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">${message}</p>
            </div>
        `;
        document.body.appendChild(toast);
        setTimeout(() => toast.remove(), 4000);
    }

    setInterval(checkLiveUpdates, 3000);
</script>

<?php require_once 'includes/footer.php'; ?>