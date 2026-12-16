<?php

namespace backend\models;

use yii\base\Model;
use yii\data\ActiveDataProvider;
use common\models\Kamar;

class KamarSearch extends Kamar
{
    public $q;
    public $status_ketersediaan;

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id', 'kapasitas', 'status_aktif'], 'integer'],
            [['nama_kamar', 'gedung_komplek', 'jenis_kelamin', 'wali_kamar', 'lantai', 'q', 'status_ketersediaan'], 'safe'],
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
     * @return ActiveDataProvider
     */
    public function search($params)
    {
        $query = Kamar::find();

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'sort' => [
                'defaultOrder' => [
                    'gedung_komplek' => SORT_ASC,
                    'nama_kamar' => SORT_ASC,
                ],
            ],
            'pagination' => [
                'pageSize' => 30,
            ],
        ]);

        $this->load($params);

        if (!$this->validate()) {
            return $dataProvider;
        }

        $query->andFilterWhere([
            'id' => $this->id,
            'status_aktif' => $this->status_aktif,
            'jenis_kelamin' => $this->jenis_kelamin,
        ]);

        if (!empty($this->gedung_komplek)) {
            $query->andFilterWhere(['ilike', 'gedung_komplek', $this->gedung_komplek]);
        }

        if (!empty($this->q)) {
            $query->andWhere(['or',
                ['ilike', 'nama_kamar', $this->q],
                ['ilike', 'gedung_komplek', $this->q],
                ['ilike', 'wali_kamar', $this->q],
                ['ilike', 'keterangan', $this->q],
            ]);
        }

        if (!empty($this->status_ketersediaan)) {
            $subCount = "(SELECT COUNT(*) FROM santri s WHERE s.status_aktif = 1 AND (s.kamar_id = kamar.id OR (s.kamar_id IS NULL AND s.kamar = kamar.nama_kamar AND s.komplek = kamar.gedung_komplek)))";
            if ($this->status_ketersediaan === 'tersedia' || $this->status_ketersediaan === 'kosong') {
                $query->andWhere(new \yii\db\Expression("{$subCount} < kamar.kapasitas"));
            } elseif ($this->status_ketersediaan === 'penuh') {
                $query->andWhere(new \yii\db\Expression("{$subCount} >= kamar.kapasitas"));
            }
        }

        return $dataProvider;
    }
}
