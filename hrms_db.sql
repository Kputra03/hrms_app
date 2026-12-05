-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 05 Des 2026 pada 07.48
-- Versi server: 10.4.32-MariaDB
-- Versi PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `hrms_db`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `cuti`
--

CREATE TABLE `cuti` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `jenis_cuti` varchar(50) NOT NULL,
  `tanggal_mulai` date NOT NULL,
  `tanggal_selesai` date NOT NULL,
  `alasan` text NOT NULL,
  `status` enum('Pending','Disetujui','Ditolak') NOT NULL DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `cuti`
--

INSERT INTO `cuti` (`id`, `user_id`, `jenis_cuti`, `tanggal_mulai`, `tanggal_selesai`, `alasan`, `status`, `created_at`) VALUES
(1, 7, 'Cuti Sakit', '2026-10-17', '2026-10-20', 'Naik gunung', 'Disetujui', '2026-10-17 06:47:07');

-- --------------------------------------------------------

--
-- Struktur dari tabel `kehadiran`
--

CREATE TABLE `kehadiran` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `tanggal` date NOT NULL,
  `jam_masuk` time DEFAULT NULL,
  `jam_keluar` time DEFAULT NULL,
  `status` enum('Hadir','Izin','Sakit','Alpha') NOT NULL DEFAULT 'Hadir',
  `keterangan` text DEFAULT NULL,
  `latitude` varchar(50) DEFAULT NULL,
  `longitude` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `kehadiran`
--

INSERT INTO `kehadiran` (`id`, `user_id`, `tanggal`, `jam_masuk`, `jam_keluar`, `status`, `keterangan`, `latitude`, `longitude`) VALUES
(1, 2, '2026-10-11', '07:55:12', '17:05:22', 'Hadir', NULL, '-6.175392', '106.827153'),
(2, 3, '2026-10-11', '07:55:12', '17:05:22', 'Hadir', NULL, '-6.175392', '106.827153'),
(3, 4, '2026-10-11', '07:55:12', '17:05:22', 'Hadir', NULL, '-6.175392', '106.827153'),
(4, 5, '2026-10-11', '07:55:12', '17:05:22', 'Hadir', NULL, '-6.175392', '106.827153'),
(5, 6, '2026-10-11', '07:55:12', '17:05:22', 'Hadir', NULL, '-6.175392', '106.827153'),
(8, 2, '2026-10-12', '08:00:15', '17:10:00', 'Hadir', NULL, '-6.175390', '106.827155'),
(9, 3, '2026-10-12', '08:00:15', '17:10:00', 'Hadir', NULL, '-6.175390', '106.827155'),
(10, 4, '2026-10-12', '08:00:15', '17:10:00', 'Hadir', NULL, '-6.175390', '106.827155'),
(11, 5, '2026-10-12', '08:00:15', '17:10:00', 'Hadir', NULL, '-6.175390', '106.827155'),
(12, 6, '2026-10-12', '08:00:15', '17:10:00', 'Hadir', NULL, '-6.175390', '106.827155'),
(15, 2, '2026-10-13', '07:50:30', '17:00:00', 'Hadir', NULL, '-6.175388', '106.827160'),
(16, 3, '2026-10-13', '07:50:30', '17:00:00', 'Hadir', NULL, '-6.175388', '106.827160'),
(17, 4, '2026-10-13', '07:50:30', '17:00:00', 'Hadir', NULL, '-6.175388', '106.827160'),
(18, 5, '2026-10-13', '07:50:30', '17:00:00', 'Hadir', NULL, '-6.175388', '106.827160'),
(19, 6, '2026-10-13', '07:50:30', '17:00:00', 'Hadir', NULL, '-6.175388', '106.827160'),
(20, 7, '2026-10-13', '07:50:30', '17:00:00', 'Hadir', NULL, '-6.175388', '106.827160'),
(22, 2, '2026-10-14', '08:05:10', '17:15:30', 'Hadir', NULL, '-6.175395', '106.827152'),
(23, 3, '2026-10-14', '08:05:10', '17:15:30', 'Hadir', NULL, '-6.175395', '106.827152'),
(24, 4, '2026-10-14', '08:05:10', '17:15:30', 'Hadir', NULL, '-6.175395', '106.827152'),
(25, 5, '2026-10-14', '08:05:10', '17:15:30', 'Hadir', NULL, '-6.175395', '106.827152'),
(29, 2, '2026-10-16', '07:58:00', '17:02:11', 'Hadir', NULL, '-6.175391', '106.827151'),
(30, 3, '2026-10-16', '07:58:00', '17:02:11', 'Hadir', NULL, '-6.175391', '106.827151'),
(31, 4, '2026-10-16', '07:58:00', '17:02:11', 'Hadir', NULL, '-6.175391', '106.827151'),
(32, 5, '2026-10-16', '07:58:00', '17:02:11', 'Hadir', NULL, '-6.175391', '106.827151'),
(33, 6, '2026-10-16', '07:58:00', '17:02:11', 'Hadir', NULL, '-6.175391', '106.827151'),
(34, 7, '2026-10-16', '07:58:00', '17:02:11', 'Hadir', NULL, '-6.175391', '106.827151'),
(36, 2, '2026-10-17', '07:52:10', '13:06:44', 'Hadir', NULL, '-6.3459634', '106.6924278'),
(37, 3, '2026-10-17', '07:52:10', '13:14:14', 'Hadir', NULL, '-6.3460078', '106.6924295'),
(38, 4, '2026-10-17', '07:52:10', NULL, 'Hadir', NULL, '-6.175392', '106.827153'),
(39, 5, '2026-10-17', '07:52:10', NULL, 'Hadir', NULL, '-6.175392', '106.827153'),
(43, 7, '2026-10-17', '13:29:13', '13:46:05', 'Hadir', NULL, '-6.3460685', '106.692287');

