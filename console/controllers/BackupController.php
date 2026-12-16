<?php

namespace console\controllers;

use Yii;
use yii\console\Controller;
use yii\console\ExitCode;
use yii\helpers\Console;

/**
 * BackupController mengelola backup otomatis PostgreSQL & folder uploads di luar webroot,
 * enkripsi opsional AES-256-CBC, rotasi 30 hari, serta verifikasi restore.
 *
 * Penggunaan:
 *   php yii backup/run
 *   php yii backup/verify
 */
class BackupController extends Controller
{
    /**
     * Masa retensi backup dalam hari (default 30 hari).
     * @var int
     */
    public int $retentionDays = 30;

    /**
     * Menjalankan backup penuh database PostgreSQL (-Fc) + arsip uploads/,
     * enkripsi opsional (jika SIAKAD_BACKUP_KEY diset), dan rotasi > 30 hari.
     */
    public function actionRun(): int
    {
        date_default_timezone_set('Asia/Jakarta');

        $backupDir = $this->resolveBackupDir();
        if (!is_dir($backupDir) && !@mkdir($backupDir, 0750, true)) {
            $this->stderr("[ERROR] Gagal membuat direktori backup: {$backupDir}\n", Console::FG_RED);
            return ExitCode::UNSPECIFIED_ERROR;
        }

        $dbConfig = $this->parseDbConfig();
        if ($dbConfig === null) {
            $this->stderr("[ERROR] Gagal membaca konfigurasi DSN PostgreSQL dari Yii::\$app->db.\n", Console::FG_RED);
            return ExitCode::UNSPECIFIED_ERROR;
        }

        $pgDumpBin = $this->findPgBinary('pg_dump', 'PG_DUMP_BIN');
        if ($pgDumpBin === null) {
            $this->stderr("[ERROR] Binary pg_dump tidak ditemukan. Pastikan PostgreSQL terpasang atau atur PG_DUMP_BIN.\n", Console::FG_RED);
            return ExitCode::UNSPECIFIED_ERROR;
        }

        $timestamp = date('Ymd_His');
        $safeDbName = preg_replace('/[^A-Za-z0-9_]/', '_', $dbConfig['dbname']);
        $dumpFile = $backupDir . DIRECTORY_SEPARATOR . "db_{$safeDbName}_{$timestamp}.dump";

        $this->stdout("[1/4] Menjalankan pg_dump (-Fc) ke {$dumpFile}...\n", Console::FG_CYAN);
        $cmd = [
            $pgDumpBin,
            '-Fc',
            '-h', $dbConfig['host'],
            '-p', $dbConfig['port'],
            '-U', $dbConfig['username'],
            '-d', $dbConfig['dbname'],
            '-f', $dumpFile,
        ];

        $res = $this->runProcess($cmd, ['PGPASSWORD' => $dbConfig['password']]);
        if ($res['exitCode'] !== 0 || !is_file($dumpFile) || filesize($dumpFile) === 0) {
            $this->stderr("[ERROR] pg_dump gagal (exit {$res['exitCode']}): {$res['stderr']}\n", Console::FG_RED);
            @unlink($dumpFile);
            return ExitCode::UNSPECIFIED_ERROR;
        }
        $this->stdout("  OK (" . $this->formatBytes((int)filesize($dumpFile)) . ")\n", Console::FG_GREEN);

        // 2. Arsip folder uploads/ (backend & frontend)
        $uploadsZip = $backupDir . DIRECTORY_SEPARATOR . "uploads_{$timestamp}.zip";
        $this->stdout("[2/4] Mengarsipkan folder uploads/ ke {$uploadsZip}...\n", Console::FG_CYAN);
        $zippedCount = $this->zipUploadsDirectories($uploadsZip);
        if ($zippedCount > 0 && is_file($uploadsZip)) {
            $this->stdout("  OK ({$zippedCount} file, " . $this->formatBytes((int)filesize($uploadsZip)) . ")\n", Console::FG_GREEN);
        } else {
            @unlink($uploadsZip);
            $uploadsZip = null;
            $this->stdout("  Lewati (tidak ada file uploads untuk diarsipkan atau ZipArchive tidak tersedia).\n", Console::FG_YELLOW);
        }

        // 3. Enkripsi opsional AES-256-CBC jika SIAKAD_BACKUP_KEY diset
        $encKey = trim((string)(getenv('SIAKAD_BACKUP_KEY') ?: ''));
        if ($encKey !== '') {
            $this->stdout("[3/4] Mengenkripsi arsip backup dengan OpenSSL AES-256-CBC...\n", Console::FG_CYAN);
            $encDump = $dumpFile . '.enc';
            if ($this->encryptFileAes256($dumpFile, $encDump, $encKey)) {
                @unlink($dumpFile);
                $dumpFile = $encDump;
                $this->stdout("  DB terenkripsi: {$encDump}\n", Console::FG_GREEN);
            } else {
                $this->stderr("[ERROR] Gagal mengenkripsi file DB dump.\n", Console::FG_RED);
                return ExitCode::UNSPECIFIED_ERROR;
            }
            if ($uploadsZip !== null && is_file($uploadsZip)) {
                $encZip = $uploadsZip . '.enc';
                if ($this->encryptFileAes256($uploadsZip, $encZip, $encKey)) {
                    @unlink($uploadsZip);
                    $uploadsZip = $encZip;
                    $this->stdout("  Uploads terenkripsi: {$encZip}\n", Console::FG_GREEN);
                }
            }
        } else {
            $this->stdout("[3/4] Enkripsi dilewati (env SIAKAD_BACKUP_KEY tidak diset).\n", Console::FG_YELLOW);
        }

        // 4. Rotasi otomatis: hapus backup lebih lama dari retentionDays (30 hari)
        $this->stdout("[4/4] Menjalankan rotasi backup (> {$this->retentionDays} hari)...\n", Console::FG_CYAN);
        $deletedCount = $this->rotateOldBackups($backupDir, $this->retentionDays);
        $this->stdout("  Rotasi selesai ({$deletedCount} file lama dihapus).\n", Console::FG_GREEN);

        $this->stdout("\nBackup selesai dengan sukses.\n", Console::FG_GREEN);
        return ExitCode::OK;
    }

