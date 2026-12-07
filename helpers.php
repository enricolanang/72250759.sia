<?php
// helpers.php
declare(strict_types=1);

// --- FUNGSI DARI MODUL 10 ---
function init_session(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax'
        ]);
        session_start();
    }
}

function regenerate_user_session(array $userData): void {
    init_session();
    session_regenerate_id(true);

    $_SESSION['is_logged_in'] = true;
    $_SESSION['user_id'] = $userData['id_pengguna'];
    $_SESSION['username'] = $userData['username'];
    $_SESSION['nama'] = $userData['nama_lengkap'];
    $_SESSION['role'] = $userData['role'];
    $_SESSION['last_login'] = time();
}

function sanitize_input(string $data): string {
    $data = trim($data);
    $data = stripslashes($data);
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
}

function check_auth(): void {
    init_session();
    if (!isset($_SESSION['is_logged_in']) || $_SESSION['is_logged_in'] !== true) {
        header("Location: login.php?status=unauthorized");
        exit();
    }
}

function check_role(array $allowedRoles): void {
    check_auth();
    if (!in_array($_SESSION['role'], $allowedRoles, true)) {
        http_response_code(403);
        echo "<h1 style='color:red; text-align:center; margin-top:50px;'>403 Akses Ditolak!</h1>";
        echo "<p style='text-align:center;'>Anda tidak memiliki izin untuk mengakses halaman ini.</p>";
        echo "<p style='text-align:center;'><a href='index.php'>Kembali ke Beranda</a></p>";
        exit();
    }
}

// --- TAMBAHAN FUNGSI MODUL 11 ---

/**
 * Validasi format NIM (harus 8 digit angka)
 */
function validate_nim(string $nim): bool {
    return preg_match('/^[0-9]{8}$/', $nim) === 1;
}

/**
 * Menggabungkan array hobi menjadi string yang aman
 */
function process_hobi(array $hobiArr): string {
    $bersih = array_map('sanitize_input', $hobiArr);
    return implode(', ', $bersih);
}

/**
 * Memformat timestamp database menjadi format tanggal Indonesia
 */
function format_tanggal_indo(?string $datetime): string {
    if (empty($datetime)) return '-';
    return date('d-m-Y H:i', strtotime($datetime));
}

/**
 * Memvalidasi dan mengunggah berkas gambar secara aman ke folder tujuan.
 * Mengembalikan array ['status' => bool, 'filename' => string|null, 'error' => string]
 */
function upload_foto_mahasiswa(array $fileInput, string $nim, string $targetDir = 'uploads/'): array {
    // 1. Jika tidak ada file yang diunggah (opsional), kembalikan status sukses dengan filename null
    if (!isset($fileInput['error']) || $fileInput['error'] === UPLOAD_ERR_NO_FILE) {
        return ['status' => true, 'filename' => null, 'error' => ''];
    }

    // 2. Periksa error bawaan proses upload HTTP
    if ($fileInput['error'] !== UPLOAD_ERR_OK) {
        return ['status' => false, 'filename' => null, 'error' => 'Terjadi kesalahan saat mengunggah berkas.'];
    }

    // 3. Validasi ukuran maksimal (2 MB)
    $maxSize = 2 * 1024 * 1024;
    if ($fileInput['size'] > $maxSize) {
        return ['status' => false, 'filename' => null, 'error' => 'Ukuran foto maksimal 2 MB!'];
    }

    // 4. Validasi tipe MIME asli menggunakan Fileinfo (bukan dari $_FILES['type'])
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $fileInput['tmp_name']);

    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp'
    ];

    if (!array_key_exists($mimeType, $allowedMimes)) {
        return ['status' => false, 'filename' => null, 'error' => 'Format berkas tidak valid! Hanya diperbolehkan JPG, PNG, atau WEBP.'];
    }

    // 5. Pastikan folder tujuan tersedia
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }

    // 6. Generate nama file acak yang aman
    $ext = $allowedMimes[$mimeType];
    $newFileName = 'mhs_' . $nim . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
    $destination = $targetDir . $newFileName;

    // 7. Pindahkan berkas dari direktori sementara ke folder uploads/
    if (move_uploaded_file($fileInput['tmp_name'], $destination)) {
        return ['status' => true, 'filename' => $newFileName, 'error' => ''];
    }

    return ['status' => false, 'filename' => null, 'error' => 'Gagal menyimpan berkas ke direktori server.'];
}

/**
 * Menghapus berkas fisik di server jika ada (mencegah orphan files)
 */
function hapus_foto_lama(?string $fileName, string $targetDir = 'uploads/'): void {
    if (!empty($fileName)) {
        $filePath = $targetDir . basename($fileName);
        if (file_exists($filePath) && is_file($filePath)) {
            unlink($filePath);
        }
    }
}
?>
