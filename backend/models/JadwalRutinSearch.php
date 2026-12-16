<?php

namespace backend\models;

use yii\base\Model;
use yii\data\ActiveDataProvider;
use common\models\JadwalRutin;

/**
 * JadwalRutinSearch represents the model behind the search form of `common\models\JadwalRutin`.
 */
class JadwalRutinSearch extends JadwalRutin
{
    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id', 'status_aktif'], 'integer'],
            [['nama_kegiatan', 'kategori', 'komplek_target', 'jam_mulai', 'jam_selesai'], 'safe'],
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
        $query = JadwalRutin::find();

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
            'jam_mulai' => $this->jam_mulai,
            'jam_selesai' => $this->jam_selesai,
            'status_aktif' => $this->status_aktif,
        ]);

        $query->andFilterWhere(['ilike', 'nama_kegiatan', $this->nama_kegiatan])
            ->andFilterWhere(['ilike', 'kategori', $this->kategori])
            ->andFilterWhere(['ilike', 'komplek_target', $this->komplek_target]);

        return $dataProvider;
    }
}
