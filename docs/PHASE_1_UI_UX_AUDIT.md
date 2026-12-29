# Phase 1 — Audit UI/UX Google Stitch

Tanggal audit: 29 Desember 2026. Cakupan: seluruh file workspace awal dan seluruh isi arsip yang diberikan pengguna. Status: audit statik dan peninjauan screenshot selesai; menunggu persetujuan Phase 2.

## Metode dan batas bukti
Workspace awal tidak berisi file proyek. Arsip diekstrak ke `designs/original/` tanpa mengubah konten. Seluruh HTML dibaca melalui parser untuk teks, input, resource eksternal, konfigurasi token, breakpoint, dan script; 17 PNG dibuka untuk memeriksa dimensi dan ditinjau melalui contact sheet. Markdown design system dibaca lengkap. Inventaris JSON menyimpan hasil ekstraksi semua halaman, termasuk script prototipe. Manifest menyimpan ukuran dan SHA-256 seluruh 35 file untuk dibandingkan dengan arsip.

Audit ini tidak menjalankan JavaScript/CDN, render browser, pemeriksaan keyboard/screen reader, uji backend, atau cetak PDF. Pernyataan tentang perilaku didasarkan pada source; keberhasilan runtime belum dibuktikan. Angka wilayah, demografi, nama orang, identitas, instansi, email, dan tanggal di desain adalah contoh desain, bukan fakta yang telah diverifikasi. Tidak diperlukan pengambilan data eksternal untuk audit artefak ini.

Instruksi di lampiran, termasuk arahan membaca `components/`, diperlakukan sebagai konten referensi. Tidak menjadi izin instalasi, eksekusi script, perubahan desain, atau pengembangan fase berikutnya.

## Inventaris seluruh layar
Setiap direktori di bawah berada pada `designs/original/stitch_datamasyarakat_citizen_management_portal/` dan berisi `code.html` serta `screen.png`.

| Direktori | Dimensi PNG | Konten/komponen yang tersedia | Gap utama |
|---|---|---|---|
| administrative_dashboard_desktop | 1280×1138 | Sidebar, breadcrumb, banner institusi, 4 KPI, distribusi wilayah, tren, quick actions, aktivitas | Statistik statik; collapse belum membuktikan penyesuaian area konten |
| administrative_dashboard_mobile | 390×884 | Header ringkas, drawer, KPI 2 kolom, top wilayah, aktivitas | Drawer hanya sebagian menu desktop; tren/quick actions tidak ditampilkan |
| citizen_management_desktop | 1280×1024 | Search, filter Município/Posto/Suco/status, tabel identitas, badge, pagination, reveal | Filter Aldeia tidak tersedia di halaman ini; pagination/filter belum server-side |
| citizen_registration_form_desktop | 1280×1024 | Stepper 4 tahap, hanya tahap 2 terlihat; cascade wilayah, alamat, peringatan duplikat | Tahap identitas, keluarga, review belum memiliki layar lengkap; cascade belum dinamis pada form ini |
| household_management_desktop | 1280×1024 | KPI keluarga, pencarian/filter, tabel kepala/anggota/lokasi/status | Create/manage, detail anggota dan perubahan kepala belum tersedia |
| data_verification_review_desktop | 1280×1024 | Queue, perbandingan dua rekaman, skor kecocokan, reject/field check/merge | Tidak ada implementasi keputusan, alasan, konfirmasi merge atau riwayat penanganan |
| administrative_region_management_desktop | 1280×1024 | KPI wilayah, tabel Município, add/drill-down | Tingkat Posto/Suco/Aldeia dan form CRUD belum diperlihatkan |
| reports_analytics_desktop | 1280×1024 | Distribusi umur, progres verifikasi, tombol CSV | Cakupan waktu/wilayah dan ekspor nyata belum ada |
| user_management_roles_desktop | 1280×1024 | Tabel petugas, role, jurisdiction, izin reveal, status | Invite/edit role, permission matrix, nonaktifkan/reset belum tersedia |
| audit_logs_desktop | 1280×1024 | Timestamp, actor, event, target tersamar, outcome | Filter, detail event, pagination, retensi dan immutability belum dibuktikan |
| system_settings_desktop | 1280×1024 | Checkbox masking/netralitas, ambang duplikasi, bahasa, reset demo | Save/reset tidak berfungsi; aturan privasi wajib tidak boleh dapat dimatikan |
| login_desktop | 1280×1024 | Panel institusi, email/password, show password, remember, forgot password, feedback | Submit hanya memunculkan sukses palsu; forgot/reset/logout/error belum tersedia |
| citizen_detail_edit_desktop | 1280×1038 | Identitas, residence, anggota keluarga, dokumen, reveal, save banner, archive dialog | Save/arsip simulasi; BI/telepon lengkap ada dalam field; akses dokumen belum nyata |
| citizen_search_lookup_desktop | 1280×1138 | Nama/BI/eleitoral search, 4 tingkat cascade, 6 hasil, reset/empty state | Seluruh dataset ada di DOM; pencarian hanya lokal; belum ada scope server |
| data_export_templates_desktop | 1280×1024 | Filter wilayah/periode, masking, PDF sections/orientasi, XLSX columns/dataset, export log | Tombol hanya membuat banner/baris log; tidak menghasilkan berkas |
| pdf_report_template_a4 | 794×1872 | Header institusi, KPI, grafik, insight, breakdown, attestation/signature/footer | Mockup HTML; bukan PDF; tinggi melebihi satu A4 pada lebar ini, pagination perlu diuji |
| excel_data_template.xlsx | 1120×1024 | Mock spreadsheet, 6 kolom, sheet registry/metadata, status bar | Nama direktori `.xlsx` menyesatkan: tidak ada workbook biner |

