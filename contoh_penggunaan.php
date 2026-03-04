<?php
// CONTOH PENGGUNAAN MIDDLEWARE AUTH.PHP

// require_once 'middleware/auth.php';

/*
===========================================
CONTOH 1: Halaman Admin Dashboard
Hanya admin yang bisa akses
===========================================
*/
/*
<?php
require_once 'middleware/auth.php';

// Cek hanya admin yang bisa akses
isAdmin();

// Atau bisa juga dengan:
// cekRole('admin');

// Atau dengan redirect custom:
// cekRole('admin', '../unauthorized.php');

// Kode halaman admin dashboard di sini
echo "Selamat datang, " . $_SESSION['nama_lengkap'];
echo "<br>Role: " . $_SESSION['role'];
?>
*/

/*
===========================================
CONTOH 2: Halaman Petugas Dashboard
Petugas dan Admin bisa akses
===========================================
*/
/*
<?php
require_once 'middleware/auth.php';

// Cek petugas atau admin
isPetugasOrAdmin();

// Atau:
// cekRole(['petugas', 'admin']);

// Kode halaman petugas dashboard di sini
echo "Halaman Petugas Dashboard";
?>
*/

/*
===========================================
CONTOH 3: Halaman Peminjam Dashboard
Semua user yang login bisa akses
===========================================
*/
/*
<?php
require_once 'middleware/auth.php';

// Cek apakah sudah login (semua role)
cekLogin();

// Atau:
// isUser();

// Kode halaman peminjam dashboard di sini
echo "Halaman Peminjam Dashboard";
?>
*/

/*
===========================================
CONTOH 4: Halaman dengan multiple role check
===========================================
*/
/*
<?php
require_once 'middleware/auth.php';

// Cek login dulu
cekLogin();

// Cek role spesifik dengan kondisi
if ($_SESSION['role'] === 'admin') {
    echo "Konten khusus admin";
} elseif ($_SESSION['role'] === 'petugas') {
    echo "Konten khusus petugas";
} elseif ($_SESSION['role'] === 'peminjam') {
    echo "Konten khusus peminjam";
}

// Atau gunakan cekRole untuk membatasi akses
// cekRole(['admin', 'petugas']); // Hanya admin dan petugas
?>
*/

/*
===========================================
CONTOH 5: Logout
===========================================
*/
/*
<?php
require_once 'middleware/auth.php';

// Logout user
logout();
?>
*/

/*
===========================================
CONTOH 6: Mendapatkan data user
===========================================
*/
/*
<?php
require_once 'middleware/auth.php';

// Cek login
cekLogin();

// Get user data
$userData = getUserData();
if ($userData) {
    echo "ID User: " . $userData['id'];
    echo "<br>Nama: " . $userData['nama_lengkap'];
    echo "<br>Email: " . $userData['email'];
    echo "<br>Role: " . $userData['role'];
}
?>
*/

/*
===========================================
CONTOH 7: Refresh session timeout
===========================================
*/
/*
<?php
require_once 'middleware/auth.php';

// Refresh session timeout (biasanya dipanggil di setiap halaman)
refreshSession();

// Kode halaman lainnya
echo "Session timeout telah diperbarui";
?>
*/

/*
===========================================
STRUKTUR FOLDER YANG DIREKOMENDASIKAN:
===========================================
/
├── auth/
│   ├── login.php
│   └── login_proses.php
├── admin/
│   ├── dashboard.php
│   ├── users.php
│   └── laporan.php
├── petugas/
│   ├── dashboard.php
│   ├── peminjaman.php
│   └── pengembalian.php
├── peminjam/
│   ├── dashboard.php
│   ├── daftar_alat.php
│   └── riwayat.php
├── middleware/
│   └── auth.php
├── config/
│   └── database.php
└── contoh_penggunaan.php
*/

echo "<h3>Contoh Penggunaan Middleware Auth</h3>";
echo "<p>Lihat komentar di file ini untuk contoh implementasi lengkap.</p>";
echo "<p>File ini hanya untuk referensi, hapus atau comment kode yang tidak digunakan.</p>";
?>
