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
* **Nomor Kelompok:** kelompok 15 tema E-commerce
| No | NIM            | Nama Lengkap            |
|:--:|:--------------:|:-----------------------:|
| 1  | 25416255201137 | Aransya Ihsan Syahputra |
| 2  | 25416255201004 | Farraas Fatimah Azzahra |
| 3  | 25416255201146 | Nadiyah Fakhar          |
| 4  | 25416255201136 | Rasyid Ali Alfarizi     |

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