    /**
     * Memverifikasi file backup terbaru (eksis, tidak kosong, dan valid di pg_restore --list).
     */
    public function actionVerify(): int
    {
        $backupDir = $this->resolveBackupDir();
        if (!is_dir($backupDir)) {
            $this->stderr("[ERROR] Direktori backup tidak ditemukan: {$backupDir}\n", Console::FG_RED);
            return ExitCode::UNSPECIFIED_ERROR;
        }

        $latest = $this->findLatestDbBackup($backupDir);
        if ($latest === null) {
            $this->stderr("[ERROR] Tidak ada file backup database (*.dump / *.dump.enc) di {$backupDir}\n", Console::FG_RED);
            return ExitCode::UNSPECIFIED_ERROR;
        }

        $size = (int)@filesize($latest);
        if ($size <= 0) {
            $this->stderr("[ERROR] File backup terbaru kosong (0 bytes): {$latest}\n", Console::FG_RED);
            return ExitCode::UNSPECIFIED_ERROR;
        }

        $this->stdout("Memverifikasi backup terbaru: {$latest} (" . $this->formatBytes($size) . ")\n", Console::FG_CYAN);

        $pgRestoreBin = $this->findPgBinary('pg_restore', 'PG_RESTORE_BIN');
        if ($pgRestoreBin === null) {
            $this->stderr("[ERROR] Binary pg_restore tidak ditemukan.\n", Console::FG_RED);
            return ExitCode::UNSPECIFIED_ERROR;
        }

        $targetToCheck = $latest;
        $tempDecrypted = null;

        if (substr($latest, -4) === '.enc') {
            $encKey = trim((string)(getenv('SIAKAD_BACKUP_KEY') ?: ''));
            if ($encKey === '') {
                $this->stderr("[ERROR] Backup terenkripsi (.enc), tetapi env SIAKAD_BACKUP_KEY belum diset.\n", Console::FG_RED);
                return ExitCode::UNSPECIFIED_ERROR;
            }
            $tempDecrypted = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'verify_' . uniqid('', true) . '.dump';
            if (!$this->decryptFileAes256($latest, $tempDecrypted, $encKey)) {
                @unlink($tempDecrypted);
                $this->stderr("[ERROR] Gagal mendekripsi file backup (kunci salah atau file rusak).\n", Console::FG_RED);
                return ExitCode::UNSPECIFIED_ERROR;
            }
            $targetToCheck = $tempDecrypted;
        }

        $res = $this->runProcess([$pgRestoreBin, '--list', $targetToCheck], []);
        if ($tempDecrypted !== null) {
            @unlink($tempDecrypted);
        }

        if ($res['exitCode'] !== 0 || trim($res['stdout']) === '') {
            $this->stderr("[ERROR] pg_restore --list gagal (exit {$res['exitCode']}): {$res['stderr']}\n", Console::FG_RED);
            return ExitCode::UNSPECIFIED_ERROR;
        }

        $tocLines = count(array_filter(explode("\n", trim($res['stdout']))));
        $this->stdout("✔ VERIFIKASI SUKSES: Arsip PostgreSQL valid ({$tocLines} entri TOC terbaca oleh pg_restore --list).\n", Console::FG_GREEN);
        return ExitCode::OK;
    }

