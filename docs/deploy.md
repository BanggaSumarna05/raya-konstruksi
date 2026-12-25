# Runbook Deploy — Raya Konstruksi (cPanel + Git)

Alur deploy: commit & push ke `origin/main` → cPanel Git Version Control **Update** →
`.cpanel.yml` otomatis menjalankan rsync, composer, migrasi, cache rebuild, storage link,
dan copy aset publik ke `public_html`.

## 0. Pra-kondisi lokal (wajib)

- `bootstrap/cache/config.php` **tidak boleh ada** saat menjalankan test.
  Config cache membuat PHPUnit memakai MySQL lokal, dan `RefreshDatabase`
  akan mengosongkan database dev. Sebelum test:
  `php artisan optimize:clear`
- Pastikan `git status` bersih; build Vite terbaru (`public/build/manifest.json`)
  sudah di-commit.

## 1. Commit & push

```powershell
git add -A
git commit -m "<pesan deskriptif>"
git push origin main
```

Yang ikut deploy (tracked): kode, migrasi, seeder, `public/assets/**`, `public/build/**`,
`.cpanel.yml`.

**Perhatian — foto proyek di `public/assets/img/projects/**`:**
`.gitignore` mengecualikan file mentah `.png/.jpg/.jpeg/.JPG/.jfif` di folder itu,
sementara seeder dan baris DB memreferensikan nama file persis (termasuk `WhatsApp
Image ….jpeg`). Foto yang direferensikan tapi belum dilacak tidak akan sampai server.
Sebelum push setiap kali menambah/mengubah foto proyek:

```powershell
php scripts/audit-project-images.php   # daftar "untracked-referenced"
git add -f <path yang muncul di daftar>
```

File yang sudah pernah ditrack tetap ter-deploy walau ekstensinya di-ignore.

Yang TIDAK ikut deploy (di-ignore): `.env`, `node_modules`, `vendor`, `storage/app/**`
(termasuk upload `storage/app/public/**` dan folder `storage/app/backups`).

Konsekuensi: file upload (logo klien, gambar feed sosial) hanya hidup di server;
perubahan file upload lokal harus di-copy manual lewat File Manager cPanel.

## 2. Jalankan deploy di cPanel

1. cPanel → **Git Version Control** → pilih repo `raya-konstruksi`.
2. Klik **Update** (Pull or Deploy). Tunggu sampai status "Deploy successful".
3. Yang dijalankan `.cpanel.yml` secara berurutan:
   - rsync isi repo ke `/home/rayakonstruksi/public_html/raya-konstruksi/`
     (mengecualikan `.env`, `node_modules`, `.git`, `storage/app/backups`;
     `.env` produksi TIDAK ditimpa)
   - `composer install --no-dev --optimize-autoloader`
   - `php artisan migrate --force`
   - clear semua cache, lalu rebuild: `config:cache`, `route:cache`, `view:cache`, `event:cache`
   - `php artisan storage:link`
   - copy `public/build` dan `public/assets` ke root `public_html`

## 3. Verifikasi pasca-deploy

- Beranda produksi terbuka normal (bukan 405). Jika 405 muncul di `/` atau di
  panel admin (`/rk130718`): jalankan `php artisan route:clear` di server.
  `route:cache` sudah dihapus dari `.cpanel.yml` karena pada stack Apache/cPanel
  cache rute terbukti memicu 405; jangan ditambahkan kembali.
- DevTools → Network (hard reload): total transfer beranda desktop ±3 MB
  (sebelumnya ±19 MB). Video hero terkirim ±1,4 MB, bukan 17,6 MB.
- Login admin di `/masuk-130718` memakai kredensial produksi.
- Buka `/careers`, `/news-n-event`, `/contact-us` — konten DB produksi tetap utuh.

## 4. Tindakan manual pasca-deploy (sekali saja)

- Upload `storage/app/public/clients/eGGq63kCePNXxJadpi5VsK79pSti8yOW5axn8ZIA.png`
  (versi teroptimasi, ±19 KB) ke path yang sama di server via File Manager,
  menimpa PNG 1,7 MB yang lama.

## 5. Sinkronisasi data produksi → lokal (opsional, disarankan)

Untuk membuat database lokal identik dengan server:

1. cPanel → phpMyAdmin → database produksi → **Export** (SQL, gzip),
   unduh sebagai `prod.sql.gz`.
2. Taruh file di `storage/app/prod.sql.gz` (otomatis di-ignore git).
3. Backup DB lokal lalu impor:
   ```powershell
   mysqldump -u root rayakonstruksi > storage/app/backups/local-before-import.sql
   # impor prod.sql.gz ke database rayakonstruksi (cosole/mysql admin)
   php artisan migrate
   php artisan optimize:clear
   ```
4. Hasil: lokal memuat careers, feed sosial, upload logo, dan user admin produksi.

## Jangan pernah dilakukan

- Menimpa DB produksi dengan dump dari lokal — lokal adalah turunan reseed,
  bukan sumber data lengkap.
- Menjalankan test Pest saat config cache aktif.
- Menyimpan file upload hanya di lokal dan menganggap deploy membawanya ke server.
