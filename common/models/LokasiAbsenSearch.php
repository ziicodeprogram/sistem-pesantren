<?php

namespace common\models;

use yii\base\Model;
use yii\data\ActiveDataProvider;
use common\models\LokasiAbsen;

/**
 * LokasiAbsenSearch represents the model behind the search form of `common\models\LokasiAbsen`.
 */
class LokasiAbsenSearch extends LokasiAbsen
{
    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id', 'radius_meter'], 'integer'],
            [['nama_lokasi', 'latitude', 'longitude'], 'safe'],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function scenarios()
    {
        // bypass scenarios() implementation in the parent class
        return Model::scenarios();
    }

    /**
     * Creates data provider instance with search query applied
     *
     * @param array $params
     * @param string|null $formName Form name to be used into `->load()` method.
     *
     * @return ActiveDataProvider
     */
    public function search($params, $formName = null)
    {
        $query = LokasiAbsen::find();

        // add conditions that should always apply here

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
        ]);

        $this->load($params, $formName);

        if (!$this->validate()) {
            // uncomment the following line if you do not want to return any records when validation fails
            // $query->where('0=1');
            return $dataProvider;
        }

        // grid filtering conditions
        $query->andFilterWhere([
            'id' => $this->id,
            'radius_meter' => $this->radius_meter,
        ]);

        $query->andFilterWhere(['ilike', 'nama_lokasi', $this->nama_lokasi])
            ->andFilterWhere(['ilike', 'latitude', $this->latitude])
            ->andFilterWhere(['ilike', 'longitude', $this->longitude]);

        return $dataProvider;
    }
}
