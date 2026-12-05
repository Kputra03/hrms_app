<?php
$page_title = "Permohonan Cuti";
require_once 'includes/auth_check.php';
require_once 'config/database.php';

$user_id = $_SESSION['user_id'];
$role    = $_SESSION['role'];
$nama    = $_SESSION['nama_lengkap'];

// 1. APPROVAL BY ADMIN (Setujui / Tolak)
if ($role === 'admin' && isset($_GET['action']) && isset($_GET['id'])) {
    $c_id = intval($_GET['id']);
    $st = $_GET['action'] === 'approve' ? 'Disetujui' : 'Ditolak';
    
    // Update status cuti di database
    $stmt_up = $pdo->prepare("UPDATE cuti SET status = :st WHERE id = :id");
    $stmt_up->execute(['st' => $st, 'id' => $c_id]);

    // Ambil user_id karyawan yang mengajukan cuti
    $stmt_info = $pdo->prepare("SELECT user_id, jenis_cuti FROM cuti WHERE id = :id");
    $stmt_info->execute(['id' => $c_id]);
    $cuti_info = $stmt_info->fetch();

    if ($cuti_info) {
        $pemohon_id = $cuti_info['user_id']; // ID Karyawan Pengaju (misal: KR003)
        
        // 🔔 BUAT NOTIFIKASI KHUSUS UNTUK KARYAWAN PENGAJU SAJA (BUKAN UNTUK ADMIN)
        $stmt_notif = $pdo->prepare("INSERT INTO notifikasi (user_id, judul, pesan, tipe) VALUES (?, ?, ?, 'cuti')");
        $stmt_notif->execute([
            $pemohon_id, // Terkirim spesifik ke ID Karyawan
            "Status Pengajuan Cuti " . $st,
            "Permohonan " . $cuti_info['jenis_cuti'] . " Anda telah " . strtolower($st) . " oleh Admin HR."
        ]);
    }

    header("Location: pengajuan-cuti.php");
    exit;
}

// 2. PENGAJUAN BARU BY KARYAWAN
if ($role === 'karyawan' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $jenis = $_POST['jenis_cuti']; 
    $m     = $_POST['tanggal_mulai']; 
    $s     = $_POST['tanggal_selesai']; 
    $a     = $_POST['alasan'];

    // Simpan data cuti
    $stmt_ins = $pdo->prepare("INSERT INTO cuti (user_id, jenis_cuti, tanggal_mulai, tanggal_selesai, alasan) VALUES (?, ?, ?, ?, ?)");
    $stmt_ins->execute([$user_id, $jenis, $m, $s, $a]);

    // 🔔 OTOMATIS BUAT NOTIFIKASI MASUK KHUSUS UNTUK ADMIN HR (user_id = NULL)
    $stmt_notif_admin = $pdo->prepare("INSERT INTO notifikasi (user_id, judul, pesan, tipe) VALUES (NULL, ?, ?, 'cuti')");
    $stmt_notif_admin->execute([
        "Pengajuan Cuti Baru",
        "$nama mengajukan " . $jenis . " dari $m s/d $s."
    ]);

    header("Location: pengajuan-cuti.php");
    exit;
}

// Fetch list data cuti
if ($role === 'admin') {
    $stmt_list = $pdo->query("SELECT cuti.*, users.nama_lengkap, users.nip FROM cuti JOIN users ON cuti.user_id = users.id ORDER BY id DESC");
} else {
    $stmt_list = $pdo->prepare("SELECT * FROM cuti WHERE user_id = :uid ORDER BY id DESC");
    $stmt_list->execute(['uid' => $user_id]);
}
$cuti_list = $stmt_list->fetchAll();

require_once 'includes/header.php';
?>

