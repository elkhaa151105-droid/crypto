<?php
require_once '../config/db.php';
require_once '../includes/crypto.php';
require_once '../includes/session.php';

requireLogin();
header('Content-Type: application/json');

$fileId = (int)($_GET['id'] ?? 0);
if (!$fileId) {
    echo json_encode(['error' => 'ID tidak valid.']);
    exit;
}

try {
    $db   = getDB();

    // Cek akses
    $stmt = $db->prepare('
        SELECT f.stored_name, f.file_hash, f.original_name,
               f.encrypted_key, f.iv, f.auth_tag
        FROM files f
        WHERE f.id = ? AND (
            f.owner_id = ?
            OR EXISTS (
                SELECT 1 FROM file_shares fs
                WHERE fs.file_id = f.id AND fs.shared_to = ?
            )
        )
        LIMIT 1
    ');
    $stmt->execute([$fileId, $_SESSION['user_id'], $_SESSION['user_id']]);
    $file = $stmt->fetch();

    if (!$file) {
        throw new Exception('File tidak ditemukan atau akses ditolak.');
    }

    // Ambil & dekripsi private key
    $stmt = $db->prepare('SELECT private_key_enc FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $userRow = $stmt->fetch();

    $privateKeyPem = decryptPrivateKey(
        $userRow['private_key_enc'],
        $_SESSION['user_password']
    );

    $sessionKey = decryptSessionKey($file['encrypted_key'], $privateKeyPem);

    // Baca & dekripsi file
    $filePath   = dirname(__DIR__) . '/uploads/' . $file['stored_name'];
    $ciphertext = file_get_contents($filePath);
    $plaintext  = decryptFile($ciphertext, $sessionKey, $file['iv'], $file['auth_tag']);

    // Bandingkan hash
    $actualHash   = hash('sha256', $plaintext);
    $expectedHash = $file['file_hash'];
    $isValid      = hash_equals($expectedHash, $actualHash);

    echo json_encode([
        'success'       => true,
        'file_name'     => $file['original_name'],
        'is_valid'      => $isValid,
        'status'        => $isValid ? 'INTEGRITAS OK ✓' : 'INTEGRITAS GAGAL ✗',
        'expected_hash' => $expectedHash,
        'actual_hash'   => $actualHash,
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}