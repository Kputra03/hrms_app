<?php
date_default_timezone_set('Asia/Jakarta');
require_once 'includes/auth_check.php';
require_once 'config/database.php';

header('Content-Type: application/json');

// Mencegah akses selain Admin
if ($_SESSION['role'] !== 'admin') {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$today = date('Y-m-d');

// 1. Hitung Kehadiran Hari Ini
$stmt_hadir =$pdo->query("SELECT COUNT(*) FROM kehadiran WHERE tanggal = '$today' AND status = 'Hadir'");
$total_hadir = $stmt_hadir ? intval($stmt_hadir->fetchColumn()) : 0;

// 2. Hitung Cuti Pending
$stmt_cuti =$pdo->query("SELECT COUNT(*) FROM cuti WHERE status = 'Pending'");
$total_cuti_pending = $stmt_cuti ? intval($stmt_cuti->fetchColumn()) : 0;

// 3. Ambil 5 Cuti Terbaru
$stmt_cuti_latest =$pdo->query("SELECT cuti.*, users.nama_lengkap, users.nip FROM cuti JOIN users ON cuti.user_id = users.id ORDER BY cuti.id DESC LIMIT 5");
$cuti_latest = $stmt_cuti_latest ? $stmt_cuti_latest->fetchAll(PDO::FETCH_ASSOC) : [];

// 4. Ambil 5 Log Presensi Terbaru Hari Ini
$stmt_presensi_latest =$pdo->query("SELECT kehadiran.*, users.nama_lengkap, users.nip FROM kehadiran JOIN users ON kehadiran.user_id = users.id WHERE kehadiran.tanggal = '$today' ORDER BY kehadiran.id DESC LIMIT 5");
$presensi_latest = $stmt_presensi_latest ? $stmt_presensi_latest->fetchAll(PDO::FETCH_ASSOC) : [];

echo json_encode([
    'status'             => 'success',
    'total_hadir'        => $total_hadir,
    'total_cuti_pending' => $total_cuti_pending,
    'cuti_latest'        => $cuti_latest,
    'presensi_latest'    => $presensi_latest
]);