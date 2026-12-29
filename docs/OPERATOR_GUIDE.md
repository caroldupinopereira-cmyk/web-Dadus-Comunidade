# Panduan Operator — DadosComunidade

Bahasa utama antarmuka: **Tetum** (dengan pilihan **Português** dan **English** di pojok kanan atas).  
Seluruh waktu operasional ditampilkan dalam zona waktu **Asia/Dili**.

## 1. Peran & Batas Akses
- **SYS (Administrator Sistem):** Mengelola akun petugas, penugasan peran/wilayah, audit sistem, dan konfigurasi teknis. Tidak memiliki akses default ke data identitas penduduk.
- **NAT (Administrator Data Nasional):** Mengelola master wilayah dan memantau laporan agregat nasional.
- **REG (Registrar Município):** Mengelola registri, keluarga/perpindahan, verifikasi, resolusi duplikat, pengarsipan, dan ekspor agregat dalam Município tugasnya.
- **OPR (Operator Pendataan):** Membuat dan mengoreksi draf/pengajuan penduduk dalam Aldeia/Suco tugasnya.
- **VER (Verifikator Suco):** Menilai pengajuan dalam Suco tugasnya (tidak dapat menyetujui pengajuannya sendiri).
- **AUD (Auditor Baca-Saja):** Memeriksa laporan agregat dan log audit sesuai scope penugasan tanpa mengubah data.

## 2. Alur Kerja Harian
1. **Login & Keamanan Sesi:** Masuk dengan email petugas. Sesi otomatis berakhir setelah 30 menit tidak aktif. Jangan mencentang *Remember me* pada komputer bersama.
2. **Registrasi Sidadaun (4 Tahap):**
   - Tahap 1: Isi nama legal, DOB (atau centang *DOB la hatene* beserta alasan), dan BI bila tersedia.
   - Tahap 2: Pilih `Município → Posto → Suco → Aldeia` (untuk **Ataúro**, kolom Posto dikosongkan sesuai sumber resmi).
   - Tahap 3: Kaitkan ke keluarga aktif atau buat keluarga baru sebagai Kepala Keluarga.
   - Tahap 4: Periksa ringkasan lalu kirim (*Submete*).
3. **Verifikasi & Duplikat:** Verifikator membuka menu *Verifikasaun Dadus* untuk menyetujui, meminta koreksi (wajib alasan), atau menolak. Kandidat duplikat harus diputuskan oleh petugas berizin (*Distinct* atau *Merge*), tidak pernah digabung otomatis.
4. **Reveal Identitas & Ekspor:** Nomor BI tersamar secara default (`****1234`). Tombol *Reveal* hanya tersedia bagi petugas berizin dan wajib menyertakan alasan yang dicatat ke *Audit Log*. Berkas ekspor agregat berlaku selama **24 jam**.
5. **Mode Offline (Perangkat Khusus Petugas):** Aktivasi dilakukan saat online pada menu *Raskuñu Offline* (berlaku maksimal **24 jam**, dilarang pada perangkat bersama). Draf lokal baru dihitung resmi setelah berhasil disinkronkan ke server saat koneksi kembali.
