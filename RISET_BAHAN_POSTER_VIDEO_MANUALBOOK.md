# Riset Bahan Poster, Video, dan Manual Book
Sistem Penjaminan Mutu Internal (SPMI) & Akreditasi Program Studi — Kelompok 3

Disusun oleh: Researcher · 17 Desember 2026
Status: bahan riset pendukung, bukan desain atau naskah final. Bagian yang belum terverifikasi ditandai jelas.

---

## 1. Ringkasan temuan (fakta, bersumber)

### Identitas dan tujuan
- Judul resmi dokumentasi API: **REST API Sistem Penjaminan Mutu Internal (SPMI) dan Akreditasi**. Dokumen internal memakai nama **Sistem Penjaminan Mutu & Akreditasi Program Studi (Kelompok 3)**.
- Fungsi: membantu program studi mengumpulkan bukti, menyusun narasi, dan menilai kesiapan akreditasi berdasarkan instrumen **LAM-INFOKOM 2.1, jenjang Sarjana**.
- Dasar regulasi: Lampiran 4 Peraturan LAM-INFOKOM No. `11/PERLAM/MA/LAM-INFOKOM/X/2025`, November 2025.
- Instrumen berisi **82 butir** dengan **total bobot 400 poin**.

### Kriteria (pakai ini di semua materi)
Kode 1–6, sesuai seeder dan migrasi produksi:

| Kode | Nama resmi |
| :---: | :--- |
| 1 | Budaya Mutu |
| 2 | Relevansi Pendidikan |
| 3 | Relevansi Penelitian |
| 4 | Relevansi PkM |
| 5 | Akuntabilitas |
| 6 | Diferensiasi Misi |

Selain itu ada **Bagian A & B** (Kondisi Eksternal; Profil UPPS/Analisis Internal) dan **Suplemen**. Kode A/B tidak diubah.

### Arsitektur dan integrasi
Tiga API saling terhubung:

| Pihak | Alamat | Peran |
| :--- | :--- | :--- |
| Kelompok 1 — Akademik | `https://akademik.fayra.my.id/api` | Prodi, kurikulum, CPL, mahasiswa, nilai, prestasi |
| Kelompok 2 — Tridharma | `https://tridharma.fayra.my.id/api` | Dosen, tendik, penelitian, PkM, publikasi, kerjasama |
| Kelompok 3 — Akreditasi | `https://akreditasi.fayra.my.id/api/v1` | Project, instrumen, bukti, narasi, penilaian, rekap |

Aplikasi client (Kelompok 3) memakai Laravel/Blade dan menarik data dari kedua API mitra.

### Keterpenuhan data (audit jujur, dari matriks internal)
| Kategori | Butir | Bobot | Bagian dari total |
| :--- | :---: | :---: | :---: |
| Bisa ditarik otomatis dari API K1 & K2 | 17 | 114 | 28,5% |
| Butuh dokumen/SPMI/manual (bukan API) | 45 | 198 | 49,5% |
| Data K1 belum tersedia (tracer study, sarpras) | 10 | 48 | 12,0% |
| Placeholder tidak dikelola mitra | 10 | 40 | 10,0% |
| **Total** | **82** | **400** | **100%** |

Implikasi untuk materi: jangan klaim sistem "100% otomatis". Hampir setengah bobot tetap mengandalkan bukti yang diunggah manual.

### Alur utama yang bisa ditampilkan
`Login SSO` → `Kaprodi buat project (TRK, versi 2.1)` → `Plotting tim / PJ & PIC` → `Dosen PIC isi tautan bukti Google Drive` → `Narasi otomatis dari template, angka pakem dari API` → `Kaprodi menilai manual` → `Sistem menghitung bobot` → `Rekap predikat`.

### Penilaian dan predikat (angka pakem)
- Rubrik **1 = Kurang, 2 = Cukup, 3 = Baik, 4 = Sangat Baik**. Syarat unggul per butir umumnya minimal skor 3,00.
- Rumus: **skor terbobot = bobot × (skor rubrik / 4)**. Total maksimal 400.
- Predikat: **≥361 Unggul**, **301–360 Baik Sekali**, **200–300 Baik**, **<200 Tidak Terakreditasi**.
- Keputusan terbaru: **skor akhir hanya dari penilaian manual Kaprodi**. Skor kalkulasi API bersifat referensi read-only (`masuk_total=false`) dan tidak menambah total. Butir belum dinilai = `null` / "belum dinilai", bukan angka default 3.
- Sinkronisasi/refresh **tidak boleh menimpa** narasi PIC, bukti manual, catatan revisi, atau catatan self-assessment.

