<?php

namespace backend\components;

use Yii;
use yii\base\ActionFilter;

/**
 * Filter keamanan khusus untuk memastikan akun role 'editor_web'
 * HANYA bisa mengakses controller 'pengaturan-frontend' serta action dasar di 'site'.
 * Upaya akses ke controller data lain (santri, user, keuangan, dll) akan otomatis dicegah.
 */
class EditorWebAccessFilter extends ActionFilter
{
    public function beforeAction($action)
    {
        if (Yii::$app->user->isGuest) {
            return parent::beforeAction($action);
        }

        $user = Yii::$app->user->identity;
        $role = strtolower(trim((string)($user->role ?? '')));

        if ($role === 'editor_web') {
            $controllerId = $action->controller->id;
            $actionId = $action->id;

            // Akses yang diperbolehkan secara sah:
            // 1. Controller pengaturan-frontend, pesan-pengaduan, chat (komunikasi website & staf)
            if (in_array($controllerId, ['pengaturan-frontend', 'pesan-pengaduan', 'chat'], true)) {
                return parent::beforeAction($action);
            }

            // 2. Controller site (hanya aksi login, logout, error, profile, global-search, dan index)
            if ($controllerId === 'site' && in_array($actionId, ['index', 'login', 'logout', 'error', 'profile', 'global-search'], true)) {
                return parent::beforeAction($action);
            }

            // Jika mencoba membuka halaman / controller lain:
            Yii::$app->session->setFlash('warning', 'Akses Dibatasi: Akun Editor Web hanya berhak mengakses & mengelola Tampilan Frontend.');
            Yii::$app->response->redirect(['/pengaturan-frontend/index'])->send();
            return false;
        }

        return parent::beforeAction($action);
    }
}
