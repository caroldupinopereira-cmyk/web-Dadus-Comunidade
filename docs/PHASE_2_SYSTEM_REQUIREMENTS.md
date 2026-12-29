# Phase 2 — System Requirements Specification

Versi 0.1, 29 Desember 2026. Status: analisis selesai disusun, menunggu review baseline dan persetujuan Phase 3. Dokumen ini menetapkan kebutuhan; algoritme, ERD, pemilihan paket dan implementasi belum dikerjakan.

## 1. Sumber dan keputusan
Sumber kebutuhan: permintaan awal pengguna; [audit Phase 1](PHASE_1_UI_UX_AUDIT.md); konfirmasi pengguna pada Phase 2. Lampiran Stitch adalah referensi visual, bukan otorisasi operasional. Angka, nama, identitas, instansi dan skor pada desain tetap contoh.

Keputusan eksplisit pengguna:
- Melanjutkan Phase 2 setelah Phase 1.
- Bahasa utama **Tetum**, dengan dukungan **Português** dan **English**.
- Enam peran awal: Administrator Sistem, Administrator Data Nasional, Registrar Município, Operator Pendataan, Verifikator Suco, Auditor baca-saja. Administrator Sistem tidak otomatis memperoleh akses identitas lengkap.
- Versi pertama mendukung **online dan offline**.

Detail pembagian aksi, durasi offline, jenis perangkat, serta parameter operasional di bawah adalah usulan baseline yang perlu direview, bukan keputusan eksplisit pengguna. Penggunaan data dummy dan larangan profil preferensi politik tetap berlaku.

## 2. Tujuan, ruang lingkup, dan batas
Sistem mendukung administrasi persiapan pemilu melalui data penduduk/keluarga/wilayah yang konsisten, proses verifikasi terdokumentasi, dan laporan agregat netral. Sistem harus membedakan rekaman penduduk dari keputusan kelayakan sebagai pemilih. Tidak ada penetapan hak pilih otomatis dalam baseline ini; aturan tersebut memerlukan kebutuhan dan otorisasi terpisah.

Termasuk: sepuluh modul awal, pencarian, ekspor agregat PDF/CSV/XLSX, pendataan draft offline, antrean sinkronisasi, dan penyelesaian konflik. Impor massal, integrasi daftar pemilih resmi/sistem eksternal, portal publik, biometrik, SMS dan pengumpulan preferensi politik tidak termasuk baseline. Impor/integrasi lain dapat diajukan sebagai perubahan kebutuhan; preferensi politik individu tetap dilarang.

Offline diusulkan sebagai kemampuan web pada perangkat yang sebelumnya login online dan secara eksplisit mengaktifkan pendataan offline. Bukan akses pertama tanpa koneksi atau salinan lengkap database nasional. Target mekanisme web/PWA, browser, storage dan paket akan ditentukan setelah kajian kemampuan platform pada fase desain teknis.

## 3. Aktor dan batas otorisasi
| Kode | Aktor | Tanggung jawab | Scope awal |
|---|---|---|---|
| SYS | Administrator Sistem | Akun, penugasan role/wilayah, konfigurasi teknis | Administrasi sistem; bukan akses otomatis ke isi registri |
| NAT | Administrator Data Nasional | Master wilayah, pengawasan kualitas data dan laporan | Nasional untuk fungsi yang diizinkan |
| REG | Registrar Município | Pengelolaan registri dan penyelesaian kasus wilayah | Município yang ditugaskan beserta turunannya |
| OPR | Operator Pendataan | Draft, input/koreksi yang ditugaskan, pengajuan review | Aldeia/Suco/Posto/Município yang secara eksplisit ditugaskan |
| VER | Verifikator Suco | Menilai pengajuan, meminta koreksi/pemeriksaan lapangan | Suco yang ditugaskan beserta turunannya |
| AUD | Auditor baca-saja | Memeriksa aktivitas dan laporan tanpa mutasi data domain | Wilayah penugasan; nasional hanya bila ditugaskan |

Baseline: satu peran operasional aktif per akun; tambahan peran tidak boleh otomatis menggabungkan hak yang bertentangan. Penugasan role/wilayah memerlukan otorisasi dan audit; pengguna tidak boleh meningkatkan hak sendiri. Akun tanpa penugasan wilayah tidak memiliki akses registri. Kebijakan pelimpahan dan persetujuan perubahan role perlu dirinci pada Phase 3.

