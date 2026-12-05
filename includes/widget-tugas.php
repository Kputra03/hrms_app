<?php
if (!isset($pdo) || !isset($_SESSION['user_id'])) return;

$current_user_id = $_SESSION['user_id'];

// Ambil List Tugas Personal
$stmt_tugas = $pdo->prepare("SELECT * FROM tugas WHERE user_id = :uid ORDER BY is_completed ASC, id DESC");
$stmt_tugas->execute(['uid' => $current_user_id]);
$my_tasks = $stmt_tugas->fetchAll();

// Hitung Progres
$total_tugas = count($my_tasks);
$completed_tugas = count(array_filter($my_tasks, fn($t) => $t['is_completed'] == 1));
$progress_percent = $total_tugas > 0 ? round(($completed_tugas / $total_tugas) * 100) : 0;
?>

<!-- WIDGET DAILY TASK BOARD -->
<div class="bg-slate-900/60 backdrop-blur-xl p-6 rounded-2xl border border-slate-800/80 shadow-sm space-y-4">
    <div class="flex items-center justify-between border-b border-slate-800 pb-3">
        <div>
            <h2 class="text-base font-bold text-white flex items-center gap-2">
                <span class="material-symbols-outlined text-indigo-400 text-xl">check_box</span>
                Daily Work Plan & Tasks
            </h2>
            <p class="text-xs text-slate-400 mt-0.5">Daftar agenda tugas personal Anda hari ini.</p>
        </div>
        <div class="text-right">
            <span class="text-xs font-mono font-bold text-indigo-400"><?= $completed_tugas ?> / <?= $total_tugas ?> Selesai</span>
            <div class="w-28 bg-slate-800 h-2 rounded-full overflow-hidden mt-1">
                <div class="bg-gradient-to-r from-indigo-500 to-emerald-400 h-full transition-all duration-500" style="width: <?= $progress_percent ?>%;"></div>
            </div>
        </div>
    </div>

    <!-- FORM TAMBAH TUGAS CEPAT -->
    <form id="form-tugas-baru" onsubmit="addTasks(event)" class="flex gap-2 text-xs">
        <input type="text" id="input-judul-tugas" required placeholder="Ketik tugas baru yang harus dikerjakan..." class="flex-1 bg-slate-950 border border-slate-800 rounded-xl px-3.5 py-2.5 text-white focus:outline-none focus:border-indigo-500">
        <select id="input-prioritas" class="bg-slate-950 border border-slate-800 rounded-xl px-3 py-2.5 text-slate-300 focus:outline-none focus:border-indigo-500">
            <option value="Sedang">Sedang</option>
            <option value="Tinggi">Tinggi</option>
            <option value="Rendah">Rendah</option>
        </select>
        <button type="submit" class="bg-indigo-600 hover:bg-indigo-500 text-white font-semibold px-4 py-2.5 rounded-xl transition shadow-lg shadow-indigo-600/20 flex items-center gap-1">
            <span class="material-symbols-outlined text-sm">add</span> Tambah
        </button>
    </form>

    <!-- LIST ITEM TUGAS -->
    <div class="space-y-2 max-h-72 overflow-y-auto custom-scrollbar pt-2">
        <?php if (count($my_tasks) > 0): ?>
            <?php foreach ($my_tasks as $t): ?>
                <?php
                    $is_done = $t['is_completed'] == 1;
                    $prio_color = 'text-blue-400 bg-blue-500/10 border-blue-500/20';
                    if ($t['prioritas'] === 'Tinggi') $prio_color = 'text-rose-400 bg-rose-500/10 border-rose-500/20';
                    if ($t['prioritas'] === 'Rendah') $prio_color = 'text-slate-400 bg-slate-500/10 border-slate-500/20';
                ?>
                <div id="task-item-<?= $t['id'] ?>" class="flex items-center justify-between p-3 rounded-xl bg-slate-950/60 border border-slate-800/80 transition hover:border-slate-700 <?= $is_done ? 'opacity-50' : '' ?>">
                    <div class="flex items-center gap-3 min-w-0">
                        <input type="checkbox" onchange="toggleTaskStatus(<?= $t['id'] ?>, this.checked)" <?= $is_done ? 'checked' : '' ?> class="w-4 h-4 rounded border-slate-700 text-indigo-600 focus:ring-0 focus:ring-offset-0 bg-slate-900 cursor-pointer">
                        <span class="text-xs text-slate-200 font-medium truncate <?= $is_done ? 'line-through text-slate-500' : '' ?>"><?= htmlspecialchars($t['judul_tugas']) ?></span>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <span class="px-2 py-0.5 rounded-md text-[10px] font-bold uppercase border <?= $prio_color ?>"><?= $t['prioritas'] ?></span>
                        <button type="button" onclick="deleteTask(<?= $t['id'] ?>)" class="text-slate-600 hover:text-rose-400 transition">
                            <span class="material-symbols-outlined text-base">delete</span>
                        </button>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p id="empty-task-msg" class="text-xs text-slate-500 text-center py-6">Belum ada tugas hari ini. Tambahkan tugas di atas!</p>
        <?php endif; ?>
    </div>
</div>

<script>
function addTasks(e) {
    e.preventDefault();
    const judul = document.getElementById('input-judul-tugas').value;
    const prioritas = document.getElementById('input-prioritas').value;

    const formData = new FormData();
    formData.append('action', 'add');
    formData.append('judul_tugas', judul);
    formData.append('prioritas', prioritas);

    fetch('ajax-tugas.php', { method: 'POST', body: formData })
    .then(res => res.json())
    .then(data => {
        if(data.success) location.reload();
    });
}

function toggleTaskStatus(taskId, isChecked) {
    const formData = new FormData();
    formData.append('action', 'toggle');
    formData.append('task_id', taskId);
    formData.append('status', isChecked ? 1 : 0);

    fetch('ajax-tugas.php', { method: 'POST', body: formData })
    .then(res => res.json())
    .then(data => {
        if(data.success) location.reload();
    });
}

function deleteTask(taskId) {
    if(!confirm('Hapus tugas ini?')) return;

    const formData = new FormData();
    formData.append('action', 'delete');
    formData.append('task_id', taskId);

    fetch('ajax-tugas.php', { method: 'POST', body: formData })
    .then(res => res.json())
    .then(data => {
        if(data.success) {
            document.getElementById('task-item-' + taskId)?.remove();
        }
    });
}
</script>   