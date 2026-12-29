# Phase 2 — Register keputusan dan cakupan

Tanggal: 29 Desember 2026. Referensi utama: [SRS](PHASE_2_SYSTEM_REQUIREMENTS.md).

## Keputusan yang telah dikonfirmasi pengguna
| ID | Keputusan | Bukti |
|---|---|---|
| D-01 | Phase 2 diizinkan | Pesan: “okey kita lanjut” setelah penutupan Phase 1 |
| D-02 | Tetum default; Português dan English didukung | Jawaban pertanyaan bahasa pada Phase 2 |
| D-03 | Enam peran awal disetujui; SYS tidak otomatis mengakses identitas lengkap | Jawaban “Sesuai sebagai rancangan awal” |
| D-04 | Versi pertama mencakup online dan offline | Jawaban “bisa juga oline dan offline” |
| D-05 | Cari dan siapkan kandidat master nama wilayah sebelum membangun sistem | Permintaan pengguna setelah penyerahan dokumen Phase 2; belum menyetujui data hasil ekstraksi sebagai master produksi |
| D-06 | Baseline Phase 2 (`Q-01` s.d. `Q-12`) dan kelanjutan ke Phase 3 disetujui sebagai dasar perancangan proses bisnis & algoritme | Pesan pengguna “okey lanjut” setelah ringkasan review wilayah dan usulan baseline Phase 2; `MAUBARALISSA` dan konfirmasi final kode resmi tetap ditandai sebagai catatan verifikasi sebelum seed produksi |
| D-07 | Pemisahan Portal Pendataan Publik (`/`) tanpa login untuk masyarakat dan Login (`/login`) khusus admin/petugas berizin | Klarifikasi pengguna: masyarakat dapat mengisi pendataan langsung dari website, sedangkan login hanya untuk admin/petugas yang diberi akses; publik tidak dapat melihat data penduduk lain |

Persetujuan D-03 hanya mencakup pembagian peran awal, belum setiap sel matriks izin SRS. D-04 belum menetapkan semua operasi dapat dilakukan offline.

## Usulan baseline untuk review
| ID | Keputusan yang diperlukan | Usulan | Dampak bila belum selesai |
|---|---|---|---|
| Q-01 | Batas fungsi offline | Draft individu/keluarga milik petugas; referensi wilayah terbatas; final review/merge/reveal/export online | Menentukan kontrak sinkronisasi dan keamanan lokal Phase 3 |
| Q-02 | Perangkat/browser offline | Perangkat petugas yang ditetapkan; perangkat bersama hanya online; jenis OS/browser dikonfirmasi sebelum pemilihan teknologi | Dukungan web storage dan proteksi perangkat belum bisa dijamin |
| Q-03 | Masa izin offline dan draft lokal | Usulan izin offline 24 jam; lock setelah habis; draft belum sync memerlukan recovery/login, tidak dihapus diam-diam | Angka belum disetujui; perlu desain recovery dan kebijakan retensi |
| Q-04 | Role/action matrix dan penugasan | Matriks SRS; satu role operasional aktif, scope eksplisit; verifikator tidak menyetujui pengajuan sendiri | Menentukan Policies dan pengujian deny/allow |
| Q-05 | Login dan sesi | Email petugas untuk awal, tanpa Officer ID; remember-me tidak default aktif pada workstation bersama; usulan idle online 30 menit | Selaraskan label desain dan keamanan sesi; sesi online berbeda dari izin offline |
| Q-06 | Data minimum dan bukti | Nama dan relasi wilayah/keluarga untuk final; DOB boleh unknown beralasan; BI bila tersedia; field tambahan dibatasi tujuan | Data dictionary perlu review sebelum ERD; status gender/eleitoral/dokumen belum final |
| Q-07 | Produksi: retensi/sumber wilayah/institusi | Belum menetapkan durasi legal; master resmi dan konten instansi harus dikonfirmasi | Tidak boleh memakai data contoh sebagai sumber resmi atau data nyata sebelum keputusan |
| Q-08 | Keluaran individual dan privasi agregat | Utamakan agregat; ekspor individu tersamar memerlukan permission; tanpa ekspor identitas penuh; usulan suppression sel <5 | Menentukan filter laporan dan kebijakan unduhan |
| Q-09 | Parameter ekspor | Usulan file kedaluwarsa 24 jam dan URL unduhan singkat; pemeriksaan izin ulang tiap unduhan | Retensi file/antrean belum keputusan final |
| Q-10 | Beban, recovery, zona waktu | Target pilot 100.000 dummy/20 aktif, p95 ≤2 s; RPO 24 h/RTO 8 h; tampilan Asia/Dili | Perlu bukti benchmark dan konfirmasi infrastruktur; bukan SLA produksi |
| Q-11 | Sidebar dan cakupan mobile | Pertahankan referensi utama; pilih ukuran konsisten saat review visual; semua menu berizin tersedia mobile | Jangan mengubah original; perubahan visual perlu dicatat |
| Q-12 | Penerjemahan | Seluruh label/error/status tiga bahasa; review penutur kompeten sebelum rilis | Kualitas bahasa belum dapat dibuktikan hanya dari source English |
| Q-13 | Baseline geografis dan pengecualian Ataúro | Review [paket kandidat wilayah](../data/regions/README.md) dari sumber resmi 2026; Posto Ataúro tetap null sampai bentuk hierarki disepakati; koreksi/ejaan/relasi ditelusuri sumbernya | Jangan membuat seed atau menerapkan Posto wajib universal sebelum review |

