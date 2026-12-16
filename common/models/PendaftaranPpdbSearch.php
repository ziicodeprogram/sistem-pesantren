<?php
namespace common\models;

use yii\base\Model;
use yii\data\ActiveDataProvider;
use common\models\PendaftaranPpdb;

class PendaftaranPpdbSearch extends PendaftaranPpdb
{
    public function rules()
    {
        return [
            [['id', 'pilihan_unit_id'], 'integer'],
            [['no_pendaftaran', 'nama_lengkap', 'asal_sekolah', 'kota_kabupaten', 'status_pendaftaran', 'no_hp_ortu'], 'safe'],
        ];
    }

    public function search($params)
    {
        $query = PendaftaranPpdb::find();

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'sort' => ['defaultOrder' => ['id' => SORT_DESC]],
            'pagination' => ['pageSize' => 15],
        ]);

        $this->load($params);

        if (!$this->validate()) { return $dataProvider; }

        // Filter pencarian
        $query->andFilterWhere([
            'pilihan_unit_id' => $this->pilihan_unit_id,
        ]);

        $query->andFilterWhere(['ilike', 'no_pendaftaran', $this->no_pendaftaran])
              ->andFilterWhere(['ilike', 'nama_lengkap', $this->nama_lengkap])
              ->andFilterWhere(['ilike', 'asal_sekolah', $this->asal_sekolah])
              ->andFilterWhere(['ilike', 'kota_kabupaten', $this->kota_kabupaten])
              ->andFilterWhere(['ilike', 'no_hp_ortu', $this->no_hp_ortu])
              ->andFilterWhere(['ilike', 'status_pendaftaran', $this->status_pendaftaran]);

        return $dataProvider;
    }
}