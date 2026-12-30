# PRD — Sistem Pemesanan Makanan Jastip dan On the Spot

**Status:** Draf awal  
**Bahasa:** Indonesia  
**Produk:** Aplikasi web responsif untuk pemesanan jastip terjadwal dan transaksi kasir on the spot

## 1. Ringkasan

Sistem menyediakan dua cara pencatatan penjualan makanan:

1. **Jastip:** penjual membuka sesi dengan jadwal dan daftar menu khusus. Pembeli memesan melalui frontend, mengisi nama dan nomor WhatsApp aktif, lalu mengunggah bukti transfer. Penjual memeriksa pembayaran dan memproses pesanan.
2. **On the spot:** penjual atau kasir mencatat transaksi langsung, mengisi nama pembeli, memilih menu dan jumlah, lalu memilih jenis pembayaran.

Kedua alur menyimpan pesanan dan item dengan harga saat transaksi agar riwayat penjualan tetap akurat.

## 2. Masalah dan tujuan

### Masalah

- Pesanan jastip, jadwal sesi, dan bukti pembayaran berpotensi tercatat di banyak tempat.
- Menu yang dijual dapat berbeda pada setiap sesi.
- Penjual membutuhkan pencatatan kasir sederhana untuk pembelian langsung.
- Penjual perlu mengetahui status pesanan dan pembayaran tanpa menghitung ulang secara manual.

### Tujuan

- Memudahkan penjual membuat dan mengelola sesi jastip terjadwal.
- Memudahkan pembeli mengirim pesanan jastip dan bukti transfer.
- Memudahkan penjual memverifikasi pembayaran dan memperbarui status pesanan.
- Memudahkan kasir mencatat transaksi on the spot beserta jenis pembayarannya.
- Menyediakan riwayat pesanan dan transaksi yang dapat ditelusuri.

### Indikator keberhasilan MVP

- Penjual dapat membuat, membuka, dan menutup sesi jastip beserta menu sesi.
- Pembeli dapat mengirim pesanan jastip tanpa membuat akun.
- Penjual dapat menemukan pesanan, melihat bukti transfer, dan mencatat hasil verifikasi.
- Kasir dapat mencatat transaksi on the spot beserta item dan jenis pembayaran.
- Total pesanan dihitung sistem dan konsisten dengan item yang dicatat.

## 3. Pengguna dan hak akses

| Peran | Kebutuhan utama |
|---|---|
| Pembeli jastip | Melihat sesi yang tersedia, memilih menu, mengirim kontak, dan mengunggah bukti transfer. |
| Penjual | Mengelola sesi dan menu, memverifikasi pembayaran, serta memproses pesanan. |
| Kasir | Mencatat transaksi on the spot dan melihat hasil pencatatan. |
| Admin | Mengelola akses pengguna dan konfigurasi sistem bila dibutuhkan. |

Penjual dan kasir harus masuk ke aplikasi. Pembeli jastip menggunakan formulir publik dan tidak diwajibkan membuat akun pada MVP.

## 4. Ruang lingkup

### Termasuk MVP

- Autentikasi penjual/kasir menggunakan sistem akun aplikasi.
- Manajemen sesi jastip: jadwal, batas pemesanan, status buka/tutup, dan keterangan.
- Pengaturan menu dan harga khusus untuk setiap sesi.
- Formulir pemesanan jastip untuk pembeli.
- Unggah dan verifikasi bukti transfer.
- Pencatatan status dan riwayat perubahan pesanan.
- Formulir kasir on the spot.
- Perhitungan subtotal dan total secara otomatis.
- Riwayat dan pencarian pesanan/transaksi sederhana.

### Tidak termasuk MVP

- Integrasi payment gateway atau verifikasi transfer otomatis.
- Integrasi WhatsApp API atau pengiriman pesan otomatis.
- Pelacakan kurir, peta, dan optimasi pengantaran.
- Aplikasi native Android/iOS.
- Manajemen merchant multi-tenant atau integrasi menu dari platform pihak ketiga.
- Refund otomatis dan rekonsiliasi bank otomatis.

## 5. Alur utama

### 5.1 Penjual membuat sesi jastip

1. Penjual masuk ke aplikasi dan membuat sesi baru.
2. Penjual mengisi nama sesi, waktu sesi, batas pemesanan, dan keterangan.
3. Penjual menambahkan menu sesi, harga, serta stok opsional.
4. Penjual menyimpan sesi sebagai draf, lalu membukanya untuk menerima pesanan.
5. Setelah batas pemesanan atau jadwal berakhir, penjual menutup sesi. Sesi yang ditutup tidak menerima pesanan baru.

### 5.2 Pembeli membuat pesanan jastip

