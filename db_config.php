<?php
/**
 * Konfigurasi Koneksi Database MySQL (PDO)
 * MPI Koding dan Kecerdasan Artifisial — Kelas X PPLG
 * SMKS Bhakti Insani Bogor
 */

// Nilai diambil dari environment variable (untuk Docker/Coolify);
// jika tidak ada, dipakai default lokal (PhpWebStudy/XAMPP).
define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'mpi_berpikir_komputasional');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');
define('DB_CHARSET', 'utf8mb4');

/**
 * Mengembalikan instance PDO yang terhubung ke database MPI.
 * Jika database belum ada, otomatis mengimpor skema dari database.sql.
 */
function getMpiPdo(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            DB_HOST,
            DB_PORT,
            DB_NAME,
            DB_CHARSET
        );
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        return $pdo;
    } catch (PDOException $e) {
        // Error code 1049: Unknown database -> auto-bootstrap dari database.sql
        if ((int)($e->errorInfo[1] ?? 0) === 1049) {
            $serverDsn = sprintf('mysql:host=%s;port=%s;charset=%s', DB_HOST, DB_PORT, DB_CHARSET);
            $bootstrapPdo = new PDO($serverDsn, DB_USER, DB_PASS, $options);

            $sqlFile = __DIR__ . DIRECTORY_SEPARATOR . 'database.sql';
            if (is_file($sqlFile)) {
                $sql = file_get_contents($sqlFile);
                if ($sql !== false) {
                    // Hapus baris komentar SQL agar statement terpisah bersih
                    $cleanSql = preg_replace('/^\s*--.*$/m', '', $sql);
                    $statements = preg_split('/;\s*[\r\n]+/', $cleanSql);
                    foreach ($statements as $stmt) {
                        $stmt = trim($stmt);
                        if ($stmt !== '') {
                            $bootstrapPdo->exec($stmt);
                        }
                    }
                }
            }

            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=%s',
                DB_HOST,
                DB_PORT,
                DB_NAME,
                DB_CHARSET
            );
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
            return $pdo;
        }

        throw $e;
    }
}
