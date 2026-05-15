<?php
require_once '../config/db.php';
require_once '../includes/crypto.php';
require_once '../includes/session.php';

requireLogin();

$fileId = (int)($_GET['id'] ?? 0);
if (!$fileId) {
    http_response_code(400);
    die('ID file tidak valid.');
}

try {
    $db = getDB();

    // ── Ambil metadata file ───────────────────────────────────
    // Cek apakah user adalah pemilik ATAU punya akses share
    $stmt = $db->prepare('
        SELECT
            f.id,
            f.original_name,
            f.stored_name,
            f.encrypted_key,
            f.iv,
            f.auth_tag,
            f.file_hash,
            f.owner_id,
            NULL AS share_encrypted_key
        FROM files f
        WHERE f.id = ? AND f.owner_id = ?

        UNION

        SELECT
            f.id,
            f.original_name,
            f.stored_name,
            f.encrypted_key,
            f.iv,
            f.auth_tag,
            f.file_hash,
            f.owner_id,
            fs.encrypted_key AS share_encrypted_key
        FROM files f
        JOIN file_shares fs ON fs.file_id = f.id
        WHERE f.id = ? AND fs.shared_to = ?

        LIMIT 1
    ');
    $stmt->execute([
        $fileId, $_SESSION['user_id'],
        $fileId, $_SESSION['user_id'],
    ]);
    $file = $stmt->fetch();

    if (!$file) {
        http_response_code(403);
        die('File tidak ditemukan atau akses ditolak.');
    }

    // ── Ambil private key user yang sedang login ──────────────
    $stmt = $db->prepare('SELECT private_key_enc FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $userRow = $stmt->fetch();

    if (!$userRow || empty($_SESSION['user_password'])) {
        http_response_code(401);
        die('Sesi tidak valid. Silakan login ulang.');
    }

    // ── Dekripsi private key menggunakan password session ─────
    $privateKeyPem = decryptPrivateKey(
        $userRow['private_key_enc'],
        $_SESSION['user_password']
    );

    // ── Tentukan encrypted_key yang dipakai ───────────────────
    // Jika file dibagikan, pakai share_encrypted_key
    // Jika file milik sendiri, pakai encrypted_key
    $encryptedKeyToUse = $file['share_encrypted_key'] ?? $file['encrypted_key'];

    // ── Dekripsi session key menggunakan RSA private key ──────
    $sessionKey = decryptSessionKey($encryptedKeyToUse, $privateKeyPem);

    // ── Baca file terenkripsi dari disk ───────────────────────
    $filePath = dirname(__DIR__) . '/uploads/' . $file['stored_name'];
    if (!file_exists($filePath)) {
        http_response_code(404);
        die('File fisik tidak ditemukan di server.');
    }

    $ciphertext = file_get_contents($filePath);
    if ($ciphertext === false) {
        throw new Exception('Gagal membaca file terenkripsi.');
    }

    // ── Dekripsi file dengan AES-256-GCM ──────────────────────
    $plaintext = decryptFile(
        $ciphertext,
        $sessionKey,
        $file['iv'],
        $file['auth_tag']
    );

    // ── Verifikasi integritas SHA-256 ─────────────────────────
    $actualHash   = hash('sha256', $plaintext);
    $expectedHash = $file['file_hash'];

    if (!hash_equals($expectedHash, $actualHash)) {
        http_response_code(500);
        die('PERINGATAN: Integritas file gagal diverifikasi! File mungkin telah dimodifikasi.');
    }

    // ── Deteksi MIME type untuk header ───────────────────────
    $finfo    = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->buffer($plaintext) ?: 'application/octet-stream';

    // ── Kirim file ke browser ─────────────────────────────────
    header('Content-Type: ' . $mimeType);
    header('Content-Disposition: attachment; filename="' . addslashes($file['original_name']) . '"');
    header('Content-Length: ' . strlen($plaintext));
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('Pragma: no-cache');
    header('X-Content-Type-Options: nosniff');

    // Bersihkan output buffer sebelum kirim binary
    if (ob_get_level()) ob_end_clean();

    echo $plaintext;
    exit;

} catch (Exception $e) {
    http_response_code(500);
    die('Error: ' . htmlspecialchars($e->getMessage()));
}