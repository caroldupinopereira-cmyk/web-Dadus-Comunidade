# Phase 10 — Deployment Runbook & Backup/Restore

Tanggal: 29 Desember 2026. Proyek: **DadosComunidade**.  
Referensi: [PROJECT_PLAN.md](../PROJECT_PLAN.md), [PHASE_9_SECURITY_AND_TEST_REPORT.md](PHASE_9_SECURITY_AND_TEST_REPORT.md).

## 1. Persyaratan Environment Produksi

1. **Runtime:** PHP `>= 8.3` (teruji pada `8.4.29`) dengan ekstensi `pdo_pgsql`, `pgsql`, `openssl`, `mbstring`, `fileinfo`, `curl`, `zip`, `intl`, `gd`; Node.js `>= 20` untuk build aset Vite; PostgreSQL 17 (Supabase).
2. **Konfigurasi `.env` Produksi (Jangan pernah commit `.env` ke Git):**
   - `APP_NAME=DadosComunidade`
   - `APP_ENV=production`
   - `APP_DEBUG=false`
   - `APP_KEY=` (dihasilkan via `php artisan key:generate`)
   - `APP_LOCALE=tet`
   - `APP_TIMEZONE=UTC` dan `APP_DISPLAY_TIMEZONE=Asia/Dili`
   - `DB_CONNECTION=pgsql`, `DB_HOST=...`, `DB_PORT=5432`, `DB_DATABASE=postgres`, `DB_USERNAME=...`, `DB_PASSWORD=...`, `DB_SSLMODE=require`
   - `SESSION_DRIVER=database`, `SESSION_LIFETIME=30`
   - `BI_HMAC_KEY=` (kunci acak 32-byte khusus server untuk HMAC pencocokan duplikat BI)

## 2. Langkah Deployment

```bash
composer install --no-dev --optimize-autoloader --no-interaction
npm ci --no-audit --no-fund && npm run build
php artisan migrate --force
php artisan db:seed --class=RbacSeeder --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

> [!IMPORTANT]
> **Jangan** menjalankan `DummyPopulationSeeder` atau `DemoPreviewSeeder` di lingkungan produksi. Impor master wilayah produksi dilakukan hanya setelah review kandidat ([data/regions/README.md](../data/regions/README.md)) disahkan oleh otoritas terkait.

## 3. Prosedur Backup & Restore (Target RPO 24 Jam / RTO 8 Jam)

- **Backup Harian (PostgreSQL / Supabase):**
  - Aktifkan backup otomatis harian pada dashboard Supabase proyek `DadosComunidade` (`zffdrenkryhzinykdjbs`).
  - Backup logis terenkripsi tambahan (via koneksi backend tepercaya):
    ```bash
    pg_dump --format=custom --no-owner --no-privileges "$DATABASE_URL" -f "dadoscomunidade_$(date +%F).dump"
    ```
- **Uji Restore Berkala (Staging):**
  1. Restore ke database staging terisolasi: `pg_restore --clean --if-exists --dbname="$STAGING_DB_URL" dadoscomunidade_YYYY-MM-DD.dump`.
  2. Verifikasi jumlah baris pada `municipalities`, `sucos`, `aldeias`, `citizens`, `households`, dan `audit_logs`.
  3. Verifikasi login, masking BI, dan integritas partial unique index (`uq_active_membership_per_citizen`).

## 4. Gerbang Wajib Sebelum Data Penduduk Nyata

1. Konfirmasi final dataset wilayah (status `Ataúro` `posto_id = null`, `VESSORU`, `MAUBARALISSA`, dan kode resmi MAE/INE).
2. Review terjemahan Tetum, Português, dan English oleh penutur kompeten.
3. Penetapan kebijakan retensi data penduduk, arsip, dan audit log sesuai regulasi yang berlaku.
4. Uji beban 100.000 data dummy / 20 pengguna aktif pada PostgreSQL/Supabase serta uji E2E browser (termasuk keyboard, dark mode, dan cetak A4).
