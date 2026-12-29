# Phase 3 — Business Process dan Algorithm Design

Tanggal: 29 Desember 2026. Status: **Disusun untuk review sebelum masuk Phase 4 (Database Schema dan ERD)**.  
Referensi utama: [PROJECT_PLAN.md](../PROJECT_PLAN.md), [SRS Phase 2](PHASE_2_SYSTEM_REQUIREMENTS.md), [Register Keputusan Phase 2](PHASE_2_DECISIONS.md), dan [README Kandidat Wilayah](../data/regions/README.md).

> [!NOTE]
> Dokumen ini merancang proses bisnis, transisi status, dan algoritme secara independen dari skema tabel fisik (Phase 4) dan kode Laravel (Phase 5). Tidak ada kode aplikasi atau migrasi yang ditulis pada fase ini.

---

## 1. Model Status dan Transisi (State Machine)

Sesuai [SRS §5.2](PHASE_2_SYSTEM_REQUIREMENTS.md), sistem memisahkan secara tegas **tiga dimensi status** pada entitas `Indivíduo` serta **satu status antrean** untuk operasi offline agar angka statistik, antrean verifikasi, dan flag duplikasi tidak saling tumpang tindih.

### 1.1 Dimensi Status Entitas `Indivíduo`
1. **`lifecycle_status`** (keberadaan administratif):
   - `active`: tercatat aktif dan dihitung dalam `total_active` (jika sudah dikomit di server, bukan draft lokal).
   - `archived`: diarsipkan dengan alasan terdokumentasi; keluar dari hitungan aktif; bukan hard delete.
   - `merged_inactive`: dinonaktifkan karena digabungkan ke record kanonik lain melalui resolusi duplikat; keluar dari hitungan aktif.
2. **`review_status`** (status verifikasi pengajuan):
   - `submitted`: baru diajukan oleh `OPR`/`REG`, menunggu diambil/ditinjau.
   - `pending_review`: sedang dalam antrean peninjauan `VER`/`REG`.
   - `needs_correction`: dikembalikan ke pengaju dengan catatan koreksi/pemeriksaan lapangan.
   - `verified`: disetujui oleh verifikator yang berbeda dari pengaju (`submitted_by != decided_by`).
   - `rejected`: ditolak dengan alasan terdokumentasi (tidak menjadi `verified`).
3. **`duplicate_flag`** (penanda kandidat duplikat — tidak menambah jumlah penduduk):
   - `none`: tidak ada kandidat duplikat aktif.
   - `suspected`: skor kemiripan melewati ambang batas saat registrasi/sinkronisasi.
   - `under_review`: sedang ditinjau petugas berwenang.
   - `resolved_distinct`: diputuskan sebagai dua individu berbeda (mencatat pasangan agar tidak memicu flag berulang tanpa perubahan atribut kunci).
   - `resolved_merged`: digabungkan; record sekunder berubah menjadi `lifecycle_status = merged_inactive`.

### 1.2 Diagram Alur Verifikasi & Koreksi (`review_status`)

```mermaid
flowchart LR
    S["submitted"] --> PR["pending_review"]
    PR -->|"Approve (VER/REG != pengaju)"| V["verified"]
    PR -->|"Request correction"| NC["needs_correction"]
    PR -->|"Reject + alasan"| R["rejected"]
    NC -->|"Resubmit setelah perbaikan"| S
    V -->|"Koreksi field kunci (nama/DOB/BI/wilayah)"| PR
```

### 1.3 Status Antrean Sinkronisasi Offline (`offline_sync_status`)
Berlaku hanya pada penyimpanan lokal perangkat petugas yang telah diprovisikan:
- `local_draft`: disimpan lokal, belum siap kirim.
- `queued`: ditandai siap sinkronisasi saat koneksi tersedia.
- `syncing`: sedang dikirim ke server dengan `client_operation_id`.
- `synced`: server mengembalikan sukses commit (`200/201` dengan `server_record_id` & `server_version`); draft lokal dapat dibersihkan sesuai kebijakan retensi lokal.
- `conflict`: server menolak timpa otomatis (karena `base_version` usang, perubahan `region_version`, atau kandidat duplikat baru); menunggu keputusan pengguna online.
- `rejected_by_server`: ditolak oleh validasi domain/scope/role server; tampil dengan alasan terstruktur.
- `reauth_required`: sesi online berakhir atau izin offline 24 jam kedaluwarsa; antrean dikunci sampai login online ulang.

---

## 2. Proses Bisnis Inti (BP-01 s.d. BP-08)

