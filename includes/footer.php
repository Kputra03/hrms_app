</main> <!-- End Main Content -->

        <!-- FOOTER BAWAH SYSTEM -->
        <footer class="border-t border-slate-200 dark:border-slate-800/80 py-4 px-8 text-center text-xs text-slate-500 dark:text-slate-500 flex flex-col sm:flex-row justify-between items-center gap-2 transition-colors duration-300">
            <p>&copy; <?= date('Y') ?> HRMS Enterprise Platform. All rights reserved.</p>
            <p class="font-mono text-[11px] text-slate-400 dark:text-slate-600">v2.4.0 • PHP Native & MySQL</p>
        </footer>
    </div> <!-- End Content Wrapper -->

    <!-- UTILITY JAVASCRIPT SYSTEM & REAL-TIME AUTO-SYNC -->
    <script>
        // 1. Toggle Sidebar Mobile Responsif
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            if (sidebar) {
                sidebar.classList.toggle('-translate-x-full');
            }
        }

        // 2. Toggle Dropdown Notifikasi Bel Header
        function toggleNotifDropdown() {
            const notif = document.getElementById('notif-dropdown');
            if (notif) {
                notif.classList.toggle('hidden');
            }
        }

        // 3. Toggle Switch Tema (Light / Dark Mode Persistent)
        function toggleTheme() {
            const html = document.documentElement;
            const themeIcon = document.getElementById('theme-icon');

            if (html.classList.contains('dark')) {
                html.classList.remove('dark');
                localStorage.setItem('theme', 'light');
                if (themeIcon) themeIcon.innerText = 'light_mode';
            } else {
                html.classList.add('dark');
                localStorage.setItem('theme', 'dark');
                if (themeIcon) themeIcon.innerText = 'dark_mode';
            }
        }

        // Inisialisasi Ikon Tema Saat Dimuat
        document.addEventListener("DOMContentLoaded", function() {
            const themeIcon = document.getElementById('theme-icon');
            if (themeIcon) {
                if (document.documentElement.classList.contains('dark')) {
                    themeIcon.innerText = 'dark_mode';
                } else {
                    themeIcon.innerText = 'light_mode';
                }
            }
        });

        // 4. Jam Digital Real-Time WIB
        function updateClock() {
            const now = new Date();
            const timeStr = now.toLocaleTimeString('id-ID', { hour12: false }) + ' WIB';
            const clockEl = document.getElementById('realtime-clock');
            if (clockEl) clockEl.innerText = timeStr;
        }
        setInterval(updateClock, 1000);
        updateClock();

        // 5. System Pop-Up Toast Notifikasi Melayang (Pojok Kanan Bawah)
        function showToastNotification(judul, pesan, tipe = 'indigo') {
            let container = document.getElementById('toast-container');
            if (!container) {
                container = document.createElement('div');
                container.id = 'toast-container';
                container.className = 'fixed bottom-5 right-5 z-50 flex flex-col gap-3 max-w-sm pointer-events-none';
                document.body.appendChild(container);
            }

            const toast = document.createElement('div');
            toast.className = `pointer-events-auto bg-white/95 dark:bg-slate-900/95 backdrop-blur-xl border border-${tipe}-500/30 p-4 rounded-2xl shadow-2xl flex items-start gap-3 border-l-4 border-l-${tipe}-500 animate-toast-in text-slate-800 dark:text-slate-100 transition-all duration-300`;

            toast.innerHTML = `
                <div class="w-8 h-8 rounded-xl bg-${tipe}-500/20 text-${tipe}-600 dark:text-${tipe}-400 flex items-center justify-center shrink-0 mt-0.5">
                    <span class="material-symbols-outlined text-lg">notifications_active</span>
                </div>
                <div class="flex-1 min-w-0">
                    <div class="flex items-center justify-between">
                        <h4 class="text-xs font-bold text-slate-900 dark:text-white">${judul}</h4>
                        <span class="text-[10px] text-${tipe}-600 dark:text-${tipe}-400 font-mono font-semibold">Baru Saja</span>
                    </div>
                    <p class="text-[11px] text-slate-600 dark:text-slate-300 mt-1 leading-relaxed">${pesan}</p>
                </div>
                <button onclick="dismissToast(this.parentElement)" class="text-slate-400 hover:text-slate-700 dark:hover:text-white transition">
                    <span class="material-symbols-outlined text-sm">close</span>
                </button>
            `;

            container.appendChild(toast);

            // Menghilang Otomatis dalam 4 Detik
            setTimeout(() => {
                dismissToast(toast);
            }, 4000);
        }

        // Animasi Menghilang & Aktifkan Pin Merah Bel Notifikasi
        function dismissToast(toastEl) {
            if (!toastEl || toastEl.classList.contains('animate-toast-out')) return;
            
            toastEl.classList.remove('animate-toast-in');
            toastEl.classList.add('animate-toast-out');

            setTimeout(() => {
                toastEl.remove();

                const ping = document.getElementById('notif-ping');
                const badge = document.getElementById('notif-badge');
                if (ping) ping.classList.remove('hidden');
                if (badge) badge.classList.remove('hidden');
            }, 380);
        }

        // Helper Escape String HTML
        function escapeHtml(text) {
            return text ? String(text).replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;") : '';
        }

        // 6. LOGIKA AUTO-SYNC REAL-TIME POLLING (KHUSUS ADMIN)
        <?php if (isset($_SESSION['role']) &&$_SESSION['role'] === 'admin'): ?>
            let lastHadirCount = null;
            let lastCutiCount = null;

            function checkLiveUpdates() {
                fetch('ajax-check-updates.php')
                    .then(response => {
                        if (!response.ok) throw new Error('Network response failed');
                        return response.json();
                    })
                    .then(data => {
                        if (data.status === 'success') {
                            // 1. Update Counter Statistik Real-time
                            const hadirElem = document.getElementById('stat-total-hadir');
                            const cutiElem = document.getElementById('stat-cuti-pending');

                            if (hadirElem) hadirElem.innerHTML = `${data.total_hadir} <span class="text-xs font-normal text-slate-500 dark:text-slate-400">Presensi</span>`;
                            if (cutiElem) cutiElem.innerHTML = `${data.total_cuti_pending} <span class="text-xs font-normal text-slate-500 dark:text-slate-400">Berkas</span>`;

                            // 2. Tampilkan Toast jika ada data baru
                            if (lastHadirCount !== null && data.total_hadir > lastHadirCount) {
                                showToastNotification('Presensi Baru!', 'Karyawan baru saja melakukan presensi.', 'emerald');
                            }
                            if (lastCutiCount !== null && data.total_cuti_pending > lastCutiCount) {
                                showToastNotification('Pengajuan Cuti Baru!', 'Ada permohonan cuti baru yang perlu ditinjau.', 'amber');
                            }

                            lastHadirCount = data.total_hadir;
                            lastCutiCount = data.total_cuti_pending;

                            // 3. Update Tabel Pengajuan Cuti Terbaru
                            const cutiTableBody = document.getElementById('table-cuti-body');
                            if (cutiTableBody && data.cuti_latest && data.cuti_latest.length > 0) {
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
                    .catch(err => {
                        // Silent error agar konsol tidak penuh pesan error saat koneksi lambat
                    });
            }

            // Jalankan Polling Setiap 3 Detik
            setInterval(checkLiveUpdates, 3000);
            document.addEventListener("DOMContentLoaded", checkLiveUpdates);
        <?php endif; ?>

        // Jalankan Toast Otomatis Jika Ada Notifikasi Baru dari Database
        document.addEventListener("DOMContentLoaded", function() {
            <?php if (isset($notifications) && count($notifications) > 0): ?>
                <?php $latest = $notifications[0]; ?>
                showToastNotification(
                    "<?= addslashes($latest['judul']) ?>", 
                    "<?= addslashes($latest['pesan']) ?>",
                    "indigo"
                );
            <?php endif; ?>
        });
    </script>
</body>
</html>