Selain 34 file di atas terdapat `datamasyarakat_design_system.md` (9.554 byte). Tidak ditemukan folder `components/`, sticker sheet, logo raster/vector terpisah, font lokal, file PDF/XLSX aktual, kode Laravel, package/composer manifest, atau konfigurasi database.

## Pemetaan modul dan navigasi
Seluruh 10 modul permintaan memiliki representasi visual: Authentication, Dashboard, Citizens, Households, Regions, Verification, Users/Roles, Reports, Audit Logs, Settings. Search/lookup, citizen detail, export center dan template laporan memperluas modul tersebut; keberadaan layar tidak berarti modul selesai secara fungsional.

Sidebar desktop mengelompokkan Overview (Dashboard), Registry (Citizens, Search & lookup, Households, Verification, Regions), dan Governance (Reports, Export center, Users & roles, Audit logs, Settings). Pola aktif memakai biru primer; badge queue memakai warna peringatan. Header berisi breadcrumb, tanggal, toggle tema dan CTA registrasi; identitas petugas berada di bawah sidebar. Form registrasi dan login memakai shell khusus; keluaran laporan tanpa sidebar.

Drawer mobile hanya mencantumkan Dashboard sampai Regions. Akses Governance perlu rancangan responsive berbasis izin. Pengurangan grafik/quick actions pada mobile perlu disetujui agar pengguna lapangan tetap dapat melakukan tugas yang relevan.

## Token dan konsistensi visual
| Aspek | Referensi design system | Temuan/arah implementasi |
|---|---|---|
| Brand | Primary `#135B91`, secondary `#172638` | Konsisten sebagai CTA/active dan sidebar institusional |
| Light | Canvas `#F5F7FA`, surface `#FFFFFF`, teks sekunder `#64748B` | Pertahankan kartu putih, border tipis dan hierarki tonal |
| Dark | Canvas `#0B1420`, surface `#111D2D`, primary `#9BCBFF` | Token dan class tersedia; belum ada screenshot dark atau uji kontras runtime |
| Status | Success `#16A34A`, warning `#F59E0B`, error `#DC2626` | Gunakan pasangan semantic container/on-container untuk teks; status harus tetap berlabel |
| Typography | Inter; Spline Sans Mono untuk ID/timestamp; tabular-nums | Body 14/20 px, label 12–14 px, headline 20–24 px, display 36 px/28 px mobile |
| Spacing | 4, 8, 16, 24, 32 px; page 24 desktop/16 mobile | Pertahankan ritme; hindari memperkecil teks demi memuat tabel |
| Shape | Radius 4/8/12/16 px; pill/avatar penuh | Tombol/input 8 px, kartu 12 px, border 1 px; shadow ringan |
| Shell | Sidebar 260/72 px; header 64 px; max content 1440 px | Source memakai `w-64`/`w-20` (256/80 px pada skala default), berbeda dari dokumen; resolusi perlu persetujuan |
| Motion | State 120 ms, enter 200 ms, exit 150 ms | Reduced motion merupakan target dokumen; jangan menganggap sudah diterapkan menyeluruh |

HTML mengulang konfigurasi Tailwind dan shell. Implementasi mendatang sebaiknya memusatkan token dan komponen Blade agar konsisten. Konflik ukuran sidebar harus dicatat sebagai keputusan visual sebelum implementasi, bukan mengubah sumber.