### BP-01: Registrasi Individu 4 Tahap (Online)
- **Aktor:** `OPR`, `REG` (dalam scope wilayah tugas).
- **Alur:**
  1. **Tahap 1 (Identitas):** Input nama legal, DOB (atau tandai `dob_unknown` dengan alasan), gender (opsional sesuai kebijakan), BI / Número Eleitoral (opsional saat draft/bila tersedia), telepon/alamat landmark (opsional).
  2. **Tahap 2 (Wilayah):** Pilih `Município/Otoritas → Posto (nullable untuk Ataúro) → Suco → Aldeia`. Sistem memvalidasi bahwa seluruh unit berada dalam scope pengguna.
  3. **Tahap 3 (Keluarga):** Pilih keluarga aktif di `Aldeia` tersebut atau buat keluarga baru (wajib menentukan kepala keluarga jika keluarga langsung diaktifkan).
  4. **Tahap 4 (Review & Submit):** Tampilkan ringkasan; pengguna dapat kembali ke tahap 1–3 tanpa kehilangan input. Saat klik *Submit*:
     - Server menjalankan validasi input (`FormRequest`), validasi scope, dan **ALG-01** (hierarki wilayah).
     - Server menjalankan **ALG-03** (cek kandidat duplikat). Jika ditemukan kandidat `suspected`, pengajuan tetap dapat disimpan dengan `duplicate_flag = suspected` dan pesan peringatan ke pengguna (tanpa auto-merge).
     - Commit atomik: buat `Indivíduo` (`lifecycle_status = active`, `review_status = submitted`, `lock_version = 1`), buat keanggotaan keluarga aktif, dan catat audit.

### BP-02: Pengelolaan Keluarga & Perpindahan (Household & Transfer)
- **Aktor:** `REG` (penuh dalam scope), `OPR` (jika diberi izin `T`), `NAT` (jika diberi izin `T`).
- **Invarian wajib:**
  1. Satu individu memiliki **paling banyak satu** keanggotaan keluarga dengan status `active` pada satu waktu.
  2. Kepala keluarga (`head_of_household`) harus merupakan anggota `active` pada keluarga tersebut.
  3. Keluarga berstatus `active` tidak boleh tanpa kepala keluarga.
- **Alur Perpindahan Anggota / Ganti Kepala Keluarga:**
  1. Validasi hak akses pada keluarga asal dan keluarga tujuan. Jika perpindahan **lintas scope** (mis. antar-Município atau di luar scope `OPR`), wajib ditangani/disetujui oleh petugas berwenang (`REG` tujuan / `NAT` berizin).
  2. Dalam satu transaksi database atomik:
     - Jika individu yang pindah adalah kepala keluarga asal dan masih ada anggota aktif lain, wajib tetapkan kepala keluarga pengganti terlebih dahulu (atau nonaktifkan/arsipkan keluarga asal jika menjadi kosong).
     - Tutup keanggotaan lama (`ended_at = now()`, `status = ended`).
     - Buat keanggotaan baru (`started_at = now()`, `status = active`).
     - Jika wilayah `Indivíduo` mengikuti domisili keluarga baru, perbarui wilayah dan picu evaluasi `review_status` sesuai aturan koreksi.
     - Catat event audit tanpa menyalin BI lengkap ke payload log.

### BP-03: Verifikasi, Koreksi, dan Pemisahan Tugas
- **Aktor:** `VER` (scope Suco), `REG` (scope Município), `NAT` (izin `T`).
- **Aturan Pemisahan Tugas (Four-Eyes):**
  - Server menolak keputusan verifikasi jika `decided_by == submitted_by` atau `decided_by == last_updated_by` pada pengajuan yang sama.
- **Alur:**
  1. Verifikator membuka item pada queue (`submitted` / `pending_review`) dalam scope wilayahnya dengan membawa `lock_version` terbaru.
  2. Pilih salah satu keputusan:
     - `Approve` → `review_status = verified`, catat `verified_at` & `verified_by`.
     - `Request Correction` → `review_status = needs_correction`, alasan wajib diisi.
     - `Reject` → `review_status = rejected`, alasan wajib diisi.
  3. **Re-verifikasi akibat koreksi:** Jika record berstatus `verified` mengalami perubahan pada atribut kunci (nama legal, DOB, BI, atau hierarki wilayah), transaksi update otomatis mengubah `review_status` kembali ke `pending_review` dan mencatat alasan koreksi.