Usulan di atas tidak dianggap disetujui karena belum ada penolakan atau karena waktu berlalu. Review dapat mengubahnya sebelum baseline dibekukan. Phase 3 dapat mengolah usulan yang secara eksplisit diterima pengguna; masalah produksi yang belum terselesaikan tetap menjadi gerbang sebelum data nyata.

## Penelusuran desain → kebutuhan → validasi mendatang
| Modul / referensi Stitch | Kebutuhan SRS | Validasi utama |
|---|---|---|
| login_desktop | FR-AUTH-01/02, FR-USR-01 | Login gagal, sesi, reset, akun nonaktif, tanpa pendaftaran publik |
| administrative_dashboard_desktop/mobile | FR-DASH-01, FR-REP-01 | Angka/scope/snapshot konsisten; semua menu role dapat diakses mobile |
| citizen_management_desktop; citizen_search_lookup_desktop; citizen_detail_edit_desktop | FR-CIT-01/02/03/04, FR-ACCESS-01 | Search scoped, validasi, tanpa identitas lengkap di respons unauthorized, stale update |
| citizen_registration_form_desktop | FR-CIT-01, FR-HH-01, FR-VER-02 | Empat tahap, hierarki valid, cek duplikat tanpa auto-merge |
| household_management_desktop | FR-HH-01/02 | Keanggotaan unik aktif, kepala aktif, perpindahan atomik |
| administrative_region_management_desktop | FR-REG-01 | Scope dan integritas hierarki, unit terpakai tidak dihapus sembarangan |
| data_verification_review_desktop | FR-VER-01/02 | Pemisahan pengaju/verifikator, alasan, konflik versi, audit |
| user_management_roles_desktop | FR-USR-01, FR-ACCESS-01 | Seluruh aksi matriks diuji allow/deny serta lintas wilayah |
| reports_analytics_desktop; data_export_templates_desktop; pdf_report_template_a4; excel_data_template.xlsx | FR-REP-01, FR-EXP-01/02 | Periode/denominator, berkas aktual, permission generate/download, expired/failure |
| audit_logs_desktop | FR-AUD-01 | Kelengkapan metadata tanpa nilai sensitif; akses audit scoped |
| system_settings_desktop | FR-SET-01, FR-I18N-01 | Tidak dapat menonaktifkan invariant, tiga bahasa konsisten |
| Offline (tambahan dari pengguna; belum ada layar Stitch) | FR-OFF-01/02/03/04/05 | Reload, retry, jaringan terputus, konflik, pencabutan scope, izin kedaluwarsa, storage gagal |

Seluruh modul tunduk pada NFR keamanan, privasi, transaksi, responsive, aksesibilitas dan maintainability; kebutuhan offline menambah pengujian khusus perangkat/jaringan. Daftar ini adalah rencana penerimaan, bukan laporan tes lulus.
