# 🔐 SecureVault
### Sistem Penyimpanan File Terenkripsi Multi-User

![PHP](https://img.shields.io/badge/PHP-8.x-777BB4?style=flat-square&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8.x-4479A1?style=flat-square&logo=mysql&logoColor=white)
![OpenSSL](https://img.shields.io/badge/OpenSSL-RSA--2048-red?style=flat-square)
![AES](https://img.shields.io/badge/AES-256--GCM-green?style=flat-square)
![License](https://img.shields.io/badge/License-Academic-blue?style=flat-square)

---

## 📋 Deskripsi Proyek

**SecureVault** adalah sistem penyimpanan file berbasis cloud yang menekankan keamanan dan privasi tinggi. Setiap file dienkripsi sebelum disimpan ke server, sehingga server hanya menyimpan *ciphertext* — bukan file asli. Bahkan administrator server pun tidak dapat membaca isi file tanpa kunci milik pengguna.

Sistem ini dibangun sebagai proyek akhir mata kuliah **Kriptografi**, mengimplementasikan konsep *hybrid encryption* yang merupakan standar industri keamanan modern.

### Kelompok 4

| Nama | NIM |
|------|-----|
| Istafty Keva Yuftika | 2488010007 |
| Khaerul Tamam | 2488010023 |
| Kurniawan Aji Saputra Romadhon | 2488010027 |
| Irfan Mubarok | 2488010075 |

---

## ✨ Fitur Utama

| Fitur | Keterangan |
|-------|-----------|
| 🔑 **Autentikasi Aman** | Register & login dengan bcrypt password hashing |
| 🗝️ **RSA Key Generation** | Setiap user mendapat pasangan kunci RSA-2048 unik saat registrasi |
| 📤 **Upload Terenkripsi** | File dienkripsi AES-256-GCM sebelum menyentuh server |
| 📥 **Download & Dekripsi** | File didekripsi di server lalu dikirim ke pengguna |
| ✅ **Verifikasi Integritas** | SHA-256 memastikan file tidak dimodifikasi |
| 🤝 **Sharing File** | Berbagi file antar user dengan re-enkripsi session key |
| 🚫 **Pencabutan Akses** | Pemilik dapat mencabut akses sharing kapan saja |
| 🛡️ **Zero-Knowledge Storage** | Server hanya menyimpan ciphertext, tidak pernah plaintext |

---

## 🏗️ Arsitektur Sistem

### Stack Teknologi

| Komponen | Teknologi |
|----------|-----------|
| Backend | PHP 8.x |
| Database | MySQL 8.x |
| Frontend | HTML5, CSS3, JavaScript (Vanilla) |
| Web Server | Apache (via XAMPP) |
| Kriptografi | OpenSSL (via ekstensi PHP) |
| Development | XAMPP / Laragon |

### Arsitektur Kriptografi (Hybrid Encryption)

```
┌─────────────────────────────────────────────────────────────┐
│                    PROSES UPLOAD FILE                        │
├─────────────────────────────────────────────────────────────┤
│                                                             │
│  File Asli ──► [AES-256-GCM] ──► Ciphertext (disimpan)    │
│                     ▲                                       │
│              Session Key (32 byte random)                   │
│                     │                                       │
│              [RSA-2048-OAEP] ──► Encrypted Key (DB)        │
│                     ▲                                       │
│              Public Key User                                │
│                                                             │
│  File Asli ──► [SHA-256] ──► Hash (DB, untuk verifikasi)  │
│                                                             │
└─────────────────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────────┐
│                   PROSES DOWNLOAD FILE                       │
├─────────────────────────────────────────────────────────────┤
│                                                             │
│  Encrypted Key (DB) ──► [RSA-2048-OAEP] ──► Session Key   │
│                                ▲                            │
│                         Private Key User                    │
│                         (didekripsi dari DB                 │
│                          menggunakan password)              │
│                                                             │
│  Ciphertext ──► [AES-256-GCM] ──► File Asli               │
│                      ▲                                      │
│                 Session Key                                 │
│                                                             │
│  File Asli ──► [SHA-256] ──► Bandingkan dengan hash DB    │
│                                                             │
└─────────────────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────────┐
│                   PROSES SHARING FILE                        │
├─────────────────────────────────────────────────────────────┤
│                                                             │
│  1. Dekripsi private key pengirim (via password session)   │
│  2. Dekripsi session key (via private key pengirim)        │
│  3. Re-enkripsi session key (via public key penerima)      │
│  4. Simpan encrypted_key baru ke tabel file_shares         │
│                                                             │
│  → Penerima kini bisa mendekripsi file dengan kunci sendiri│
│                                                             │
└─────────────────────────────────────────────────────────────┘
```

---

## 🔒 Detail Algoritma Kriptografi

### 1. AES-256-GCM (Enkripsi File)

- **Jenis:** Symmetric encryption dengan authenticated encryption
- **Key size:** 256-bit (32 byte), dibuat secara acak per file
- **IV (Initialization Vector):** 96-bit (12 byte), dibuat secara acak
- **Auth Tag:** 128-bit (16 byte) untuk verifikasi integritas otomatis
- **Keunggulan:** Menjamin kerahasiaan DAN integritas dalam satu operasi

```
openssl_encrypt($plaintext, 'aes-256-gcm', $sessionKey,
    OPENSSL_RAW_DATA, $iv, $tag, '', 16)
```

### 2. RSA-2048-OAEP (Key Wrapping)

- **Jenis:** Asymmetric encryption
- **Key size:** 2048-bit
- **Padding:** OAEP (Optimal Asymmetric Encryption Padding) lebih aman dari PKCS#1 v1.5
- **Fungsi:** Mengenkripsi session key AES agar aman disimpan di database
- **Key pair:** Dibuat unik per user saat registrasi

```
openssl_public_encrypt($sessionKey, $encrypted, $publicKey,
    OPENSSL_PKCS1_OAEP_PADDING)
```

### 3. SHA-256 (Verifikasi Integritas)

- **Jenis:** Cryptographic hash function
- **Output:** 256-bit (64 karakter hex)
- **Fungsi:** Mendeteksi modifikasi file, dibandingkan saat download
- **Waktu hashing:** Dilakukan terhadap file asli sebelum enkripsi

```
hash('sha256', $plaintext)
```

### 4. AES-256-CBC + PBKDF2 (Penyimpanan Private Key)

- **Fungsi:** Mengenkripsi private key RSA sebelum disimpan ke database
- **Kunci enkripsi:** Diturunkan dari password user via PBKDF2
- **PBKDF2:** 100.000 iterasi SHA-256, salt random 16 byte
- **Tujuan:** Server tidak bisa membaca private key meski database bocor

```
$aesKey = hash_pbkdf2('sha256', $password, $salt, 100000, 32, true);
openssl_encrypt($privateKeyPem, 'AES-256-CBC', $aesKey,
    OPENSSL_RAW_DATA, $iv)
```

### 5. bcrypt (Hash Password Login)

- **Cost factor:** 12
- **Fungsi:** Memverifikasi password saat login
- **Terpisah:** Berbeda fungsi dari enkripsi private key

```
password_hash($password, PASSWORD_BCRYPT, ['cost' => 12])
```

### Ringkasan Keamanan

| Lapisan | Algoritma | Kekuatan |
|---------|-----------|---------|
| Enkripsi file | AES-256-GCM | 256-bit, authenticated |
| Proteksi kunci | RSA-2048-OAEP | 2048-bit asymmetric |
| Penyimpanan private key | AES-256-CBC + PBKDF2 | 256-bit + 100K iterasi |
| Integritas file | SHA-256 | 256-bit hash |
| Password login | bcrypt (cost 12) | Adaptive hash |

---

## 📁 Struktur Proyek

```
securevault/
│
├── config/
│   └── db.php                  # Konfigurasi & koneksi database (PDO)
│
├── uploads/
│   ├── .htaccess               # Deny from all (proteksi akses langsung)
│   └── *.enc                   # File terenkripsi (ciphertext)
│
├── keys/
│   └── .htaccess               # Deny from all
│
├── auth/
│   ├── register.php            # Halaman registrasi + generate RSA key pair
│   ├── login.php               # Halaman login
│   └── logout.php              # Destroy session
│
├── file/
│   ├── upload.php              # Upload + enkripsi file (AES-GCM + RSA)
│   ├── download.php            # Dekripsi + download file
│   ├── list.php                # Daftar file milik user + yang dibagikan
│   ├── delete.php              # Hapus file (owner only)
│   └── verify.php              # Verifikasi integritas SHA-256
│
├── share/
│   ├── share.php               # Bagikan file (re-enkripsi session key)
│   ├── list_shares.php         # Daftar user yang menerima share
│   └── revoke.php              # Cabut akses share
│
├── includes/
│   ├── crypto.php              # Semua fungsi kriptografi
│   └── session.php             # Helper session & autentikasi
│
├── index.php                   # Dashboard utama
├── 403.php                     # Halaman error akses ditolak
└── README.md                   # Dokumentasi ini
```

---

## 🗄️ Skema Database

### Tabel `users`

| Kolom | Tipe | Keterangan |
|-------|------|-----------|
| `id` | INT AUTO_INCREMENT | Primary key |
| `username` | VARCHAR(50) UNIQUE | Nama pengguna |
| `email` | VARCHAR(100) UNIQUE | Email pengguna |
| `password_hash` | VARCHAR(255) | bcrypt hash password |
| `public_key` | TEXT | RSA-2048 public key (PEM format) |
| `private_key_enc` | TEXT | RSA private key terenkripsi AES-256-CBC |
| `created_at` | TIMESTAMP | Waktu registrasi |

### Tabel `files`

| Kolom | Tipe | Keterangan |
|-------|------|-----------|
| `id` | INT AUTO_INCREMENT | Primary key |
| `owner_id` | INT (FK) | Pemilik file → `users.id` |
| `original_name` | VARCHAR(255) | Nama file asli |
| `stored_name` | VARCHAR(255) | Nama file di server (random hex) |
| `file_size` | INT | Ukuran file asli (byte) |
| `encrypted_key` | TEXT | Session key terenkripsi RSA (base64) |
| `iv` | VARCHAR(255) | IV AES-GCM (base64) |
| `auth_tag` | VARCHAR(255) | GCM authentication tag (base64) |
| `file_hash` | VARCHAR(64) | SHA-256 dari file asli |
| `uploaded_at` | TIMESTAMP | Waktu upload |

### Tabel `file_shares`

| Kolom | Tipe | Keterangan |
|-------|------|-----------|
| `id` | INT AUTO_INCREMENT | Primary key |
| `file_id` | INT (FK) | File yang dibagikan → `files.id` |
| `shared_by` | INT (FK) | Pengirim → `users.id` |
| `shared_to` | INT (FK) | Penerima → `users.id` |
| `encrypted_key` | TEXT | Session key dienkripsi ulang untuk penerima |
| `shared_at` | TIMESTAMP | Waktu sharing |

### Relasi Antar Tabel

```
users ──< files          (one-to-many, owner_id)
users ──< file_shares    (one-to-many, shared_by & shared_to)
files ──< file_shares    (one-to-many, file_id)
```

---

## 🚀 Panduan Instalasi

### Prasyarat

- **XAMPP** versi 8.x atau lebih baru
- **PHP** 8.0+ dengan ekstensi `openssl` aktif
- **MySQL** 8.x
- **Browser** modern (Chrome, Firefox, Edge)
- **VS Code** (opsional, untuk editing)

### Langkah Instalasi

#### 1. Clone / Download Proyek

```bash
# Letakkan folder proyek di dalam htdocs XAMPP
C:\xampp\htdocs\securevault\
```

#### 2. Aktifkan XAMPP

Buka **XAMPP Control Panel**, lalu klik **Start** pada:
- ✅ Apache
- ✅ MySQL

#### 3. Konfigurasi OpenSSL

Buka CMD dan cari file `openssl.cnf`:

```cmd
dir /s /b C:\xampp\openssl.cnf
```

Catat path yang ditemukan (biasanya `C:\xampp\apache\conf\openssl.cnf`), lalu buka file `includes/crypto.php` dan sesuaikan baris berikut:

```php
define('OPENSSL_CNF_PATH', 'C:/xampp/apache/conf/openssl.cnf');
```

#### 4. Buat Database

Buka browser → akses `http://localhost/phpmyadmin`

Klik tab **SQL**, lalu jalankan:

```sql
CREATE DATABASE IF NOT EXISTS securevault
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE securevault;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    public_key TEXT NOT NULL,
    private_key_enc TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE files (
    id INT AUTO_INCREMENT PRIMARY KEY,
    owner_id INT NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    stored_name VARCHAR(255) NOT NULL,
    file_size INT NOT NULL,
    encrypted_key TEXT NOT NULL,
    iv VARCHAR(255) NOT NULL,
    auth_tag VARCHAR(255) NOT NULL,
    file_hash VARCHAR(64) NOT NULL,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE file_shares (
    id INT AUTO_INCREMENT PRIMARY KEY,
    file_id INT NOT NULL,
    shared_by INT NOT NULL,
    shared_to INT NOT NULL,
    encrypted_key TEXT NOT NULL,
    shared_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (file_id) REFERENCES files(id) ON DELETE CASCADE,
    FOREIGN KEY (shared_by) REFERENCES users(id),
    FOREIGN KEY (shared_to) REFERENCES users(id)
);
```

#### 5. Konfigurasi Database

Buka `config/db.php` dan sesuaikan:

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');    // sesuaikan
define('DB_PASS', '');        // sesuaikan (default XAMPP: kosong)
define('DB_NAME', 'securevault');
```

#### 6. Buat File Proteksi

Buka **CMD** dan jalankan:

```cmd
echo Deny from all > C:\xampp\htdocs\securevault\uploads\.htaccess
echo Deny from all > C:\xampp\htdocs\securevault\keys\.htaccess
```

#### 7. Akses Aplikasi

Buka browser dan akses:

```
http://localhost/securevault/
```

---

## 📖 Panduan Penggunaan

### Registrasi Akun

1. Akses `http://localhost/securevault/auth/register.php`
2. Isi username, email, dan password (minimal 8 karakter)
3. Klik **Buat Akun**
4. Sistem otomatis membuat pasangan kunci RSA-2048 untukmu
5. Private key dienkripsi dengan passwordmu sebelum disimpan

### Upload File

1. Login ke dashboard
2. Seret file ke area dropzone, atau klik **Pilih File**
3. File langsung dienkripsi AES-256-GCM di server
4. Hanya ciphertext yang disimpan — file asli langsung dihapus dari memori sementara
5. Batas ukuran: **20 MB per file**

### Download File

1. Klik tombol **⬇ Unduh** pada file yang diinginkan
2. Sistem mendekripsi file menggunakan kunci privat milikmu
3. File asli dikirim ke browser

### Verifikasi Integritas

1. Klik tombol **✓ Verifikasi** pada file
2. Sistem menghitung ulang SHA-256 dari file yang didekripsi
3. Bandingkan dengan hash yang tersimpan saat upload
4. Jika cocok → file utuh. Jika tidak → file mungkin dimodifikasi

### Berbagi File

1. Klik tombol **⇗ Bagikan** pada file milikmu
2. Masukkan username atau email penerima
3. Klik **Bagikan**
4. Sistem melakukan re-enkripsi session key dengan public key penerima
5. Penerima dapat mengakses file dengan kunci mereka sendiri

### Mencabut Akses

Gunakan endpoint `share/revoke.php` dengan parameter:

```json
{
  "file_id": 1,
  "username": "nama_penerima"
}
```

---

## 🔐 Alur Keamanan Detail

### Saat Registrasi

```
Password user
    │
    ├──► bcrypt(cost=12) ──────────────────► password_hash (DB)
    │
    └──► PBKDF2(SHA-256, 100K iter, salt) ► AES-256-CBC key
                                                │
                                    Generate RSA-2048 key pair
                                                │
                                    ┌───────────┴──────────┐
                                    │                      │
                              public_key (DB)    private_key (PEM)
                                                           │
                                                    [AES-256-CBC]
                                                           │
                                                 private_key_enc (DB)
```

### Saat Upload File

```
File asli (plaintext)
    │
    ├──► SHA-256 ──────────────────────────► file_hash (DB)
    │
    ├──► Generate session_key (32 byte random)
    │         │
    │    [AES-256-GCM]
    │         │
    │    ciphertext ──────────────────────► uploads/xxxx.enc
    │    iv (base64) ─────────────────────► DB
    │    auth_tag (base64) ───────────────► DB
    │
    └──► session_key ──► [RSA-OAEP + public_key] ──► encrypted_key (DB)
```

### Saat Download File

```
encrypted_key (DB)
    │
[RSA-OAEP + private_key] ◄─── private_key_enc (DB)
    │                               │
    │                    [AES-CBC + PBKDF2(password)]
    │
session_key
    │
[AES-256-GCM + iv + auth_tag]
    │
plaintext ──► SHA-256 ──► bandingkan ──► file_hash (DB)
    │
    └──► kirim ke browser (jika hash cocok)
```

---

## ⚠️ Batasan & Catatan Keamanan

### Batasan Saat Ini

- Ukuran file maksimum **20 MB** (bisa diubah di `file/upload.php`)
- Tidak mendukung enkripsi di sisi klien (client-side encryption)
- Private key didekripsi di server (bukan di browser)
- Tidak ada fitur reset password (karena akan merusak kunci enkripsi)

### Catatan Penting

> ⚠️ **Jangan lupa password!** Jika password hilang, private key tidak bisa didekripsi dan semua file tidak bisa diakses kembali. Tidak ada mekanisme reset password yang aman untuk sistem ini.

> ⚠️ **Proyek ini untuk tujuan akademik.** Untuk produksi, pertimbangkan menggunakan HSM (Hardware Security Module) untuk manajemen kunci, serta implementasi client-side encryption.

### Yang Sudah Diamankan

- ✅ SQL Injection → menggunakan PDO prepared statements
- ✅ XSS → semua output melalui `htmlspecialchars()`
- ✅ Akses langsung ke file → `.htaccess` Deny from all
- ✅ CSRF → validasi method POST + session
- ✅ Brute force password → bcrypt dengan cost factor tinggi
- ✅ Server-side key exposure → private key dienkripsi sebelum disimpan

---

## 🧪 Skenario Pengujian

### Test Case 1: Registrasi

| Input | Expected Output |
|-------|----------------|
| Data valid lengkap | Akun terbuat, RSA key pair tersimpan di DB |
| Email sudah digunakan | Error "Email sudah digunakan" |
| Password < 8 karakter | Error "Password minimal 8 karakter" |
| Password tidak cocok | Error "Konfirmasi password tidak cocok" |

### Test Case 2: Upload & Enkripsi

| Input | Expected Output |
|-------|----------------|
| File .txt valid | File .enc tersimpan di uploads/, metadata di DB |
| File > 20 MB | Error "Ukuran file melebihi batas" |
| Tidak ada file dipilih | Error "Tidak ada file yang dipilih" |

### Test Case 3: Download & Verifikasi

| Kondisi | Expected Output |
|---------|----------------|
| File milik sendiri | File terdownload, isi identik dengan asli |
| File dibagikan ke saya | File terdownload normal |
| File milik user lain | Error 403 Akses Ditolak |
| Hash cocok | "Integritas OK ✓" |

### Test Case 4: Sharing

| Input | Expected Output |
|-------|----------------|
| Username valid | File berhasil dibagikan, muncul di akun penerima |
| Username tidak ada | Error "User tidak ditemukan" |
| Share ke diri sendiri | Error "Tidak bisa share ke diri sendiri" |
| Share yang sama 2x | Error "Sudah pernah dibagikan" |

---

## 📚 Referensi

- [NIST SP 800-38D — AES-GCM Specification](https://csrc.nist.gov/publications/detail/sp/800-38d/final)
- [RFC 8017 — RSA OAEP Standard (PKCS#1 v2.2)](https://datatracker.ietf.org/doc/html/rfc8017)
- [NIST FIPS 180-4 — SHA-256 Standard](https://csrc.nist.gov/publications/detail/fips/180/4/final)
- [PHP OpenSSL Documentation](https://www.php.net/manual/en/book.openssl.php)
- [OWASP Cryptographic Storage Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Cryptographic_Storage_Cheat_Sheet.html)
- [PBKDF2 — RFC 2898](https://datatracker.ietf.org/doc/html/rfc2898)

---

## 📄 Lisensi

Proyek ini dibuat untuk keperluan akademik — **Tugas Akhir Mata Kuliah Kriptografi**.  
Program Studi Teknik Informatika · 2024/2025

---

*Dibuat dengan ❤️ oleh Kelompok 4 — SecureVault*