### BP-04: Deteksi Duplikat & Resolusi Manusia
- **Aktor:** `REG` (dalam scope), `NAT` (lintas scope / izin `T`).
- **Aturan Tegas:**
  - Skor kemiripan **tidak pernah** menggabungkan atau menghapus record secara otomatis.
  - Kecocokan suffix BI tersamar (mis. 4 digit akhir) **bukan** bukti identitas sama.
  - Jika kandidat duplikat berada **di luar scope** petugas, respons hanya menampilkan indikator bahwa ada potensi duplikat lintas wilayah untuk dieskalasi ke `NAT`/`REG` berwenang—**tidak boleh** membuka detail record wilayah lain.
- **Resolusi:**
  - **Tandai Berbeda (`resolved_distinct`):** simpan pasangan `(id_a, id_b)` dan alasan; kedua record tetap `active`.
  - **Gabung (`resolved_merged`):** pilih `canonical_id` dan `secondary_id`. Dalam transaksi atomik: pindahkan referensi historis yang relevan, tutup keanggotaan aktif duplikat bila perlu, ubah `secondary_id` menjadi `lifecycle_status = merged_inactive`, simpan `merged_into_id = canonical_id`, naikkan `lock_version`, dan tulis audit.

### BP-05: Pengarsipan (Soft Archive)
- **Aktor:** `REG` (dalam scope), `NAT` (izin `T`).
- **Alur:** Wajib menyertakan alasan terstruktur. Dalam transaksi atomik: ubah `lifecycle_status = archived`, tutup keanggotaan keluarga aktif (dengan penanganan kepala keluarga seperti BP-02), dan catat audit. Record keluar dari `total_active` dan tidak dapat dipilih sebagai anggota aktif baru tanpa prosedur pemulihan berizin.

### BP-06: Kontrol Reveal Identitas & Unduh Dokumen
- **Aktor:** Hanya pengguna dengan permission eksplisit `reveal` atau `download_document` dalam scope (`SYS` dan `AUD` **tidak** memiliki izin ini).
- **Alur Reveal:**
  1. Pada tampilan daftar/detail normal, server **selalu** mengirim nilai tersamar (mis. `****1234`) dan tidak pernah menyisipkan nilai penuh ke HTML, `data-*`, atau JS state.
  2. Pengguna berizin menekan tombol *Reveal* dan mengisi alasan/konteks bila diwajibkan.
  3. Endpoint `POST` terproteksi CSRF memeriksa: sesi aktif, permission `reveal`, scope wilayah record, dan `lock_version`.
  4. Server mencatat event audit (`actor`, `target_internal_id`, `scope`, `reason`, `server_time`, `correlation_id`) **sebelum** mengembalikan nilai penuh dalam respons terenkripsi TLS (tidak di-cache browser).

### BP-07: Pelaporan Agregat & Ekspor (PDF/CSV/XLSX)
- **Aktor:** `NAT`, `REG`, `AUD` (agregat); baris individu tersamar hanya dengan izin `T`.
- **Alur:**
  1. Permintaan ekspor divalidasi (permission, scope wilayah, whitelist kolom, format `pdf|csv|xlsx`).
  2. Sistem mengunci parameter `snapshot_at = now()` agar angka dashboard dan berkas ekspor konsisten.
  3. Antrean job memproses **ALG-05** (agregasi + suppression `< 5`) dan menulis berkas aktual ke storage privat (bukan HTML yang dinamai `.xlsx`).
  4. Status berubah menjadi `ready` hanya setelah berkas selesai ditulis dan diverifikasi ukurannya.
  5. Saat unduhan, server memeriksa ulang permission, scope, dan batas kedaluwarsa **24 jam**. Setiap unduhan dicatat di audit log.

### BP-08: Pendataan Offline, Antrean, Sinkronisasi & Resolusi Konflik
- **Aktor:** `REG` atau `OPR` yang diberi izin `T` untuk offline, pada perangkat petugas yang ditetapkan (bukan perangkat bersama).
- **Alur:**
  1. **Provisioning (Online):** Petugas login online → mengaktifkan mode offline pada perangkat → server memeriksa izin & flag bukan perangkat bersama → perangkat mengunduh paket referensi wilayah penugasan (`region_version`) + token izin offline berdurasi **24 jam** (`offline_expires_at`). Tidak ada unduhan database penduduk nasional.
  2. **Pendataan Offline:** Petugas membuat/mengubah `local_draft` individu/keluarga baru. Setiap operasi diberi `client_operation_id` (UUID) dan `device_claimed_at`. Indikator *Lokal / Belum Tersinkron* selalu tampil.
  3. **Kunci Kedaluwarsa:** Jika `now() > offline_expires_at`, antarmuka mengunci pembuatan/perubahan offline (`reauth_required`), namun **tidak menghapus** draft lokal yang belum tersinkron.
  4. **Sinkronisasi (Reconnect Online):** Setelah login/sesi online valid kembali, perangkat mengirim antrean berurutan ke server melalui **ALG-04**. Server mencatat `server_received_at` secara terpisah dari `device_claimed_at`.

