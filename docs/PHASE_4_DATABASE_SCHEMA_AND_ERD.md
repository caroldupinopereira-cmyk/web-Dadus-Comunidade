# Phase 4 — Database Schema dan ERD

Tanggal: 29 Desember 2026. Status: **Disusun untuk review sebelum masuk Phase 5 (Laravel Initialization)**.  
Target DBMS: **PostgreSQL (Supabase)** dengan Laravel Eloquent & Migrations.  
Referensi utama: [PROJECT_PLAN.md](../PROJECT_PLAN.md), [SRS Phase 2](PHASE_2_SYSTEM_REQUIREMENTS.md), [Phase 3 — Business Process & Algorithms](PHASE_3_BUSINESS_PROCESS_AND_ALGORITHMS.md), dan [README Kandidat Wilayah](../data/regions/README.md).

> [!IMPORTANT]
> Dokumen ini adalah rancangan skema database dan ERD. **Belum ada** file migrasi Laravel, seeder, atau perubahan pada database Supabase yang dijalankan pada fase ini.

---

## 1. Diagram Relasi Entitas (ERD)

```mermaid
erDiagram
    region_versions ||--o{ municipalities : "contains"
    municipalities ||--o{ postos : "has"
    municipalities ||--o{ sucos : "contains"
    postos ||--o{ sucos : "optional_parent (null for Atauro)"
    sucos ||--o{ aldeias : "contains"

    aldeias ||--o{ households : "locates"
    households ||--o{ household_memberships : "has"
    citizens ||--o{ household_memberships : "belongs_to"
    citizens ||--o{ verification_cases : "reviewed_in"
    citizens ||--o{ citizen_documents : "has"
    citizens ||--o{ duplicate_candidates : "flagged_in"

    users ||--o{ user_assignments : "assigned"
    roles ||--o{ user_assignments : "grants"
    roles ||--o{ role_permissions : "has"
    permissions ||--o{ role_permissions : "mapped"
    users ||--o{ user_permission_overrides : "extra_T"
    users ||--o{ offline_devices : "provisions"
    offline_devices ||--o{ offline_sync_operations : "queues"
    users ||--o{ export_jobs : "requests"
    users ||--o{ audit_logs : "performs"
```

---

## 2. Spesifikasi Tabel per Domain

Seluruh kolom waktu menggunakan `timestamptz` (disimpan dalam `UTC`, ditampilkan sebagai `Asia/Dili` pada lapisan presentasi). Primary key menggunakan `bigint GENERATED ALWAYS AS IDENTITY` (atau `uuid` untuk ID eksternal/operasi seperti `client_operation_id`).

### 2.1 Domain Wilayah & Versioning (Mengakomodasi Temuan 2026)

1. **`region_versions`**
   - `id` (PK), `version_code` (`varchar`, unique, mis. `2026.07.24-ret3`), `source_title`, `source_url`, `is_active` (`boolean`), `published_at` (`timestamptz`), `created_at`.
2. **`municipalities`** (Unit Tingkat Pertama — 14 unit)
   - `id` (PK), `region_version_id` (FK -> `region_versions.id`), `code` (`varchar`, kode internal/resmi bila tersedia; bukan `Mxx` kandidat sebagai kode resmi), `name_source` (`varchar`), `kind` (`varchar`: `municipality` | `administrative_authority` | `special_administrative_region`), `source_annex` (`smallint`), `is_active` (`boolean`), `created_at`, `updated_at`.
3. **`postos`** (Posto Administrativo)
   - `id` (PK), `municipality_id` (FK -> `municipalities.id`), `code` (`varchar`, nullable), `name_source` (`varchar`), `source_page` (`smallint`), `review_status` (`varchar`), `is_active` (`boolean`), `created_at`, `updated_at`.
4. **`sucos`**
   - `id` (PK), `municipality_id` (FK -> `municipalities.id`), `posto_id` (FK -> `postos.id`, **NULLABLE** khusus unit tanpa Posto seperti Ataúro), `code` (`varchar`, nullable), `name_source` (`varchar`), `printed_ordinal` (`integer`, **NON-UNIQUE** karena duplikasi nomor sumber `354`), `declared_aldeia_count` (`smallint`), `source_page` (`smallint`), `relation_source_type` (`varchar`), `relation_source_url` (`text`), `review_note` (`text`, nullable), `review_status` (`varchar`), `is_active` (`boolean`), `created_at`, `updated_at`.
