Mini Project: Bimbel Jet (PHP Native + MySQL + Tailwind)

Langkah setup (XAMPP):
1) Buat database 'mini_bimbel' lewat http://localhost/phpmyadmin
2) Import file install.sql
3) Copy folder 'mini-bimbel-php' ini ke C:\xampp\htdocs\
4) Akses http://localhost/mini-bimbel-php

Akun demo (password semuanya: 123456)
- admin@bimbel.local
- akademik@bimbel.local
- keuangan@bimbel.local
- walas@bimbel.local
- guruA@bimbel.local
- guruB@bimbel.local

Fitur:
- Login sederhana (session) + role
- Buat jadwal (draft) oleh Kepala Akademik
- Ajukan jadwal → halaman Approval (Kepala Keuangan) setujui/tolak
- Absensi manual (guru & siswa) untuk jadwal approved
- Payroll sederhana: kalkulasi menit * Rp10.000, potongan telat Rp5.000/event; hasil masuk 'Saldo Mengajar' wallet
- Leaderboard Guru (Top 10) berdasarkan menit efektif (jadwal approved + hadir)
- Tailwind via CDN

Catatan:
- Ini proyek mini untuk start cepat. Belum ada validasi bentrok ruangan, export PDF/CSV, atau poin siswa.
- Silakan kembangkan sesuai spesifikasi besar proyek Laravel.
