<?php
$page_title = "Form Pegawai";
require_once 'includes/auth_check.php';
check_role('admin');
require_once 'config/database.php';

$id = $_GET['id'] ?? null;
$is_edit = !empty($id);

$nip = ''; $nama = ''; $email = ''; $role = 'karyawan'; $jabatan = ''; $dept = '';
$error = ''; $success = '';

if ($is_edit) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id");
    $stmt->execute(['id' => $id]);
    $u = $stmt->fetch();
    if ($u) {
        $nip = $u['nip']; $nama = $u['nama_lengkap']; $email = $u['email'];
        $role = $u['role']; $jabatan = $u['jabatan']; $dept = $u['departemen'];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nip = trim($_POST['nip']); $nama = trim($_POST['nama_lengkap']);
    $email = trim($_POST['email']); $role = $_POST['role'];
    $jabatan = trim($_POST['jabatan']); $dept = trim($_POST['departemen']);
    $password = $_POST['password'];

    if ($is_edit) {
        if (!empty($password)) {
            $pass_hash = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare("UPDATE users SET nip=?, nama_lengkap=?, email=?, role=?, jabatan=?, departemen=?, password=? WHERE id=?");
            $stmt->execute([$nip, $nama, $email, $role, $jabatan, $dept, $pass_hash, $id]);
        } else {
            $stmt = $pdo->prepare("UPDATE users SET nip=?, nama_lengkap=?, email=?, role=?, jabatan=?, departemen=? WHERE id=?");
            $stmt->execute([$nip, $nama, $email, $role, $jabatan, $dept, $id]);
        }
        $success = "Data pegawai berhasil diperbarui!";
    } else {
        $pass_hash = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $pdo->prepare("INSERT INTO users (nip, nama_lengkap, email, password, role, jabatan, departemen) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$nip, $nama, $email, $pass_hash, $role, $jabatan, $dept]);
        header("Location: data-pegawai.php");
        exit;
    }
}

require_once 'includes/header.php';
?>

<div class="max-w-2xl mx-auto bg-slate-900/60 backdrop-blur-xl p-8 rounded-2xl border border-slate-800/80 shadow-2xl">
    <div class="flex items-center justify-between mb-6 pb-4 border-b border-slate-800">
        <div>
            <h2 class="text-xl font-bold text-white"><?= $is_edit ? 'Edit' : 'Tambah' ?> Data Pegawai</h2>
            <p class="text-xs text-slate-400 mt-1">Lengkapi informasi biodata dan peran hak akses pegawai.</p>
        </div>
        <a href="data-pegawai.php" class="text-xs font-semibold text-slate-400 hover:text-white">&larr; Kembali</a>
    </div>

    <?php if ($success): ?><div class="p-3 bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 text-xs rounded-xl mb-4"><?= $success ?></div><?php endif; ?>

    <form method="POST" action="" class="space-y-4 text-xs">
        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="block text-slate-400 mb-1">NIP *</label>
                <input type="text" name="nip" value="<?= htmlspecialchars($nip) ?>" required class="w-full bg-slate-950 border border-slate-800 rounded-xl p-3 text-white focus:outline-none focus:border-indigo-500">
            </div>
            <div>
                <label class="block text-slate-400 mb-1">Role *</label>
                <select name="role" class="w-full bg-slate-950 border border-slate-800 rounded-xl p-3 text-white focus:outline-none focus:border-indigo-500">
                    <option value="karyawan" <?= $role === 'karyawan' ? 'selected' : '' ?>>Karyawan</option>
                    <option value="admin" <?= $role === 'admin' ? 'selected' : '' ?>>Admin HR</option>
                </select>
            </div>
        </div>
        <div>
            <label class="block text-slate-400 mb-1">Nama Lengkap *</label>
            <input type="text" name="nama_lengkap" value="<?= htmlspecialchars($nama) ?>" required class="w-full bg-slate-950 border border-slate-800 rounded-xl p-3 text-white focus:outline-none focus:border-indigo-500">
        </div>
        <div>
            <label class="block text-slate-400 mb-1">Email *</label>
            <input type="email" name="email" value="<?= htmlspecialchars($email) ?>" required class="w-full bg-slate-950 border border-slate-800 rounded-xl p-3 text-white focus:outline-none focus:border-indigo-500">
        </div>
        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="block text-slate-400 mb-1">Jabatan</label>
                <input type="text" name="jabatan" value="<?= htmlspecialchars($jabatan) ?>" class="w-full bg-slate-950 border border-slate-800 rounded-xl p-3 text-white focus:outline-none focus:border-indigo-500">
            </div>
            <div>
                <label class="block text-slate-400 mb-1">Departemen</label>
                <input type="text" name="departemen" value="<?= htmlspecialchars($dept) ?>" class="w-full bg-slate-950 border border-slate-800 rounded-xl p-3 text-white focus:outline-none focus:border-indigo-500">
            </div>
        </div>
        <div>
            <label class="block text-slate-400 mb-1">Kata Sandi <?= $is_edit ? '(Biarkan kosong jika tidak diubah)' : '*' ?></label>
            <input type="password" name="password" <?= $is_edit ? '' : 'required' ?> class="w-full bg-slate-950 border border-slate-800 rounded-xl p-3 text-white focus:outline-none focus:border-indigo-500">
        </div>
        <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-500 text-white font-semibold p-3 rounded-xl transition mt-4 shadow-lg shadow-indigo-600/20">
            Simpan Data Pegawai
        </button>
    </form>
</div>

<?php require_once 'includes/footer.php'; ?>