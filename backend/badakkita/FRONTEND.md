# Frontend demo BadakKita

Frontend statis (HTML + CSS + JavaScript, tanpa framework dan tanpa build step)
yang memakai REST API di `routes/api.php`. Dipakai sebagai bahan ajar sesi
frontend dan sesi deployment VINIX7.

## Menjalankan

```bash
cd backend/badakkita
docker compose up --build
```

Buka **http://localhost:8000/web/index.html** (atau http://localhost:8000, yang
akan dialihkan ke sana).

Container menjalankan migrasi dan seeder setiap kali start, jadi data demo
selalu dalam keadaan bersih dan sama untuk semua peserta. Folder
`public/web` di-mount ke container, sehingga HTML/CSS/JS bisa diedit dan
langsung di-refresh tanpa rebuild image.

> Catatan: `php artisan serve` adalah server pengembangan, bukan untuk produksi.

## Akun demo

| Email | Kata sandi | Peran |
|---|---|---|
| `demo@badak.test` | `demo1234` | adopter (email sudah terverifikasi) |
| `konten@badak.test` | `demo1234` | content_admin |
| `keuangan@badak.test` | `demo1234` | finance_admin |

Ketiganya di-seed dengan `email_verified_at` terisi, karena
`POST /api/v1/adoptions` memakai middleware `verified` sementara
`MAIL_MAILER=log` membuat tautan verifikasi hanya masuk ke
`storage/logs/laravel.log`.

Nomor sertifikat demo yang bisa langsung diverifikasi: **BK-&lt;tahun&gt;-000001**.

## Halaman dan endpoint

| Halaman | Endpoint yang dipakai |
|---|---|
| `index.html` | `GET /species`, `GET /transparency` |
| `edukasi.html` | `GET /articles?category=&search=`, `GET /articles/{slug}` |
| `relokasi.html` | `GET /programs` |
| `adopsi.html` | `GET /rhinos`, `GET /adoption-packages` |
| `checkout.html` | `POST /auth/login`, `GET /auth/me`, `POST /adoptions`, `POST /payments/sandbox/{code}`, `POST /auth/logout` |
| `sertifikat.html` | `GET /certificates/{number}` |

Semua panggilan lewat `assets/api.js`. Berkas itu memegang tiga hal: URL dasar,
token Sanctum di `localStorage`, dan pembungkus tiga keadaan `Api.state(el)`
untuk **loading, kosong, error**.

## Urutan demo di kelas

Pola yang dipakai sama dengan materi deployment: rusakkan dulu, baca pesannya,
baru perbaiki.

1. **Tiga keadaan.** Buka `index.html`, lihat tulisan "Memuat data..." sekejap.
   Lalu `docker compose stop`, refresh halaman &rarr; muncul kotak merah
   "Tidak bisa menghubungi server". Nyalakan lagi, refresh.
2. **Kosong bukan error.** Di `edukasi.html`, cari kata yang tidak ada
   (misalnya "pinguin") &rarr; muncul keadaan kosong, bukan error. Bahas
   bedanya: 200 dengan daftar kosong vs 500.
3. **Filter dikerjakan server.** Ubah kategori, perhatikan tab Network:
   URL-nya berubah jadi `?category=Relocation`. Tekankan bahwa data yang
   tidak lolos filter tidak pernah dikirim ke browser.
4. **Validasi klien vs server.** Di `checkout.html`, jangan centang
   persetujuan lalu tekan "Buat adopsi" &rarr; server menjawab `422` dan
   pesannya menempel di bawah field. Lalu hapus atribut `required` di
   `sertifikat.html` lewat DevTools dan kirim kosong &rarr; tunjukkan bahwa
   validasi klien bisa dilewati, validasi server tidak.
5. **Alur uang.** Buat adopsi &rarr; "Bayar (sandbox)" &rarr; nomor sertifikat
   keluar &rarr; verifikasi di `sertifikat.html`. Ulangi dengan "Gagalkan
   pembayaran" dan tunjukkan tidak ada sertifikat yang terbit.
6. **Token.** Buka DevTools &rarr; Application &rarr; Local Storage, hapus
   `badakkita_token`, refresh &rarr; kembali ke form masuk. Bahas kenapa
   token disimpan di klien dan apa risikonya.
7. **Mobile.** DevTools device mode 360px + throttle Slow 4G, buka ulang
   semua halaman.

## Yang belum ada

Relatif terhadap PRD, dan cocok dijadikan tugas peserta:

- **Sertifikat PDF ber-QR.** Sekarang sertifikat hanya baris di database dan
  endpoint verifikasi JSON. Belum ada pustaka PDF maupun QR di `composer.json`.
- **Kuis edukasi.** Ada di ruang lingkup PRD dan jadi salah satu indikator
  keberhasilan, tapi belum ada tabel maupun endpoint-nya.
- **Pengujian otomatis.** Baru ada `ExampleTest` bawaan Laravel, sementara PRD
  mensyaratkan seluruh skenario Black Box Testing modul adopsi lulus.
- **Halaman admin.** Endpoint `/admin/*` sudah lengkap, antarmukanya belum.
- **Migrasi ganda.** `adoption_packages` punya dua berkas migrasi dengan isi
  identik (`..._080734_` dan `..._080736_`). Tidak membuat error karena ada
  penjaga `Schema::hasTable()`, tapi salah satunya mati dan sebaiknya dihapus.
