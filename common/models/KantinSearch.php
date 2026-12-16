<?php

namespace common\models;

use yii\base\Model;
use yii\data\ActiveDataProvider;
use common\models\Kantin;

/**
 * KantinSearch represents the model behind the search form of `common\models\Kantin`.
 */
class KantinSearch extends Kantin
{
    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id', 'user_id', 'status_aktif'], 'integer'],
            [['nama_kantin', 'penanggung_jawab', 'nomor_hp', 'lokasi', 'keterangan'], 'safe'],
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
        $query = Kantin::find()->with(['user']);

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => [
                'pageSize' => 15,
            ],
            'sort' => [
                'defaultOrder' => [
                    'status_aktif' => SORT_DESC,
                    'id' => SORT_ASC,
                ],
            ],
        ]);

        $this->load($params);

        if (!$this->validate()) {
            return $dataProvider;
        }

        $query->andFilterWhere([
            'id' => $this->id,
            'user_id' => $this->user_id,
            'status_aktif' => $this->status_aktif,
        ]);

        $query->andFilterWhere(['ilike', 'nama_kantin', $this->nama_kantin])
            ->andFilterWhere(['ilike', 'penanggung_jawab', $this->penanggung_jawab])
            ->andFilterWhere(['ilike', 'nomor_hp', $this->nomor_hp])
            ->andFilterWhere(['ilike', 'lokasi', $this->lokasi]);

        return $dataProvider;
    }
}