1. Pembeli membuka halaman sesi yang berstatus terbuka.
2. Pembeli mengisi nama dan nomor WhatsApp aktif.
3. Pembeli memilih satu atau lebih menu dan jumlah masing-masing.
4. Sistem menampilkan ringkasan item dan total yang harus dibayar.
5. Pembeli mengirim pesanan dan mengunggah bukti transfer.
6. Sistem memberikan nomor pesanan dan menampilkan status pesanan.
7. Penjual memeriksa bukti transfer, lalu menyetujui atau menolak pembayaran.
8. Penjual memperbarui status pesanan hingga siap diserahkan dan selesai.

### 5.3 Kasir mencatat transaksi on the spot

1. Kasir masuk ke aplikasi dan membuka transaksi baru.
2. Kasir mengisi nama pembeli.
3. Kasir memilih menu serta jumlah setiap item.
4. Sistem menghitung subtotal dan total.
5. Kasir memilih jenis pembayaran yang digunakan.
6. Kasir menyimpan transaksi; sistem membuat nomor transaksi dan mencatat kasir serta waktu transaksi.

## 6. Kebutuhan fungsional

### FR-01 — Manajemen sesi jastip

- Penjual dapat membuat, mengubah, membuka, dan menutup sesi.
- Sesi memiliki nama, jadwal, batas pemesanan, keterangan, serta status.
- Sistem hanya menerima pesanan baru untuk sesi yang terbuka dan belum melewati batas pemesanan.
- Perubahan sesi tidak boleh mengubah harga atau nama item pada pesanan yang sudah dibuat.

### FR-02 — Menu per sesi

- Penjual dapat menambahkan, mengubah, dan menghapus menu selama sesi belum ditutup atau sesuai kebijakan aplikasi.
- Setiap menu sesi memiliki nama, harga, dan jumlah tersedia opsional.
- Menu pada satu sesi tidak harus sama dengan menu di sesi lain.
- Sistem mencegah pemesanan melebihi stok bila stok digunakan.

### FR-03 — Pemesanan jastip

- Formulir publik meminta nama, nomor WhatsApp, dan minimal satu item dengan jumlah lebih dari nol.
- Nomor WhatsApp divalidasi sebagai nomor yang dapat dihubungi dan disimpan dalam format yang konsisten.
- Sistem menghitung total berdasarkan harga menu sesi ketika pesanan dibuat.
- Sistem membuat nomor pesanan yang unik dan menampilkan ringkasan pesanan.
- Pembeli dapat mengunggah bukti transfer untuk pesanan.

### FR-04 — Verifikasi dan pemrosesan jastip

- Penjual dapat melihat daftar pesanan berdasarkan sesi, status, dan nomor pesanan.
- Penjual yang berwenang dapat melihat bukti transfer.
- Penjual dapat menandai pembayaran terverifikasi atau ditolak, dengan catatan/alasan.
- Perubahan status mencatat pengguna dan waktu perubahan.
- Sistem menolak transisi status yang tidak diizinkan.

Status yang disarankan:

`Menunggu pembayaran` → `Menunggu verifikasi` → `Dibayar` → `Diproses` → `Siap diserahkan` → `Selesai`

Status akhir atau pengecualian:

- `Pembayaran ditolak`
- `Dibatalkan`

### FR-05 — Transaksi on the spot

- Kasir dapat membuat transaksi dengan nama pembeli, satu atau lebih item, jumlah, dan jenis pembayaran.
- Sistem menghitung subtotal dan total secara otomatis.
- Sistem menyimpan harga dan nama item saat transaksi, bukan hanya referensi ke harga menu saat ini.
- Sistem menyimpan kasir yang membuat transaksi dan waktu pencatatan.
- Transaksi dapat dicari berdasarkan nomor transaksi, nama pembeli, atau tanggal.
- Pembatalan transaksi dibatasi ke pengguna berwenang dan wajib mencatat alasan.

### FR-06 — Jenis dan status pembayaran

- Jenis pembayaran dan status pembayaran disimpan terpisah.
- Jenis pembayaran awal dapat mencakup tunai, transfer, dan QRIS; daftar final dapat dikonfigurasi sesuai operasional penjual.
- Pembayaran tunai dapat langsung dicatat lunas.
- Pembayaran transfer dapat dicatat menunggu konfirmasi jika belum dipastikan diterima.
- Setiap perubahan status pembayaran dicatat beserta waktu dan petugas yang melakukan perubahan.

### FR-07 — Riwayat dan laporan dasar

- Penjual dapat melihat pesanan jastip dan transaksi on the spot secara terpisah.
- Sistem menyediakan filter tanggal, sesi, status, dan jenis transaksi.
- Sistem dapat menampilkan jumlah transaksi dan total penjualan untuk rentang tanggal yang dipilih.
- Data pesanan dan transaksi yang sudah selesai tidak dihapus permanen melalui alur operasional biasa.

