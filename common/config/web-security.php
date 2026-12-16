<?php
/**
 * Shared Web Security Helper for backend/config/main.php and frontend/config/main.php.
 * Applies HTTP Security Headers (SEC-31) and HTTPS detection for cookie flags (SEC-32).
 */

$isTrustedProxy = static function (?string $remoteAddr): bool {
    if ($remoteAddr === null || $remoteAddr === '') {
        return false;
    }
    if ($remoteAddr === '127.0.0.1' || $remoteAddr === '::1') {
        return true;
    }
    // Check explicitly configured TRUSTED_PROXIES (comma-separated IPs or IPv4 CIDRs)
    $configured = $_ENV['TRUSTED_PROXIES'] ?? $_SERVER['TRUSTED_PROXIES'] ?? getenv('TRUSTED_PROXIES');
    if (is_string($configured) && trim($configured) !== '') {
        foreach (explode(',', $configured) as $entry) {
            $entry = trim($entry);
            if ($entry === '') {
                continue;
            }
            if ($entry === $remoteAddr) {
                return true;
            }
            if (strpos($entry, '/') !== false && filter_var($remoteAddr, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                [$subnet, $bits] = explode('/', $entry, 2);
                $bits = (int)$bits;
                if ($bits >= 0 && $bits <= 32 && filter_var($subnet, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                    $ipLong = ip2long($remoteAddr);
                    $subnetLong = ip2long($subnet);
                    $mask = $bits === 0 ? 0 : (~0 << (32 - $bits));
                    if (($ipLong & $mask) === ($subnetLong & $mask)) {
                        return true;
                    }
                }
            }
        }
    }
    // Trust private RFC1918 IPv4 / ULA IPv6 reverse-proxy addresses
    if (filter_var($remoteAddr, FILTER_VALIDATE_IP) !== false) {
        $isPublic = filter_var(
            $remoteAddr,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        ) !== false;
        if (!$isPublic) {
            return true;
        }
    }
    return false;
};

$detectHttps = static function () use ($isTrustedProxy): bool {
    if (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    if ((int)($_SERVER['SERVER_PORT'] ?? 80) === 443) {
        return true;
    }
    $remoteAddr = isset($_SERVER['REMOTE_ADDR']) ? (string)$_SERVER['REMOTE_ADDR'] : null;
    if ($isTrustedProxy($remoteAddr)) {
        $forwardedProto = (string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '');
        $firstProto = strtolower(trim(explode(',', $forwardedProto)[0]));
        if ($firstProto === 'https') {
            return true;
        }
    }
    return false;
};

return [
    'isHttps' => $detectHttps(),
    'responseBeforeSend' => static function ($event) use ($detectHttps) {
        /** @var \yii\web\Response $response */
        $response = $event->sender;
        if (!$response instanceof \yii\web\Response) {
            return;
        }
        $headers = $response->headers;
        if (function_exists('header_remove')) {
            @header_remove('X-Powered-By');
        }
        $headers->remove('X-Powered-By');

        if (!$headers->has('X-Frame-Options')) {
            $headers->set('X-Frame-Options', 'SAMEORIGIN');
        }
        if (!$headers->has('X-Content-Type-Options')) {
            $headers->set('X-Content-Type-Options', 'nosniff');
        }
        if (!$headers->has('Referrer-Policy')) {
            $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        }
        if (!$headers->has('Permissions-Policy')) {
            $headers->set('Permissions-Policy', 'geolocation=(self), camera=(self), microphone=(), payment=(self)');
        }
        if (!$headers->has('Content-Security-Policy')) {
            $headers->set(
                'Content-Security-Policy',
                "default-src 'self' https:; script-src 'self' 'unsafe-inline' 'unsafe-eval' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://unpkg.com https://app.midtrans.com https://app.sandbox.midtrans.com; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdn.jsdelivr.net https://cdnjs.cloudflare.com; img-src 'self' data: blob: https:; font-src 'self' data: https://fonts.gstatic.com https://cdnjs.cloudflare.com https://cdn.jsdelivr.net; manifest-src 'self'; worker-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self' https://app.midtrans.com https://app.sandbox.midtrans.com; frame-ancestors 'self';"
            );
        }

        if ($detectHttps() && !$headers->has('Strict-Transport-Security')) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }
    },
];
