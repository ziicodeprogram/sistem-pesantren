<?php

namespace backend\components;

use Yii;
use yii\base\ActionFilter;
use yii\web\ForbiddenHttpException;

/**
 * Filter keamanan khusus untuk memastikan akun role 'pengasuh'
 * HANYA bisa mengakses:
 * 1. Dashboard VIP (`/site/pengasuh`)
 * 2. Monitor Kehadiran Live (`/sesi-absensi/monitoring-guru`, plus detail baca `view` & `detail-kegiatan`)
 * 3. Asisten AI (`/ai-assistant/*`)
 * 4. Aksi autentikasi & profil dasar (`site/login`, `site/logout`, `site/error`, `site/profile`, `site/global-search`).
 *
 * Upaya akses ke controller/modul lain (santri, guru, keuangan, user, chat, dll.)
 * otomatis diblokir dan diarahkan kembali ke Dashboard VIP.
 */
class PengasuhAccessFilter extends ActionFilter
{
    public function beforeAction($action)
    {
        if (Yii::$app->user->isGuest) {
            return parent::beforeAction($action);
        }

        $user = Yii::$app->user->identity;
        $role = strtolower(trim((string)($user->role ?? '')));

        if ($role === 'pengasuh') {
            $controllerId = $action->controller->id;
            $actionId = $action->id;

            // 1. Asisten AI (semua aksi: index, chat, approve, reject, audit-logs, clear-history, quick-prompt, stats)
            if ($controllerId === 'ai-assistant') {
                return parent::beforeAction($action);
            }

            // 2. Monitor Kehadiran Live (hanya baca/monitoring, bukan ubah/hapus sesi)
            if ($controllerId === 'sesi-absensi' && in_array($actionId, ['monitoring-guru', 'view', 'detail-kegiatan'], true)) {
                return parent::beforeAction($action);
            }

            // 3. Dashboard VIP & aksi autentikasi/profil dasar di SiteController
            if ($controllerId === 'site' && in_array($actionId, ['pengasuh', 'login', 'logout', 'error', 'profile', 'global-search'], true)) {
                return parent::beforeAction($action);
            }

            // 4. Jika membuka beranda default (/site/index), arahkan mulus ke Dashboard VIP
            if ($controllerId === 'site' && $actionId === 'index') {
                Yii::$app->response->redirect(['/site/pengasuh'])->send();
                return false;
            }

            // 5. Blokir semua controller/halaman lain!
            if (Yii::$app->request->isAjax || Yii::$app->request->getIsPost()) {
                throw new ForbiddenHttpException('Akses Dibatasi: Akun Pengasuh hanya memiliki akses ke Dashboard VIP, Monitor Kehadiran Live, dan Asisten AI.');
            }

            Yii::$app->session->setFlash('warning', 'Akses Dibatasi: Akun Pengasuh khusus untuk Dashboard VIP, Monitor Kehadiran Live, dan Asisten AI.');
            Yii::$app->response->redirect(['/site/pengasuh'])->send();
            return false;
        }

        return parent::beforeAction($action);
    }
}