### Matriks akses usulan
`S` = diizinkan dalam scope; `T` = hanya dengan permission tambahan eksplisit dalam scope; `—` = ditolak. Semua izin memerlukan akun aktif, sesi valid, dan kebijakan objek; tombol tersembunyi bukan kontrol akses.

| Aksi | SYS | NAT | REG | OPR | VER | AUD |
|---|---|---|---|---|---|---|
| Kelola akun/role/scope | S | — | — | — | — | — |
| Kelola konfigurasi teknis | S | — | — | — | — | — |
| Lihat master wilayah | S | S | S | S | S | S |
| Ubah master wilayah | — | S | — | — | — | — |
| Dashboard/laporan agregat | — | S | S | S | S | S |
| Daftar/detail penduduk tersamar | — | S | S | S | S | T |
| Buat draft/pengajuan | — | — | S | S | — | — |
| Koreksi draft yang diizinkan | — | — | S | S | — | — |
| Putuskan verifikasi bukan pengajuan sendiri | — | T | S | — | S | — |
| Kelola keluarga/perpindahan | — | T | S | T | — | — |
| Arsipkan rekaman dengan alasan | — | T | S | — | — | — |
| Selesaikan merge/konflik sensitif | — | T | S | — | — | — |
| Reveal BI/nomor pemilih | — | T | T | T | T | — |
| Unduh dokumen identitas | — | T | T | T | T | — |
| Ekspor agregat | — | S | S | — | — | S |
| Ekspor baris individu tersamar | — | T | T | — | — | — |
| Ekspor identitas lengkap massal | — | — | — | — | — | — |
| Lihat audit kegiatan domain | — | S | S | — | T | S |
| Lihat audit administrasi akun/teknis | S | — | — | — | — | T |
| Pendataan draft offline | — | — | T | T | — | — |

Izin reveal tidak otomatis diberikan kepada REG meskipun desain mencontohkan registrar berizin. Pengguna dengan izin reveal tidak otomatis mendapat izin ekspor/download dokumen. SYS hanya melihat metadata audit teknis yang diperlukan, bukan nilai identitas. Kasus duplikasi lintas wilayah tidak boleh membuka record wilayah lain; eskalasi ke petugas berizin dengan tampilan minimal.

## 4. Kebutuhan fungsional dan penerimaan
Seluruh FR adalah baseline versi pertama kecuali dinyatakan sebagai keputusan terbuka. Setiap skenario berikut adalah target uji mendatang, belum hasil pengujian aplikasi.