-- --------------------------------------------------------

--
-- Struktur dari tabel `notifikasi`
--

CREATE TABLE `notifikasi` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `judul` varchar(100) NOT NULL,
  `pesan` text NOT NULL,
  `tipe` enum('cuti','presensi','sistem') DEFAULT 'cuti',
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `notifikasi`
--

INSERT INTO `notifikasi` (`id`, `user_id`, `judul`, `pesan`, `tipe`, `is_read`, `created_at`) VALUES
(1, NULL, 'Pengajuan Cuti Baru', 'Maya Putri mengajukan Cuti Sakit dari 2026-10-17 s/d 2026-10-20.', 'cuti', 0, '2026-10-17 06:47:07'),
(2, 7, 'Status Pengajuan Cuti Disetujui', 'Permohonan Cuti Sakit Anda telah disetujui oleh Admin HR.', 'cuti', 0, '2026-10-17 06:47:30');

-- --------------------------------------------------------

--
-- Struktur dari tabel `pengaturan_gps`
--

CREATE TABLE `pengaturan_gps` (
  `id` int(11) NOT NULL,
  `nama_lokasi` varchar(100) NOT NULL DEFAULT 'Kantor Pusat',
  `latitude` varchar(50) NOT NULL DEFAULT '-6.175392',
  `longitude` varchar(50) NOT NULL DEFAULT '106.827153',
  `radius_meter` int(11) NOT NULL DEFAULT 100,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `pengaturan_gps`
--

INSERT INTO `pengaturan_gps` (`id`, `nama_lokasi`, `latitude`, `longitude`, `radius_meter`, `updated_at`) VALUES
(1, 'Kantor Pusat Utama', '-6.346027', '106.692267', 49, '2026-10-17 06:45:41');

-- --------------------------------------------------------

--
-- Struktur dari tabel `tugas`
--

CREATE TABLE `tugas` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `judul_tugas` varchar(255) NOT NULL,
  `prioritas` enum('Rendah','Sedang','Tinggi') DEFAULT 'Sedang',
  `tgl_deadline` date DEFAULT NULL,
  `is_completed` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `nip` varchar(30) NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','karyawan') NOT NULL DEFAULT 'karyawan',
  `jabatan` varchar(50) DEFAULT NULL,
  `departemen` varchar(50) DEFAULT NULL,
  `no_telepon` varchar(20) DEFAULT NULL,
  `alamat` text DEFAULT NULL,
  `foto` varchar(255) DEFAULT 'default.png',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`id`, `nip`, `nama_lengkap`, `email`, `password`, `role`, `jabatan`, `departemen`, `no_telepon`, `alamat`, `foto`, `created_at`) VALUES
