<?php
//koneksi.php
$host = "localhost";
$user = "root";
$password = "";
$dbname = "db_siukdw";

$koneksi = new mysqli($host, $user, $password, $dbname);

if ($koneksi->connect_error) {
    die("Koneksi ke Data Layer Gagal: " . $koneksi->connect_error);
}
?>
