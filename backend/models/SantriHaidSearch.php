<?php

namespace backend\models;

use yii\base\Model;
use yii\data\ActiveDataProvider;
use common\models\SantriHaid;

/**
 * SantriHaidSearch represents the model behind the search form of `common\models\SantriHaid`.
 */
class SantriHaidSearch extends SantriHaid
{
    public $q;
    public $filter_tab;

    public function rules()
    {
        return [
            [['id', 'santri_id', 'petugas_id'], 'integer'],
            [['tanggal_mulai', 'tanggal_selesai', 'status', 'keterangan', 'q', 'filter_tab'], 'safe'],
        ];
    }

    public function scenarios()
    {
        return Model::scenarios();
    }

    public function search($params)
    {
        $query = SantriHaid::find()->joinWith(['santri s', 'petugas p']);

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'sort' => [
                'defaultOrder' => [
                    'id' => SORT_DESC,
                ],
            ],
            'pagination' => [
                'pageSize' => 20,
            ],
        ]);

        $this->load($params);

        if (!$this->validate()) {
            return $dataProvider;
        }

        $today = date('Y-m-d');

        // Filter tab status
        if ($this->filter_tab === 'aktif') {
            $query->andWhere(['santri_haid.status' => SantriHaid::STATUS_AKTIF])
                  ->andWhere(['<=', 'santri_haid.tanggal_mulai', $today])
                  ->andWhere(['>=', 'santri_haid.tanggal_selesai', $today]);
        } elseif ($this->filter_tab === 'selesai') {
            $query->andWhere([
                'or',
                ['santri_haid.status' => SantriHaid::STATUS_SELESAI],
                ['<', 'santri_haid.tanggal_selesai', $today]
            ]);
        }

        $query->andFilterWhere([
            'santri_haid.id' => $this->id,
            'santri_haid.santri_id' => $this->santri_id,
            'santri_haid.petugas_id' => $this->petugas_id,
        ]);

        $query->andFilterWhere(['santri_haid.status' => $this->status]);

        if (!empty($this->q)) {
            $query->andWhere(['or',
                ['ilike', 's.nama_lengkap', $this->q],
                ['ilike', 's.nis', $this->q],
                ['ilike', 's.komplek', $this->q],
                ['ilike', 'santri_haid.keterangan', $this->q],
            ]);
        }

        return $dataProvider;
    }
}
