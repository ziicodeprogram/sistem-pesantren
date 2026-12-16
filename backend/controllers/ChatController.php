<?php

namespace backend\controllers;

use Yii;
use common\models\User;
use common\models\InternalChat;
use common\components\SecurityHelper;
use yii\helpers\Html;
use yii\web\Controller;
use yii\web\Response;
use yii\filters\VerbFilter;
use yii\filters\AccessControl;

/**
 * ChatController provides real-time internal staff messaging.
 */
class ChatController extends Controller
{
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
                            $user = Yii::$app->user->identity;
                            return $user && !$user->isWali();
                        },
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'send-message' => ['POST'],
                    'mark-read' => ['POST'],
                ],
            ],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function beforeAction($action)
    {
        if (!parent::beforeAction($action)) {
            return false;
        }
        InternalChat::ensureTableSchema();
        return true;
    }

    /** @var array<int, string>|null Cached map of unit_pendidikan id => nama_unit */
    private $_unitMap = null;

    /**
     * Lazy-load seluruh UnitPendidikan dalam 1 query agar tidak terjadi N+1 di formatUserRole()
     */
    protected function getUnitMap(): array
    {
        if ($this->_unitMap === null) {
            $rows = \common\models\UnitPendidikan::find()
                ->select(['id', 'nama_unit'])
                ->asArray()
                ->all();
            $this->_unitMap = [];
            foreach ($rows as $r) {
                $this->_unitMap[(int)$r['id']] = (string)$r['nama_unit'];
            }
        }
        return $this->_unitMap;
    }

    /**
     * Format timestamp created_at konsisten dengan InternalChat::getFormattedTime()
     */
    protected function formatChatTime(?string $createdAt): string
    {
        if (empty($createdAt)) {
            return '';
        }
        $time = strtotime($createdAt);
        if ($time === false) {
            return '';
        }
        $today = strtotime(date('Y-m-d'));
        $msgDate = strtotime(date('Y-m-d', $time));
        if ($msgDate === $today) {
            return date('H:i', $time);
        } elseif ($msgDate === ($today - 86400)) {
            return 'Kemarin ' . date('H:i', $time);
        }
        return date('d/m/y H:i', $time);
    }

    /**
     * Helper formatting human-readable role name
     */
    protected function formatUserRole($user)
    {
        $role = strtolower((string)$user->role);
        if ($role === 'admin' || $role == 1 || $role === '1' || $role === 'superadmin' || $role === 'pengasuh') {
            return 'Super Admin';
        }
        if (strpos($role, 'admin_') === 0) {
            $unitId = (int)substr($role, 6);
            $unitMap = $this->getUnitMap();
            return 'Admin ' . ($unitMap[$unitId] ?? "Unit {$unitId}");
        }
        if ($role === 'bendahara_pusat') {
            return 'Bendahara Pusat';
        }
        if (strpos($role, 'bendahara_') === 0) {
            $unitId = (int)substr($role, 10);
            $unitMap = $this->getUnitMap();
            return 'Bendahara ' . ($unitMap[$unitId] ?? "Unit {$unitId}");
        }
        if ($role === 'guru') {
            return 'Ustadz / Guru';
        }
        if ($role === 'kasir') {
            return 'Kasir Kantin';
        }
        if (in_array($role, ['keamanan', 'petugas_keamanan', 'kamtib'])) {
            return 'Petugas Keamanan';
        }
        if (in_array($role, ['petugas_asrama', 'dapur', 'piket_asrama'])) {
            return 'Petugas Asrama';
        }
        if ($role === 'editor_web') {
            return 'Editor Web';
        }
        return 'Petugas / Staf';
    }

    /**
     * Helper avatar url
     */
    protected function getUserAvatar($user)
    {
        if ($user && !empty($user->foto)) {
            return Yii::getAlias('@web/uploads/profile/') . $user->foto;
        }
        $name = $user ? $user->username : 'User';
        return 'https://ui-avatars.com/api/?name=' . urlencode($name) . '&background=007bff&color=fff&bold=true';
    }

    /**
     * Halaman Utama Chat Internal
     */
    public function actionIndex($contact_id = null)
    {
        $myUser = Yii::$app->user->identity;
        $myId = $myUser->id;

        // Ambil semua staf / user internal aktif, kecualikan semua role wali/santri (LOW-04)
        $allUsers = User::find()
            ->where(['!=', 'id', $myId])
            ->andWhere(['status' => User::STATUS_ACTIVE])
            ->andWhere(['is not', 'role', null])
            ->andWhere(['not in', 'role', ['walisantri', 'santri', 'wali', '2', '']])
            ->orderBy(['username' => SORT_ASC])
            ->all();

        // Preload map UnitPendidikan (1 query), unread counts per kontak (1 query), & pesan terakhir per kontak (1 query)
        $this->getUnitMap();

        $unreadRows = (new \yii\db\Query())
            ->select(['sender_id', 'cnt' => 'COUNT(*)'])
            ->from('internal_chat')
            ->where(['receiver_id' => (int)$myId, 'is_read' => 0])
            ->groupBy('sender_id')
            ->all();
        $unreadMap = [];
        foreach ($unreadRows as $ur) {
            $unreadMap[(int)$ur['sender_id']] = (int)$ur['cnt'];
        }

        $lastMsgMap = [];
        $lastMsgRows = Yii::$app->db->createCommand("
            SELECT DISTINCT ON (peer_id)
                id, pesan, created_at,
                CASE WHEN sender_id = :myId THEN receiver_id ELSE sender_id END AS peer_id
            FROM internal_chat
            WHERE (sender_id = :myId AND receiver_id IS NOT NULL AND receiver_id > 0)
               OR (receiver_id = :myId AND sender_id IS NOT NULL AND sender_id > 0)
            ORDER BY peer_id, id DESC
        ", [':myId' => (int)$myId])->queryAll();
        foreach ($lastMsgRows as $lm) {
            $lastMsgMap[(int)$lm['peer_id']] = $lm;
        }

        $contacts = [];
        foreach ($allUsers as $u) {
            if ($u->isWali()) {
                continue;
            }
            $uid = (int)$u->id;
            $lastMsg = $lastMsgMap[$uid] ?? null;
            $unreadCount = $unreadMap[$uid] ?? 0;

            $contacts[] = [
                'id' => $uid,
                'username' => $u->username,
                'role_label' => $this->formatUserRole($u),
                'avatar' => $this->getUserAvatar($u),
                'unread_count' => $unreadCount,
                'last_message' => $lastMsg ? $lastMsg['pesan'] : 'Belum ada percakapan',
                'last_time' => $lastMsg ? $this->formatChatTime($lastMsg['created_at']) : '',
                'last_id' => $lastMsg ? (int)$lastMsg['id'] : 0,
            ];
        }

        // Urutkan kontak: yang memiliki pesan terakhir atau unread terbanyak berada di atas
        usort($contacts, function ($a, $b) {
            if ($a['unread_count'] !== $b['unread_count']) {
                return $b['unread_count'] <=> $a['unread_count'];
            }
            return $b['last_id'] <=> $a['last_id'];
        });

        // Informasi Lounge Umum
        $loungeLastMsg = InternalChat::find()
            ->where(['or', ['receiver_id' => null], ['receiver_id' => 0]])
            ->orderBy(['id' => SORT_DESC])
            ->one();

        $loungeData = [
            'id' => 0,
            'username' => 'Ruang Diskusi Petugas (Umum)',
            'role_label' => 'Grup Seluruh Staf & Petugas',
            'avatar' => 'https://ui-avatars.com/api/?name=Lounge+Petugas&background=10b981&color=fff&bold=true',
            'unread_count' => 0,
            'last_message' => $loungeLastMsg ? ($loungeLastMsg->sender ? $loungeLastMsg->sender->username . ': ' : '') . $loungeLastMsg->pesan : 'Belum ada obrolan di grup',
            'last_time' => $loungeLastMsg ? $loungeLastMsg->getFormattedTime() : '',
        ];

        // Tentukan kontak aktif (default ke Lounge Umum atau kontak pertama jika tidak dispesifikasi)
        if ($contact_id === null) {
            $activeContactId = 0; // Default Lounge Umum
        } else {
            $activeContactId = (int)$contact_id;
        }

        $activeContact = null;
        if ($activeContactId === 0) {
            $activeContact = $loungeData;
        } else {
            $targetUser = User::findOne(['id' => $activeContactId, 'status' => User::STATUS_ACTIVE]);
            if ($targetUser && !$targetUser->isWali() && (int)$targetUser->id !== (int)$myId) {
                $activeContact = [
                    'id' => $targetUser->id,
                    'username' => $targetUser->username,
                    'role_label' => $this->formatUserRole($targetUser),
                    'avatar' => $this->getUserAvatar($targetUser),
                ];
            } else {
                $activeContactId = 0;
                $activeContact = $loungeData;
            }
        }

        return $this->render('index', [
            'contacts' => $contacts,
            'loungeData' => $loungeData,
            'activeContactId' => $activeContactId,
            'activeContact' => $activeContact,
            'myUser' => $myUser,
        ]);
    }

    /**
     * AJAX Endpoint: Mengambil daftar pesan percakapan
     */
    public function actionGetMessages($contact_id)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $myId = Yii::$app->user->id;
        $contactId = (int)$contact_id;

        if ($contactId === 0) {
            // Lounge Umum: ambil 100 pesan TERBARU lalu balik ke urutan kronologis
            $messages = InternalChat::find()
                ->with(['sender'])
                ->where(['or', ['receiver_id' => null], ['receiver_id' => 0]])
                ->orderBy(['id' => SORT_DESC])
                ->limit(100)
                ->all();
            $messages = array_reverse($messages);
        } else {
            $targetUser = User::findOne(['id' => $contactId, 'status' => User::STATUS_ACTIVE]);
            if (!$targetUser || $targetUser->isWali() || (int)$targetUser->id === (int)$myId) {
                return ['status' => 'error', 'message' => 'Kontak tidak valid atau bukan staf aktif.'];
            }

            // Chat Langsung (Private 1-on-1): ambil 100 pesan TERBARU lalu balik ke urutan kronologis
            $messages = InternalChat::find()
                ->with(['sender'])
                ->where(['or',
                    ['and', ['sender_id' => $myId], ['receiver_id' => $contactId]],
                    ['and', ['sender_id' => $contactId], ['receiver_id' => $myId]],
                ])
                ->orderBy(['id' => SORT_DESC])
                ->limit(100)
                ->all();
            $messages = array_reverse($messages);
        }

        $result = [];
        foreach ($messages as $m) {
            $isMe = ((int)$m->sender_id === (int)$myId);
            $sender = $m->sender;
            $result[] = [
                'id' => $m->id,
                'is_me' => $isMe,
                'sender_id' => $m->sender_id,
                'sender_name' => $sender ? $sender->username : 'Staf',
                'sender_role' => $sender ? $this->formatUserRole($sender) : '',
                'sender_avatar' => $this->getUserAvatar($sender),
                'pesan' => Html::encode($m->pesan),
                'time' => $m->getFormattedTime(),
                'is_read' => (bool)$m->is_read,
            ];
        }

        return [
            'status' => 'success',
            'contact_id' => $contactId,
            'messages' => $result,
        ];
    }

    /**
     * AJAX Endpoint (POST + CSRF): Menandai pesan masuk dari kontak tertentu sudah dibaca (LOW-04)
     */
    public function actionMarkRead()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $myId = Yii::$app->user->id;
        $contactId = (int)Yii::$app->request->post('contact_id', 0);

        if ($contactId <= 0) {
            return ['status' => 'success', 'updated' => 0];
        }

        $targetUser = User::findOne(['id' => $contactId, 'status' => User::STATUS_ACTIVE]);
        if (!$targetUser || $targetUser->isWali() || (int)$targetUser->id === (int)$myId) {
            return ['status' => 'error', 'message' => 'Kontak tidak valid.'];
        }

        $updated = InternalChat::updateAll(
            ['is_read' => 1, 'read_at' => date('Y-m-d H:i:s')],
            ['sender_id' => $contactId, 'receiver_id' => $myId, 'is_read' => 0]
        );

        return ['status' => 'success', 'updated' => (int)$updated];
    }

    /**
     * AJAX Endpoint: Mengirim pesan baru
     */
    public function actionSendMessage()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $user = Yii::$app->user->identity;
        $myId = Yii::$app->user->id;

        if (!SecurityHelper::checkRateLimit("chat:{$myId}", 30, 60)) {
            return ['status' => 'error', 'message' => 'Pengiriman pesan terlalu cepat. Mohon tunggu sebentar.'];
        }

        $receiverId = Yii::$app->request->post('receiver_id');
        $pesan = trim((string)Yii::$app->request->post('pesan'));

        if (empty($pesan)) {
            return ['status' => 'error', 'message' => 'Pesan tidak boleh kosong.'];
        }

        if (mb_strlen($pesan) > 2000) {
            return ['status' => 'error', 'message' => 'Pesan maksimal 2000 karakter.'];
        }

        $targetReceiverId = null;
        if ($receiverId !== null && (int)$receiverId > 0) {
            $targetUser = User::findOne(['id' => (int)$receiverId, 'status' => User::STATUS_ACTIVE]);
            if (!$targetUser || $targetUser->isWali() || (int)$targetUser->id === (int)$myId) {
                return ['status' => 'error', 'message' => 'Penerima tidak valid atau bukan akun staf aktif.'];
            }
            $targetReceiverId = (int)$targetUser->id;
        }

        $chat = new InternalChat();
        $chat->sender_id = $myId;
        $chat->receiver_id = $targetReceiverId;
        $chat->pesan = $pesan;
        $chat->is_read = 0;
        $chat->created_at = date('Y-m-d H:i:s');

        if ($chat->save(false)) {
            $sender = $user;
            return [
                'status' => 'success',
                'data' => [
                    'id' => $chat->id,
                    'is_me' => true,
                    'sender_id' => $myId,
                    'sender_name' => $sender ? $sender->username : 'Saya',
                    'sender_role' => $this->formatUserRole($sender),
                    'sender_avatar' => $this->getUserAvatar($sender),
                    'pesan' => Html::encode($chat->pesan),
                    'time' => $chat->getFormattedTime(),
                    'is_read' => false,
                ],
            ];
        }

        return ['status' => 'error', 'message' => 'Gagal mengirim pesan.'];
    }

    /**
     * AJAX Endpoint: Polling Unread Count
     */
    public function actionGetUnreadCount()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $myId = Yii::$app->user->id;

        $totalUnread = InternalChat::getUnreadCountForUser($myId);
        
        // Ambil per-contact unread
        $rows = (new \yii\db\Query())
            ->select(['sender_id', 'COUNT(*) as count'])
            ->from('internal_chat')
            ->where(['receiver_id' => $myId, 'is_read' => 0])
            ->groupBy('sender_id')
            ->all();

        $contactUnreads = [];
        foreach ($rows as $r) {
            $contactUnreads[$r['sender_id']] = (int)$r['count'];
        }

        return [
            'total_unread' => $totalUnread,
            'contact_unreads' => $contactUnreads,
        ];
    }
}
