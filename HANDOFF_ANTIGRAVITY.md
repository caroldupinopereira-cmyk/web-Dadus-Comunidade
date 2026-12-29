# Serah Terima DataMasyarakat untuk Antigravity

Diperbarui: 29 Desember 2026. Dokumen ini merangkum pekerjaan nyata yang telah dilakukan dan batas persetujuan pengguna. Baca berkas sumber yang dirujuk sebelum melanjutkan; jangan mengulang audit dari awal atau menganggap semua usulan sudah disetujui.

## 1. Proyek dan lokasi

Nama proyek: **DataMasyarakat**, sistem pendataan masyarakat Timor-Leste untuk administrasi persiapan pemilu. Sistem harus netral dan tidak membangun profil preferensi politik individu. Gunakan data penduduk dummy selama pengembangan.

Workspace Windows:
`C:\Users\Hype\Desktop\OneDrive\Documents\All Project\web-Dadus-Comunidade`

Stack yang diminta: Laravel/PHP, Blade, HTML5, JavaScript, Tailwind CSS, PostgreSQL pada Supabase, Eloquent, Laravel Authentication, RBAC dan Policies, Chart.js, Lucide, Git/GitHub. Arsitektur: MVC, modular monolith, service layer, Form Requests, clean code/SOLID dan normalisasi database. Versi paket belum dipilih atau diverifikasi.

## 2. Status paling penting

**Belum ada aplikasi Laravel.** Pekerjaan yang selesai adalah audit desain, dokumentasi kebutuhan, dan penyiapan kandidat data wilayah. Belum ada ERD, rancangan algoritme detail, controller/model/Blade aplikasi, migrasi/seeder, koneksi Supabase, autentikasi, build frontend atau deployment. Pada pemeriksaan terakhir belum ada folder `.git`.

Phase 1 selesai. Dokumen Phase 2 telah disusun, tetapi baseline detail masih menunggu review. **Phase 3 belum secara eksplisit diizinkan.** Pengguna mengarahkan pekerjaan tambahan berupa pencarian data wilayah sebelum membangun sistem, lalu meminta serah terima untuk melanjutkan di Antigravity.

Aturan pengguna: periksa workspace, rencanakan sebelum coding, kerjakan per fase, minta persetujuan sebelum berpindah fase, jelaskan perubahan/alasan/pengujian, dan jangan mengubah atau menghapus desain asli tanpa persetujuan. Jangan menyamakan perpindahan alat/agen dengan persetujuan semua fase berikutnya.

## 3. Urutan berkas yang perlu dibaca

1. [AGENTS.md](AGENTS.md): aturan permanen proyek.
2. [PROJECT_PLAN.md](PROJECT_PLAN.md): roadmap dan catatan persetujuan.
3. [SRS Phase 2](docs/PHASE_2_SYSTEM_REQUIREMENTS.md): kebutuhan fungsional/nonfungsional, aktor, matriks izin, kamus data awal dan penerimaan.
4. [Register keputusan Phase 2](docs/PHASE_2_DECISIONS.md): keputusan pengguna vs usulan yang belum final.
5. [README kandidat wilayah](data/regions/README.md) dan [laporan penelitian wilayah](docs/REGION_DATA_RESEARCH.md).
6. [Audit UI/UX Phase 1](docs/PHASE_1_UI_UX_AUDIT.md), kemudian desain HTML/PNG yang relevan.

## 4. Phase 1 yang sudah dikerjakan

Workspace awal kosong. Arsip pengguna berada di:
`C:\Users\Hype\Downloads\stitch_datamasyarakat_citizen_management_portal (1).zip`

Arsip telah diekstrak tanpa modifikasi ke:
`designs/original/stitch_datamasyarakat_citizen_management_portal/`

Terdapat **35 file**: 17 HTML, 17 PNG, satu Markdown design system. Cakupannya 14 layar aplikasi desktop, satu dashboard mobile, dan dua mockup keluaran laporan. Semua sepuluh modul utama terwakili secara visual.