5. **`aldeias`**
   - `id` (PK), `suco_id` (FK -> `sucos.id`), `code` (`varchar`, nullable), `name_source` (`varchar`), `printed_ordinal` (`integer`), `is_active` (`boolean`), `created_at`, `updated_at`.
6. **`region_aliases`** (Resolusi ejaan seperti `REMIXIO`/`Remexio`, `LIQUIDOE`/`Lequidoe`)
   - `id` (PK), `entity_type` (`varchar`: `municipality` | `posto` | `suco` | `aldeia`), `entity_id` (`bigint`), `alias_name` (`varchar`), `alias_normalized` (`varchar`), `source_note` (`text`), `created_at`.

### 2.2 Domain Penduduk & Keluarga

7. **`households`** (`Agregado Familiar`)
   - `id` (PK), `household_code` (`varchar`, unique), `municipality_id` (FK), `posto_id` (FK, nullable), `suco_id` (FK), `aldeia_id` (FK), `head_citizen_id` (FK -> `citizens.id`, nullable saat inisialisasi awal dalam transaksi, wajib terisi jika `status = 'active'`), `status` (`varchar`: `active` | `archived` | `incomplete`), `lock_version` (`integer`, default `1`), `created_by` (FK -> `users.id`), `updated_by` (FK -> `users.id`), `created_at`, `updated_at`.
8. **`citizens`** (`Indivíduo`)
   - `id` (PK), `internal_code` (`varchar`, unique), `legal_name` (`varchar`), `legal_name_normalized` (`varchar`), `dob` (`date`, nullable), `dob_unknown` (`boolean`, default `false`), `dob_unknown_reason` (`varchar`, nullable), `gender` (`varchar`, nullable),
   - **Atribut Sensitif (Server-Side Protected):**
     - `bi_encrypted` (`text`, nullable — dienkripsi server; tidak pernah dikirim ke listing/DOM standar)
     - `bi_masked` (`varchar(32)`, nullable — mis. `****1234`)
     - `bi_hmac` (`char(64)`, nullable — HMAC-SHA256 untuk cek duplikat eksak tanpa dekripsi)
     - `electoral_number_encrypted` (`text`, nullable), `electoral_number_masked` (`varchar(32)`, nullable)
     - `phone_encrypted` (`text`, nullable), `address_landmark` (`text`, nullable)
   - **Wilayah & Status:**
     - `municipality_id` (FK), `posto_id` (FK, nullable), `suco_id` (FK), `aldeia_id` (FK)
     - `lifecycle_status` (`varchar`: `active` | `archived` | `merged_inactive`)
     - `review_status` (`varchar`: `submitted` | `pending_review` | `needs_correction` | `verified` | `rejected`)
     - `duplicate_flag` (`varchar`: `none` | `suspected` | `under_review` | `resolved_distinct` | `resolved_merged`)
     - `merged_into_id` (FK -> `citizens.id`, nullable)
   - **Audit Trail & Concurrency:**
     - `submitted_by` (FK -> `users.id`), `verified_by` (FK -> `users.id`, nullable), `verified_at` (`timestamptz`, nullable)
     - `archived_by` (FK -> `users.id`, nullable), `archived_at` (`timestamptz`, nullable), `archive_reason` (`text`, nullable)
     - `lock_version` (`integer`, default `1`)
     - `device_claimed_at` (`timestamptz`, nullable), `server_received_at` (`timestamptz`, nullable)
     - `created_at`, `updated_at`.
9. **`household_memberships`**
   - `id` (PK), `household_id` (FK -> `households.id`), `citizen_id` (FK -> `citizens.id`), `role_in_household` (`varchar`: `head` | `spouse` | `child` | `other`), `status` (`varchar`: `active` | `ended`), `started_at` (`timestamptz`), `ended_at` (`timestamptz`, nullable), `ended_reason` (`varchar`, nullable), `created_by` (FK -> `users.id`), `created_at`, `updated_at`.

### 2.3 Domain Verifikasi, Duplikasi & Dokumen

10. **`verification_cases`**
    - `id` (PK), `citizen_id` (FK -> `citizens.id`), `action` (`varchar`: `submit` | `claim` | `approve` | `request_correction` | `reject` | `resubmit` | `reverify_triggered`), `actor_id` (FK -> `users.id`), `reason` (`text`, nullable), `citizen_lock_version` (`integer`), `created_at`.
