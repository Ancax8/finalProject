# 📌 Buana Supply E-Commerce
> **Final Project** 
> Sebuah Webiste Aplikasi E-commerce yang berfokus pada penjualan Alat Tulis Kantor (ATK), tujuan dibuatnya website ini adalah mendigitalisasi penjualan ATK agar jangkauan penjualan lebih luas.

---

## 🌐 Informasi Deployment & Hosting
* **Status Aplikasi:** Live Active
* **https://buanasupply.hostara.my.id/index.php**   
*(Aplikasi dapat diakses secara online selama masa penilaian Final Project)*

---

## 🔑 Akun Dummy Pengujian (Wajib untuk Semua Role)
> ⚠️ **Catatan Penilai:** akun berikut telah aktif di database server dan dapat digunakan untuk menguji fungsionalitas hak akses (role) masing-masing:

| No | Role Pengguna   | Username  | Password   | Keterangan Hak Akses |
|:--:|:--------------- |:----------|:-----------|:---------------------|
| 1  | Admin           | admin     | 12345678   | Akses ke dashboard admin, CRUD data, tambah banner dan kelola status pesanan. |
| 2  | Akuntan         | akuntan   | 123        | Akses dashboard akuntan, dan halaman cetak laporan. |
| 3  | Super Admin     | super     | 123        | Akses ke dashboard super, dapat mengakses seluruh fitur yang ada di admin dan akuntan. |
| 4  | User            | user      | 12345678   | Akses ke dashboard user, melakukan pembelian dan lihat katalog.|
---

## 👥 Informasi Kelompok & Kontribusi Anggota
* **Nomor Kelompok:** [Contoh: Kelompok 04]
* **Kelas:** [Contoh: PBO A / B / C]

| No | NIM | Nama Lengkap | Kontribusi / Pembagian Tugas |
|:--:|:---:|:-------------|:-----------------------------|
| 1  | [NIM 1] | [Nama Anggota 1] | Backend (Class Database, Autentikasi, Role Admin) |
| 2  | [NIM 2] | [Nama Anggota 2] | Frontend (UI/UX Design, Blade/Views, Responsive) |
| 3  | [NIM 3] | [Nama Anggota 3] | Database Design, Role User, Hosting Deployment |

---

## 🛠️ Spesifikasi Teknologi & Konsep PBO
Aplikasi website ini **TIDAK menggunakan Framework PHP** (Murni Native OOP):
* **Bahasa Pemrograman:** PHP Native (Object-Oriented Programming)
* **Database:** MySQL   
* **Desain Arsitektur:** Modular OOP / Separation of Concerns (Model, View, Controller)
* **Penerapan PBO:**
  * Penggunaan Class, Object, Constructor (`__construct`)
  * Penerapan Encapsulation (`private`, `protected`, `public`)
  * Pemisahan logika database ke dalam Class tersendiri