    protected function resolveBackupDir(): string
    {
        $envDir = trim((string)(getenv('SIAKAD_BACKUP_DIR') ?: ''));
        return $envDir !== '' ? rtrim($envDir, "\\/") : 'C:\\xampp\\siakad-backups';
    }

    protected function parseDbConfig(): ?array
    {
        $db = Yii::$app->db;
        $dsn = (string)$db->dsn;
        $host = '127.0.0.1';
        $port = '5432';
        $dbname = '';

        if (preg_match('/host=([^;]+)/i', $dsn, $m)) {
            $host = trim($m[1]);
        }
        if (preg_match('/port=([^;]+)/i', $dsn, $m)) {
            $port = trim($m[1]);
        }
        if (preg_match('/dbname=([^;]+)/i', $dsn, $m)) {
            $dbname = trim($m[1]);
        }
        if ($dbname === '') {
            return null;
        }

        return [
            'host' => $host,
            'port' => $port,
            'dbname' => $dbname,
            'username' => (string)$db->username,
            'password' => (string)$db->password,
        ];
    }

    protected function findPgBinary(string $name, string $envVar): ?string
    {
        $fromEnv = trim((string)(getenv($envVar) ?: ''));
        if ($fromEnv !== '' && is_file($fromEnv)) {
            return $fromEnv;
        }

        $exe = (DIRECTORY_SEPARATOR === '\\') ? ($name . '.exe') : $name;
        foreach (['18', '17', '16', '15', '14'] as $ver) {
            $candidate = "C:\\Program Files\\PostgreSQL\\{$ver}\\bin\\{$exe}";
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        $whichCmd = (DIRECTORY_SEPARATOR === '\\') ? ['where', $name] : ['which', $name];
        $res = $this->runProcess($whichCmd, []);
        if ($res['exitCode'] === 0 && trim($res['stdout']) !== '') {
            $lines = preg_split('/\r?\n/', trim($res['stdout']));
            if (!empty($lines[0]) && is_file(trim($lines[0]))) {
                return trim($lines[0]);
            }
        }

        return null;
    }

    protected function runProcess(array $cmd, array $extraEnv = []): array
    {
        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];

        $env = array_merge($_ENV, getenv() ?: [], $extraEnv);
        $proc = @proc_open($cmd, $descriptors, $pipes, null, $env);
        if (!is_resource($proc)) {
            return ['exitCode' => 1, 'stdout' => '', 'stderr' => 'Gagal menjalankan proses eksternal.'];
        }

        fclose($pipes[0]);
        $stdout = stream_get_contents($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exitCode = proc_close($proc);

        return [
            'exitCode' => (int)$exitCode,
            'stdout' => (string)$stdout,
            'stderr' => (string)$stderr,
        ];
    }

    protected function zipUploadsDirectories(string $zipPath): int
    {
        if (!class_exists(\ZipArchive::class)) {
            return 0;
        }
        $rootDir = dirname(Yii::getAlias('@console'));
        $dirs = [
            'backend_uploads' => $rootDir . DIRECTORY_SEPARATOR . 'backend' . DIRECTORY_SEPARATOR . 'web' . DIRECTORY_SEPARATOR . 'uploads',
            'frontend_uploads' => $rootDir . DIRECTORY_SEPARATOR . 'frontend' . DIRECTORY_SEPARATOR . 'web' . DIRECTORY_SEPARATOR . 'uploads',
        ];

        $zip = new \ZipArchive();
        if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            return 0;
        }

        $count = 0;
        foreach ($dirs as $prefix => $dirPath) {
            if (!is_dir($dirPath)) {
                continue;
            }
            $it = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($dirPath, \FilesystemIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::LEAVES_ONLY
            );
            $baseLen = strlen($dirPath) + 1;
            foreach ($it as $file) {
                if (!$file->isFile()) {
                    continue;
                }
                $realPath = $file->getRealPath();
                if ($realPath === false) {
                    continue;
                }
                $relPath = str_replace('\\', '/', substr($realPath, $baseLen));
                $zip->addFile($realPath, $prefix . '/' . $relPath);
                $count++;
            }
        }

        $zip->close();
        return $count;
    }

