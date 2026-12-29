# Rencana Proyek DataMasyarakat

Tanggal: 29 Desember 2026. Status: **Phase 1–10 selesai disusun dan diverifikasi (siap untuk review akhir & gerbang pra-produksi)**.

## Tujuan dan batas pekerjaan
Sistem informasi pendataan masyarakat Timor-Leste untuk administrasi persiapan pemilu, dengan pendataan individu, keluarga, wilayah, verifikasi, dan pelaporan agregat yang netral. Tidak mencakup profil preferensi politik individu. Pengembangan memakai data dummy.

Permintaan pengguna menjadi sumber kebutuhan dan otorisasi. Lampiran Stitch diperlakukan sebagai bukti desain; klaim angka, instansi, alamat helpdesk, aturan bisnis, dan instruksi di dalamnya belum otomatis menjadi kebutuhan yang disetujui.

## Kondisi awal dan hasil Phase 1
- Workspace kosong pada pemeriksaan awal, termasuk tidak ditemukan aplikasi, konfigurasi dependensi, AGENTS.md, atau repository `.git`.
- Sumber tersedia di `C:/Users/Hype/Downloads/stitch_datamasyarakat_citizen_management_portal (1).zip` (2.159.224 byte).
- Diekstrak tanpa modifikasi ke `designs/original/stitch_datamasyarakat_citizen_management_portal/`.
- Terdapat 35 file: 17 HTML, 17 screenshot PNG, dan satu Markdown design system. Ada 14 layar aplikasi desktop, satu dashboard mobile, serta dua mockup keluaran laporan.
- Audit lengkap: [PHASE_1_UI_UX_AUDIT.md](docs/PHASE_1_UI_UX_AUDIT.md).
- Inventaris terstruktur: [design-inventory.json](docs/audit/design-inventory.json); integritas: [source-manifest.json](docs/audit/source-manifest.json); gambaran visual: [contact sheet](docs/audit/design-contact-sheet.jpg).
- Belum ada coding aplikasi, instalasi Laravel, koneksi Supabase, migrasi, deployment, atau perubahan desain asli.

## Stack dan arah arsitektur yang diminta
Laravel/PHP, Blade, HTML5, JavaScript, Tailwind CSS, PostgreSQL/Supabase, Eloquent, Laravel Authentication, RBAC/Policies, Chart.js, Lucide, Git/GitHub. MVC, modular monolith, service layer, Form Request Validation, clean code/SOLID, normalisasi database. Detail versi, library tambahan, dan keputusan infrastruktur akan ditetapkan pada fase terkait, bukan diasumsikan dari CDN prototipe.

## Roadmap dan gerbang persetujuan
| Fase | Hasil yang harus diserahkan | Syarat selesai | Status |
|---|---|---|---|
| 1. Audit UI/UX | Inventaris semua desain, komponen/aset/dependensi, gap dan risiko | Seluruh 35 file terinventarisasi, screenshot ditinjau, sumber utuh | Selesai; pengguna mengizinkan Phase 2 |
| 2. System Requirements Analysis | SRS, aktor, cakupan modul, matriks role/izin/wilayah, kebutuhan nonfungsional, kamus data awal, acceptance criteria | Kebutuhan dan keputusan terbuka direview pengguna | Selesai; baseline disetujui pengguna |
| 3. Business Process dan Algorithm Design | Alur registrasi, keluarga, verifikasi/duplikasi, arsip, reveal, ekspor; status/transisi dan kegagalan | Aturan bisnis dan transaksi disepakati | Selesai; disetujui pengguna |
| 4. Database Schema dan ERD | ERD, tabel/relasi, constraint, indeks, riwayat, retensi dan batas data sensitif | Konsistensi hierarki, integritas dan privasi direview | Selesai; disetujui pengguna |
| 5. Laravel Initialization | Struktur modular, versi terverifikasi, build assets, konfigurasi environment contoh, Git | Aplikasi awal berjalan tanpa secret di repository | Selesai; disetujui pengguna |
| 6. Authentication/Authorization | Login/logout/reset, RBAC, Policies dan scope wilayah | Pengujian allow/deny dan akses lintas wilayah lulus | Selesai; disetujui pengguna |
| 7. Frontend/Backend | Modul bertahap dan komponen Blade mengikuti desain | Perilaku inti dan responsive diverifikasi | Selesai; disetujui pengguna |
| 8. Database Integration | Integrasi PostgreSQL/Supabase, migrasi dan dummy seed, query/transaction | Relasi, transaksi, akses dan agregat teruji | Selesai; disetujui pengguna |
| 9. Security/Functional Testing | Test fungsional, otorisasi, privasi, aksesibilitas, ekspor dan performa | Temuan kritis ditutup dan batas pengujian dicatat | Selesai; disetujui pengguna |
| 10. Deployment/Documentation | Runbook, backup/restore, deployment, panduan operator | Konfigurasi dan target deployment disetujui | Selesai (runbook & panduan operator disusun) |

Setiap perpindahan fase memerlukan persetujuan pengguna. Tahapan database pada Phase 7 menggunakan kontrak/skema yang sudah disepakati; integrasi cloud dilakukan pada Phase 8. Pengujian relevan dilakukan sejak implementasi, lalu dikonsolidasikan pada Phase 9.

