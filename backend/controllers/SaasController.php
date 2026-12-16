<?php

namespace backend\controllers;

use Yii;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\helpers\Html;
use common\components\SecurityHelper;
use common\models\saas\SaasTenant;
use common\models\saas\SaasPlan;
use common\models\saas\SaasSubscription;
use common\models\saas\SaasDomain;
use common\models\saas\SaasAuditLog;

/**
 * SaasController - Kontrol Panel Pusat Super Admin Platform Cendekia SaaS
 */
class SaasController extends Controller
{
    public $layout = 'saas-platform';

    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'user' => 'saasAdmin', // Terisolasi total: Hanya Super Admin SaaS yang terautentikasi di saas_admin
                'rules' => [
                    [
                        'allow' => true,
                        'roles' => ['@'],
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'suspend-tenant' => ['post'],
                    'activate-tenant' => ['post'],
                    'retry-provision' => ['post'],
                    'update-tenant-template' => ['post'],
                    'update-custom-features' => ['post'],
                    'reset-landing-config' => ['post'],
                ],
            ],
        ];
    }

    /**
     * Dashboard Utama Super Admin SaaS Cendekia
     */
    public function actionIndex()
    {
        $totalTenants = (int)SaasTenant::find()->count();
        $activeTenants = (int)SaasTenant::find()->where(['status' => SaasTenant::STATUS_ACTIVE])->count();
        $suspendedTenants = (int)SaasTenant::find()->where(['status' => SaasTenant::STATUS_SUSPENDED])->count();
        $provisioningTenants = (int)SaasTenant::find()->where(['status' => SaasTenant::STATUS_PROVISIONING])->count();

        $plans = SaasPlan::find()->orderBy(['sort_order' => SORT_ASC])->all();
        $recentTenants = SaasTenant::find()->with(['plan'])->orderBy(['id' => SORT_DESC])->limit(5)->all();
        $recentLogs = SaasAuditLog::find()->orderBy(['id' => SORT_DESC])->limit(10)->all();

        // Hitung estimasi MRR (Monthly Recurring Revenue)
        $mrr = (float)SaasSubscription::find()
            ->where(['status' => SaasSubscription::STATUS_ACTIVE])
            ->sum('amount');

        return $this->render('index', [
            'totalTenants' => $totalTenants,
            'activeTenants' => $activeTenants,
            'suspendedTenants' => $suspendedTenants,
            'provisioningTenants' => $provisioningTenants,
            'plans' => $plans,
            'recentTenants' => $recentTenants,
            'recentLogs' => $recentLogs,
            'mrr' => $mrr,
        ]);
    }

    /**
     * Daftar Seluruh Tenant
     */
    public function actionTenants($status = null)
    {
        $query = SaasTenant::find()->with(['plan']);
        if (!empty($status)) {
            $query->andWhere(['status' => $status]);
        }
        $tenants = $query->orderBy(['id' => SORT_DESC])->all();

        return $this->render('tenants', [
            'tenants' => $tenants,
            'currentFilter' => $status,
        ]);
    }

    /**
     * Detail Profil Tenant & Metrik Data
     */
    public function actionViewTenant($id)
    {
        $tenant = $this->findTenant($id);
        
        // Cek konektivitas database tenant & hitung record aktual
        $dbStatus = 'offline';
        $stats = ['units' => 0, 'students' => 0, 'users' => 0, 'teachers' => 0];
        try {
            $conn = $tenant->createDbConnection();
            $conn->open();
            $dbStatus = 'online';
            $stats['units'] = (int)$conn->createCommand("SELECT count(*) FROM unit_pendidikan")->queryScalar();
            $stats['students'] = (int)$conn->createCommand("SELECT count(*) FROM santri WHERE status_aktif = 1")->queryScalar();
            $stats['users'] = (int)$conn->createCommand("SELECT count(*) FROM \"user\" WHERE status = 10")->queryScalar();
            $stats['teachers'] = (int)$conn->createCommand("SELECT count(*) FROM guru WHERE status_aktif = 1")->queryScalar();
            $conn->close();
        } catch (\Throwable $e) {
            Yii::error('Gagal konek DB tenant #' . $tenant->id . ': ' . $e->getMessage(), __METHOD__);
            $dbStatus = 'error';
        }

        $subscriptions = $tenant->getSubscriptions()->orderBy(['id' => SORT_DESC])->all();
        $domains = $tenant->getDomains()->all();

        return $this->render('view-tenant', [
            'tenant' => $tenant,
            'dbStatus' => $dbStatus,
            'stats' => $stats,
            'subscriptions' => $subscriptions,
            'domains' => $domains,
        ]);
    }

    /**
     * Form Pembuatan Tenant Baru secara Manual
     */
    public function actionCreateTenant()
    {
        $plans = SaasPlan::find()->where(['is_active' => true])->orderBy(['sort_order' => SORT_ASC])->all();

        if (Yii::$app->request->isPost) {
            $post = Yii::$app->request->post();
            $provisioner = Yii::$app->tenantProvisioner ?? new \common\components\tenant\TenantProvisioner();
            $result = $provisioner->provision($post);

            if ($result['success']) {
                Yii::$app->session->setFlash('success', "Tenant '" . Html::encode($result['tenant']->name) . "' berhasil dibuat dan database telah aktif!");
                return $this->redirect(['view-tenant', 'id' => $result['tenant']->id]);
            } else {
                Yii::error('Gagal membuat tenant: ' . ($result['error'] ?? ''), __METHOD__);
                Yii::$app->session->setFlash('error', 'Gagal membuat tenant: ' . Html::encode($result['error'] ?? 'Terjadi kesalahan sistem.'));
            }
        }

        return $this->render('create-tenant', [
            'plans' => $plans,
        ]);
    }

    /**
     * Menangguhkan Tenant (Suspend)
     */
    public function actionSuspendTenant($id)
    {
        $tenant = $this->findTenant($id);
        $reason = Yii::$app->request->post('reason', 'Penangguhan oleh Super Administrator.');
        
        $tenant->status = SaasTenant::STATUS_SUSPENDED;
        $tenant->suspended_at = date('Y-m-d H:i:s');
        $tenant->suspension_reason = $reason;
        $tenant->save(false);

        SaasAuditLog::log('TENANT_SUSPENDED', "Tenant '{$tenant->name}' ditangguhkan. Alasan: {$reason}", $tenant->id);
        Yii::$app->session->setFlash('warning', "Tenant '" . Html::encode($tenant->name) . "' berhasil ditangguhkan.");

        return $this->redirect(['view-tenant', 'id' => $tenant->id]);
    }

    /**
     * Mengaktifkan kembali Tenant (Activate)
     */
    public function actionActivateTenant($id)
    {
        $tenant = $this->findTenant($id);
        $tenant->status = SaasTenant::STATUS_ACTIVE;
        $tenant->suspended_at = null;
        $tenant->suspension_reason = null;
        $tenant->save(false);

        SaasAuditLog::log('TENANT_ACTIVATED', "Tenant '{$tenant->name}' diaktifkan kembali.", $tenant->id);
        Yii::$app->session->setFlash('success', "Tenant '" . Html::encode($tenant->name) . "' berhasil diaktifkan kembali.");

        return $this->redirect(['view-tenant', 'id' => $tenant->id]);
    }

    /**
     * Update Fitur Khusus Tenant (Feature Flags)
     */
    public function actionUpdateCustomFeatures($id)
    {
        $tenant = $this->findTenant($id);
        SaasTenant::ensureSchema();

        if (Yii::$app->request->isPost) {
            $selectedFeatures = Yii::$app->request->post('features', []);
            $available = SaasTenant::getAvailableCustomFeatures();

            $featuresData = [];
            foreach ($available as $key => $info) {
                $featuresData[$key] = isset($selectedFeatures[$key]) && !empty($selectedFeatures[$key]);
            }

            $tenant->custom_features = json_encode($featuresData, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
            if ($tenant->save(false)) {
                SaasAuditLog::record(
                    SaasAuditLog::ACTION_TENANT_UPDATE,
                    "Fitur khusus untuk '{$tenant->name}' berhasil diperbarui.",
                    $tenant->id
                );
                Yii::$app->session->setFlash('success', "Fitur khusus untuk tenant <b>" . Html::encode($tenant->name) . "</b> berhasil diperbarui.");
            } else {
                Yii::$app->session->setFlash('error', "Gagal memperbarui fitur khusus tenant.");
            }
        }

        return $this->redirect(['view-tenant', 'id' => $tenant->id]);
    }

    /**
     * Kelola Paket & Harga (Plans Management)
     */
    public function actionPlans()
    {
        $plans = SaasPlan::find()->orderBy(['sort_order' => SORT_ASC])->all();
        return $this->render('plans', [
            'plans' => $plans,
        ]);
    }

    /**
     * Update Paket & Limit
     */
    public function actionUpdatePlan($id)
    {
        $plan = SaasPlan::findOne($id);
        if (!$plan) {
            throw new NotFoundHttpException('Paket tidak ditemukan.');
        }

        if ($plan->load(Yii::$app->request->post())) {
            // Ambil array features jika dikirim dari checkbox
            $featuresInput = Yii::$app->request->post('features_array', []);
            if (is_array($featuresInput)) {
                $plan->features = json_encode(array_values($featuresInput));
            }
            if ($plan->save()) {
                SaasAuditLog::log('PLAN_UPDATED', "Paket '{$plan->name}' diperbarui.", null, [
                    'price_monthly' => $plan->price_monthly,
                    'max_units' => $plan->max_units,
                    'max_students' => $plan->max_students,
                ]);
                Yii::$app->session->setFlash('success', "Paket '" . Html::encode($plan->name) . "' berhasil diperbarui.");
                return $this->redirect(['plans']);
            }
        }

        return $this->render('update-plan', [
            'plan' => $plan,
        ]);
    }

    /**
     * Manajemen Domain & Subdomain
     */
    public function actionDomains()
    {
        $domains = SaasDomain::find()->with(['tenant'])->orderBy(['id' => SORT_DESC])->all();
        return $this->render('domains', [
            'domains' => $domains,
        ]);
    }

    /**
     * Health Check & Status Server / Database Platform
     */
    public function actionHealth()
    {
        $tenants = SaasTenant::find()->all();
        $healthResults = [];

        foreach ($tenants as $t) {
            $item = [
                'tenant' => $t,
                'status' => 'OK',
                'latency_ms' => 0,
                'tables' => 0,
                'tables_count' => 0,
                'error' => null,
                'message' => 'Koneksi normal (OK)',
            ];

            $start = microtime(true);
            try {
                $conn = $t->createDbConnection();
                $conn->open();
                $tableCount = count($conn->schema->getTableNames());
                $item['tables'] = $tableCount;
                $item['tables_count'] = $tableCount;
                $item['message'] = $tableCount . ' tabel aktif';
                $conn->close();
                $item['latency_ms'] = round((microtime(true) - $start) * 1000, 2);
            } catch (\Throwable $e) {
                Yii::error('Health check gagal untuk tenant #' . $t->id . ': ' . $e->getMessage(), __METHOD__);
                $item['status'] = 'FAIL';
                $item['error'] = 'Koneksi database gagal';
                $item['message'] = 'Koneksi database gagal (periksa log server)';
            }
            $healthResults[] = $item;
        }

        // Cek status tool pg_dump untuk backup melalui environment/config (tanpa hardcode OS)
        $pgDumpBin = getenv('PG_DUMP_BIN') ?: (Yii::$app->params['pg_dump_bin'] ?? 'pg_dump');
        $pgDumpExists = is_file($pgDumpBin)
            || is_file('C:\\Program Files\\PostgreSQL\\18\\bin\\pg_dump.exe')
            || is_file('/usr/bin/pg_dump');
        $backupDir = Yii::getAlias('@common/../backups');
        $latestBackup = null;
        if (is_dir($backupDir)) {
            $files = glob($backupDir . '/*.sql');
            if (!empty($files)) {
                rsort($files);
                $latestBackup = [
                    'file' => basename($files[0]),
                    'size_mb' => round(filesize($files[0]) / (1024 * 1024), 2),
                    'date' => date('Y-m-d H:i:s', filemtime($files[0])),
                ];
            }
        }

        return $this->render('health', [
            'healthResults' => $healthResults,
            'pgDumpExists' => $pgDumpExists,
            'latestBackup' => $latestBackup,
        ]);
    }

    /**
     * Log Audit Administrator Platform
     */
    public function actionAuditLogs()
    {
        $logs = SaasAuditLog::find()->with(['admin', 'tenant'])->orderBy(['id' => SORT_DESC])->limit(100)->all();
        return $this->render('audit-logs', [
            'logs' => $logs,
        ]);
    }

    /**
     * Direktori Portal Sekolah & Shortcut Cepat Akses Landing Page / Backend Tenant
     */
    public function actionPortals()
    {
        $category = Yii::$app->request->get('category');
        $search = Yii::$app->request->get('q');

        $query = SaasTenant::find()->with(['plan']);

        if (!empty($category)) {
            $query->joinWith('plan')->andWhere(['saas_plan.category' => $category]);
        }

        if (!empty($search)) {
            $query->andWhere([
                'or',
                ['ilike', 'saas_tenant.name', $search],
                ['ilike', 'saas_tenant.code', $search],
                ['ilike', 'saas_tenant.subdomain', $search],
                ['ilike', 'saas_tenant.custom_domain', $search],
            ]);
        }

        $tenants = $query->orderBy(['id' => SORT_ASC])->all();

        $totalTenants = SaasTenant::find()->count();
        $activeTenants = SaasTenant::find()->where(['status' => SaasTenant::STATUS_ACTIVE])->count();

        return $this->render('portals', [
            'tenants' => $tenants,
            'totalTenants' => $totalTenants,
            'activeTenants' => $activeTenants,
            'category' => $category,
            'search' => $search,
        ]);
    }

    /**
     * Ubah Template Desain Landing Page untuk Tenant Tertentu
     */
    public function actionUpdateTenantTemplate($id)
    {
        $tenant = $this->findTenant($id);
        $template = Yii::$app->request->post('landing_template');

        if (in_array($template, [SaasTenant::TEMPLATE_PESANTREN, SaasTenant::TEMPLATE_MODERN_SCHOOL, SaasTenant::TEMPLATE_CORPORATE_ACADEMIC])) {
            $tenant->landing_template = $template;
            if ($tenant->save(false)) {
                SaasAuditLog::record(
                    SaasAuditLog::ACTION_TENANT_UPDATE,
                    "Mengubah template landing page tenant [{$tenant->code}] menjadi {$template}",
                    $tenant->id
                );
                Yii::$app->session->setFlash('success', "Template landing page untuk " . Html::encode($tenant->name) . " berhasil diperbarui menjadi: " . Html::encode(SaasTenant::getTemplateList()[$template] ?? $template));
            }
        }

        return $this->redirect(SecurityHelper::safeRedirectBack(['saas/portals']));
    }

    /**
     * Konfigurasi Kustom Konten Landing Page untuk Tenant Tertentu
     */
    public function actionLandingConfig($id)
    {
        $tenant = $this->findTenant($id);
        $config = $tenant->getLandingConfigData();

        if (Yii::$app->request->isPost) {
            $postData = Yii::$app->request->post('Config', []);
            if (!empty($postData) && is_array($postData)) {
                $tenant->setLandingConfigData($postData);
                if ($tenant->save(false)) {
                    SaasAuditLog::record(
                        SaasAuditLog::ACTION_TENANT_UPDATE,
                        "Mengubah konfigurasi konten landing page tenant [{$tenant->code}]",
                        $tenant->id
                    );
                    Yii::$app->session->setFlash('success', "Konfigurasi konten landing page untuk " . Html::encode($tenant->name) . " berhasil disimpan.");
                    return $this->redirect(['landing-config', 'id' => $tenant->id]);
                }
            }
        }

        return $this->render('landing-config', [
            'tenant' => $tenant,
            'config' => $config,
        ]);
    }

    /**
     * Reset konfigurasi landing page ke default template
     */
    public function actionResetLandingConfig($id)
    {
        $tenant = $this->findTenant($id);
        $tenant->landing_config = null;
        if ($tenant->save(false)) {
            SaasAuditLog::record(
                SaasAuditLog::ACTION_TENANT_UPDATE,
                "Mereset konfigurasi konten landing page tenant [{$tenant->code}] ke default",
                $tenant->id
            );
            Yii::$app->session->setFlash('success', "Konfigurasi konten landing page untuk " . Html::encode($tenant->name) . " berhasil direset ke standar template.");
        }
        return $this->redirect(['landing-config', 'id' => $tenant->id]);
    }

    /**
     * Helper pencarian tenant
     *
     * @param int $id
     * @return SaasTenant
     * @throws NotFoundHttpException
     */
    protected function findTenant($id)
    {
        $tenant = SaasTenant::findOne($id);
        if (!$tenant) {
            throw new NotFoundHttpException('Tenant tidak ditemukan.');
        }
        return $tenant;
    }
}