| ID | Kebutuhan | Kriteria penerimaan minimum |
|---|---|---|
| FR-AUTH-01 | Login Laravel dengan akun petugas yang diprovisikan; logout dan pemulihan password | Kredensial salah tidak membuka sesi; feedback tidak membocorkan keberadaan akun; logout mengakhiri sesi server |
| FR-AUTH-02 | Akun aktif, pembatasan percobaan dan kontrol sesi | Akun nonaktif ditolak saat request online berikutnya; timeout terukur; perubahan hak berlaku pada request berikutnya |
| FR-ACCESS-01 | RBAC ditambah scope wilayah dan Policies pada server | Mengganti ID/parameter wilayah tidak membuka record, jumlah, dokumen atau ekspor di luar scope |
| FR-DASH-01 | KPI dan grafik sesuai scope, filter dan waktu snapshot | Nilai dashboard dan ekspor agregat cocok pada snapshot dan filter identik; semua grafik memiliki data tekstual |
| FR-CIT-01 | Registrasi empat tahap: identitas, wilayah, keluarga, review | Validasi server menolak hierarki salah; pengguna dapat kembali tanpa kehilangan input; sukses hanya setelah commit |
| FR-CIT-02 | Pencarian nama/identitas dan filter semua tingkat wilayah/status; pagination server | Hasil hanya dalam scope; clear filter mengembalikan state awal; pencarian identifier tidak menaruh data lengkap pada URL/log |
| FR-CIT-03 | Detail, koreksi dan arsip dengan alasan serta riwayat | Koreksi tercatat; update stale tidak menimpa perubahan baru diam-diam; arsip keluar dari hitungan aktif |
| FR-CIT-04 | Reveal identitas terkontrol | Sebelum izin, respons/DOM tidak berisi nilai lengkap; aksi tanpa izin ditolak; reveal sukses memiliki event audit |
| FR-HH-01 | Buat/kelola keluarga, anggota dan kepala keluarga | Satu individu memiliki paling banyak satu keanggotaan aktif; kepala merupakan anggota aktif; tidak ada keluarga final aktif tanpa kepala |
| FR-HH-02 | Pindah anggota/keluarga dan ganti kepala dengan riwayat | Tidak ada anggota aktif ganda; perpindahan lintas scope memerlukan petugas berwenang; kegagalan tidak meninggalkan perpindahan parsial |
| FR-REG-01 | Master Município → Posto → Suco → Aldeia dengan kode dan status | Anak harus menunjuk induk sesuai tingkat; unit terpakai tidak dapat dihapus sehingga memutus relasi; perubahan historis dapat dilacak |
| FR-VER-01 | Queue review, approve, request correction/field check, reject dengan alasan | Pembuat pengajuan tidak boleh menyetujui pengajuan sendiri; keputusan memerlukan versi terbaru dan audit |
| FR-VER-02 | Deteksi kandidat duplikat dan resolusi oleh manusia | Skor tidak langsung menggabungkan/menghapus record; suffix BI tersamar bukan bukti identitas sama; hasil resolusi dapat ditelusuri |
| FR-USR-01 | Undang/provisi, ubah penugasan, nonaktifkan akun | Tidak ada pendaftaran publik; perubahan role/scope tercatat; eskalasi hak sendiri ditolak |
| FR-REP-01 | Laporan umur, wilayah, registrasi, keluarga, verifikasi | Periode/denominator jelas; nilai null/unknown ditampilkan terpisah; periode tidak diberi label yang berbeda dari rentangnya |
| FR-EXP-01 | Ekspor agregat PDF/CSV/XLSX dengan whitelist section/kolom | Menghasilkan berkas yang dapat dibuka; PDF tidak memotong tabel; angka sesuai filter; XLSX adalah workbook aktual |
| FR-EXP-02 | Antrean/status ekspor dan otorisasi unduhan | Ready hanya setelah file selesai; izin diperiksa saat generate dan download; gagal dapat diketahui tanpa pesan sukses palsu |
| FR-AUD-01 | Audit perubahan, lookup, reveal, verifikasi, ekspor dan hak akses | Actor, aksi, target internal, waktu, scope, outcome dan correlation ID tersedia; BI/password/token tidak masuk payload log |
| FR-SET-01 | Konfigurasi locale, parameter yang disetujui, dan preferensi tampilan | Nilai invalid ditolak; perubahan kebijakan diaudit; netralitas, otorisasi dan masking wajib tidak dapat dimatikan |
| FR-I18N-01 | Tetum default, pilihan Português/English, nama wilayah dipertahankan | Label, error, status, tanggal dan menu mengikuti locale; tidak menampilkan key mentah; terjemahan direview penutur kompeten |
| FR-OFF-01 | Aktivasi offline setelah login online pada perangkat yang diizinkan | Tanpa provisioning sebelumnya, akses offline ditolak; pilihan perangkat bersama menolak penyimpanan data pribadi lokal |
| FR-OFF-02 | Buat/ubah draft milik petugas secara offline dengan wilayah referensi terbatas | Muat ulang aplikasi tidak menghilangkan draft; indikator offline/belum sinkron terlihat; tidak tersedia seluruh registry di perangkat |
| FR-OFF-03 | Antrean sinkronisasi dan retry idempotent | Pengiriman operasi yang sama berulang menghasilkan satu efek bisnis; koneksi terputus tidak membuat pengajuan ganda |
| FR-OFF-04 | Deteksi konflik versi/duplikat/scope saat reconnect | Server memvalidasi ulang; perubahan server tidak ditimpa last-write-wins; konflik tampil sebagai perlu ditinjau, bukan sukses |
| FR-OFF-05 | Batas offline dan penghapusan lokal terkontrol | Masa izin offline habis mengunci akses; draft belum terkirim tidak dihapus diam-diam; logout/clear-device menjelaskan konsekuensi data lokal |

### Batas khusus offline
Diizinkan sebagai usulan baseline: daftar referensi wilayah penugasan yang diminimalkan, membuat draft individu/keluarga baru, memperbaiki draft offline milik sendiri, dan melihat status antrean lokal. Data identitas yang baru diketik dapat diperlukan untuk draft; ini tetap data sensitif dan memerlukan perlindungan lokal. Pencarian registry luas, reveal data tersimpan, lampiran dokumen, verifikasi final, merge, arsip, perubahan role/settings, dan ekspor server hanya online.