### Peran
- **Administrator / Superadmin**: master instrumen, versi aktif, proteksi data, pengaturan.
- **Kaprodi**: membuat project, plotting tim, review/verifikasi, mengisi penilaian manual dan Penjelasan Prodi. Boleh menugaskan dirinya sebagai PIC.
- **Dosen/PIC**: mengisi bukti hanya pada butir yang ditugaskan (`/dosen/my-assignments`).
- **Reviewer independen** sudah dilebur ke Kaprodi sesuai keputusan terbaru; docs lama masih menyebut `reviewer` sebagai fallback kompatibilitas.

### Teknologi (untuk poster/video)
Laravel 13, PHP 8.x (CLAUDE menyebut 8.4; composer meminta `^8.3`), MySQL, Tailwind CSS 4, Vite 8, Alpine.js, Swagger/OpenAPI, JWT/SSO.

### Demo dan tim
- Project demo: **id 4**, prodi TRK. Seeder bukti kini mengisi seluruh 82 indikator dengan 2–3 tautan Drive per indikator (data simulasi).
- Live: `https://akreditasi.fayra.my.id` · dokumentasi: `https://akreditasi.fayra.my.id/docs` · base API: `/api/v1`.
- Dokumen internal menyebut koordinator teknis **Riki Ulir Niam** dan tim **Sean, Abi, Faqih, Kavin, Aini, Rafael**, dengan dosen pembimbing **Pak Kuwat** dan **Bu Wikta**. Target UAS tertulis 14 Desember 2026. Verifikasi daftar kredit final sebelum dicetak.

---

## 2. Usulan konten per deliverable (bahan, bukan hasil akhir)

### Poster
- Judul: "Sistem Penjaminan Mutu & Akreditasi Program Studi".
- Subjudul: "Instrumen LAM-INFOKOM 2.1 — Sarjana".
- Tiga angka besar: **82 butir**, **6 kriteria**, **400 poin**.
- Visual: tiga blok API (Akademik, Tridharma, Akreditasi) yang mengalir ke satu dashboard.
- Daftar 6 kriteria versi ringkas (tabel di atas).
- QR ke demo dan dokumentasi live.
- Hindari: klaim "otomatis penuh", angka produksi yang belum dicek, nama kriteria lama.

### Video (storyboard 6 adegan, perkiraan 2–3 menit)
1. Masalah: pengumpulan bukti akreditasi tersebar dan sulit direkap.
2. Instrumen: 82 butir, 6 kriteria, bobot 400, dasar regulasi LAM-INFOKOM.
3. Arsitektur: tiga API yang saling terhubung (animasi panah).
4. Alurperan: Kaprodi membuat project & plotting; Dosen PIC mengisi bukti; narasi otomatis.
5. Penilaian: rubrik 1–4, skor manual Kaprodi, rumus bobot, predikat 361/301/200.
6. Penutup: demo live + dokumentasi + tim.

Narasi sebaiknya memakai angka di bagian 1. Jangan memperlihatkan angka bukti/skor produksi yang belum terverifikasi.

### Manual book (daftar isi usulan)
1. Pengenalan: tujuan, instrumen, batasan (mana otomatis, mana manual).
2. Masuk & peran: SSO, Administrator, Kaprodi, Dosen/PIC.
3. Project & plotting: quick create TRK, status project, penugasan PJ/PIC.
4. Bukti & narasi: halaman `my-assignments`, tautan Drive, template narasi, evidence SPMI 4 pilar.
5. Penilaian: rubrik 1–4, Penjelasan Prodi, aturan skor manual vs referensi API.
6. Rekap & predikat: review summary, ambang 361/301/200, arti "belum dinilai".
7. Lampiran: daftar 6 kriteria, glosarium (PJ, PIC, SPMI, PPEPP, DTPR, RMD, PDS3, PJLK), cara membaca dokumentasi API.

Screenshot sebaiknya dari project demo 4. Cek dulu tampilan nama kriteria dan encoding sebelum dijadikan gambar.

---

## 3. Konflik sumber yang perlu dijaga

