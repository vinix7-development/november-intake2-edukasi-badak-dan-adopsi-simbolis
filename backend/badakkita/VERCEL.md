# Deploy BadakKita ke Vercel

Jalur yang dipakai: **container-backed Vercel Function** dengan FrankenPHP,
mengikuti panduan resmi Vercel untuk Laravel. Berkasnya:

| Berkas | Isinya |
|---|---|
| `Dockerfile.vercel` | Image FrankenPHP PHP 8.4. Didahulukan Vercel di atas `Dockerfile`, jadi setup `docker compose` lokal tidak terganggu |
| `Caddyfile` | Menyajikan `public/`, membaca nomor port dari `$PORT` |
| `vercel.json` | Mendeklarasikan service container dan mengarahkan semua request ke sana |
| `.vercelignore` | Menahan `vendor/`, `.env`, dan SQLite lokal agar tidak ikut diunggah |

## Langkah

1. Push branch ini ke GitHub.
2. Di Vercel: **Add New → Project**, pilih repo `november-intake2-edukasi-badak-dan-adopsi-simbolis`.
3. **Penting:** set **Root Directory** ke `backend/badakkita`. Repo ini punya
   beberapa project; tanpa ini Vercel akan membangun folder yang salah.
4. Deploy. Build pertama mengunduh seluruh dependensi Composer, jadi lama.
5. Buka URL-nya — akan dialihkan ke `/web/index.html`.

Lewat CLI, dari dalam `backend/badakkita`:

```bash
vercel deploy          # preview
vercel deploy --prod   # produksi
```

## Environment variable

Tidak wajib diisi supaya demo bisa jalan: `Dockerfile.vercel` membuat `.env`
dengan `APP_KEY` acak saat build.

Kalau mau mengendalikannya sendiri, isi `APP_KEY` di Settings → Environment
Variables. Nilai dari Vercel menang atas isi `.env` di dalam image, karena
Laravel tidak menimpa variabel lingkungan yang sudah ada.

## Yang perlu diketahui soal SQLite

Databasenya **dipanggang ke dalam image saat build** — sudah ter-migrate dan
ter-seed. Konsekuensinya:

- Setiap instance punya data demo yang sama persis. Bagus untuk kelas.
- Tidak ada migrasi saat container start, jadi start-nya cepat. Vercel memang
  menyarankan migrasi dijalankan di langkah rilis, bukan saat start.
- **Tulisan baru tidak bertahan.** Adopsi yang dibuat peserta hidup hanya di
  instance yang melayaninya, dan hilang saat instance didaur ulang. Dua
  peserta bisa dilayani instance berbeda dan melihat data berbeda.

Untuk demo satu sesi ini tidak masalah. Untuk dipakai sungguhan, database
harus pindah ke luar — Supabase atau Neon (PostgreSQL) — lalu:

1. Ganti `DB_CONNECTION` ke `pgsql` beserta kredensialnya di Environment Variables.
2. Tambahkan `pdo_pgsql` di baris `install-php-extensions` pada `Dockerfile.vercel`.
3. Keluarkan `migrate --seed` dari build, jadikan langkah rilis tersendiri.

Session, cache, dan queue sudah memakai driver `database`, jadi begitu
databasenya eksternal ketiganya ikut benar tanpa perubahan lain. Scheduler
dan queue worker yang berjalan terus-menerus tetap tidak bisa di Vercel;
pakai Vercel Cron yang memanggil endpoint ber-autentikasi.

## Belum teruji

Konfigurasi ini disusun dari panduan resmi Vercel, tapi belum pernah
dijalankan. Build dan deploy pertama adalah ujinya. Kalau gagal, dua tempat
yang paling mungkin: nama tag image FrankenPHP, dan apakah runtime
`container` tersedia di paket Vercel yang kamu pakai.