Petugas tidak boleh menganggap draft lokal sudah terdaftar, verified, atau masuk angka resmi. Sinkronisasi memerlukan sesi online yang valid; server mengulang validasi field, role, scope, master wilayah, duplikasi dan versi. Penarikan izin saat offline tidak dapat diterapkan seketika oleh server; perangkat baru mengetahuinya saat terhubung. Karena itu izin offline harus terbatas waktu, cakupan dan data. Batas jam final merupakan keputusan terbuka, bukan jaminan yang sudah diimplementasikan.

Audit server membedakan waktu klaim perangkat dan waktu diterima server; waktu perangkat tidak dipercaya sebagai urutan otoritatif. Server tidak memercayai role/scope yang dikirim client. Data lokal saja tidak cukup untuk menetapkan keberhasilan commit server. Keadaan draft, menunggu kirim, mengirim, tersinkron, konflik, ditolak dan perlu login ulang harus dapat dibedakan; rancangan transisinya pada Phase 3.

## 5. Aturan data dan definisi metrik usulan
1. Hierarki operasional umum proyek: Município → Posto Administrativo → Suco → Aldeia → Agregado Familiar → Indivíduo. Master wilayah contoh bukan master resmi produksi. Penelitian tambahan menemukan kolom Posto Ataúro kosong pada sumber utama 2026; jangan memaksakan Posto fiktif. Pengecualian ini dan jenis unit tingkat pertama harus diputuskan sebelum ERD; lihat [penelitian wilayah](REGION_DATA_RESEARCH.md).
2. Pisahkan lifecycle penduduk (aktif/arsip), status review pengajuan, dan flag kandidat duplikat. Flag merupakan penanda tambahan, bukan kategori yang dijumlahkan lagi. Model status/transisi final ditetapkan Phase 3.
3. Total aktif menghitung ID individu kanonik aktif sekali dalam scope pada snapshot. Draft lokal/draft belum dikomit dan record hasil merge yang telah dinonaktifkan tidak dihitung.
4. Verified aktif adalah subset total aktif yang lolos review; sisa aktif dikelompokkan eksplisit ke kategori review yang saling lepas. Persentase verified = verified aktif / total aktif × 100; denominator nol ditampilkan sebagai tidak tersedia.
5. Kelompok umur dihitung pada tanggal acuan laporan dari DOB yang diketahui. Tampilkan kategori DOB unknown; jangan menebak umur. Bukan penentuan hak pilih.
6. Jumlah keluarga aktif dan rata-rata anggota menggunakan definisi keanggotaan aktif pada snapshot sama; keluarga kosong/incomplete tidak boleh diam-diam memengaruhi mean.
7. Tren registrasi menggunakan waktu commit registrasi server; tanggal input offline dilaporkan terpisah bila dibutuhkan. Batas tanggal, zona waktu dan snapshot dicantumkan pada layar/ekspor.
8. BI yang tidak tersedia tidak boleh diganti nilai palsu. Duplikasi identifier lengkap yang telah diverifikasi memicu pemeriksaan; kebijakan uniqueness untuk record pending/riwayat belum menjadi skema final.
9. Pengarsipan bukan hard delete. Alasan, hubungan keluarga dan dampak statistik perlu riwayat; aturan retensi/penghapusan produksi belum disetujui.
10. Koreksi field identitas/wilayah penting pada record verified memerlukan review ulang sesuai aturan yang akan dirinci. Jangan mempertahankan tanda verified tanpa memeriksa dampak perubahan.

## 6. Kamus data konseptual awal
Bukan tabel database atau keputusan tipe/constraint fisik. `Inti` berarti dibutuhkan pada pengajuan final yang valid menurut baseline, bukan wajib saat mengetik draft. Seluruh field baru memerlukan tujuan yang jelas; field bersyarat belum otomatis boleh dikumpulkan pada produksi.