Artefak audit:
- `docs/audit/design-inventory.json`: teks, field, aset, token/breakpoint dan script setiap layar.
- `docs/audit/design-contact-sheet.jpg`: ringkasan visual.
- `docs/audit/source-manifest.json`: ukuran/hash 35 sumber asli.
- `docs/audit/verification.json`: hasil pemeriksaan Phase 1.

Temuan penting untuk implementasi nanti:
- Hanya dashboard mempunyai layar mobile khusus; drawer mobile belum mencantumkan seluruh Governance.
- Wizard registrasi hanya menampilkan tahap 2 dari 4.
- Folder `excel_data_template.xlsx` berisi HTML/PNG, bukan workbook; template PDF juga masih HTML/PNG.
- Login, save, archive dan export hanya simulasi UI; jangan menganggap ada backend atau file export nyata.
- BI/nomor eleitoral lengkap tertanam di DOM/atribut data pada mockup. Implementasi harus masking server-side dan memeriksa izin reveal.
- Builder ekspor memasukkan judul input melalui `innerHTML`; jangan menyalin pola itu untuk data pengguna.
- Angka statistik dan periode antarlayar tidak konsisten; jangan menjadikan contoh Stitch data resmi.
- Referensi sticker sheet `components/` disebut dalam design system tetapi tidak tersedia.
- Tailwind CDN, Google Fonts dan Lucide `@latest` dipakai prototipe; Chart.js belum terpasang. Build produksi memerlukan pemilihan versi dan asset pipeline.
- Referensi utama: biru `#135B91`, sidebar navy `#172638`, Inter dan Spline Sans Mono, light/dark. Ada konflik sidebar 260/72 px pada dokumen vs 256/80 px pada HTML yang perlu keputusan visual.

Audit dilakukan pada source dan screenshot, bukan pengujian browser/runtime. Semua desain asli tetap utuh.

## 5. Phase 2 dan keputusan pengguna

Dokumen SRS memuat **24 kebutuhan fungsional** dan **12 kebutuhan nonfungsional**, mencakup sepuluh modul, matriks role/scope, kamus data konseptual, definisi metrik, penerimaan, responsive, privasi serta online/offline.

Yang telah dikonfirmasi langsung oleh pengguna:
- Tetum adalah bahasa utama; Português dan English didukung.
- Enam peran awal: Administrator Sistem, Administrator Data Nasional, Registrar Município, Operator Pendataan, Verifikator Suco dan Auditor baca-saja.
- Administrator Sistem tidak otomatis mendapat akses identitas lengkap.
- Versi pertama harus mendukung **online dan offline**.

Yang masih berupa usulan, bukan keputusan final:
- Rincian setiap sel matriks izin, satu role operasional aktif, aturan penugasan dan pemisahan pengaju/verifikator.
- Batas offline: pendataan draft individu/keluarga dan referensi wilayah terbatas; verifikasi final, merge, reveal, ekspor dan perubahan role tetap online.
- Masa offline 24 jam, idle online 30 menit, expiry ekspor, retensi, login email saja, field minimum/opsional, suppression agregat kecil dan target beban/recovery.
- Jenis OS/browser/perangkat lapangan, proteksi data lokal dan kebutuhan pemulihan draft.

Offline harus mempunyai antrean, retry idempotent, validasi ulang server, versi master wilayah dan deteksi konflik. Draft lokal tidak dianggap tersinkron/verified atau masuk angka resmi. Pencabutan akses server tidak dapat diketahui perangkat terputus seketika; jangan menjanjikan remote wipe atau jaminan keamanan offline tanpa desain dan pengujian.

## 6. Data wilayah yang sudah dicari dan disiapkan

Pengguna meminta nama Município → Posto Administrativo → Suco → Aldeia sebelum implementasi. Pencarian web menemukan sumber resmi yang lebih baru daripada contoh desain dan beberapa dataset publik lama.

Sumber utama: **Diploma Ministerial 31/2026**, republikasi terkoreksi melalui **Declaração de Retificação 3/2026, 24 Juli 2026**, Jornal da República Série I 29 B:
https://www.mj.gov.tl/jornal/public/docs/2026/serie_1/SERIE_I_NO_29_B.pdf

