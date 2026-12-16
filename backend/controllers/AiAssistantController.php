<?php

namespace backend\controllers;

use Yii;
use yii\web\Controller;
use yii\web\Response;
use yii\web\ForbiddenHttpException;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use common\components\GeminiService;
use common\components\SecurityHelper;
use common\components\ai\AiAccessPolicy;
use common\components\ai\AiApprovalService;
use common\components\ai\AiAuditLogger;
use common\models\User;

/**
 * AiAssistantController
 * Mengelola Asisten AI SIAKAD berbasis Role (Super Admin, Admin Unit, dan seluruh Bendahara),
 * Gemini Function Calling terkontrol, sistem Approval perubahan data operasional,
 * proteksi Read-Only Keuangan, isolasi Multi-Tenant/Unit, dan Audit Log.
 */
class AiAssistantController extends Controller
{
    /**
     * Memeriksa apakah user diizinkan mengakses SIAKAD AI Assistant.
     * Dipertahankan dengan nama `checkAdminPermission` demi kompatibilitas mundur.
     *
     * @param User|null $user
     * @return bool
     */
    public static function checkAdminPermission($user = null)
    {
        return AiAccessPolicy::canAccessAi($user instanceof User ? $user : null);
    }

    /**
     * Alias eksplisit untuk pengecekan akses AI berbasis role (Admin & seluruh Bendahara)
     */
    public static function checkAiPermission(?User $user = null): bool
    {
        return AiAccessPolicy::canAccessAi($user);
    }

    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'allow' => true,
                        'roles' => ['@'],
                        'matchCallback' => function ($rule, $action) {
                            if (!self::checkAiPermission()) {
                                return false;
                            }
                            if (Yii::$app->has('tenantManager') && !Yii::$app->tenantManager->hasFeature('ai_assistant')) {
                                throw new ForbiddenHttpException('Fitur AI Assistant tidak aktif pada paket langganan Anda. Silakan tingkatkan paket Anda.');
                            }
                            return true;
                        },
                    ],
                ],
                'denyCallback' => function ($rule, $action) {
                    throw new ForbiddenHttpException('Akses Ditolak: Fitur Asisten AI SIAKAD hanya diperuntukkan bagi Administrator dan Bendahara yang berwenang.');
                },
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'chat'          => ['POST'],
                    'approve'       => ['POST'],
                    'reject'        => ['POST'],
                    'clear-history' => ['POST'],
                    'quick-prompt'  => ['POST', 'GET'],
                    'audit-logs'    => ['GET'],
                ],
            ],
        ];
    }

    /**
     * Defense-in-depth: Verifikasi ulang otorisasi pada setiap action
     */
    public function beforeAction($action)
    {
        if (Yii::$app->user->isGuest || !self::checkAiPermission()) {
            throw new ForbiddenHttpException('Akses Ditolak: Fitur Asisten AI SIAKAD hanya diperuntukkan bagi Administrator dan Bendahara yang berwenang.');
        }

        return parent::beforeAction($action);
    }

    /**
     * Halaman Utama AI Asisten SIAKAD
     */
    public function actionIndex()
    {
        /** @var User $user */
        $user = Yii::$app->user->identity;
        $aiContext = AiAccessPolicy::resolveContext($user);
        $session = Yii::$app->session;
        $chatHistory = $session->get('ai_chat_history', []);
        $pesantrenContext = GeminiService::getSafePesantrenContext($user);
        $pendingProposals = $aiContext['can_write_operational']
            ? AiApprovalService::getPendingProposalsForUser($aiContext)
            : [];

        return $this->render('index', [
            'user'             => $user,
            'aiContext'        => $aiContext,
            'chatHistory'      => is_array($chatHistory) ? $chatHistory : [],
            'pesantrenContext' => $pesantrenContext,
            'pendingProposals' => $pendingProposals,
            'modelName'        => GeminiService::getModel(),
        ]);
    }

    /**
     * Endpoint AJAX chat ke Gemini AI dengan Function Calling berbasis Role
     */
    public function actionChat()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        /** @var User $user */
        $user = Yii::$app->user->identity;
        $userId = $user ? (int)$user->id : 0;

        if (!SecurityHelper::checkRateLimit("ai:{$userId}", 20, 60)) {
            return [
                'status'  => 'error',
                'message' => 'Batas permintaan AI tercapai (maksimal 20 permintaan per menit). Silakan tunggu sebentar.',
            ];
        }

        $session = Yii::$app->session;
        $lastTime = (float)$session->get('ai_last_req_time', 0);
        $currentTime = microtime(true);
        if (($currentTime - $lastTime) < 1.2) {
            return [
                'status'  => 'error',
                'message' => 'Mohon tunggu sebentar sebelum mengirim pesan baru (anti-spam protection).',
            ];
        }
        $session->set('ai_last_req_time', $currentTime);

        $message = trim((string)Yii::$app->request->post('message', ''));
        if ($message === '' || mb_strlen($message) < 2) {
            return ['status' => 'error', 'message' => 'Pesan terlalu pendek atau kosong.'];
        }
        if (mb_strlen($message) > 4000) {
            return ['status' => 'error', 'message' => 'Pesan melebihi batas maksimal 4.000 karakter.'];
        }

        $chatHistory = $session->get('ai_chat_history', []);
        if (!is_array($chatHistory)) {
            $chatHistory = [];
        }

        try {
            $result = GeminiService::chatWithTools($user, $message, $chatHistory);
            $reply = $result['reply'];
            $toolsUsed = $result['tools_used'] ?? [];
            $proposals = $result['proposals'] ?? [];

            $chatHistory[] = [
                'role' => 'user',
                'text' => $message,
                'time' => date('H:i'),
            ];
            $chatHistory[] = [
                'role'       => 'model',
                'text'       => $reply,
                'time'       => date('H:i'),
                'tools_used' => $toolsUsed,
                'proposals'  => $proposals,
            ];

            if (count($chatHistory) > 20) {
                $chatHistory = array_slice($chatHistory, -20);
            }
            $session->set('ai_chat_history', $chatHistory);

            return [
                'status'        => 'success',
                'reply'         => $reply,
                'tools_used'    => $toolsUsed,
                'proposals'     => $proposals,
                'time'          => date('H:i'),
                'history_count' => count($chatHistory),
            ];
        } catch (\Throwable $e) {
            Yii::error("AI Assistant Exception: " . $e->getMessage() . "\n" . $e->getTraceAsString(), __METHOD__);
            return [
                'status'  => 'error',
                'message' => 'Mohon maaf, terjadi kendala internal saat memproses permintaan AI. Silakan coba beberapa saat lagi atau hubungi administrator sistem.',
            ];
        }
    }

    /**
     * Endpoint persetujuan & eksekusi proposal perubahan data operasional (POST + CSRF + Token saja)
     */
    public function actionApprove()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        /** @var User $user */
        $user = Yii::$app->user->identity;
        $token = trim((string)Yii::$app->request->post('token', ''));

        $res = AiApprovalService::approveAndExecute($user, $token);
        if (!empty($res['success'])) {
            $this->updateProposalStatusInSession($token, 'executed');
        } elseif (($res['status'] ?? '') === 'failed') {
            $this->updateProposalStatusInSession($token, 'failed');
        }

        return [
            'status'          => !empty($res['success']) ? 'success' : 'error',
            'approval_status' => $res['status'] ?? (!empty($res['success']) ? 'executed' : 'error'),
            'message'         => $res['message'] ?? 'Operasi selesai.',
            'data'            => $res['data'] ?? null,
        ];
    }

    /**
     * Endpoint pembatalan proposal perubahan data operasional
     */
    public function actionReject()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        /** @var User $user */
        $user = Yii::$app->user->identity;
        $token = trim((string)Yii::$app->request->post('token', ''));

        $res = AiApprovalService::rejectProposal($user, $token);
        if (!empty($res['success'])) {
            $this->updateProposalStatusInSession($token, 'rejected');
        }

        return [
            'status'          => !empty($res['success']) ? 'success' : 'error',
            'approval_status' => $res['status'] ?? 'rejected',
            'message'         => $res['message'] ?? 'Usulan dibatalkan.',
        ];
    }

    /**
     * Endpoint melihat Audit Log aktivitas AI (khusus Super Admin / Pengasuh)
     */
    public function actionAuditLogs()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        /** @var User $user */
        $user = Yii::$app->user->identity;
        $ctx = AiAccessPolicy::resolveContext($user);
        if (empty($ctx['is_super_admin'])) {
            throw new ForbiddenHttpException('Audit log AI hanya dapat diakses oleh Super Administrator / Pengasuh.');
        }

        $logs = AiAuditLogger::getRecentLogs($ctx, 50);
        return [
            'status' => 'success',
            'logs'   => $logs,
        ];
    }

    /**
     * Sinkronisasi status proposal di riwayat chat session agar tidak tetap tampil pending saat reload
     */
    protected function updateProposalStatusInSession(string $token, string $newStatus): void
    {
        $session = Yii::$app->session;
        $history = $session->get('ai_chat_history', []);
        if (!is_array($history)) {
            return;
        }
        $changed = false;
        foreach ($history as &$item) {
            if (!empty($item['proposals']) && is_array($item['proposals'])) {
                foreach ($item['proposals'] as &$prop) {
                    if (($prop['token'] ?? '') === $token) {
                        $prop['status'] = $newStatus;
                        $changed = true;
                    }
                }
            }
        }
        if ($changed) {
            $session->set('ai_chat_history', $history);
        }
    }

    /**
     * Menghapus riwayat percakapan aktif dari sesi
     */
    public function actionClearHistory()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        Yii::$app->session->remove('ai_chat_history');

        return [
            'status'  => 'success',
            'message' => 'Riwayat percakapan AI berhasil dibersihkan.',
        ];
    }

    /**
     * Endpoint prompt cepat (menyesuaikan role Admin vs Bendahara)
     */
    public function actionQuickPrompt()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        /** @var User $user */
        $user = Yii::$app->user->identity;
        $ctx = AiAccessPolicy::resolveContext($user);
        $type = (string)(Yii::$app->request->get('type') ?? Yii::$app->request->post('type'));

        $prompts = [
            // Template lama (tetap dipertahankan penuh)
            'undangan_wali'    => "Tolong buatkan draf Surat Undangan Resmi untuk Wali Santri mengenai [Agenda Pertemuan / Sosialisasi Program Pesantren]. Lengkapi dengan nomor surat standar, salam pembuka islami, rincian hari/tanggal/jam, tempat, dan penutup bertanda tangan Pimpinan Pondok.",
            'maklumat_libur'   => "Buatkan draf Maklumat Resmi Pesantren tentang Libur [Semester / Hari Raya Idul Fitri / Ramadhan]. Cantumkan ketentuan tanggal kepulangan santri, batas waktu kembali ke pondok, dan peringatan kedisiplinan bagi santri yang terlambat.",
            'sp_santri'        => "Tolong susun draf Surat Peringatan (SP-1) untuk santri yang melakukan pelanggaran disiplin [Contoh: Keluar tanpa izin / Melanggar jam malam asrama]. Buat dengan gaya bahasa pembinaan yang tegas, mendidik, dan tetap santun.",
            'rekap_analisis'   => "Tolong berikan analisis singkat dan rekomendasi tata kelola berdasarkan data statistik santri, absensi, dan operasional pondok yang terdata di database saat ini.",
            'tausiyah_singkat' => "Tolong buatkan materi kultum/tausiyah singkat (3-5 menit) untuk disampaikan kepada santri setelah Sholat Subuh dengan tema: 'Menjaga Keikhlasan dan Keberkahan dalam Menuntut Ilmu'.",
            'tata_tertib'      => "Tolong buatkan draf ringkas poin-poin Tata Tertib Kedisiplinan Asrama Santri terkait jam belajar malam, kebersihan kamar, penggunaan barang elektronik, dan adab berjamaah.",

            // Template baru Database-Aware (Operasional Admin)
            'cek_bentrok'      => "Tolong periksa jadwal pelajaran hari Senin untuk mendeteksi apakah ada jadwal guru atau kelas yang bentrok, lalu sarankan slot jam alternatif yang kosong.",
            'cek_kamar'        => "Tolong cek ketersediaan kamar asrama yang masih memiliki slot kosong beserta kapasitas dan jumlah penghuninya saat ini.",
            'rekap_absensi'    => "Tolong tampilkan rekap kehadiran santri hari ini dan daftar santri yang paling sering Alfa dalam 7 hari terakhir.",

            // Template baru Keuangan Read-Only (Bendahara & Admin)
            'ringkasan_kas'    => "Tolong tampilkan ringkasan keuangan bulan ini (pembayaran santri masuk, pemasukan eksternal, pengeluaran kas, penggajian, dan posisi surplus/defisit) serta analisis singkatnya.",
            'analisis_tunggakan' => "Tolong analisis daftar tagihan santri yang belum lunas dan sudah melewati jatuh tempo beserta total nominal tunggakannya.",
            'banding_periode'  => "Tolong bandingkan kinerja keuangan bulan ini dengan bulan lalu (pemasukan, pengeluaran, dan surplus/defisit).",
        ];

        // Jika Bendahara meminta prompt khusus operasional non-keuangan, tetap arahkan ke keuangan
        if (!empty($ctx['is_bendahara']) && in_array($type, ['cek_bentrok', 'cek_kamar', 'rekap_absensi'], true)) {
            return ['status' => 'error', 'message' => 'Template tersebut khusus untuk Administrator Operasional.'];
        }

        if (isset($prompts[$type])) {
            return ['status' => 'success', 'prompt' => $prompts[$type]];
        }

        return ['status' => 'error', 'message' => 'Template prompt tidak ditemukan.'];
    }

    /**
     * Update real-time data statistik ringkas sesuai cakupan unit pengguna
     */
    public function actionStats()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        /** @var User $user */
        $user = Yii::$app->user->identity;
        return [
            'status' => 'success',
            'data'   => GeminiService::getSafePesantrenContext($user),
        ];
    }
}