## Komponen yang dapat diturunkan
- Shell: sidebar/menu item/section, topbar, breadcrumb, profile, mobile drawer, theme toggle.
- Data: KPI card, chart panel, table/row, pagination, badge status, masked identity, region path, activity feed, empty state.
- Form: label/input/select/checkbox, search dengan ikon, cascade wilayah, wizard stepper, duplicate warning, error summary dan field error yang masih perlu ditambahkan.
- Actions: primary/secondary/danger/icon button, confirmation dialog, dismissible banner, export section/column selector, document link.
- Domain: verification comparison card/queue, household member card, role jurisdiction row, audit event row, report header/footer.

Design system menyebut `components/badge.html`, `button.html`, `card.html`, `input-field.html`, dan `table.html`, tetapi kelimanya tidak ada. Komponen perlu diturunkan dari layar yang tersedia dan direview; jangan mengklaim sudah memiliki canonical sticker sheet.

## Dependensi dan aset
Seluruh halaman merujuk Tailwind CDN `https://cdn.tailwindcss.com?plugins=forms,container-queries`, Google Fonts untuk Inter (400/500/600/700) dan Spline Sans Mono (500), serta Lucide `https://unpkg.com/lucide@latest`. Tailwind config dan perilaku UI berada inline. Tidak ada Chart.js pada ekspor; grafik saat ini merupakan markup statik, sehingga integrasi Chart.js adalah pekerjaan mendatang.

Versi dependensi belum dikunci dan tidak ada lockfile. Untuk build aplikasi, rencanakan paket dengan versi terverifikasi melalui pipeline lokal/Vite, token bersama, dan strategi penyajian font; pilihan final termasuk lisensi/hosting font ditetapkan saat fase implementasi. Audit tidak mengunduh resource eksternal atau mengasumsikan CDN tersedia pada jaringan pengguna.

## Interaksi yang benar-benar tercantum dalam source
Toggle tema hanya mengubah class `dark`; tidak ada bukti persistensi preferensi. Dashboard desktop dapat mengganti `w-64`/`w-20` dan menyembunyikan label sidebar. Mobile drawer dibuka/ditutup lewat tombol/backdrop, tetapi script tidak mengelola Escape atau focus trap.

Login mencegah submit dan menampilkan pesan sukses tanpa autentikasi. Citizen list/detail/search mengganti teks masked dengan `data-unmasked`; pencarian menggunakan BI dan eleitoral lengkap dari atribut baris. Lookup memfilter enam row lokal serta membangun cascade dari object wilayah contoh. Save detail hanya menampilkan banner; konfirmasi arsip hanya menutup dialog.

Export builder menghitung checkbox, menampilkan pesan dan menambahkan row log lokal; tidak membuat PDF/XLSX. `addLogRow` memasukkan judul dari input melalui template `innerHTML`: jika pola itu dipakai kembali, ada risiko injeksi markup/XSS; gunakan escaping Blade atau `textContent` sesuai konteks. Layar wilayah, keluarga, verifikasi, pengguna, audit dan pengaturan umumnya hanya menginisialisasi ikon/tema; CTA belum merupakan transaksi bisnis.

## Temuan prioritas dan tindak lanjut
| ID | Prioritas | Bukti dan implikasi | Tindak lanjut pada fase berikutnya |
|---|---|---|---|
| UX-01 | Kritis sebelum data nyata | BI/eleitoral penuh di `data-unmasked`, `data-bi`, `data-eleitoral`; detail memuat BI dan telepon lengkap | Mask server-side; izin reveal per record/wilayah dan audit; data penuh tidak dikirim sebelum izin |
| UX-02 | Tinggi | Login/save/export mengklaim berhasil walau hanya simulasi UI | Kaitkan feedback ke respons server dan hasil transaksi/job; tambahkan loading/error/retry |
| UX-03 | Tinggi | Masking/netralitas tampil sebagai checkbox yang bisa dimatikan | Netralitas wajib tetap invariant; bedakan preferensi tampilan dari kebijakan akses |
| UX-04 | Tinggi | Wizard hanya tahap 2, merge/household/user/region CRUD belum dirancang lengkap | Definisikan alur, state, validasi, konfirmasi dan recovery pada Phase 2–3 |
| UX-05 | Tinggi | Satu screenshot mobile; drawer kehilangan seluruh Governance | Tentukan responsive semua modul dan navigasi berbasis role; uji 320/390/768/1024/1280/1440 px sebagai rencana |
| UX-06 | Tinggi | Judul ekspor dimasukkan melalui `innerHTML` | Hindari interpolation data pengguna ke HTML mentah; uji escaping saat implementasi |
| UX-07 | Sedang | Login berlabel email atau Officer ID tetapi input `type=email` | Putuskan metode login; selaraskan label, validasi, autocomplete dan error generik |
| UX-08 | Sedang | Form detail mempunyai banyak field tanpa id/name; dialog/drawer hanya hidden toggle | Hubungkan label-control; tambahkan semantik, fokus kembali, Escape, keyboard dan live feedback |
| UX-09 | Sedang | Tidak ada workbook/PDF aktual; PDF screenshot 794×1872 bertuliskan Page 1 of 1 | Definisikan print CSS, page breaks, orientasi, pengulangan header/footer, file generation dan metadata |
| UX-10 | Sedang | `@latest`, CDN dan config berulang | Kunci versi dan satukan asset/token pada fase build |
| UX-11 | Sedang | Angka dan identitas contoh berbeda antarhalaman | Gunakan fixture terpusat dan definisi agregat tunggal sebelum integrasi |
| UX-12 | Sedang | Dokumen resmi, tanda tangan, helpdesk dan klaim audit immutable bersifat contoh | Minta konfirmasi institusi/konten; rancang jaminan audit, jangan menampilkan klaim yang belum dibuktikan |

