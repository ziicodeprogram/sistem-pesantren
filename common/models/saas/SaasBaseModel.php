<?php

namespace common\models\saas;

use Yii;
use yii\db\ActiveRecord;

/**
 * SaasBaseModel - Kelas Induk untuk seluruh Model Central SaaS Platform Cendekia
 * 
 * Memastikan semua query SaaS (tenants, plans, subscriptions, domains, logs)
 * SELALU terarah ke Central SaaS Database, terlepas dari tenant mana yang aktif di Yii::$app->db.
 */
abstract class SaasBaseModel extends ActiveRecord
{
    /**
     * Mengembalikan koneksi database khusus Central SaaS
     *
     * @return \yii\db\Connection
     */
    public static function getDb()
    {
        if (Yii::$app->has('saasDb')) {
            return Yii::$app->get('saasDb');
        }
        if (Yii::$app->has('tenantManager')) {
            return Yii::$app->tenantManager->getCentralDb();
        }
        return parent::getDb();
    }
}
