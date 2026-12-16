<?php

namespace common\components;

use Yii;
use yii\helpers\FileHelper;
use yii\web\UploadedFile;

/**
 * Centralized defensive security helpers for controllers, models, and views.
 */
class SecurityHelper
{
    /**
     * Returns a safe same-origin redirect target derived from HTTP Referer,
     * preventing Open Redirect vulnerabilities (CWE-601).
     *
     * @param array|string $fallback
     * @return array|string
     */
    public static function safeRedirectBack($fallback = ['index'])
    {
        if (!Yii::$app->has('request')) {
            return $fallback;
        }
        $referrer = Yii::$app->request->referrer;
        if (empty($referrer) || !is_string($referrer)) {
            return $fallback;
        }
        $referrer = trim($referrer);
        // Reject protocol-relative or control characters
        if (preg_match('/[\r\n]/', $referrer) || strpos($referrer, '//') === 0) {
            return $fallback;
        }
        // Allow simple internal relative paths
        if (strpos($referrer, '/') === 0) {
            return $referrer;
        }

        $parsed = @parse_url($referrer);
        if (!is_array($parsed) || empty($parsed['host'])) {
            return $fallback;
        }
        $scheme = strtolower($parsed['scheme'] ?? '');
        if (!in_array($scheme, ['http', 'https'], true)) {
            return $fallback;
        }
        $currentHost = strtolower((string)Yii::$app->request->hostName);
        if (strtolower($parsed['host']) !== $currentHost) {
            return $fallback;
        }
        return $referrer;
    }

    /**
     * Resolves a filename strictly inside a base directory using basename() + realpath()
     * prefix containment check, preventing Path Traversal / Arbitrary File Read & Delete (CWE-22).
     *
     * @param string $baseDir Absolute directory path
     * @param string|null $fileName Raw filename or stored path
     * @return string|null Validated existing file path, or null if invalid/outside baseDir
     */
    public static function resolveSafeExistingFile(string $baseDir, ?string $fileName): ?string
    {
        if (empty($fileName)) {
            return null;
        }
        $cleanName = basename(str_replace('\\', '/', $fileName));
        if ($cleanName === '' || $cleanName === '.' || $cleanName === '..' || strpos($cleanName, "\0") !== false) {
            return null;
        }

        $realBase = realpath($baseDir);
        if ($realBase === false) {
            return null;
        }
        $candidate = $realBase . DIRECTORY_SEPARATOR . $cleanName;
        $realCandidate = realpath($candidate);
        if ($realCandidate === false || !is_file($realCandidate)) {
            return null;
        }

        $normBase = rtrim(str_replace('\\', '/', $realBase), '/') . '/';
        $normCand = str_replace('\\', '/', $realCandidate);
        if (stripos($normCand, $normBase) !== 0) {
            return null;
        }
        return $realCandidate;
    }

    /**
     * Resolves a file checking private storage first, then optional legacy public directories.
     *
     * @param string $subdir Subfolder name (e.g. 'soal-ujian', 'berkas_santri')
     * @param string|null $fileName
     * @param array $legacyDirs Additional fallback directories
     * @return string|null
     */
    public static function resolveDocumentFile(string $subdir, ?string $fileName, array $legacyDirs = []): ?string
    {
        $privateDir = self::getPrivateStorageDir($subdir, false);
        $found = self::resolveSafeExistingFile($privateDir, $fileName);
        if ($found !== null) {
            return $found;
        }
        foreach ($legacyDirs as $dir) {
            $found = self::resolveSafeExistingFile($dir, $fileName);
            if ($found !== null) {
                return $found;
            }
        }
        return null;
    }

    /**
     * Safely unlinks a file only if it resolves inside one of the authorized directories.
     */
    public static function safeUnlink(array $allowedDirs, ?string $fileName): bool
    {
        foreach ($allowedDirs as $dir) {
            $resolved = self::resolveSafeExistingFile($dir, $fileName);
            if ($resolved !== null) {
                return @unlink($resolved);
            }
        }
        return false;
    }

    /**
     * Returns path to private non-webroot storage directory (@backend/storage/<subdir>).
     */
    public static function getPrivateStorageDir(string $subdir, bool $create = true): string
    {
        $cleanSub = preg_replace('/[^a-zA-Z0-9_\-\/]/', '', $subdir);
        $dir = Yii::getAlias('@privateStorage') . DIRECTORY_SEPARATOR . ltrim(str_replace('/', DIRECTORY_SEPARATOR, $cleanSub), DIRECTORY_SEPARATOR);
        if ($create && !is_dir($dir)) {
            FileHelper::createDirectory($dir, 0750, true);
        }
        return $dir;
    }