- **6 vs 9 kriteria**: dokumen perencanaan lama menyebut "9 kriteria" (A, B, C.1–C.6, D). Instrumen resmi dan kode produksi memakai **6 kriteria (1–6) + Bagian A/B + Suplemen**. Pakai yang resmi.
- **Nama Kriteria 5**: daftar isi `SARJANA_MATRIKS_PENILAIAN_LAM_INFOKOM.md` baris 17 masih tertulis "Tata Pamong, Tata Kelola, dan Kerjasama", tetapi isi bab baris 114, seeder, dan migrasi produksi menyebut **Akuntabilitas**. Pakai "Akuntabilitas".
- **Contoh API lama**: `AKREDITASI_API_DOCUMENTATION.md` memuat contoh `nama_kriteria` seperti "Visi, Misi, Tujuan dan Strategi" / "Tata Pamong..." / "Keuangan, Sarana, dan Prasarana" dan aturan SK wajib untuk status Selesai. Dokumentasi **live** sudah memakai nama baru dan menyatakan status Selesai **tidak** memakai SK. Jangan menyalin contoh lama.
- **Kode kriteria**: migrasi memakai kode `1`–`6`; contoh dokumentasi live juga memperlihatkan kode seperti `C.2`. Untuk materi umum, tampilkan **nama** kriteria, bukan kode, kecuali konteks teknis.
- **Role Reviewer**: masih muncul di beberapa daftar hak akses sebagai fallback, tetapi keputusan terbaru meleburnya ke Kaprodi. Di manual pakai "Kaprodi", dengan catatan kaki bila perlu.
- **Encoding**: ada temuan teks rusak seperti `A` di halaman detail project. Ini temuan terpisah; jangan pakai screenshot itu sebelum diperbaiki.

---

## 4. Daftar sumber

Sumber primer lokal:
- `akreditasi/SARJANA_MATRIKS_PENILAIAN_LAM_INFOKOM.md` (isi bab Kriteria 1–6, rubrik 1–4, syarat unggul).
- `akreditasi/ANALISIS_MATRIKS_LAM_INFOKOM_DAN_API.md` baris 4–63 (dasar regulasi, inventaris endpoint, tabel keterpenuhan 82 butir).
- `akreditasi/database/seeders/SarjanaLamInfokomSeeder.php` baris 20–40 (82 butir, bobot 400, `NAMA_KRITERIA_RESMI`).
- `akreditasi/database/migrations/2026_12_05_000001_set_lam_infokom_criteria_names.php` (nama kriteria produksi).
- `akreditasi/app/Services/Akreditasi/ScoringCalculationService.php` baris 42–66, 270–275 (ambang predikat, rumus bobot).
- `akreditasi-client/AKREDITASI_API_DOCUMENTATION.md`, `AKADEMIK_API_DOCUMENTATION.md`, `TRIDHARMA_API_DOCUMENTATION.md` (integrasi dan endpoint).
- `akreditasi-client/Pembagian tugas Frontend Kelompok 3.md` dan `Pembagian tugas API Kelompok 3.md` (peran, alur bisnis, timeline).
- `akreditasi-client/Notulensi Kel 3.md` (keputusan dosen pembimbing, alur Project > Evidence > PIC > Read data).
- `akreditasi-client/composer.json`, `package.json` (versi teknologi).

Sumber eksternal / live:
- [Dokumentasi API produksi](https://akreditasi.fayra.my.id/docs) — diakses 17 Desember 2026; judul API, server `/api/v1`, endpoint `/projects/{id}/indicators` (contoh `total: 82`), status Selesai tanpa SK.
- [Aplikasi produksi](https://akreditasi.fayra.my.id).

Sumber sekunder (perlu kehati-hatian): konteks 3 kelompok dan keputusan rapat terbaru berasal dari riwayat kanal Sistem Akreditasi, bukan dari berkas di repo. Bagian yang bertanda "keputusan terbaru" sudah cocok dengan kode/migrasi di repo, tetapi angka produksi tetap belum diverifikasi.

---

## 5. Hal yang belum jelas / butuh keputusan tim

- Format akhir poster (ukuran, tools), durasi dan gaya video, serta format manual book (PDF atau web).
- Daftar kredit tim final, logo/branding, dan warna resmi belum ada sebagai berkas di repo; perlu konfirmasi.
- Boleh atau tidak memakai akun demo produksi untuk screenshot/video. Jika tidak, pakai data seeder lokal.
- Angka bukti dan skor referensi **produksi** project 4 belum terverifikasi tanpa token API; jangan ditulis sebagai fakta.
- Validasi UI oleh reviewer/dosen atas tampilan "belum dinilai", nama kriteria, dan rubrik 1–4 masih perlu dilakukan.
- Temuan encoding teks di detail project masih terbuka; perbaikan berada di luar lingkup riset ini.