<div class="max-w-7xl mx-auto space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-white tracking-tight">Persetujuan & Permohonan Cuti</h1>
            <p class="text-xs text-slate-400 mt-1">Kelola permohonan ijin ketidakhadiran kerja karyawan secara otomatis.</p>
        </div>
    </div>

    <?php if ($role === 'karyawan'): ?>
        <div class="bg-slate-900/60 backdrop-blur-xl p-6 rounded-2xl border border-slate-800/80 shadow-sm transition hover:border-slate-700">
            <h2 class="text-sm font-bold text-white mb-4">Form Permohonan Cuti Baru</h2>
            <form method="POST" action="" class="space-y-4 text-xs">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-slate-400 mb-1">Jenis Cuti</label>
                        <select name="jenis_cuti" class="w-full bg-slate-950 border border-slate-800 rounded-xl p-2.5 text-white focus:outline-none focus:border-indigo-500">
                            <option value="Cuti Tahunan">Cuti Tahunan</option>
                            <option value="Cuti Sakit">Cuti Sakit</option>
                            <option value="Cuti Alasan Penting">Cuti Alasan Penting</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-slate-400 mb-1">Tanggal Mulai</label>
                        <input type="date" name="tanggal_mulai" required class="w-full bg-slate-950 border border-slate-800 rounded-xl p-2.5 text-white focus:outline-none focus:border-indigo-500">
                    </div>
                    <div>
                        <label class="block text-slate-400 mb-1">Tanggal Selesai</label>
                        <input type="date" name="tanggal_selesai" required class="w-full bg-slate-950 border border-slate-800 rounded-xl p-2.5 text-white focus:outline-none focus:border-indigo-500">
                    </div>
                </div>
                <div>
                    <label class="block text-slate-400 mb-1">Alasan Pengajuan</label>
                    <textarea name="alasan" rows="2" required class="w-full bg-slate-950 border border-slate-800 rounded-xl p-2.5 text-white focus:outline-none focus:border-indigo-500" placeholder="Tuliskan alasan pengajuan cuti..."></textarea>
                </div>
                <button type="submit" class="bg-indigo-600 hover:bg-indigo-500 text-white font-semibold px-5 py-2.5 rounded-xl shadow-lg shadow-indigo-600/20 transition hover:scale-105">
                    Kirim Permohonan
                </button>
            </form>
        </div>
    <?php endif; ?>

    <div class="bg-slate-900/60 backdrop-blur-xl rounded-2xl border border-slate-800/80 overflow-hidden shadow-sm">
        <table class="w-full text-left text-xs text-slate-300">
            <thead class="bg-slate-950/60 text-slate-400 uppercase font-bold tracking-wider border-b border-slate-800/80">
                <tr>
                    <?php if ($role === 'admin'): ?><th class="px-6 py-3.5">Pegawai</th><?php endif; ?>
                    <th class="px-6 py-3.5">Jenis Cuti</th>
                    <th class="px-6 py-3.5">Periode</th>
                    <th class="px-6 py-3.5">Alasan</th>
                    <th class="px-6 py-3.5">Status</th>
                    <?php if ($role === 'admin'): ?><th class="px-6 py-3.5 text-center">Aksi</th><?php endif; ?>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-800/60">
                <?php if (count($cuti_list) > 0): ?>
                    <?php foreach ($cuti_list as $c): ?>
                        <tr class="hover:bg-slate-800/30 transition">
                            <?php if ($role === 'admin'): ?><td class="px-6 py-4 font-semibold text-white"><?= htmlspecialchars($c['nama_lengkap']) ?></td><?php endif; ?>
                            <td class="px-6 py-4 font-medium text-slate-200"><?= htmlspecialchars($c['jenis_cuti']) ?></td>
                            <td class="px-6 py-4 font-mono text-slate-400"><?= $c['tanggal_mulai'] ?> s/d <?= $c['tanggal_selesai'] ?></td>
                            <td class="px-6 py-4 text-slate-400"><?= htmlspecialchars($c['alasan']) ?></td>
                            <td class="px-6 py-4">
                                <?php
                                    $badge = 'bg-amber-500/10 text-amber-400 border-amber-500/20';
                                    if ($c['status'] === 'Disetujui') $badge = 'bg-emerald-500/10 text-emerald-400 border-emerald-500/20';
                                    if ($c['status'] === 'Ditolak') $badge = 'bg-rose-500/10 text-rose-400 border-rose-500/20';
                                ?>
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase border <?= $badge ?>"><?= $c['status'] ?></span>
                            </td>
                            <?php if ($role === 'admin'): ?>
                                <td class="px-6 py-4 text-center space-x-2">
                                    <?php if ($c['status'] === 'Pending'): ?>
                                        <a href="pengajuan-cuti.php?action=approve&id=<?= $c['id'] ?>" class="text-emerald-400 hover:underline">Setujui</a>
                                        <a href="pengajuan-cuti.php?action=reject&id=<?= $c['id'] ?>" class="text-rose-400 hover:underline">Tolak</a>
                                    <?php else: ?>
                                        <span class="text-slate-600">-</span>
                                    <?php endif; ?>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="<?= $role === 'admin' ? 6 : 5 ?>" class="px-6 py-8 text-center text-slate-500">Belum ada data pengajuan cuti.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>    