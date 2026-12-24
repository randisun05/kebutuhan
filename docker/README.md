# SIMONKEB di Docker

```bash
docker network create jfmasn        # sekali saja, dipakai bersama semua aplikasi
sh docker/buat-env.sh               # membuat .env.docker dan .env.docker.db (rahasia acak, tidak di-commit)
docker compose up -d --build        # http://localhost:8003
docker compose logs -f              # log semua layanan
docker compose down                 # berhenti; data tetap ada (tambah -v untuk menghapus data)
```

- Layanan: `kebutuhan` (web, menjalankan migrasi), `antrean`, `jadwal`, dan `db` (MariaDB, tidak dibuka ke luar).
- Alamat aplikasi ini bagi aplikasi lain di jaringan yang sama: `http://kebutuhan`.
- `docker/contoh/` mengisi **data tiruan**. Skripnya menolak berjalan kecuali `APP_ENV=local` dan `DATA_CONTOH=1`, dan butuh image dengan `COMPOSER_DEV=1`.
- Menjalankan kelima aplikasi sekaligus: `docker/simulasi/` di repo dashboardjf.
- Port hanya dibuka di komputer sendiri (127.0.0.1). Untuk server sungguhan masih diperlukan: HTTPS, `APP_ENV=production`, dan cadangan basis data.