    protected function encryptFileAes256(string $srcPath, string $dstPath, string $passphrase): bool
    {
        if (!function_exists('openssl_encrypt')) {
            return false;
        }
        $plain = @file_get_contents($srcPath);
        if ($plain === false) {
            return false;
        }
        $key = hash('sha256', $passphrase, true);
        $iv = random_bytes(16);
        $cipher = openssl_encrypt($plain, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv);
        if ($cipher === false) {
            return false;
        }
        return file_put_contents($dstPath, $iv . $cipher) !== false;
    }

    protected function decryptFileAes256(string $srcPath, string $dstPath, string $passphrase): bool
    {
        if (!function_exists('openssl_decrypt')) {
            return false;
        }
        $raw = @file_get_contents($srcPath);
        if ($raw === false || strlen($raw) <= 16) {
            return false;
        }
        $iv = substr($raw, 0, 16);
        $cipher = substr($raw, 16);
        $key = hash('sha256', $passphrase, true);
        $plain = openssl_decrypt($cipher, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv);
        if ($plain === false) {
            return false;
        }
        return file_put_contents($dstPath, $plain) !== false;
    }

    protected function rotateOldBackups(string $backupDir, int $retentionDays): int
    {
        $cutoff = time() - ($retentionDays * 86400);
        $deleted = 0;
        $patterns = [
            $backupDir . DIRECTORY_SEPARATOR . 'db_*.dump',
            $backupDir . DIRECTORY_SEPARATOR . 'db_*.dump.enc',
            $backupDir . DIRECTORY_SEPARATOR . 'uploads_*.zip',
            $backupDir . DIRECTORY_SEPARATOR . 'uploads_*.zip.enc',
        ];
        foreach ($patterns as $pattern) {
            foreach (glob($pattern) ?: [] as $file) {
                if (is_file($file) && @filemtime($file) < $cutoff) {
                    if (@unlink($file)) {
                        $deleted++;
                    }
                }
            }
        }
        return $deleted;
    }

    protected function findLatestDbBackup(string $backupDir): ?string
    {
        $files = array_merge(
            glob($backupDir . DIRECTORY_SEPARATOR . 'db_*.dump') ?: [],
            glob($backupDir . DIRECTORY_SEPARATOR . 'db_*.dump.enc') ?: [],
            glob($backupDir . DIRECTORY_SEPARATOR . '*.dump') ?: []
        );
        $files = array_values(array_unique(array_filter($files, 'is_file')));
        if (empty($files)) {
            return null;
        }
        usort($files, function (string $a, string $b) {
            return (int)@filemtime($b) <=> (int)@filemtime($a);
        });
        return $files[0];
    }

    protected function formatBytes(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return round($bytes / 1048576, 2) . ' MB';
        }
        if ($bytes >= 1024) {
            return round($bytes / 1024, 2) . ' KB';
        }
        return $bytes . ' B';
    }
}