    /**
     * Validates an uploaded file by extension, size cap, and real MIME type via finfo (CWE-434).
     *
     * @param UploadedFile $file
     * @param array $allowedExtensions Lowercase extensions without dots
     * @param array $allowedMimes Allowed MIME types
     * @param int $maxBytes Maximum allowed file size in bytes
     * @return array ['valid' => bool, 'error' => string|null, 'ext' => string]
     */
    public static function validateUpload(UploadedFile $file, array $allowedExtensions, array $allowedMimes, int $maxBytes = 5242880): array
    {
        if ($file->hasError) {
            return ['valid' => false, 'error' => 'Terjadi kesalahan saat mengunggah berkas.', 'ext' => ''];
        }
        $ext = strtolower((string)$file->extension);
        if (!in_array($ext, $allowedExtensions, true)) {
            return ['valid' => false, 'error' => 'Format berkas tidak diizinkan. Format diperbolehkan: ' . implode(', ', $allowedExtensions), 'ext' => $ext];
        }
        if ($file->size > $maxBytes) {
            $maxMb = round($maxBytes / 1048576, 1);
            return ['valid' => false, 'error' => "Ukuran berkas melebihi batas maksimal ({$maxMb} MB).", 'ext' => $ext];
        }
        if (empty($file->tempName) || !is_file($file->tempName)) {
            return ['valid' => false, 'error' => 'Berkas sementara unggahan tidak ditemukan.', 'ext' => $ext];
        }

        $dangerousMimes = [
            'text/html',
            'text/x-php',
            'application/x-httpd-php',
            'application/x-php',
            'image/svg+xml',
            'application/javascript',
            'text/javascript',
        ];

        if (function_exists('finfo_open')) {
            $finfo = @finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo) {
                $detectedMime = strtolower(trim((string)@finfo_file($finfo, $file->tempName)));
                @finfo_close($finfo);
                if ($detectedMime !== '') {
                    if (
                        in_array($detectedMime, $dangerousMimes, true)
                        || strpos($detectedMime, 'php') !== false
                        || strpos($detectedMime, 'svg') !== false
                        || strpos($detectedMime, 'html') !== false
                        || strpos($detectedMime, 'javascript') !== false
                    ) {
                        return ['valid' => false, 'error' => 'Jenis berkas berbahaya terdeteksi dan ditolak oleh sistem.', 'ext' => $ext];
                    }
                    if (!in_array($detectedMime, $allowedMimes, true)) {
                        return ['valid' => false, 'error' => 'Isi berkas tidak sesuai dengan format yang diizinkan.', 'ext' => $ext];
                    }
                }
            }
        }