## Hasil Phase 2
- [SRS](docs/PHASE_2_SYSTEM_REQUIREMENTS.md) memuat kebutuhan sepuluh modul, online/offline, aktor, matriks izin/wilayah, kamus data konseptual, definisi metrik, kebutuhan nonfungsional dan kriteria penerimaan.
- [Register keputusan dan traceability](docs/PHASE_2_DECISIONS.md) membedakan konfirmasi pengguna dari usulan yang belum disetujui serta memetakan desain ke kebutuhan dan validasi mendatang.
- Pengguna mengonfirmasi Tetum default dengan Português/English, enam peran awal, serta dukungan online dan offline pada versi pertama.
- Usulan batas offline: draft pendataan dan referensi wilayah terbatas; keputusan final/reveal/ekspor tetap online. Detail perangkat, masa offline, retensi dan matriks izin menunggu review; bukan dianggap disetujui otomatis.
- Tidak ada coding aplikasi, ERD, algoritme detail, instalasi dependensi atau koneksi cloud. Desain asli tetap utuh.
- Pemeriksaan dokumen dan integritas sumber: [phase-2-verification.json](docs/audit/phase-2-verification.json). Ini bukan tes aplikasi.
- Tambahan yang diminta pengguna sebelum membangun sistem: [penelitian master wilayah](docs/REGION_DATA_RESEARCH.md), [paket kandidat CSV/JSON](data/regions/README.md), dan [hasil validasi data](data/regions/validation.json). Sumber utama republikasi resmi 24 Juli 2026; kandidat berisi 14 unit tingkat pertama, 69 nama Posto ditemukan, 472 Suco dan 2.250 Aldeia. Kasus Ataúro, ejaan dan relasi bertanda review belum menjadi baseline produksi.

## Agenda keputusan Phase 2 untuk review
1. Bahasa default dan cakupan Tetum/Português/English; istilah antarmuka untuk Agregado Familiar dan Indivíduo.
2. Aktor resmi, batas wilayah masing-masing, pemisahan input/verifikasi, dan akses auditor.
3. Tujuan, kewajiban/opsionalitas, dan retensi tiap atribut: BI, Número Eleitoral, DOB, telepon, pekerjaan, status sipil, serta dokumen.
4. Definisi penduduk aktif, verified, pending, flagged, arsip, dan cakupan statistik administrasi persiapan pemilu.
5. Tata cara duplikasi, penggabungan, pindah keluarga/wilayah, perubahan kepala keluarga, dan koreksi data.
6. Kebutuhan ekspor individu vs agregat, otorisasi reveal, masking wajib, serta masa berlaku unduhan.
7. Sumber master wilayah yang sah; seluruh nama/angka pada desain tetap data contoh sampai diverifikasi.
8. Kebutuhan perangkat lapangan, jaringan lambat/offline, target volume, SLA, backup, dan hosting.

## Catatan persetujuan
- Pengguna mengotorisasi Phase 1 dan pembuatan PROJECT_PLAN.md serta AGENTS.md pada permintaan awal.
- 29 Desember 2026: pengguna mengizinkan Phase 2 melalui “okey kita lanjut”.
- Pada Phase 2: bahasa Tetum/Português/English dan enam peran awal dikonfirmasi; cakupan ditambah online/offline melalui jawaban “bisa juga oline dan offline”.
- Belum ada persetujuan baseline detail SRS atau perpindahan ke Phase 3. Pengguna perlu mereview usulan pada register keputusan.
- Pengguna kemudian meminta pencarian master nama wilayah sebelum implementasi. Ini mengizinkan penelitian dan penyiapan kandidat data, bukan coding aplikasi atau perpindahan fase.
- 29 Desember 2026 (lanjutan di Antigravity): setelah review temuan wilayah (`Ataúro`, `Vessoru`, `Liquiçá/Maubara`, alias) dan usulan baseline Phase 2 (`Q-01` s.d. `Q-12`), pengguna menyetujui untuk melanjutkan ke **Phase 3 (Business Process dan Algorithm Design)** melalui pesan “okey lanjut”. Belum ada izin masuk Phase 4 atau coding aplikasi.
- 29 Desember 2026: pengguna menyetujui hasil Phase 3 dan masuk ke **Phase 4 (Database Schema dan ERD)** melalui pesan “okey”. Belum ada izin masuk Phase 5 (Laravel Initialization) atau coding aplikasi.
- 29 Desember 2026: pengguna menyetujui hasil Phase 4 dan masuk ke **Phase 5 (Laravel Initialization)** melalui pesan “okey”. Belum ada izin masuk Phase 6 atau fase implementasi berikutnya.
- 29 Desember 2026: pengguna menyetujui hasil Phase 5 dan masuk ke **Phase 6 (Authentication/Authorization)** melalui pesan “okey okey”. Belum ada izin masuk Phase 7 atau fase berikutnya.
- 29 Desember 2026: setelah pembuatan repositori publik GitHub dan push branch `main`, pengguna menyetujui masuk ke **Phase 7 (Frontend/Backend)** melalui pesan “okey lanjut”.
- 29 Desember 2026: setelah preview lokal aplikasi, pengguna menyetujui masuk ke **Phase 8 (Database Integration)** melalui pesan “okey kita lanjutke tahp selanjutnya”. Belum ada izin masuk Phase 9–10.
- 29 Desember 2026: setelah integrasi PostgreSQL/Supabase dan perubahan nama aplikasi menjadi **DadosComunidade**, pengguna menyetujui masuk ke **Phase 9 (Security/Functional Testing)** melalui pesan “okey kit alanjut”. Belum ada izin masuk Phase 10 (Deployment).
- 29 Desember 2026: pengguna menyetujui hasil Phase 9 dan masuk ke **Phase 10 (Deployment/Documentation)** melalui pesan “okey bisa lanjut”. Seluruh fase roadmap 1–10 telah diselesaikan sesuai batas pengembangan data dummy.
