# Kandidat master wilayah Timor-Leste

Tanggal penelusuran: **29 Desember 2026**. Status: **kandidat untuk review, belum seed database atau master produksi**. Paket ini berisi nama geografis, bukan dataset penduduk. Script Python hanya alat penelitian/konversi sumber, bukan implementasi aplikasi Laravel.

## Sumber utama
1. [Diploma Ministerial 31/2026, edisi awal 3 Juli 2026](https://www.mj.gov.tl/jornal/public/docs/2026/serie_1/SERIE_I_NO_26_D.pdf): disimpan untuk pembanding, tidak digunakan sebagai versi ekstraksi utama.
2. [Declaração de Retificação 3/2026, republikasi 24 Juli 2026](https://www.mj.gov.tl/jornal/public/docs/2026/serie_1/SERIE_I_NO_29_B.pdf): sumber utama lampiran I–XIV. Pasal 2 mencantumkan 472 Suco dan 2.250 Aldeia. Versi terkoreksi diprioritaskan atas edisi awal.
3. [Diploma Ministerial 86/2023 dalam edisi 49 D, 29 Desember 2023](https://www.mj.gov.tl/jornal/public/docs/2023/serie_1/SERIE_I_NO_49_D.pdf): pembanding nama Posto, terutama Pasal 32 halaman 37–39; nama Posto Lautém terdapat pada halaman 38.
4. [Portal resmi Posto Lautém](https://lautem.gov.tl/municipality-post-administrative/lautem/): daftar 10 Suco untuk melengkapi relasi yang kolom Posto-nya kosong pada lampiran 2026. Hanya nama wilayah yang diturunkan dari halaman ini; identitas/kontak petugas tidak dimasukkan ke dataset.

Penelusuran [indeks resmi MAE](https://www.mj.gov.tl/jornal/?q=node/4909) menemukan republikasi Juli 2026 tersebut. Ini versi terbaru yang ditemukan dalam pencarian, bukan jaminan bahwa seluruh perubahan administratif sampai hari ini telah direkonsiliasi oleh otoritas berwenang. Salinan PDF beserta ukuran dan hash ada di `sources/` dan `validation.json`.

## Berkas yang digunakan untuk review
| File | Isi |
|---|---|
| `regions-flat.csv` | 2.250 baris Aldeia lengkap dengan rantai wilayah, ID kandidat, halaman, versi sumber dan status relasi |
| `regions-candidate.json` | Array terpisah: tingkat pertama, Posto, Suco dan Aldeia dengan hubungan antar-ID |
| `municipalities.csv` | 14 unit tingkat pertama; kolom jenis merupakan kandidat model, bukan menyamakan seluruh status hukumnya |
| `postos.csv` | 69 nama Posto yang ditemukan dari lampiran dan pembanding resmi; bukan klaim sensus nasional Posto terbaru |
| `sucos.csv` | 472 Suco, nama persis sumber, nomor urut tercetak, jumlah Aldeia, halaman dan catatan |
| `aldeias.csv` | 2.250 Aldeia dengan induk Suco dan nomor urut sumber |
| `summary.csv` | Jumlah hasil ekstraksi per unit tingkat pertama |
| `lautem-crosswalk.csv` | Pencocokan 10 Suco Lautém ke daftar resmi portal municipal |
| `validation.json` | Pemeriksaan jumlah, integritas sumber dan temuan yang masih perlu review |
| `source-register.json` | Sumber terpilih, sumber pembanding dan alasan tidak memakai dataset lama |
| `extraction-raw.json` | Hasil ekstraksi geometris tabel, sebelum pembentukan kandidat |
| `posto-groups-review.json` | Kelompok sel Posto dari geometri PDF; intermediate ini masih memuat sel gabungan Liquiçá/Maubara sebelum koreksi transisi halaman yang terdokumentasi |

CSV memakai UTF-8 BOM agar aksen mudah dibuka di Excel. Kolom kosong di CSV berarti null, bukan nama wilayah kosong yang boleh dipilih. JSON menyimpan null secara eksplisit.

## Ringkasan hasil ekstraksi
| Unit tingkat pertama | Nama Posto ditemukan | Suco | Aldeia |
|---|---:|---:|---:|
| Aileu | 4 | 37 | 148 |
| Ainaro | 4 | 21 | 131 |
| Ataúro | 0* | 5 | 19 |
| Baucau | 8 | 62 | 281 |
| Bobonaro | 6 | 50 | 193 |
| Covalima | 7 | 30 | 148 |
| Díli | 5 | 31 | 222 |
| Ermera | 6 | 56 | 276 |
| Lautém | 6 | 34 | 151 |
| Liquiçá | 4 | 24 | 137 |
| Manatuto | 6 | 32 | 105 |
| Manufahi | 4 | 32 | 141 |
| Oe-Cusse Ambeno | 4 | 20 | 64 |
| Viqueque | 5 | 38 | 234 |
| **Total kandidat** | **69** | **472** | **2.250** |

*Ataúro: kolom Posto pada lampiran III halaman 12 kosong. Lima Suco dan 19 Aldeia tetap tercatat. Jangan membuat Posto bernama Ataúro tanpa sumber atau menganggap angka 0 ini sebagai klaim hukum bahwa tidak ada Posto. Bentuk hierarki untuk kasus tersebut harus dibahas sebelum ERD.

## Temuan review yang wajib dipertahankan
- Nomor urut Suco `354` tercetak dua kali: MAUBARALISSA (Liquiçá, halaman 63) dan ILIHEU (Manatuto, halaman 66); nomor `344` tidak tercetak. Nomor asli tetap disimpan. ID `Sxxxx` milik penelitian ini berbeda, sehingga duplikasi nomor sumber tidak menggabungkan dua Suco.
- Blok 10 Suco di Lautém, halaman 54–56, tidak mencetak nama Posto. Nama Posto dan relasinya dilengkapi dari sumber resmi tambahan, ditandai `official_municipal_portal_crosswalk_candidate` dan `relation_source_url`; bukan pengisian diam-diam.
- Batas first-column Liquiçá/Maubara tidak tergambar jelas pada transisi halaman 63/64. Review visual menggunakan label MAUBARA pada halaman 64 menetapkan rentang mulai Aldeia 1662 sebagai kandidat Maubara. Relasi terkait ditandai `page_transition_visually_reviewed_candidate`.
- VESSORU pada halaman 84 terletak sebelum garis pemisah first-column, sehingga ekstraksi membaca kelanjutan UATULARI. Penempatan Posto ini ditandai untuk konfirmasi eksplisit; jangan mengubah atau menerima otomatis hanya berdasarkan dugaan geografis.
- Ejaan asli, huruf besar, aksen, angka Romawi/Arab, apostrof, dan karakter tidak lazim dipertahankan. Contoh REMIXIO/Remexio atau LIQUIDOE/Lequidoe adalah kandidat alias yang perlu rujukan; tidak dikoreksi diam-diam.
- ID `Mxx`, `Pxxx`, `Sxxxx`, `Axxxxx` adalah ID kandidat proyek untuk snapshot ini, **bukan kode resmi/ISO** dan belum menjamin kestabilan lintas versi. Jangan menjadikannya kode resmi pada dokumen pemerintah.

## Pemeriksaan dan keterbatasan
Semua 84 halaman lampiran pada PDF 86 halaman diproses secara geometris: kolom, garis sel terlihat, nama, urutan dan jumlah. Pemeriksaan struktural lulus: 472 Suco; 2.250 Aldeia; nomor Aldeia tepat 1–2250; setiap Aldeia memiliki satu Suco; jumlah anak cocok dengan deklarasi setiap Suco; seluruh kandidat induk yang tidak null ada. Halaman contoh/peralihan ditinjau visual; **belum seluruh nama dieja ulang dan diperiksa manusia satu per satu**.

Perangkat ekstraksi disiapkan hanya di `tmp/`, tidak menjadi dependensi aplikasi. Bila perlu reproduksi, gunakan environment penelitian terpisah dengan `pypdf`, `pdfplumber` dan renderer PDF; jalankan `extract_regions.py`, lalu `prepare_candidates.py` dari root proyek. Sumber PDF harus tersedia lokal. Tidak ada download otomatis dalam kedua script. Versi paket penelitian yang dipakai dicatat pada `source-register.json`.

Paket ini belum diimpor ke PostgreSQL/Supabase, belum menjadi Laravel seeder, dan belum diberi persetujuan produksi. Perubahan berikutnya harus mencatat versi, sumber, tanggal, alias dan keputusan review; hindari mengubah ID historis saat unit berganti nama/induk.