(1, 'ADM001', 'Admin HR', 'admin.hr@perusahaan.co.id', '$2y$10$2D8jmjNJBa2rFLFHo5Zkb.Pf.PlqIgClo3RPxeIRtDmFKSaz8ZOCC', 'admin', 'HR Manager', 'Human Resource', NULL, NULL, 'default.png', '2026-10-09 16:54:33'),
(2, 'KR001', 'Dimas Wicaksono', 'karyawan.staff@perusahaan.co.id', '$2y$10$dUsGWH8nr9ZqHnuctV/cZe8klbOkCylE3U7SnKl8bG99qIutt3LwG', 'karyawan', 'Software Engineer', 'IT & Development', NULL, NULL, 'default.png', '2026-10-09 16:54:33'),
(3, 'KR003', 'Kevin Natanael Putera prasetya', 'kevin@perusahaan.co.id', '$2y$10$5tVww0ACrTH2SW6lLca9aONeS7jHuiIaK/DQj7FnH.qGEWG67dX56', 'karyawan', 'Staff', 'IT & development', NULL, NULL, 'default.png', '2026-10-09 17:05:57'),
(4, 'KR005', 'vallerian', 'valle21@gmail.com', '$2y$10$ZJi6so2Ter5vE7nT62cRbOw4/yPfEleygqaVytmjSBOnYaAlHwlNC', 'karyawan', 'Staff', 'marketing', NULL, NULL, 'default.png', '2026-10-10 03:14:32'),
(5, 'KR002', 'Siti Rahmawati', 'siti.rahmawati@perusahaan.co.id', '$2y$10$e0MYzXyjpJS7Pd0RVvHwHe115f/O65oW/M.a8Gq9rJp/N9E.Wf/Si', 'karyawan', 'UI/UX Designer', 'IT & Development', '081234567892', 'Jakarta Barat', 'default.png', '2026-10-17 04:35:03'),
(6, 'KR004', 'Dewi Lestari', 'dewi.lestari@perusahaan.co.id', '$2y$10$e0MYzXyjpJS7Pd0RVvHwHe115f/O65oW/M.a8Gq9rJp/N9E.Wf/Si', 'karyawan', 'Accountant', 'Finance', '081234567894', 'Bekasi', 'default.png', '2026-10-17 04:35:03'),
(7, 'KR006', 'Maya Putri', 'maya.putri@perusahaan.co.id', '$2y$10$4RqzzfCkfiwiH5NzB9tExOusBmUUvtlFh99iDa.taJwh4rSODSY0K', 'karyawan', 'HR Specialist', 'Human Resource', '081234567896', 'Jakarta Pusat', 'default.png', '2026-10-17 04:35:03'),
(8, 'KR007', 'Fajar Hidayat', 'fajar.hidayat@perusahaan.co.id', '$2y$10$e0MYzXyjpJS7Pd0RVvHwHe115f/O65oW/M.a8Gq9rJp/N9E.Wf/Si', 'karyawan', 'Digital Marketer', 'Marketing', '081234567897', 'Bogor', 'default.png', '2026-10-17 04:35:03'),
(9, 'KR008', 'Rina Marlina', 'rina.marlina@perusahaan.co.id', '$2y$10$ukSM20hXhs78PfdP2kZ5f.LqGvhhaJCccnetzi6EpIXXWFF0e7AVK', 'karyawan', 'Content Creator', 'Marketing', '081234567898', 'Jakarta Selatan', 'default.png', '2026-10-17 04:35:03'),
(10, 'KR009', 'Eko Prasetyo', 'eko.prasetyo@perusahaan.co.id', '$2y$10$M7Ohmh1Jl5KRBLxqHSoFzuSwcPp4VrZGeOmYfUaO3s2IS882JeXie', 'karyawan', 'Sales Executive', 'Sales', '081234567899', 'Tangerang', 'default.png', '2026-10-17 04:35:03'),
(11, 'KR010', 'Nabila Kurnia', 'nabila.kurnia@perusahaan.co.id', '$2y$10$gAcLeY0g2zuTOV4ce312RuoDG8eWb7useebxKexBRTj0p7JfMvfhi', 'karyawan', 'Account Executive', 'Sales', '081234567900', 'Jakarta Utara', 'default.png', '2026-10-17 04:35:03');

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `cuti`
--
ALTER TABLE `cuti`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indeks untuk tabel `kehadiran`
--
ALTER TABLE `kehadiran`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indeks untuk tabel `notifikasi`
--
ALTER TABLE `notifikasi`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `pengaturan_gps`
--
ALTER TABLE `pengaturan_gps`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `tugas`
--
ALTER TABLE `tugas`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nip` (`nip`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `cuti`
--
ALTER TABLE `cuti`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `kehadiran`
--
ALTER TABLE `kehadiran`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=44;

--
-- AUTO_INCREMENT untuk tabel `notifikasi`
--
ALTER TABLE `notifikasi`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT untuk tabel `pengaturan_gps`
--
ALTER TABLE `pengaturan_gps`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `tugas`
--
ALTER TABLE `tugas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `cuti`
--
ALTER TABLE `cuti`
  ADD CONSTRAINT `cuti_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `kehadiran`
--
ALTER TABLE `kehadiran`
  ADD CONSTRAINT `kehadiran_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `tugas`
--
ALTER TABLE `tugas`
  ADD CONSTRAINT `tugas_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
