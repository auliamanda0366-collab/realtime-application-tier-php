
# 📚 Aplikasi Peminjaman dan Pengembalian Buku
## Perpustakaan Politeknik Negeri Indramayu

### 📖 Deskripsi Proyek

Aplikasi Peminjaman dan Pengembalian Buku merupakan sistem informasi yang dirancang untuk membantu proses pengelolaan peminjaman dan pengembalian buku di Perpustakaan Politeknik Negeri Indramayu.

Sistem ini dikembangkan dengan konsep **3-Tier Architecture** yang memisahkan sistem menjadi beberapa bagian, yaitu Client Tier, Application Tier, dan Data Tier. Selain itu, sistem ini menggunakan teknologi WebSocket untuk mendukung komunikasi secara real-time.

Tujuan dari pengembangan aplikasi ini adalah mempermudah pengelolaan data buku, transaksi peminjaman, serta pengembalian buku agar proses pelayanan perpustakaan menjadi lebih efektif dan terorganisir.

---

### 🎯 Tujuan Proyek

1. Mempermudah pengelolaan data buku perpustakaan.
2. Mempermudah proses peminjaman dan pengembalian buku.
3. Mengurangi kesalahan dalam pencatatan transaksi.
4. Menerapkan konsep arsitektur 3-Tier.
5. Mendukung komunikasi data secara real-time.

---

### 🏗️ Arsitektur Sistem

Sistem ini terdiri dari empat repositori yang saling mendukung dalam penerapan arsitektur 3-Tier dan komunikasi real-time.

#### 1. Data Tier - MySQL

Repository: `data-tier-mysql-main`

Bagian ini berfungsi sebagai lapisan penyimpanan data (Database Tier). MySQL digunakan untuk menyimpan dan mengelola data yang dibutuhkan oleh aplikasi perpustakaan, seperti data buku, anggota, dan transaksi peminjaman maupun pengembalian.

#### 2. Client Tier - Java Swing

Repository: `realtime-client-tier-swing-main`

Bagian ini merupakan antarmuka pengguna (Client Tier) berbasis Java Swing. Client digunakan oleh petugas perpustakaan untuk berinteraksi dengan sistem, seperti mengakses informasi dan melakukan proses pengelolaan perpustakaan.

#### 3. Application Tier - PHP

Repository: `realtime-application-tier-php-main`

Bagian ini berfungsi sebagai lapisan logika aplikasi (Application Tier). PHP digunakan untuk menangani proses pengolahan data dan komunikasi antara Client Tier dengan Data Tier.

#### 4. WebSocket Server

Repository: `realtime-websocket-server-main`

Bagian ini berfungsi sebagai server komunikasi real-time menggunakan WebSocket. Server mendukung pertukaran informasi secara langsung antara komponen aplikasi yang terhubung.

---

### ⚙️ Teknologi yang Digunakan

- **Java Swing** – Antarmuka aplikasi desktop.
- **PHP** – Pengolahan logika aplikasi.
- **MySQL** – Pengelolaan database.
- **WebSocket** – Komunikasi data secara real-time.
- **GitHub** – Pengelolaan dan penyimpanan kode sumber proyek.

---

### 👥 Anggota Kelompok

| No. | Nama Anggota | NIM |
|:---:|---|---|
| 1. | [Amanda Aulia Pramudita] | [2503048] |
| 2. | [Amanda Fitriyah] | [2503037] |
| 3. | [Dewi Septi Anjani] | [2503086] |

---

### 📂 Daftar Repository

| No. | Nama Repository | Fungsi |
|:---:|---|---|
| 1. | `data-tier-mysql-main` | Pengelolaan database MySQL |
| 2. | `realtime-client-tier-swing-main` | Antarmuka pengguna Java Swing |
| 3. | `realtime-application-tier-php-main` | Logika dan pemrosesan aplikasi PHP |
| 4. | `realtime-websocket-server-main` | Komunikasi real-time WebSocket |

---

### 📝 Kesimpulan

Dengan menerapkan konsep 3-Tier Architecture dan teknologi WebSocket, Aplikasi Peminjaman dan Pengembalian Buku Perpustakaan Politeknik Negeri Indramayu diharapkan dapat membantu meningkatkan efektivitas pengelolaan perpustakaan.

Pembagian sistem ke dalam beberapa repositori juga membuat pengembangan dan pemeliharaan aplikasi menjadi lebih terstruktur.

---

**Program Studi:** D3 Teknik Informatika 
**Institusi:** Politeknik Negeri Indramayu  
**Tahun:** 2026
