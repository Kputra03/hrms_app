<?php
date_default_timezone_set('Asia/Jakarta');

require_once 'includes/auth_check.php';
require_once 'config/database.php';

header('Content-Type: application/json');

// Mencegah akses selain metode POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Metode request tidak diizinkan']);
    exit;
}

$user_id = $_SESSION['user_id'] ?? 0;
$action  = $_POST['action'] ?? '';

if (!$user_id) {
    echo json_encode(['success' => false, 'message' => 'Sesi pengguna tidak valid']);
    exit;
}

// 1. TAMBAH TUGAS BARU
if ($action === 'add') {
    $judul     = trim($_POST['judul_tugas'] ?? '');
    $prioritas = $_POST['prioritas'] ?? 'Sedang';
    $deadline  = !empty($_POST['tgl_deadline']) ? $_POST['tgl_deadline'] : date('Y-m-d');

    // Validasi prioritas agar sesuai skema Enum database
    $allowed_priority = ['Rendah', 'Sedang', 'Tinggi'];
    if (!in_array($prioritas, $allowed_priority)) {
        $prioritas = 'Sedang';
    }

    if (!empty($judul)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO tugas (user_id, judul_tugas, prioritas, tgl_deadline, is_completed) VALUES (?, ?, ?, ?, 0)");
            $stmt->execute([$user_id, $judul, $prioritas, $deadline]);
            
            $new_id = $pdo->lastInsertId();

            echo json_encode([
                'success' => true, 
                'message' => 'Tugas berhasil ditambahkan',
                'task' => [
                    'id' => $new_id,
                    'judul_tugas' => htmlspecialchars($judul),
                    'prioritas' => $prioritas,
                    'tgl_deadline' => $deadline,
                    'is_completed' => 0
                ]
            ]);
            exit;
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Gagal menyimpan tugas ke database']);
            exit;
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Judul tugas tidak boleh kosong']);
        exit;
    }
}

// 2. TOGGLE CHECKBOX STATUS (Selesai / Belum)
if ($action === 'toggle') {
    $task_id = intval($_POST['task_id'] ?? 0);
    $status  = intval($_POST['status'] ?? 0) === 1 ? 1 : 0;

    if ($task_id > 0) {
        $stmt = $pdo->prepare("UPDATE tugas SET is_completed = :st WHERE id = :id AND user_id = :uid");
        $stmt->execute(['st' => $status, 'id' => $task_id, 'uid' => $user_id]);
        
        echo json_encode(['success' => true, 'is_completed' => $status]);
        exit;
    }
}

// 3. HAPUS TUGAS
if ($action === 'delete') {
    $task_id = intval($_POST['task_id'] ?? 0);

    if ($task_id > 0) {
        $stmt = $pdo->prepare("DELETE FROM tugas WHERE id = :id AND user_id = :uid");
        $stmt->execute(['id' => $task_id, 'uid' => $user_id]);
        
        echo json_encode(['success' => true]);
        exit;
    }
}

echo json_encode(['success' => false, 'message' => 'Aksi tidak valid']);