| Objek/atribut | Tujuan dan kewajiban usulan | Klasifikasi/pembatasan |
|---|---|---|
| Individu: ID internal | Identitas teknis, inti; tidak memakai BI sebagai primary key publik | Internal; akses scoped |
| Nama legal | Pengenalan rekaman, inti | Pribadi; di luar scope ditolak |
| DOB dan status diketahui/tidak diketahui | Konsistensi identitas/agregat umur; boleh unknown dengan alasan | Pribadi; minimalkan pada daftar/ekspor |
| Gender/kategori tidak diketahui | Agregat bila tujuan dikonfirmasi; opsional sampai disetujui | Pribadi; jangan memaksa pilihan yang tidak tepat |
| BI | Verifikasi identitas bila tersedia; tidak menghalangi draft tanpa BI | Sangat dibatasi; masked default; reveal berizin |
| Número Eleitoral | Referensi administratif hanya jika kebutuhan dikonfirmasi; opsional | Sangat dibatasi; bukan bukti otomatis hak pilih |
| Tempat lahir/status sipil/pekerjaan | Ada pada desain; belum ada kebutuhan minimum yang dikonfirmasi | Usulan nonaktif sampai tujuan pengumpulan disetujui |
| Telepon/alamat landmark | Kontak/pemeriksaan lapangan bila diperlukan; opsional | Pribadi; tidak tampil otomatis di daftar/ekspor |
| Region/keluarga aktif | Lokasi dan hubungan administratif, inti untuk registrasi final | Scoped; induk-anak konsisten |
| Status lifecycle/review, versi rekaman | Mengontrol proses dan konflik, inti | Metadata internal; bukan skor politik |
| Keluarga: ID/kode, Aldeia, kepala | Mengelola unit rumah tangga, inti saat final | Scoped; format kode stabil ditentukan Phase 4 |
| Keanggotaan: individu/keluarga/peran/rentang efektif | Riwayat dan statistik, inti | Scoped; maksimal satu keanggotaan aktif |
| Wilayah: tingkat/kode/nama/induk/status | Referensi cascade dan scope, inti | Internal reference; sumber resmi perlu konfirmasi |
| Kasus review: target/petugas/alasan/outcome/versi | Akuntabilitas keputusan, inti | Scoped; jangan salin identitas lengkap ke alasan |
| Dokumen: jenis/storage reference/owner/status | Bukti jika kemudian disetujui | Privat; upload opsional belum menjadi kewajiban; offline attachment di luar baseline |
| Akun: nama/email/status/locale | Autentikasi dan operasional, inti | Internal; password disimpan melalui fasilitas aman Laravel |
| Penugasan: role/permission/wilayah/masa berlaku | Least privilege, inti | Akses administratif; seluruh perubahan diaudit |
| Audit: actor/action/target/outcome/server time/correlation | Ketertelusuran, inti | Terbatas; tanpa password, token, BI lengkap atau seluruh form |
| Ekspor: requester/filter/field list/snapshot/status/expiry | Reproduksibilitas dan kontrol unduhan, inti | Scoped; metadata bukan URL publik permanen |
| Offline: device ID pseudonim/operation ID/base version/status | Dedup pengiriman, konflik dan antrean, inti untuk offline | Terbatas; jangan menyimpan password/token server istimewa |

Retensi produksi seluruh kategori dan mekanisme penghapusan terjadwal harus disepakati sebelum data nyata. SRS tidak menyatakan kepatuhan hukum tertentu; penilaian hukum/kelembagaan memerlukan proses tersendiri.

