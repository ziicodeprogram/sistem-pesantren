<?php

namespace backend\models;

use yii\base\Model;
use yii\data\ActiveDataProvider;
use common\models\PenjengukanSantri;

/**
 * PenjengukanSantriSearch represents the model behind the search form of `common\models\PenjengukanSantri`.
 */
class PenjengukanSantriSearch extends PenjengukanSantri
{
    public $q;
    public $filter_tab;
    public $tanggal_mulai;
    public $tanggal_selesai;

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id', 'santri_id', 'jumlah_pengunjung', 'petugas_id'], 'integer'],
            [['nomor_kunjungan', 'nama_penjenguk', 'hubungan', 'no_hp', 'waktu_masuk', 'waktu_keluar', 'keperluan', 'status', 'q', 'filter_tab', 'tanggal_mulai', 'tanggal_selesai'], 'safe'],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function scenarios()
    {
        return Model::scenarios();
    }

    /**
     * Creates data provider instance with search query applied
     *
     * @param array $params
     *
     * @return ActiveDataProvider
     */
    public function search($params)
    {
        $query = PenjengukanSantri::find()->joinWith(['santri']);

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => [
                'pageSize' => 20,
            ],
            'sort' => [
                'defaultOrder' => [
                    'waktu_masuk' => SORT_DESC,
                    'id' => SORT_DESC,
                ],
            ],
        ]);

        $this->load($params);

        if (!$this->validate()) {
            return $dataProvider;
        }

        // Filter tab status
        if ($this->filter_tab === 'hari_ini') {
            $query->andWhere(['>=', 'penjengukan_santri.waktu_masuk', date('Y-m-d 00:00:00')])
                  ->andWhere(['<=', 'penjengukan_santri.waktu_masuk', date('Y-m-d 23:59:59')]);
        } elseif ($this->filter_tab === 'sedang_menjenguk') {
            $query->andWhere(['penjengukan_santri.status' => PenjengukanSantri::STATUS_SEDANG_MENJENGUK]);
        } elseif ($this->filter_tab === 'selesai') {
            $query->andWhere(['penjengukan_santri.status' => PenjengukanSantri::STATUS_SELESAI]);
        }

        // Filter tanggal range
        if (!empty($this->tanggal_mulai)) {
            $query->andWhere(['>=', 'penjengukan_santri.waktu_masuk', $this->tanggal_mulai . ' 00:00:00']);
        }
        if (!empty($this->tanggal_selesai)) {
            $query->andWhere(['<=', 'penjengukan_santri.waktu_masuk', $this->tanggal_selesai . ' 23:59:59']);
        }

        // Filter status & hubungan
        $query->andFilterWhere(['penjengukan_santri.status' => $this->status])
              ->andFilterWhere(['penjengukan_santri.hubungan' => $this->hubungan]);

        // General search keyword
        if (!empty($this->q)) {
            $query->andWhere([
                'or',
                ['ilike', 'santri.nama_lengkap', $this->q],
                ['ilike', 'santri.nis', $this->q],
                ['ilike', 'penjengukan_santri.nomor_kunjungan', $this->q],
                ['ilike', 'penjengukan_santri.nama_penjenguk', $this->q],
                ['ilike', 'penjengukan_santri.no_hp', $this->q],
                ['ilike', 'penjengukan_santri.keperluan', $this->q],
            ]);
        }

        return $dataProvider;
    }
}
