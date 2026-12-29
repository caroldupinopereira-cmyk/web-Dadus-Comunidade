# Penelitian master wilayah sebelum implementasi

Tanggal: 29 Desember 2026. Otorisasi: pengguna meminta pencarian nama Município, Posto Administrativo, Suco dan Aldeia sebelum membangun sistem. Pekerjaan ini melengkapi analisis kebutuhan Phase 2; bukan persetujuan memulai Phase 3–5.

## Hasil konkret
Kandidat master sudah tersedia dalam [CSV lengkap](../data/regions/regions-flat.csv), [JSON berelasi](../data/regions/regions-candidate.json), dan [ringkasan per wilayah](../data/regions/summary.csv). Rincian sumber, kolom, pengecualian dan metode ada pada [README dataset](../data/regions/README.md). Hasil ekstraksi memuat 14 unit tingkat pertama, 69 nama Posto yang ditemukan, 472 Suco dan 2.250 Aldeia. Angka Posto adalah hasil inventaris kandidat, bukan pernyataan jumlah nasional final.

Daftar 14 unit: Aileu, Ainaro, Ataúro, Baucau, Bobonaro, Covalima, Díli, Ermera, Lautém, Liquiçá, Manatuto, Manufahi, Oe-Cusse Ambeno, Viqueque. Untuk model proyek, status tingkat pertama tidak boleh disamakan hanya karena ditempatkan pada dropdown yang sama; khusus Ataúro dan Oe-Cusse Ambeno membutuhkan atribut jenis/status. [Penjelasan pemerintah mengenai tingkat pertama](https://timor-leste.gov.tl/?lang=en&p=34208) dipakai sebagai konteks, bukan pengganti pemeriksaan dasar hukum terbaru sebelum produksi.

## Pemilihan sumber
Sumber utama adalah [republikasi terkoreksi Diploma Ministerial 31/2026 pada 24 Juli 2026](https://www.mj.gov.tl/jornal/public/docs/2026/serie_1/SERIE_I_NO_29_B.pdf), yang melampirkan daftar bernama hingga Aldeia. [Indeks resmi MAE](https://www.mj.gov.tl/jornal/?q=node/4909) mencantumkan edisi awal dan koreksinya. Salinan edisi awal, versi koreksi, serta [pembanding Posto 86/2023](https://www.mj.gov.tl/jornal/public/docs/2023/serie_1/SERIE_I_NO_49_D.pdf) disimpan tanpa modifikasi.

[Portal resmi Posto Lautém](https://lautem.gov.tl/municipality-post-administrative/lautem/) memberikan daftar 10 Suco untuk mengisi relasi yang label Posto-nya kosong dalam lampiran. Nama orang/kontak pada portal tidak dimasukkan ke master wilayah. Data sensus lama tetap berguna untuk pembanding statistik, tetapi tidak dicampur menjadi satu snapshot geografis. Dataset publik 13 Município/65 Posto/442 Suco dan angka contoh Stitch tidak dipilih sebagai master karena berbeda versi dan tidak mencakup seluruh kebutuhan Aldeia.

## Implikasi untuk SRS dan fase selanjutnya
1. Seluruh filter dan validasi harus memakai master berversi serta hubungan ID, bukan nama teks atau angka tetap dari desain.
2. Aturan “Posto selalu wajib” belum aman untuk diterapkan: Ataúro mempunyai lima Suco pada sumber utama dengan kolom Posto kosong. Perlu keputusan model yang merujuk sumber, bukan membuat unit fiktif.
3. Relasi sumber, alias dan koreksi harus dapat ditelusuri. Simpan nomor urut dokumen terpisah dari primary key; duplikasi nomor sumber `354` telah ditemukan dan dipertahankan sebagai catatan.
4. Kandidat Vessoru dan transisi Liquiçá/Maubara memerlukan review wilayah lebih lanjut sebelum baseline geografis dibekukan.
5. Offline membutuhkan versi referensi wilayah pada perangkat. Saat sinkronisasi, server harus memeriksa perubahan master dan memberi konflik yang dapat ditangani, bukan memindahkan alamat secara otomatis.
6. Perubahan master/parent harus menjaga riwayat penduduk dan keluarga. Seed/migrasi belum dibuat; rancangan fisik tetap menunggu Phase 4 dan otorisasi implementasi.

## Status pemeriksaan
Pemeriksaan [validation.json](../data/regions/validation.json) memastikan jumlah anak per Suco, kontinuitas nomor Aldeia, dan sumber PDF. Review sampel visual memeriksa halaman 5, 8, 12, 54, 55, 56, 63 dan 84, termasuk kasus label kosong/nomor ganda. Belum seluruh ejaan ditinjau manusia dan belum ada konfirmasi dari MAE atas dataset turunan. Seluruh file diberi status kandidat; belum ada import database, perubahan desain asli atau data penduduk nyata.
