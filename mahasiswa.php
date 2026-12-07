<?php
// index.php
declare(strict_types=1);
require_once "koneksi.php";
require_once "helpers.php";

// Proteksi Halaman: Boleh diakses oleh Admin maupun Mahasiswa
check_role(['admin', 'mahasiswa']);
init_session();

$sql = "SELECT nim, nama, prodi, hobi, foto, created_at FROM mahasiswa ORDER BY created_at DESC";
$result = $koneksi->query($sql);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal Data Mahasiswa - SIUKDW</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- DataTables Bootstrap 5 CSS -->
    <link href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css" rel="stylesheet">
</head>
<body class="bg-light">

    <!-- Navbar Responsif -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold" href="index.php">SIUKDW Portal</a>
            <div class="d-flex align-items-center text-white">
                <span class="me-3 small">
                    Halo, <strong><?= htmlspecialchars($_SESSION['nama']) ?></strong>
                    <span class="badge bg-light text-primary ms-1"><?= strtoupper($_SESSION['role']) ?></span>
                </span>
                <?php if ($_SESSION['role'] === 'admin'): ?>
                    <a href="admin_dashboard.php" class="btn btn-sm btn-outline-light me-2">Dashboard</a>
                <?php endif; ?>
                <a href="logout.php" class="btn btn-sm btn-danger">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container my-5">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-4">

                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4">
                    <div>
                        <h3 class="fw-bold mb-1">Daftar Mahasiswa Aktif</h3>
                        <p class="text-muted small mb-0">Data terintegrasi dengan sistem RBAC dan penyimpanan multimedia.</p>
                    </div>
                    <a href="cetak_laporan.php" target="_blank" class="btn btn-outline-danger fw-bold">
                         Cetak Laporan PDF
                     </a>
                    <!-- Tombol Tambah hanya tampil untuk Admin -->
                    <?php if ($_SESSION['role'] === 'admin'): ?>
                        <a href="daftar.php" class="btn btn-success fw-bold mt-3 mt-md-0">+ Tambah Mahasiswa Baru</a>
                    <?php endif; ?>
                </div>

                <div class="table-responsive">
                    <table id="tabelMahasiswa" class="table table-striped table-hover align-middle">
                        <thead class="table-dark">
                            <tr>
                                <th>Foto</th>
                                <th>NIM</th>
                                <th>Nama Lengkap</th>
                                <th>Program Studi</th>
                                <th>Hobi</th>
                                <th>Terdaftar</th>
                                <th class="text-center">Aksi</th>
                                <?php if ($_SESSION['role'] === 'admin'): ?>
                                    <th class="text-center">Aksi</th>
                                <?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = $result->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <?php if (!empty($row['foto']) && file_exists('uploads/' . $row['foto'])): ?>
                                            <img src="uploads/<?= htmlspecialchars($row['foto']) ?>" alt="Foto" class="rounded-circle border" style="width: 45px; height: 45px; object-fit: cover;">
                                        <?php else: ?>
                                            <div class="rounded-circle bg-secondary text-white d-inline-flex align-items-center justify-content-center fw-bold" style="width: 45px; height: 45px;">
                                                <?= strtoupper(substr($row['nama'], 0, 1)) ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="fw-semibold"><?= htmlspecialchars($row["nim"]) ?></td>
                                    <td><?= htmlspecialchars($row["nama"]) ?></td>
                                    <td>
                                        <span class="badge <?= ($row['prodi'] === 'Sistem Informasi') ? 'bg-info text-dark' : 'bg-primary' ?>">
                                            <?= htmlspecialchars($row["prodi"]) ?>
                                        </span>
                                    </td>
                                    <td><?= !empty($row["hobi"]) ? htmlspecialchars($row["hobi"]) : "<em class='text-muted'>-</em>" ?></td>
                                    <td class="small"><?= format_tanggal_indo($row["created_at"]) ?></td>

                                    <td class="text-center">
                                        <a href="cetak_ktm.php?nim=<?= urlencode($row['nim']) ?>" 
                                        target="_blank" class="btn btn-sm btn-info text-dark fwsemibold">
                                            KTM PDF
                                        </a>
                                    </td>

                                    <?php if ($_SESSION['role'] === 'admin'): ?>
                                        <td class="text-center">
                                            <a href="edit.php?nim=<?= urlencode($row['nim']) ?>" 
                                            class="btn btn-sm btn-warning fw-semibold">Edit</a>
                                            <button type="button" class="btn btn-sm btn-danger fw-semibold" 
                                            onclick="konfirmasiHapus('<?= htmlspecialchars($row['nim'], ENT_QUOTES) ?>', 
                                            '<?= htmlspecialchars($row['nama'], ENT_QUOTES) ?>')">Hapus</button>
                                        </td>
                                    <?php endif; ?>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- jQuery, Bootstrap JS, DataTables JS, & SweetAlert2 -->
    <script src="https://code.jquery.com/jquery-3.7.0.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        // 1. Inisialisasi DataTables
        $(document).ready(function() {
            $('#tabelMahasiswa').DataTable({
                "pageLength": 10,
                "columnDefs": [
                    { "orderable": false, "targets": 0 } // Kolom foto tidak perlu di-sorting
                ]
            });
        });

        // 2. Dialog Konfirmasi Hapus dengan SweetAlert2
        function konfirmasiHapus(nim, nama) {
            Swal.fire({
                title: 'Hapus Data Mahasiswa?',
                text: `Data atas nama ${nama} (${nim}) beserta foto profilnya akan dihapus permanen!`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Ya, Hapus!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = `delete.php?nim=${encodeURIComponent(nim)}`;
                }
            });
        }

        // 3. Notifikasi Umpan Balik Transaksi CRUD
        const urlParams = new URLSearchParams(window.location.search);
        const msg = urlParams.get('msg');

        if (msg === 'added') {
            Swal.fire({ icon: 'success', title: 'Berhasil!', text: 'Data mahasiswa baru berhasil ditambahkan.', timer: 2000, showConfirmButton: false });
        } else if (msg === 'updated') {
            Swal.fire({ icon: 'success', title: 'Diperbarui!', text: 'Data mahasiswa berhasil diperbarui.', timer: 2000, showConfirmButton: false });
        } else if (msg === 'deleted') {
            Swal.fire({ icon: 'success', title: 'Terhapus!', text: 'Data dan berkas foto berhasil dihapus.', timer: 2000, showConfirmButton: false });
        }
    </script>
</body>
</html>
