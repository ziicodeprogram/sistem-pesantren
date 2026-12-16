<?php

namespace common\components\ai;

use Yii;
use yii\db\Query;

/**
 * AiAuditLogger
 *
 * Pencatat audit log lengkap untuk seluruh aktivitas SIAKAD AI Assistant:
 * - Chat, pemanggilan Read Tools, penolakan akses/policy, proposal perubahan,
 *   persetujuan/penolakan user, dan hasil eksekusi transaksi database.
 * - Secara otomatis menyensor field sensitif (password, token, API key, NIK, KK, PIN)
 *   sebelum disimpan ke `ai_audit_log`.
 */
class AiAuditLogger
{
    const SENSITIVE_KEYS = [
        'password', 'password_hash', 'new_password', 'auth_key', 'token',
        'password_reset_token', 'verification_token', 'api_key', 'gemini_api_key',
        'secret', 'credential', 'pin', 'pin_transaksi', 'ayah_nik', 'ibu_nik',
        'no_kk', 'nik', 'x-goog-api-key', 'authorization',
    ];

    /**
     * Rekursif redaksi data sensitif sebelum masuk ke log audit
     */
    public static function redactSensitive($data, int $depth = 0)
    {
        if ($depth > 5) {
            return '[TRUNCATED]';
        }
        if (is_array($data)) {
            $clean = [];
            foreach ($data as $k => $v) {
                $keyLower = strtolower((string)$k);
                $isSensitive = false;
                foreach (self::SENSITIVE_KEYS as $sk) {
                    if ($keyLower === $sk || strpos($keyLower, $sk) !== false) {
                        $isSensitive = true;
                        break;
                    }
                }
                if ($isSensitive) {
                    $clean[$k] = '[REDACTED]';
                } else {
                    $clean[$k] = self::redactSensitive($v, $depth + 1);
                }
            }
            return $clean;
        }
        if (is_string($data)) {
            if (mb_strlen($data) > 1500) {
                return mb_substr($data, 0, 1500) . '...';
            }
            return $data;
        }
        return $data;
    }

    /**
     * Catat 1 peristiwa audit AI ke tabel `ai_audit_log`
     */
    public static function record(array $ctx, array $event): void
    {
        $now = time();
        $ip = '127.0.0.1';
        $ua = 'CLI';
        if (Yii::$app->has('request') && !Yii::$app->request->isConsoleRequest) {
            $ip = (string)(Yii::$app->request->userIP ?? '127.0.0.1');
            $ua = mb_substr((string)(Yii::$app->request->userAgent ?? ''), 0, 250);
        }

        $beforeJson = isset($event['before_data']) && $event['before_data'] !== null
            ? json_encode(self::redactSensitive($event['before_data']), JSON_UNESCAPED_UNICODE)
            : null;
        $afterJson = isset($event['after_data']) && $event['after_data'] !== null
            ? json_encode(self::redactSensitive($event['after_data']), JSON_UNESCAPED_UNICODE)
            : null;

        $summary = isset($event['request_summary'])
            ? mb_substr((string)$event['request_summary'], 0, 1000)
            : null;

        $row = [
            'user_id'          => (int)($ctx['user_id'] ?? 0),
            'username'         => mb_substr((string)($ctx['username'] ?? 'unknown'), 0, 100),
            'role'             => mb_substr((string)($ctx['role'] ?? 'unknown'), 0, 50),
            'tenant_code'      => mb_substr((string)($ctx['tenant_code'] ?? 'default'), 0, 64),
            'unit_id'          => isset($ctx['unit_id']) && $ctx['unit_id'] !== null ? (int)$ctx['unit_id'] : null,
            'event_type'       => mb_substr((string)($event['event_type'] ?? 'activity'), 0, 40),
            'tool_name'        => isset($event['tool_name']) ? mb_substr((string)$event['tool_name'], 0, 80) : null,
            'target_resource'  => isset($event['target_resource']) ? mb_substr((string)$event['target_resource'], 0, 120) : null,
            'request_summary'  => $summary,
            'before_data'      => $beforeJson,
            'after_data'       => $afterJson,
            'approval_status'  => isset($event['approval_status']) ? mb_substr((string)$event['approval_status'], 0, 30) : null,
            'execution_status' => mb_substr((string)($event['execution_status'] ?? 'ok'), 0, 30),
            'failure_reason'   => isset($event['failure_reason']) ? mb_substr((string)$event['failure_reason'], 0, 500) : null,
            'ip_address'       => $ip,
            'user_agent'       => $ua,
            'created_at'       => $now,
        ];

        try {
            if (Yii::$app->db->getTableSchema('{{%ai_audit_log}}', true) !== null) {
                Yii::$app->db->createCommand()->insert('{{%ai_audit_log}}', $row)->execute();
            }
        } catch (\Throwable $e) {
            Yii::error('Gagal menulis ai_audit_log: ' . $e->getMessage(), __METHOD__);
        }

        // Mirror ringkas ke Yii application log
        Yii::info(json_encode([
            'ai_audit' => [
                'user_id'    => $row['user_id'],
                'role'       => $row['role'],
                'tenant'     => $row['tenant_code'],
                'unit_id'    => $row['unit_id'],
                'event'      => $row['event_type'],
                'tool'       => $row['tool_name'],
                'target'     => $row['target_resource'],
                'approval'   => $row['approval_status'],
                'status'     => $row['execution_status'],
            ],
        ], JSON_UNESCAPED_UNICODE), 'ai.audit');
    }

    /**
     * Ambil daftar audit log terbaru (hanya untuk Super Admin / Pengasuh dalam tenant aktif)
     */
    public static function getRecentLogs(array $ctx, int $limit = 50): array
    {
        if (empty($ctx['is_super_admin'])) {
            return [];
        }
        $limit = max(1, min(100, $limit));
        if (Yii::$app->db->getTableSchema('{{%ai_audit_log}}', true) === null) {
            return [];
        }
        return (new Query())
            ->from('{{%ai_audit_log}}')
            ->where(['tenant_code' => $ctx['tenant_code']])
            ->orderBy(['id' => SORT_DESC])
            ->limit($limit)
            ->all();
    }
}