## 7. Kebutuhan nonfungsional
| ID | Kebutuhan dan ukuran penerimaan yang diusulkan |
|---|---|
| NFR-SEC-01 | Validasi server, CSRF pada mutasi berbasis sesi, query terparameterisasi/Eloquent, escaping output; request tak berizin tidak mengubah state |
| NFR-PRIV-01 | Hanya field sesuai tujuan, scope dan izin; tidak ada BI lengkap/token di DOM tak berizin, URL, log atau error; tanpa profil politik |
| NFR-SECRET-01 | Secret tidak masuk repository/frontend; kredensial Supabase hanya backend dan sesuai privilege; environment dipisah |
| NFR-AUDIT-01 | Audit tidak dapat diubah/dihapus melalui UI/API operasional; desain pembatasan database/retensi perlu ditetapkan sebelum klaim immutable |
| NFR-TXN-01 | Mutasi domain atomik; rollback tidak meninggalkan data parsial; retry dan double submit tidak menggandakan hasil |
| NFR-UX-01 | Seluruh modul dapat digunakan pada 320/390/768/1024/1280/1440 px; scroll horizontal hanya di area tabel yang disengaja, bukan seluruh halaman |
| NFR-A11Y-01 | Seluruh aksi inti dapat diselesaikan dengan keyboard; label/fokus/status tekstual, pengembalian fokus dialog, dan padanan data grafik diperiksa |
| NFR-I18N-01 | Tetum default, Português/English tersedia; placeholder/error/status diterjemahkan; format tanggal dan angka konsisten; terjemahan harus direview manusia |
| NFR-PERF-01 | Usulan target online p95 daftar/filter ≤2 detik pada 100.000 individu dummy dan 20 pengguna aktif; environment, jaringan dan workload didokumentasikan; bukan SLA nasional |
| NFR-OFF-01 | Antrean lokal bertahan setelah reload pada browser yang didukung; indikator membedakan tersimpan lokal dari tersinkron; kegagalan storage tidak menampilkan sukses |
| NFR-OFF-02 | Penyimpanan offline memerlukan perangkat yang diizinkan, penguncian dan minimisasi; tidak mengklaim enkripsi lokal melindungi dari XSS/perangkat terkompromi; kajian teknis wajib sebelum fitur diaktifkan |
| NFR-REC-01 | Backup/restore teruji sebelum produksi; usulan RPO 24 jam/RTO 8 jam perlu konfirmasi biaya/infrastruktur; bukan jaminan layanan saat ini |
| NFR-MAINT-01 | MVC/modular monolith, service layer, Form Requests, Policies, Eloquent dan normalisasi; versi terkunci serta dokumentasi konfigurasi dan deployment |
| NFR-TIME-01 | Waktu server menjadi acuan commit/audit; usulan tampilan Asia/Dili untuk operasional Timor-Leste, locale terpisah dari timezone; perlu konfirmasi |

## 8. Kebutuhan UI dan layar pelengkap
Desain asli tetap menjadi referensi utama palet, typography, layout dan navigasi. Rencana komponen Blade bersama mempertahankan pola tersebut. Layar/state yang harus dilengkapi: registrasi tahap 1/3/4, CRUD keluarga/wilayah, invite/edit role, reset password, review alasan/konfirmasi, error/forbidden/expired session, ekspor queued/failed/expired, offline activation/device status, draft lokal, sync progress/conflict, serta storage unavailable.

Mobile harus memberikan akses ke seluruh fungsi yang diizinkan termasuk Governance, bukan menghilangkannya karena tidak ada dalam screenshot mobile. Grafik boleh diringkas dengan akses ke data penuh. Netralitas bukan toggle. Pengaturan masking tidak boleh menurunkan akses wajib. Sidebar 260/72 px pada dokumen vs 256/80 px di HTML masih keputusan visual terbuka; tidak mengubah sumber untuk menyelesaikannya.

## 9. Ketergantungan arsitektur dan risiko
- Laravel Authentication tetap otoritas autentikasi; Supabase digunakan sebagai PostgreSQL backend sesuai stack, bukan keputusan otomatis memakai Supabase Auth atau browser langsung ke database.
- Offline menambah client persistence, manifest aset, antrean operasi, revisi record, kontrol perangkat dan rekonsiliasi. Mekanisme final dirancang Phase 3–4 dan dipilih setelah verifikasi platform.
- Pencabutan akses tertunda saat offline, perangkat hilang, storage dibersihkan browser, konflik lintas petugas, dan master wilayah usang harus memiliki penanganan eksplisit. Tidak menjanjikan nol kehilangan data atau akses remote-wipe saat perangkat terputus.
- Scope agregat belum otomatis aman bagi kelompok kecil; usulan suppression jumlah <5 perlu review sebelum ekspor produksi untuk menekan identifikasi ulang.
- Nomor BI/eleitoral, aturan umur dan master wilayah tidak boleh divalidasi memakai asumsi format/angka contoh Stitch. Sumber/aturan resmi harus disediakan atau diverifikasi saat diperlukan.

## 10. Keputusan terbuka dan gerbang fase
Rincian di [register keputusan](PHASE_2_DECISIONS.md). Phase 3 hanya dimulai setelah pengguna menyetujui baseline dan perpindahan fase. Parameter operasional yang belum disetujui tetap ditandai sebagai usulan; keputusan tentang fungsi offline minimal harus jelas sebelum implementasinya. Tidak ada coding atau perubahan desain asli pada Phase 2.
