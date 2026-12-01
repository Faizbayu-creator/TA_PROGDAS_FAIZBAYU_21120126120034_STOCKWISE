CARA MENJALANKAN
1. Install XAMPP, copy folder "manajemen-saham" ke C:\xampp\htdocs\
2. Nyalakan Apache, buka http://localhost/manajemen-saham
   (atau: buka terminal di folder ini lalu ketik  php -S localhost:8000)

LETAK MATERI DI index.php
- Variabel, data, array : $portofolio, $totalModal, array order
- Pengkondisian         : if/elseif/else (validasi, statusWarna)
- Perulangan            : foreach total & tabel
- Function & method     : rupiah(), statusWarna(), modal(), profitLoss()
- OOP 1                 : class Saham (constructor, property, method)
- OOP 2                 : class SahamSyariah extends Saham (inheritance)
- Stack                 : class Stack -> riwayat transaksi (push/pop)
- Queue                 : class Queue -> antrian order beli (enqueue/dequeue)
- GUI                   : form & tabel HTML

Rumus: 1 lot = 100 lembar
Modal = lot x 100 x avg price
Average price = (lot lama x harga lama + lot baru x harga baru) / total lot
P/L = nilai sekarang - modal ; Return = P/L / modal x 100%

FITUR UNDUH RIWAYAT
- Tombol "Unduh Word": langsung mengunduh file riwayat-transaksi.doc (bisa dibuka di Microsoft Word).
- Tombol "Unduh PDF": membuka halaman cetak, lalu pilih "Simpan sebagai PDF" / "Save as PDF" pada jendela print.