11. **`duplicate_candidates`**
    - `id` (PK), `citizen_a_id` (FK -> `citizens.id`), `citizen_b_id` (FK -> `citizens.id`), `similarity_score` (`smallint`), `match_signals` (`jsonb` — tanpa BI penuh), `status` (`varchar`: `suspected` | `under_review` | `resolved_distinct` | `resolved_merged`), `resolved_by` (FK -> `users.id`, nullable), `resolution_reason` (`text`, nullable), `resolved_at` (`timestamptz`, nullable), `created_at`, `updated_at`.
12. **`citizen_documents`**
    - `id` (PK), `citizen_id` (FK -> `citizens.id`), `doc_type` (`varchar`), `storage_disk` (`varchar`), `storage_path` (`text`), `mime_type` (`varchar`), `file_size` (`bigint`), `uploaded_by` (FK -> `users.id`), `status` (`varchar`: `active` | `archived`), `created_at`, `updated_at`.

### 2.4 Domain Autentikasi, RBAC, Scope Wilayah & Offline

13. **`users`**: `id` (PK), `name`, `email` (unique), `password`, `status` (`active` | `inactive` | `locked`), `locale` (`tet` | `pt` | `en`), `remember_token`, `last_login_at`, `created_at`, `updated_at`.
14. **`roles`**: `id` (PK), `code` (`SYS` | `NAT` | `REG` | `OPR` | `VER` | `AUD`, unique), `name`, `description`.
15. **`permissions`**: `id` (PK), `code` (unique), `description`.
16. **`role_permissions`**: `role_id` (FK), `permission_id` (FK), PK `(role_id, permission_id)`.
17. **`user_assignments`** (Satu peran operasional aktif + scope wilayah eksplisit)
    - `id` (PK), `user_id` (FK), `role_id` (FK), `scope_level` (`national` | `municipality` | `posto` | `suco` | `aldeia`), `municipality_id` (FK, nullable), `posto_id` (FK, nullable), `suco_id` (FK, nullable), `aldeia_id` (FK, nullable), `is_active` (`boolean`), `starts_at`, `expires_at` (nullable), `assigned_by` (FK), `created_at`, `updated_at`.
18. **`user_permission_overrides`** (Izin tambahan `T` seperti `reveal`, `offline_sync`, `export_masked_rows`)
    - `id` (PK), `user_id` (FK), `permission_id` (FK), `granted` (`boolean`), `granted_by` (FK), `reason`, `expires_at` (nullable), `created_at`, `updated_at`.
19. **`offline_devices`**
    - `id` (PK), `user_id` (FK), `device_uuid_hash` (`char(64)`), `device_label`, `is_shared_device` (`boolean`, wajib `false`), `provisioned_at`, `offline_expires_at`, `revoked_at` (nullable), `last_sync_at` (nullable).
20. **`offline_sync_operations`**
    - `id` (PK), `user_id` (FK), `device_id` (FK -> `offline_devices.id`), `client_operation_id` (`uuid`), `operation_type` (`varchar`), `status` (`synced` | `conflict` | `rejected`), `response_payload` (`jsonb`), `device_claimed_at`, `server_received_at`.

### 2.5 Domain Audit, Ekspor & Pengaturan

21. **`audit_logs`** (Append-only)
    - `id` (PK), `actor_id` (FK, nullable untuk system/failed login), `actor_role_code`, `action`, `target_type`, `target_id`, `scope_municipality_id` (nullable), `outcome` (`success` | `denied` | `error`), `correlation_id` (`uuid`), `metadata` (`jsonb` — **dilarang** berisi BI penuh, password, atau token), `created_at` (tanpa `updated_at`).
22. **`export_jobs`**
    - `id` (PK), `requester_id` (FK), `report_type`, `format` (`pdf` | `csv` | `xlsx`), `filters` (`jsonb`), `whitelisted_columns` (`jsonb`), `snapshot_at`, `status` (`queued` | `processing` | `ready` | `failed` | `expired`), `storage_path` (nullable), `file_size` (nullable), `expires_at` (nullable), `error_message` (nullable), `created_at`, `updated_at`.
23. **`system_settings`**: `key` (PK), `value` (`jsonb`), `updated_by` (FK), `updated_at`.