## 7. Aturan bisnis

1. Setiap pesanan memiliki sumber transaksi: `jastip` atau `on_spot`.
2. Pesanan jastip harus terhubung ke satu sesi yang masih menerima pesanan saat pesanan dibuat.
3. Harga item pada pesanan adalah harga saat pesanan dibuat; perubahan harga menu hanya berlaku untuk pesanan berikutnya.
4. Total pesanan adalah jumlah seluruh harga item dikali jumlah, ditambah biaya lain bila biaya tersebut diaktifkan.
5. Bukti transfer diperlukan untuk alur jastip sesuai kebijakan pembayaran. Pembayaran dianggap terverifikasi setelah penjual memeriksanya.
6. Sesi yang telah ditutup tidak menerima pesanan baru. Pesanan yang sudah masuk tetap dapat diproses.
7. Pembatalan atau perubahan pesanan setelah pembayaran mengikuti kebijakan yang ditetapkan penjual.
8. Pada MVP, komunikasi terkait kendala pesanan dapat menggunakan nomor WhatsApp pembeli secara manual; sistem tidak mengirim pesan otomatis.

## 8. Data inti

- **User:** akun penjual, kasir, dan admin beserta hak akses.
- **JastipSession:** nama, jadwal, batas pemesanan, keterangan, status, dan pembuat.
- **SessionMenu:** sesi, nama menu, harga, stok opsional, serta status ketersediaan.
- **Order:** nomor pesanan, sumber transaksi, sesi opsional, nama pembeli, nomor WhatsApp opsional, total, status, dan waktu.
- **OrderItem:** nama dan harga item saat transaksi, jumlah, serta subtotal.
- **Payment:** jenis pembayaran, jumlah, status, referensi bukti transfer, waktu pembayaran, dan petugas verifikasi.
- **OrderStatusHistory:** status sebelumnya/berikutnya, catatan, pelaku, dan waktu.

Untuk transaksi on the spot, sesi jastip dan nomor WhatsApp tidak wajib diisi. Struktur item pesanan dan pencatatan pembayaran tetap digunakan bersama.

## 9. Kebutuhan nonfungsional

- Antarmuka responsif untuk penggunaan pembeli melalui ponsel dan kasir melalui desktop/tablet.
- Halaman publik hanya menampilkan sesi dan menu yang memang boleh dilihat pembeli.
- Akses penjual/kasir dibatasi berdasarkan autentikasi dan izin peran.
- Bukti transfer disimpan secara privat dan tidak dapat diakses melalui URL publik tanpa pemeriksaan izin.
- Validasi sisi server berlaku untuk jumlah item, stok, sesi aktif, file unggahan, dan nilai pembayaran.
- Perubahan status, verifikasi pembayaran, dan pembatalan dapat diaudit.
- Waktu sesi dan transaksi menggunakan zona waktu operasional yang dikonfigurasi; zona waktu awal: `Asia/Jakarta`.

## 10. Kriteria penerimaan MVP

1. Penjual dapat membuat sesi dengan jadwal dan menu yang berbeda dari sesi lain.
2. Pembeli dapat mengirim pesanan pada sesi terbuka dengan nama, nomor WhatsApp, item, jumlah, dan bukti transfer.
3. Sistem menolak pengiriman pesanan pada sesi tertutup atau setelah batas pemesanan.
4. Total pada ringkasan, catatan pesanan, dan item pesanan sama.
5. Penjual dapat memeriksa bukti transfer dan mencatat hasil verifikasi.
6. Perubahan harga menu setelah pesanan dibuat tidak mengubah total pesanan tersebut.
7. Kasir dapat mencatat transaksi atas nama pembeli, memilih item/jumlah, dan menetapkan jenis pembayaran.
8. Transaksi on the spot tersimpan dengan nomor transaksi, waktu, kasir, item, harga saat transaksi, dan total.
9. Pengguna tanpa izin tidak dapat melihat bukti transfer atau melakukan verifikasi dan pembatalan.
10. Riwayat perubahan status mencatat pelaku dan waktu.

## 11. Keputusan yang telah dikonfirmasi

- Pembeli jastip wajib membayar penuh (full payment) di awal sebelum pesanan diproses.
- Menu dapat diatur oleh admin apakah memiliki batas stok (terbatas) atau tidak terbatas.
- Tidak ada opsi pengantaran atau titik temu; pembeli wajib mengambil sendiri di lokasi penjual.
- Jenis pembayaran transaksi on the spot mendukung: tunai, transfer, dan QRIS.
- Sistem digunakan untuk satu usaha / satu lokasi saja.