        // Extra check for raster images
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true)) {
            if (@getimagesize($file->tempName) === false) {
                return ['valid' => false, 'error' => 'Berkas gambar tidak valid atau korup.', 'ext' => $ext];
            }
        }

        return ['valid' => true, 'error' => null, 'ext' => $ext];
    }

    /**
     * Generates a cryptographically random safe filename.
     */
    public static function generateSafeFileName(string $prefix, string $ext): string
    {
        $cleanPrefix = preg_replace('/[^a-zA-Z0-9_\-]/', '', $prefix);
        $cleanExt = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $ext));
        try {
            $rand = bin2hex(random_bytes(8));
        } catch (\Throwable $e) {
            $rand = Yii::$app->security->generateRandomString(12);
        }
        return ($cleanPrefix !== '' ? $cleanPrefix . '_' : '') . time() . '_' . $rand . '.' . $cleanExt;
    }

    /**
     * Sanitizes a download filename for Content-Disposition header (prevents CWE-113 Header Injection).
     */
    public static function sanitizeDownloadFilename(string $filename, string $fallback = 'download.bin'): string
    {
        $clean = preg_replace('/[^A-Za-z0-9._\- ]/', '_', basename($filename));
        $clean = trim(preg_replace('/\s+/', '_', (string)$clean), '._');
        return $clean !== '' ? $clean : $fallback;
    }

    /**
     * Safely sends a file to the browser with real MIME detection via finfo,
     * strict nosniff + sandbox CSP headers, and inline rendering ONLY for safe
     * non-executable MIME types (PDF and safe raster images).
     *
     * @param string $filePath Absolute path to an already-verified existing file
     * @param string $downloadName Display/download filename
     * @param bool $allowSafeInline Whether inline rendering is allowed for safe MIME types
     * @return \yii\web\Response
     */
    public static function sendSafeFile(string $filePath, string $downloadName, bool $allowSafeInline = true)
    {
        $realMime = 'application/octet-stream';
        if (function_exists('finfo_open') && is_file($filePath)) {
            $finfo = @finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo) {
                $detected = strtolower(trim((string)@finfo_file($finfo, $filePath)));
                @finfo_close($finfo);
                if ($detected !== '') {
                    $realMime = $detected;
                }
            }
        }

        $safeInlineMimes = [
            'application/pdf',
            'image/jpeg',
            'image/png',
            'image/webp',
        ];
        $inline = $allowSafeInline && in_array($realMime, $safeInlineMimes, true);

        $response = Yii::$app->response;
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Content-Security-Policy', "default-src 'none'; sandbox");

        $safeDownloadName = self::sanitizeDownloadFilename($downloadName, 'download.bin');
        return $response->sendFile($filePath, $safeDownloadName, [
            'mimeType' => $realMime,
            'inline' => $inline,
        ]);
    }

    /**
     * Neutralizes Spreadsheet / CSV Formula Injection (CWE-1236).
     *
     * @param mixed $value
     * @return string
     */
    public static function sanitizeExcelCell($value): string
    {
        $str = (string)($value ?? '');
        if ($str !== '' && preg_match('/^[\s]*[=+\-@\t\r]/', $str)) {
            return "'" . $str;
        }
        return $str;
    }

    /**
     * Server-side sliding-window rate limiter backed by Yii::$app->cache.
     *
     * @param string $bucket Unique identifier (e.g. 'login:' . $ip)
     * @param int $maxAttempts Max allowed attempts within $windowSeconds
     * @param int $windowSeconds Window duration in seconds
     * @return bool True if allowed, false if rate-limited
     */
    public static function checkRateLimit(string $bucket, int $maxAttempts = 10, int $windowSeconds = 60): bool
    {
        if (!Yii::$app->has('cache') || !Yii::$app->cache) {
            return true;
        }
        $key = 'rl_' . sha1($bucket);
        $data = Yii::$app->cache->get($key);
        $now = time();
        if (!is_array($data) || ($data['reset'] ?? 0) <= $now) {
            Yii::$app->cache->set($key, ['count' => 1, 'reset' => $now + $windowSeconds], $windowSeconds);
            return true;
        }
        if (($data['count'] ?? 0) >= $maxAttempts) {
            return false;
        }
        $data['count'] = (int)$data['count'] + 1;
        $ttl = max(1, (int)$data['reset'] - $now);
        Yii::$app->cache->set($key, $data, $ttl);
        return true;
    }

    /**
     * Clears a rate-limit bucket (e.g. after successful login).
     */
    public static function clearRateLimit(string $bucket): void
    {
        if (Yii::$app->has('cache') && Yii::$app->cache) {
            Yii::$app->cache->delete('rl_' . sha1($bucket));
        }
    }

    /**
     * Resolves the frontend base URL cleanly across localhost XAMPP, built-in dev servers,
     * and production domains without hardcoding '/sistem-pesantren/'.
     */
    public static function getFrontendBaseUrl(): string
    {
        $configured = getenv('FRONTEND_BASE_URL') ?: (Yii::$app->params['frontendBaseUrl'] ?? '');
        if (!empty($configured)) {
            return rtrim((string)$configured, '/');
        }

        if (Yii::$app->has('request') && Yii::$app->request instanceof \yii\web\Request) {
            $hostInfo = rtrim((string)Yii::$app->request->hostInfo, '/');
            $baseUrl = (string)Yii::$app->request->baseUrl;
            if (strpos($hostInfo, ':8089') !== false) {
                return str_replace(':8089', ':8088', $hostInfo);
            }
            if (strpos($baseUrl, '/backend/web') !== false) {
                return $hostInfo . str_replace('/backend/web', '/frontend/web', $baseUrl);
            }
            if (strpos($baseUrl, '/frontend/web') !== false) {
                return $hostInfo . $baseUrl;
            }
            return $hostInfo;
        }

        return '';
    }

    /**
     * Standard safe MIME lists for common uploads.
     */
    public static function imageMimes(): array
    {
        return ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    }

    public static function documentMimes(): array
    {
        return [
            'application/pdf',
            'image/jpeg',
            'image/png',
            'image/webp',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.ms-excel',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'application/vnd.ms-powerpoint',
            'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            'application/zip',
            'application/octet-stream', // some DOCX/XLSX on older Windows finfo
        ];
    }

    /**
     * Returns configured CA bundle path for cURL/SSL verification if available.
     */
    public static function getCaBundlePath(): ?string
    {
        $candidates = [
            ini_get('curl.cainfo'),
            ini_get('openssl.cafile'),
            'C:\\xampp\\apache\\bin\\curl-ca-bundle.crt',
            '/etc/ssl/certs/ca-certificates.crt',
        ];
        foreach ($candidates as $path) {
            if (!empty($path) && is_file($path)) {
                return $path;
            }
        }
        return null;
    }

    /**
     * Applies strict TLS verification options to a cURL handle.
     *
     * @param resource|\CurlHandle $ch
     */
    public static function applySecureCurlTls($ch): void
    {
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        $ca = self::getCaBundlePath();
        if ($ca !== null) {
            curl_setopt($ch, CURLOPT_CAINFO, $ca);
        }
    }
}
