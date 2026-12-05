<?php
$page_title = "Data Pegawai";
require_once 'includes/auth_check.php';
check_role('admin');
require_once 'config/database.php';

// 1. Fitur Hapus Pegawai
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $id_del = intval($_GET['id']);
    if ($id_del !== $_SESSION['user_id']) {
        $stmt_del = $pdo->prepare("DELETE FROM users WHERE id = :id");
        $stmt_del->execute(['id' => $id_del]);
        header("Location: data-pegawai.php");
        exit;
    }
}

// 2. Fitur Pencarian Data Pegawai
$search = $_GET['search'] ?? '';
if (!empty($search)) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE (nama_lengkap LIKE :q OR nip LIKE :q OR email LIKE :q OR departemen LIKE :q) ORDER BY id DESC");
    $stmt->execute(['q' => "%$search%"]);
} else {
    $stmt = $pdo->query("SELECT * FROM users ORDER BY id DESC");
}
$pegawai_list = $stmt->fetchAll();

require_once 'includes/header.php';
?>

<div class="max-w-7xl mx-auto space-y-6">
    <div class="flex flex-col md:flex-row justify-between md:items-center gap-4">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900 dark:text-white tracking-tight flex items-center gap-2">
                <span class="material-symbols-outlined text-indigo-600 dark:text-indigo-400">group</span>
                Direktori Data Pegawai
            </h1>
            <p class="text-slate-500 dark:text-slate-400 text-xs mt-1">Kelola biodata, departemen, dan hak akses seluruh akun karyawan terdaftar.</p>
        </div>
        <a href="form-pegawai.php" class="bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-semibold px-4 py-2.5 rounded-xl transition flex items-center gap-2 shadow-lg shadow-indigo-600/20 w-fit">
            <span class="material-symbols-outlined text-base">person_add</span>
            <span>Tambah Pegawai Baru</span>
        </a>
    </div>

    <!-- FILTER & SEARCH BAR -->
    <form method="GET" action="" class="flex gap-3">
        <div class="relative flex-1 max-w-md">
            <span class="material-symbols-outlined absolute left-3.5 top-2.5 text-slate-400 text-lg">search</span>
            <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Cari NIP, nama, email, atau departemen..." class="w-full bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl pl-10 pr-4 py-2.5 text-xs text-slate-800 dark:text-slate-100 focus:outline-none focus:border-indigo-500 transition-colors">
        </div>
        <button type="submit" class="bg-slate-800 hover:bg-slate-700 text-white text-xs px-4 py-2.5 rounded-xl font-medium transition">Cari</button>
        <?php if (!empty($search)): ?>
            <a href="data-pegawai.php" class="bg-slate-200 dark:bg-slate-900 border border-slate-300 dark:border-slate-800 hover:bg-slate-300 dark:hover:bg-slate-800 text-xs px-4 py-2.5 rounded-xl text-slate-600 dark:text-slate-400 transition flex items-center">Reset</a>
        <?php endif; ?>
    </form>

    <!-- TABEL DATA PEGAWAI DENGAN DUAL THEME -->
    <div class="bg-white dark:bg-slate-900/60 backdrop-blur-xl rounded-2xl border border-slate-200 dark:border-slate-800/80 overflow-hidden shadow-sm transition-colors duration-300">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-700 dark:text-slate-300">
                <thead class="bg-slate-50 dark:bg-slate-950/60 text-slate-500 dark:text-slate-400 uppercase font-bold tracking-wider border-b border-slate-200 dark:border-slate-800/80">
                    <tr>
                        <th class="px-6 py-3.5">NIP</th>
                        <th class="px-6 py-3.5">Nama Pegawai</th>
                        <th class="px-6 py-3.5">Email</th>
                        <th class="px-6 py-3.5">Jabatan & Dept</th>
                        <th class="px-6 py-3.5">Role</th>
                        <th class="px-6 py-3.5 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800/60">
                    <?php if (count($pegawai_list) > 0): ?>
                        <?php foreach ($pegawai_list as $p): ?>
                            <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/30 transition">
                                <td class="px-6 py-4 font-mono text-indigo-600 dark:text-indigo-400 font-bold"><?= htmlspecialchars($p['nip']) ?></td>
                                <td class="px-6 py-4 font-semibold text-slate-900 dark:text-white"><?= htmlspecialchars($p['nama_lengkap']) ?></td>
                                <td class="px-6 py-4 text-slate-500 dark:text-slate-400 font-mono"><?= htmlspecialchars($p['email']) ?></td>
                                <td class="px-6 py-4 font-medium text-slate-800 dark:text-slate-200">
                                    <?= htmlspecialchars($p['jabatan'] ?? '-') ?> 
                                    <span class="text-slate-400 dark:text-slate-500 text-[10px] font-normal block">(<?= htmlspecialchars($p['departemen'] ?? '-') ?>)</span>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase <?= $p['role'] === 'admin' ? 'bg-purple-500/10 text-purple-600 dark:text-purple-400 border border-purple-500/20' : 'bg-blue-500/10 text-blue-600 dark:text-blue-400 border border-blue-500/20' ?>">
                                        <?= htmlspecialchars($p['role']) ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-center space-x-2">
                                    <a href="form-pegawai.php?id=<?= $p['id'] ?>" class="text-amber-600 dark:text-amber-400 hover:underline font-semibold">Edit</a>
                                    <?php if ($p['id'] !== $_SESSION['user_id']): ?>
                                        <a href="data-pegawai.php?action=delete&id=<?= $p['id'] ?>" onclick="return confirm('Hapus data pegawai ini?')" class="text-rose-600 dark:text-rose-400 hover:underline font-semibold">Hapus</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="px-6 py-8 text-center text-slate-400 dark:text-slate-500">Data pegawai tidak ditemukan.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>