---

## 3. Desain Algoritme Detail

### ALG-01: Validasi Hierarki Wilayah (Menangani Pengecualian Ataúro)
```text
function validateRegionChain(municipality_id, posto_id, suco_id, aldeia_id, regionRepo):
    m = regionRepo.findActiveMunicipality(municipality_id)
    if m is null: return FAIL("INVALID_MUNICIPALITY")

    hasActivePostos = regionRepo.existsActivePostoForMunicipality(m.id)

    if not hasActivePostos:
        // Kasus Ataúro (administrative_authority tanpa Posto pada sumber resmi 2026)
        if posto_id is not null:
            return FAIL("POSTO_MUST_BE_NULL_FOR_THIS_UNIT")
        s = regionRepo.findActiveSuco(suco_id)
        if s is null or s.municipality_id != m.id or s.posto_id is not null:
            return FAIL("INVALID_SUCO_PARENT")
    else:
        if posto_id is null:
            return FAIL("POSTO_REQUIRED")
        p = regionRepo.findActivePosto(posto_id)
        if p is null or p.municipality_id != m.id:
            return FAIL("INVALID_POSTO_PARENT")
        s = regionRepo.findActiveSuco(suco_id)
        if s is null or s.posto_id != p.id or s.municipality_id != m.id:
            return FAIL("INVALID_SUCO_PARENT")

    a = regionRepo.findActiveAldeia(aldeia_id)
    if a is null or a.suco_id != s.id:
        return FAIL("INVALID_ALDEIA_PARENT")

    return OK
```
*Catatan:* Algoritme ini memastikan tidak ada Posto fiktif untuk Ataúro sekaligus tetap memvalidasi rantai induk-anak secara ketat pada 13 unit lainnya.

### ALG-02: Pencarian Wilayah & Resolusi Alias
1. Normalisasi query pencarian: ubah ke huruf kecil, lipat tanda baca/apostrof, dan sediakan bentuk *accent-folded* (mis. `í -> i`, `á -> a`, `ç -> c`).
2. Cocokkan terhadap `name_source` kanonik **dan** daftar `region_aliases` yang bersumber (mis. `REMIXIO` ↔ `Remexio`, `LIQUIDOE` ↔ `Lequidoe`).
3. Hasil pencarian tetap mengembalikan `name_source` resmi, ID internal, tipe unit, dan `region_version` aktif.

### ALG-03: Deteksi Kandidat Duplikat (Scoring & Blocking)
- **Prinsip:** Berjalan di server pada `active` records dalam lingkup pencarian (dengan penandaan khusus jika terjadi kecocokan BI hash lintas scope).
- **Langkah:**
  1. **Exact BI Hash Check (jika BI tersedia):** Hitung HMAC-SHA256(BI terstandardisasi, server_pepper). Jika cocok dengan record `active` lain → skor `100` (`suspected`, wajib review manusia).
  2. **Blocking Candidates:** Ambil kandidat aktif dengan `(birth_year == target.birth_year OR dob_unknown)` dan `(municipality_id == target.municipality_id)` yang memiliki kesamaan token nama pertama/akhir.
  3. **Hitung Skor Kemiripan (0–100):**
     - Kemiripan nama ter-normalisasi (Levenshtein/Jaro-Winkler): maks `50` poin.
     - Tanggal lahir identik (`YYYY-MM-DD`): `30` poin (jika hanya tahun sama: `15` poin; jika `dob_unknown`: `0` poin).
     - Aldeia/Suco sama: `20` poin (hanya Posto/Município sama: `10` poin).
  4. **Ambang Batas:** Jika `skor >= 75` dan pasangan belum berstatus `resolved_distinct` → tandai `duplicate_flag = suspected`.
  5. **Privasi Lintas Scope:** Jika kandidat berada di luar scope aktor saat ini, jangan sertakan detail identitas kandidat pada respons; buat tiket eskalasi untuk `REG`/`NAT` berizin.

