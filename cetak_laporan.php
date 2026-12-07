<?php
// cetak_laporan.php
declare(strict_types=1);

require_once "koneksi.php";
require_once "helpers.php";
require_once "vendor/autoload.php";

use Dompdf\Dompdf;
use Dompdf\Options;

// 1. Proteksi RBAC (Admin & Mahasiswa boleh mencetak laporan)
check_role(['admin', 'mahasiswa']);
init_session();

// Fungsi kecil agar escape output tidak ditulis berulang
function e(?string $teks): string
{
    return htmlspecialchars($teks ?? '', ENT_QUOTES, 'UTF-8');
}

// 2. Ambil data mahasiswa
$sql    = "SELECT nim, nama, prodi, hobi, created_at FROM mahasiswa ORDER BY nim ASC";
$result = $koneksi->query($sql);

// 3. Susun baris tabel
$barisTabel = '';
$no = 1;

while ($row = $result->fetch_assoc()) {
    $hobi       = !empty($row['hobi']) ? e($row['hobi']) : '-';
    $terdaftar  = format_tanggal_indo($row['created_at']);

    $barisTabel .= '
                <tr>
                    <td>' . $no++ . '</td>
                    <td>' . e($row['nim']) . '</td>
                    <td>' . e($row['nama']) . '</td>
                    <td>' . e($row['prodi']) . '</td>
                    <td>' . $hobi . '</td>
                    <td>' . $terdaftar . '</td>
                </tr>';
}
$koneksi->close();

// 4. Siapkan data header & footer
$pencetak     = e($_SESSION['nama']);
$rolePencetak = e(strtoupper($_SESSION['role']));
$tanggalCetak = format_tanggal_indo(date('Y-m-d H:i:s'));

// 5. Susun template HTML & CSS
// Catatan: Dompdf mendukung CSS 2.1 dan sebagian CSS3, gunakan tabel untuk layout yang stabil
$html = <<<HTML
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <style>
        body {
            font-family: Helvetica, Arial, sans-serif;
            font-size: 11px;
            color: #222222;
        }

        .kop-surat {
            text-align: center;
            border-bottom: 2px solid #004085;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }
        .kop-surat h2 {
            margin: 0;
            color: #004085;
            font-size: 16px;
            text-transform: uppercase;
        }
        .kop-surat p {
            margin: 4px 0 0 0;
            font-size: 10px;
            color: #555555;
        }

        .meta-info {
            margin-bottom: 12px;
            font-size: 10px;
        }

        table.data-tabel {
            width: 100%;
            border-collapse: collapse;
        }
        table.data-tabel th {
            background-color: #004085;
            color: #ffffff;
            font-weight: bold;
            text-align: left;
            padding: 7px;
            border: 1px solid #004085;
        }
        table.data-tabel td {
            padding: 6px 7px;
            border: 1px solid #cccccc;
            vertical-align: top;
        }
        table.data-tabel tr:nth-child(even) {
            background-color: #f8f9fa;
        }

        .footer-ttd {
            margin-top: 30px;
            text-align: right;
            font-size: 10px;
        }
    </style>
</head>
<body>
    <div class="kop-surat">
        <h2>Laporan Rekapitulasi Data Mahasiswa Aktif</h2>
        <p>Sistem Informasi Akademik Terpadu (SIUKDW) - Fakultas Teknologi Informasi</p>
    </div>

    <div class="meta-info">
        <strong>Dicetak oleh:</strong> {$pencetak} ({$rolePencetak})<br>
        <strong>Tanggal Cetak:</strong> {$tanggalCetak}
    </div>

    <table class="data-tabel">
        <thead>
            <tr>
                <th style="width: 5%;">No</th>
                <th style="width: 13%;">NIM</th>
                <th style="width: 25%;">Nama Lengkap</th>
                <th style="width: 18%;">Program Studi</th>
                <th style="width: 24%;">Hobi</th>
                <th style="width: 15%;">Terdaftar</th>
            </tr>
        </thead>
        <tbody>{$barisTabel}
        </tbody>
    </table>

    <div class="footer-ttd">
        <p>Yogyakarta, {$tanggalCetak}</p>
        <br><br><br>
        <p><strong>Bagian Administrasi Akademik</strong></p>
    </div>
</body>
</html>
HTML;

// 6. Konfigurasi Dompdf, A4 portrait
$options = new Options();
$options->set('defaultFont', 'Helvetica');

$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

// 7. Kirim ke browser (Attachment => false = pratinjau, true = langsung unduh)
$dompdf->stream("Laporan_Mahasiswa_SIUKDW.pdf", ["Attachment" => false]);
exit();