---

## 3. Constraint Integritas & Invarian PostgreSQL

1. **Maksimal satu keanggotaan keluarga aktif per individu:**
   ```sql
   CREATE UNIQUE INDEX uq_active_membership_per_citizen
   ON household_memberships (citizen_id)
   WHERE status = 'active';
   ```
2. **Satu peran operasional aktif per akun:**
   ```sql
   CREATE UNIQUE INDEX uq_active_assignment_per_user
   ON user_assignments (user_id)
   WHERE is_active = true;
   ```
3. **Idempotensi sinkronisasi offline:**
   ```sql
   CREATE UNIQUE INDEX uq_offline_op_idempotency
   ON offline_sync_operations (user_id, client_operation_id);
   ```
4. **Pemisahan pengaju & verifikator serta validasi DOB:**
   - `CHECK (dob IS NOT NULL OR dob_unknown = true)` pada `citizens`.
   - `CHECK (submitted_by IS DISTINCT FROM verified_by)` pada `citizens` (ditambah validasi service layer untuk `last_updated_by`).
   - `CHECK (citizen_a_id < citizen_b_id)` pada `duplicate_candidates` (mencegah pasangan terbalik `(A,B)` dan `(B,A)`).
   - `CHECK (is_shared_device = false)` pada `offline_devices`.
5. **Pengecualian Ataúro:** `sucos.posto_id` bersifat `NULLABLE` tanpa `DEFAULT` fiktif; konsistensi induk-anak (`aldeia -> suco -> posto -> municipality`) divalidasi oleh `ALG-01` dan foreign key berantai.
6. **Tidak ada `UNIQUE` keras pada `bi_hmac`:** Karena pengajuan duplikat masih diizinkan masuk sebagai `suspected` untuk ditinjau manusia (`BP-04`), `bi_hmac` diindeks biasa (`WHERE lifecycle_status = 'active' AND bi_hmac IS NOT NULL`).

---

## 4. Strategi Indeks & Performa (Target Pilot 100.000 Baris)

- **Scope & Filter Dashboard/Listing:**
  - `INDEX idx_citizens_scope_status ON citizens (municipality_id, lifecycle_status, review_status);`
  - `INDEX idx_citizens_suco_status ON citizens (suco_id, lifecycle_status, review_status);`
  - `INDEX idx_citizens_aldeia_active ON citizens (aldeia_id) WHERE lifecycle_status = 'active';`
- **Pencarian Nama & Alias (memerlukan ekstensi `pg_trgm`):**
  - `CREATE INDEX idx_citizens_name_trgm ON citizens USING gin (legal_name_normalized gin_trgm_ops);`
  - `CREATE INDEX idx_region_aliases_trgm ON region_aliases USING gin (alias_normalized gin_trgm_ops);`
- **Audit & Antrean Ekspor:**
  - `INDEX idx_audit_created ON audit_logs (created_at DESC);`
  - `INDEX idx_audit_target ON audit_logs (target_type, target_id);`
  - `INDEX idx_export_requester_status ON export_jobs (requester_id, status, expires_at);`

---

## 5. Batas Data Sensitif, RLS & Retensi

1. **Enkripsi & Masking:** `bi_encrypted`, `electoral_number_encrypted`, dan `phone_encrypted` hanya didekripsi di backend Laravel pada endpoint berizin (`reveal` / `edit` berizin). Listing, pencarian, dan ekspor default hanya membaca `bi_masked`.
2. **Akses Database:** Browser **tidak pernah** mengakses PostgreSQL/Supabase secara langsung (`service_role` / kredensial DB hanya di `.env` backend Laravel). Jika Supabase RLS diaktifkan pada schema `public`, kebijakan default adalah *deny-all* untuk peran `anon`/`authenticated` Supabase agar tidak ada akses bypass di luar Laravel.
3. **Audit Append-Only:** Role database aplikasi hanya diberi `INSERT` dan `SELECT` pada `audit_logs` (tanpa `UPDATE`/`DELETE` di level operasional).
4. **Retensi (`Q-07`):** Kolom `archived_at` dan `expires_at` disiapkan pada `citizens`, `export_jobs`, dan `offline_devices`. Durasi retensi/penghapusan permanen data penduduk produksi tetap menunggu keputusan legal sebelum data nyata digunakan.
