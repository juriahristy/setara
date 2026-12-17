# SETARA — Layanan Kesehatan Digital Inklusif (XAMPP)

Aplikasi web **SETARA** untuk membantu penyandang disabilitas dan lansia mengakses layanan kesehatan secara inklusif (konsultasi chat, antrean tanpa suara dengan getar/kedip/teks, jadwal minum obat, pendampingan keluarga, dan pengelolaan faskes).

---

## 1. Kebutuhan Sistem

- **XAMPP** (Apache + PHP + MariaDB/MySQL)
  - Dikembangkan dan diuji kompatibel pada **PHP 5.6.40 – PHP 8.x** dan **MariaDB 10.1+ / MySQL 5.7+**.
- Peramban modern (Chrome, Edge, atau Firefox).

---

## 2. Langkah Instalasi di XAMPP

1. Pastikan folder proyek berada di:
   ```
   C:\xampp\htdocs\setara\
   ```
2. Buka **XAMPP Control Panel**, lalu jalankan modul **Apache** dan **MySQL**.
3. Impor basis data `database/setara_database.sql`:
   - **Cara 1 (phpMyAdmin):** buka `http://localhost/phpmyadmin`, pilih tab **Import**, pilih berkas `C:\xampp\htdocs\setara\database\setara_database.sql`, lalu klik **Go**.
   - **Cara 2 (CLI):**
     ```bat
     C:\xampp\mysql\bin\mysql.exe -u root < C:\xampp\htdocs\setara\database\setara_database.sql
     ```
4. Periksa konfigurasi di `config/config.php`:
   - `DB_HOST`: `127.0.0.1`
   - `DB_NAME`: `setara`
   - `DB_USER`: `root`
   - `DB_PASS`: `''` (kosong secara bawaan di XAMPP)
   - `BASE_URL`: `'/setara'`
   - `INTERNAL_KEY`: `'SETARA-DEMO-2026'`
5. Buka aplikasi di peramban:
   ```
   http://localhost/setara/
   ```

---

## 3. Akun Demo (Semua PIN: `123456`)

| Peran | Nama | Nomor HP | Keterangan |
| --- | --- | --- | --- |
| **Pasien** | Siti Rahma | `081200000001` | Kursi roda & wicara, teks besar |
| **Pasien** | Pak Hasan | `081200000002` | Netra & lansia, terhubung ke Dewi |
| **Keluarga** | Dewi Lestari | `081200000003` | Langganan SETARA Plus aktif |
| **Faskes · Dokter** | dr. Andi Pratama, Sp.PD | `081200000004` | Klinik Sehat Sentosa (terverifikasi) |
| **Faskes · Apoteker** | Maya Sari, S.Farm | `081200000005` | Klinik Sehat Sentosa (terverifikasi) |
| **Faskes · Admin** | Admin Klinik Sehat | `081200000006` | Klinik Sehat Sentosa (aktif 1 tahun) |

---

## 4. Verifikasi Faskes & STR/SIP (Demo)

Faskes atau dokter/apoteker yang baru mendaftar memiliki status awal `menunggu` sehingga belum tampil di pencarian pasien sebelum diverifikasi.

Untuk memverifikasi pada mode demo:
- Buka `http://localhost/setara/internal/verifikasi.php` dan masukkan kunci internal (`INTERNAL_KEY` di `config/config.php`, bawaan: `SETARA-DEMO-2026`), **atau**
- Ubah kolom `status_verifikasi` menjadi `'terverifikasi'` pada tabel `faskes` / `staf_faskes` melalui **phpMyAdmin**.

---

## 5. Fitur Demo & Simulasi

- **OTP:** Tidak mengirim SMS/WhatsApp sungguhan; kode OTP 6 digit acak disimpan di `otp_codes` (berlaku 5 menit) dan ditampilkan langsung pada banner demo di layar OTP.
- **Pembayaran:** QRIS dan Transfer disimulasikan langsung (tersedia pula tombol **Simulasikan Pembayaran Gagal** untuk menguji skenario negatif).
- **Notifikasi Antrean Non-Suara:** Memakai polling `api/antrean_poll.php` setiap 5 detik; saat status `dipanggil`, layar berkedip, bergetar (`navigator.vibrate`), dan menampilkan teks besar tanpa suara.
- **Bantuan Suara:** Memakai Web Speech API (`id-ID`) dan hanya aktif setelah tombol mikrofon ditekan. Pada peramban yang tidak mendukung Web Speech API (mis. Firefox), tombol suara otomatis disembunyikan dan tersedia input manual.

---

## 6. Asumsi Default (v1)

1. **CarePassword** adalah kode rahasia milik pasien berdurasi 15 menit dan sekali pakai (disimpan dalam bentuk *hash* serta `kode_tampil` untuk ditampilkan ke pasien).
2. **Keluarga tanpa langganan SETARA Plus** tetap dapat mendaftar, menghubungkan akun dengan CarePassword, serta melihat jadwal dan antrean pasien yang sudah disetujui; fitur berbayar (ingatkan obat, laporan perkembangan, riwayat berobat pasien, tambah anggota keluarga) terkunci hingga langganan `plus_bulanan` aktif.
3. **Tarif konsultasi** ditampilkan sesuai jadwal praktik dokter; komisi internal tidak ditampilkan di antarmuka.
4. **Konsultasi Video, Bahasa Isyarat, dan pembayaran BPJS** ditampilkan nonaktif dengan label **Segera**.
5. **Preferensi sidik jari** pada layar A6 hanya menyimpan tanda preferensi pengguna (tanpa WebAuthn di v1).

---

## 7. Daftar Pengembangan Lanjutan (Di Luar Lingkup v1)

- Konsultasi video dengan takarir langsung (*live caption*) dan layanan juru bahasa isyarat.
- Integrasi payment gateway riil & klaim BPJS Kesehatan.
- Integrasi SATUSEHAT / rekam medis elektronik penuh.
- Autentikasi biometrik WebAuthn & tombol darurat SOS terpadu.