### ALG-04: Sinkronisasi Offline Idempotent & Deteksi Konflik
```text
function processOfflineOperation(op, currentUser, serverSession):
    // 1. Otorisasi & Sesi (server tidak memercayai role/scope dari client)
    if not currentUser.isActive() or not currentUser.hasPermission("offline_sync"):
        return REJECT("UNAUTHORIZED_OR_REVOKED")

    // 2. Idempotensi (mencegah duplikasi saat retry jaringan)
    existing = idempotencyRepo.findByOperationId(op.client_operation_id, currentUser.id)
    if existing is not null:
        return existing.cachedResult

    // 3. Cek Versi Master Wilayah
    if op.region_version != regionRepo.currentVersion():
        // Jika unit wilayah target berubah/dinonaktifkan di master terbaru -> konflik
        if not regionRepo.isChainStillValid(op.payload.region_ids):
            return CONFLICT("REGION_MASTER_CHANGED")

    // 4. Cek Scope Terbaru Pengguna di Server
    if not scopePolicy.allowsRegion(currentUser, op.payload.aldeia_id):
        return REJECT("OUT_OF_CURRENT_SCOPE")

    // 5. Cek Optimistic Lock (jika operasi adalah update draft/record yang sudah ada di server)
    if op.target_server_id is not null:
        record = citizenRepo.find(op.target_server_id)
        if record is null or record.lock_version != op.base_version:
            return CONFLICT("STALE_VERSION")

    // 6. Validasi Domain & Duplikasi (ALG-01, ALG-03) + Commit Atomik
    beginTransaction()
        validatePayload(op.payload)
        dupResult = detectDuplicates(op.payload)
        saved = commitRecord(op.payload, dupResult, server_received_at=now(), device_claimed_at=op.device_claimed_at)
        idempotencyRepo.save(op.client_operation_id, currentUser.id, saved.summary)
        auditRepo.logOfflineSync(currentUser.id, op.client_operation_id, saved.id, op.device_claimed_at, now())
    commitTransaction()

    return SYNCED(saved)
```

### ALG-05: Agregasi Statistik & Suppression `< 5`
1. **Basis Hitungan (`snapshot_at`):**
   - `total_active`: `COUNT(DISTINCT id)` di mana `lifecycle_status = 'active'` dan record sudah dikomit di server pada `<= snapshot_at`.
   - `verified_active`: subset `total_active` dengan `review_status = 'verified'`.
   - `verified_pct`: jika `total_active == 0` tampilkan `N/A`; selainnya `(verified_active / total_active) * 100`.
   - Kelompok umur dihitung terhadap tanggal acuan laporan; record tanpa DOB masuk kategori eksplisit `DOB Unknown`.
2. **Aturan Suppression Sel Kecil (`< 5`):**
   - Pada laporan/ekspor agregat lintas dimensi (mis. Suco × Kelompok Umur × Gender), setiap sel dengan `0 < count < 5` diganti menjadi `<5` (suppressed).
   - **Pencegahan Kebocoran Selisih:** Jika dalam satu baris/kolom hanya ada **satu** sel yang tersupresi (`<5`) dan total baris/kolom ditampilkan, sistem juga menyamarkan sel terkecil kedua pada baris/kolom tersebut agar nilai asli tidak dapat dihitung dari selisih total (*complementary suppression*).

---

## 4. Matriks Penanganan Kegagalan

| Skenario Kegagalan | Perilaku yang Diwajibkan |
|---|---|
| Koneksi putus saat *Submit* online | Transaksi database rollback; tidak ada data parsial; UI menampilkan error jaringan dan mempertahankan input form. |
| Dua verifikator memutuskan record yang sama bersamaan | `lock_version` tidak cocok pada request kedua → ditolak `409 Conflict` dengan instruksi muat ulang versi terbaru. |
| Izin petugas dicabut saat perangkat sedang offline | Perangkat baru mengetahui saat reconnect; seluruh antrean yang melewati scope/izin ditolak server (`REJECTED`) dan diaudit; tidak ada commit ilegal. |
| Storage browser penuh / dibersihkan | Sistem mendeteksi kegagalan `IndexedDB`/storage lokal, menampilkan peringatan eksplisit (tidak pernah pesan sukses palsu). |
| Job ekspor gagal atau file kedaluwarsa (>24 jam) | Status ekspor menjadi `failed` atau `expired`; endpoint unduhan mengembalikan `410 Gone` / `404` tanpa membocorkan path file. |

---

## 5. Checklist Kesiapan Masuk Phase 4 (ERD & Skema Database)
- Seluruh dimensi status (`lifecycle_status`, `review_status`, `duplicate_flag`, `offline_sync_status`) terdefinisi jelas.
- Pengecualian hierarki Ataúro (`posto_id = null`) dan catatan sumber (`354` ganda, alias, `region_version`) siap dimodelkan di ERD.
- Kontrak idempotensi offline (`client_operation_id`, `lock_version`, `device_claimed_at` vs `server_received_at`) siap diterjemahkan ke tabel dan constraint PostgreSQL/Supabase.