Pembanding nama Posto: DM 86/2023 pada edisi 49 D tanggal 29 Desember 2023, Pasal 32 halaman 37–39:
https://www.mj.gov.tl/jornal/public/docs/2023/serie_1/SERIE_I_NO_49_D.pdf

Pembanding hubungan 10 Suco Lautém:
https://lautem.gov.tl/municipality-post-administrative/lautem/

Sumber dan waktu penelusuran dicatat pada `data/regions/source-register.json`. PDF asli tersimpan di `data/regions/sources/`. Republikasi Juli 2026 adalah sumber terkini yang ditemukan dalam penelusuran ini; jangan mengklaim sudah ada konfirmasi menyeluruh atas setiap perubahan berikutnya sampai tanggal produksi.

Hasil kandidat:
| Tingkat | Jumlah |
|---|---:|
| Unit tingkat pertama | 14 |
| Nama Posto ditemukan | 69 |
| Suco | 472 |
| Aldeia | 2.250 |

Jumlah 69 adalah hasil inventaris nama kandidat, bukan pernyataan jumlah Posto nasional final. Unit tingkat pertama mencakup status khusus; jangan menyamakan seluruhnya secara hukum hanya karena ditempatkan dalam satu dropdown.

Berkas yang siap direview:
- `data/regions/regions-flat.csv`: 2.250 baris dengan rantai wilayah, nomor halaman, versi dan status relasi.
- `data/regions/regions-candidate.json`: array berelasi untuk unit pertama, Posto, Suco dan Aldeia.
- `municipalities.csv`, `postos.csv`, `sucos.csv`, `aldeias.csv`, `summary.csv` dalam direktori yang sama.
- `lautem-crosswalk.csv`: pencocokan resmi tambahan untuk 10 Suco Lautém.
- `validation.json`: hasil pemeriksaan struktur dan catatan sumber.
- `extraction-raw.json`, `posto-groups-review.json`: intermediate penelitian.
- `extract_regions.py`, `prepare_candidates.py`: alat penelitian/konversi, bukan kode aplikasi atau seeder.

**Seluruh dataset masih kandidat, belum disetujui sebagai master produksi dan belum diimpor ke PostgreSQL/Supabase.** CSV memakai UTF-8 BOM; JSON mempertahankan null. ID M/P/S/A adalah ID kandidat snapshot penelitian, bukan kode resmi/ISO atau ID stabil lintas versi.

### Temuan data yang tidak boleh hilang

1. Ataúro: kolom Posto kosong pada lampiran III halaman 12. Lima Suco/19 Aldeia tetap tercatat dengan Posto null. Jangan membuat Posto fiktif untuk memaksakan hierarki. Rancangan ERD dan validasi wajib mengakomodasi keputusan atas pengecualian ini.
2. Nomor Suco `354` tercetak dua kali: MAUBARALISSA di Liquiçá (halaman 63) dan ILIHEU di Manatuto (halaman 66). Nomor `344` tidak tercetak. Nomor sumber dipertahankan, bukan diganti diam-diam atau dipakai sebagai primary key unik.
3. Sepuluh Suco Lautém memiliki label Posto kosong dalam PDF. Relasi dilengkapi dari portal resmi dan diberi status/sumber tambahan yang eksplisit.
4. Pemisah Liquiçá/Maubara tidak jelas pada peralihan halaman 63/64. Penetapan kandidat Maubara mulai Aldeia 1662 mengikuti review label halaman 64 dan ditandai khusus.
5. VESSORU halaman 84 dibaca mengikuti kelanjutan UATULARI karena posisi garis kolom pertama; ada catatan untuk konfirmasi Posto sebelum produksi. Jangan menghapus catatan atau mengoreksi berdasarkan dugaan.
6. Ejaan/aksen/angka Romawi dan Arab/nama sumber dipertahankan. Contoh variasi REMIXIO/Remexio dan LIQUIDOE/Lequidoe perlu alias bersumber, bukan penggantian otomatis.

## 7. Pemeriksaan yang sudah dijalankan