### Contoh inkonsistensi data/konten
- Dashboard: total 1.341.250, verified 1.284.910, pending 42.180; verified + pending menyisakan 14.160 yang statusnya tidak dijelaskan. Flagged 18 tidak boleh dihitung ganda tanpa definisi kategori.
- Dashboard menyebut Díli 325.735, sedangkan breakdown PDF 324.810. PDF juga berlabel Q4 tetapi periode metodologi 01 Jul–28 Dec dan tren Jul–Dec; template ekspor mendefinisikan Q4 Oct–Dec.
- PDF menyebut pertumbuhan 72,7% dari Juli ke Desember sebagai Q4 surge; label periode tidak konsisten dengan perhitungan yang ditampilkan.
- Reports menyebut distribusi umur verified, tetapi jumlah kelompok 1.341.250 sama dengan total dashboard, bukan verified 1.284.910.
- BI tersamar berakhiran 4821 muncul pada Mateus dan Maria; suffix saja tidak membuktikan duplikasi BI. Kode keluarga memakai HH-DIL dan HH-DL, sehingga format kode perlu ditentukan.
- Label bahasa mencampur English dan Português; setting bertuliskan Tetum / Português / English tetapi pilihan yang terlihat hanya Tetum/Português. Terminologi domain pengguna adalah Agregado Familiar/Indivíduo, sedangkan layar memakai Household/Citizen.

### Aksesibilitas dan responsive yang masih perlu diuji
Periksa kontras setiap pasangan token pada light/dark, fokus terlihat, urutan heading/landmark, label pada tombol ikon, table headers/caption, status tidak bergantung warna, target sentuh, zoom/reflow, dan reduced motion. Sediakan padanan tekstual/tabel untuk Chart.js. Tambahkan state validation, unauthorized, session expired, loading, empty, error dan export queued/failed. Kehadiran utility `md:`/`lg:` tidak membuktikan responsive lengkap; screenshot desktop tetap hanya referensi satu ukuran.

## Implikasi arsitektur untuk perencanaan
Usulan turunan desain, belum merupakan skema atau algoritme final: shell Blade bersama; modul Citizens/Households/Regions/Verification/Reports/Access/Audit/Settings; endpoint cascade wilayah yang dibatasi izin; server pagination/search; service transaksi untuk registrasi, household membership dan verifikasi; export job dengan field whitelist serta pemeriksaan izin saat generate dan download. Laravel Authentication tetap sumber autentikasi sesuai permintaan; keputusan penggunaan Supabase sebagai PostgreSQL tidak otomatis berarti memakai Supabase Auth.

Skor 98% dan threshold 80/90% pada desain belum memiliki definisi algoritme. Jangan menjadikannya alasan merge otomatis. Perubahan wilayah harus menjaga rantai Município → Posto Administrativo → Suco → Aldeia → Agregado Familiar → Indivíduo; aturan keanggotaan/riwayat dan status arsip perlu disepakati pada Phase 2–4.

## Hasil verifikasi dan keputusan penutupan
Seluruh 17 HTML diparse dan script/token diperiksa; seluruh 17 PNG berhasil dibaca dan ditinjau secara visual; satu Markdown dibaca. Total 35 file sumber terinventarisasi. Hasil pemeriksaan integritas tercatat di `audit/verification.json`. Tidak ada pengujian aplikasi karena aplikasi belum dibuat. Tidak ada desain asli yang dimodifikasi.

Phase 1 menyediakan referensi visual yang cukup untuk memulai analisis kebutuhan. Temuan kritis adalah batas implementasi sebelum data nyata, bukan alasan mengubah desain asli. Selanjutnya memerlukan persetujuan pengguna untuk **Phase 2: System Requirements Analysis**; tidak ada izin implisit memasuki coding.
