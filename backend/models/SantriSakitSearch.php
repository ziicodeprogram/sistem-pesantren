<?php

namespace backend\models;

use yii\base\Model;
use yii\data\ActiveDataProvider;
use common\models\SantriSakit;

/**
 * SantriSakitSearch represents the search model for `common\models\SantriSakit`.
 */
class SantriSakitSearch extends SantriSakit
{
    public $q;
    public $filter_tab;

    public function rules()
    {
        return [
            [['id', 'santri_id', 'petugas_id'], 'integer'],
            [['tanggal_mulai', 'tanggal_selesai', 'status', 'keluhan', 'diagnosa', 'q', 'filter_tab'], 'safe'],
        ];
    }

    public function scenarios()
    {
        return Model::scenarios();
    }

    public function search($params)
    {
        $query = SantriSakit::find()->joinWith(['santri s', 'petugas p']);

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

        // Filter Tabs
        if ($this->filter_tab === 'sedang_sakit' || (empty($this->filter_tab) && !isset($params['SantriSakitSearch']['filter_tab']) && empty($this->q) && empty($this->status))) {
            $query->andWhere(['!=', 'santri_sakit.status', SantriSakit::STATUS_SEMBUH])
                  ->andWhere([
                      'or',
                      ['santri_sakit.tanggal_selesai' => null],
                      ['>=', 'santri_sakit.tanggal_selesai', $today]
                  ]);
        } elseif ($this->filter_tab === 'asrama') {
            $query->andWhere(['santri_sakit.status' => SantriSakit::STATUS_ASRAMA]);
        } elseif ($this->filter_tab === 'uks_rs') {
            $query->andWhere(['in', 'santri_sakit.status', [SantriSakit::STATUS_UKS, SantriSakit::STATUS_RS]]);
        } elseif ($this->filter_tab === 'sembuh') {
            $query->andWhere(['santri_sakit.status' => SantriSakit::STATUS_SEMBUH]);
        }

        $query->andFilterWhere([
            'santri_sakit.id' => $this->id,
            'santri_sakit.santri_id' => $this->santri_id,
            'santri_sakit.petugas_id' => $this->petugas_id,
            'santri_sakit.tanggal_mulai' => $this->tanggal_mulai,
        ]);

        $query->andFilterWhere(['santri_sakit.status' => $this->status]);

        if (!empty($this->q)) {
            $query->andWhere(['or',
                ['ilike', 's.nama_lengkap', $this->q],
                ['ilike', 's.nis', $this->q],
                ['ilike', 's.komplek', $this->q],
                ['ilike', 'santri_sakit.keluhan', $this->q],
                ['ilike', 'santri_sakit.diagnosa', $this->q],
                ['ilike', 'santri_sakit.obat_tindakan', $this->q],
            ]);
        }

        return $dataProvider;
    }
}
