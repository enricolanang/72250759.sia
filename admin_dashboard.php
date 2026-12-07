<?php
// admin_dashboard.php
require_once "helpers.php";
// Proteksi Ketat: Khusus Role Admin
check_role(['admin']);
init_session();

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Admin Executive Dashboard</title>
</head>
<body>
    <h2>Panel Kontrol Administrator</h2>

    <p>Selamat datang kembali, Master Administrator: <strong><?=
    htmlspecialchars($_SESSION['nama']) ?></strong></p>

<hr>

<p>Halaman ini terproteksi sepenuhnya oleh fungsi <code>check_role(['admin'])</code>.
    Pengguna dengan peran Mahasiswa yang mencoba mengakses URL halaman ini secara langsung
    akan diblokir otomatis oleh middleware sistem.
</p>
<p>
    <a href="mahasiswa.php">Kelola Data Mahasiswa</a> 
    <a href="logout.php">Keluar Sistem (Logout)</a>
 </p>
</body>
</html>