- 35 file desain diperiksa terhadap arsip/manifest; tetap sama.
- Seluruh 84 halaman lampiran dari PDF 86 halaman diekstrak secara geometris; bukan OCR atau salinan manual.
- Jumlah 472 Suco dan 2.250 Aldeia cocok dengan deklarasi sumber.
- Nomor Aldeia tepat 1–2250, setiap Aldeia memiliki satu induk Suco, dan jumlah Aldeia tiap Suco cocok dengan jumlah tercetak.
- ID kandidat unik, hubungan induk yang tidak null valid dan konsisten wilayahnya, CSV/JSON cocok, serta tidak ditemukan nama ganda dalam induk yang sama pada pemeriksaan yang dijalankan.
- Setelah pencocokan Lautém, hanya lima Suco Ataúro/19 Aldeia yang memiliki Posto null.
- Tautan dokumen lokal yang diperiksa valid.
- Review visual sampel/peralihan: halaman 5, 8, 12, 54, 55, 56, 63, 84. **Belum semua ejaan diperiksa manusia satu per satu.**

Tidak ada tes aplikasi, keamanan offline, database, browser atau deployment yang sudah lulus; semuanya belum diimplementasikan. Jangan menyebut pemeriksaan dokumen sebagai functional test aplikasi.

## 8. Folder tmp

`tmp/pdfs/` berisi gambar halaman PDF untuk review. `tmp/region-pdf-tools/` dan `tmp/research-python/` berisi paket Python sementara untuk penelitian PDF. Keduanya bukan dependensi Laravel. Folder `tmp/` sudah diabaikan oleh `.gitignore`.

Pengguna telah diberi penjelasan bahwa `tmp/` boleh dihapus tanpa menghilangkan data/desain penting; namun **belum ada penghapusan yang dilakukan**. Jika dihapus, ekstraksi ulang memerlukan environment alat penelitian baru. Hasil penting berada di `data/regions/`, `docs/`, dan `designs/original/`. Jangan menganggap izin diskusi folder sebagai perintah menghapusnya.

## 9. Langkah berikutnya untuk agen penerus

1. Baca AGENTS, rencana, SRS, register keputusan dan README wilayah. Periksa perubahan workspace yang mungkin dibuat pengguna setelah serah terima ini.
2. Lanjutkan review kandidat geografis: Ataúro, Vessoru, transisi Liquiçá/Maubara, ejaan/alias dan kode resmi. Simpan keputusan berikut sumbernya; jangan langsung membuat seed produksi.
3. Sajikan baseline kebutuhan yang konkret untuk persetujuan pengguna, terutama batas offline, matriks izin dan pengecualian hierarki wilayah. Hindari menanyakan ulang bahasa, enam peran awal atau kebutuhan online/offline yang sudah dikonfirmasi.
4. Setelah persetujuan eksplisit, mulai **Phase 3: Business Process dan Algorithm Design**. Rancang alur registrasi, keluarga/perpindahan, review/duplikasi, arsip, reveal, ekspor, serta draft/sinkronisasi/konflik offline. Ini belum dikerjakan.
5. Sesudah review dan persetujuan fase berikutnya, Phase 4 membuat ERD/skema. Phase 5 baru inisialisasi Laravel setelah perencanaan Phase 1–4 selesai dan diizinkan.
6. Terus catat perubahan, alasan dan hasil verifikasi pada dokumen proyek. Desain asli tidak boleh diubah tanpa izin.

## 10. Prompt singkat untuk memulai di Antigravity

> Lanjutkan proyek DataMasyarakat pada workspace ini. Mulai dengan membaca HANDOFF_ANTIGRAVITY.md, AGENTS.md dan PROJECT_PLAN.md, lalu SRS/register keputusan serta data/regions/README.md. Phase 1 sudah selesai; dokumen Phase 2 dan kandidat wilayah resmi telah disiapkan, tetapi baseline detail serta Phase 3 belum disetujui. Jangan coding aplikasi dulu. Bantu review kebutuhan dan temuan wilayah, terutama Ataúro, Vessoru, alias dan batas offline. Pertahankan seluruh desain asli dan jangan mengulang pekerjaan yang sudah selesai. Jelaskan hasil review serta ajukan persetujuan sebelum berpindah fase.
