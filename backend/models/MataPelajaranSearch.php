<?php

namespace backend\models;

use Yii;
use yii\base\Model;
use yii\data\ActiveDataProvider;
use common\models\MataPelajaran;
use common\models\User;

/**
 * MataPelajaranSearch represents the model behind the search form of `common\models\MataPelajaran`.
 */
class MataPelajaranSearch extends MataPelajaran
{
    public function rules()
    {
        return [
            [['id', 'unit_id', 'status_aktif', 'created_at', 'updated_at'], 'integer'],
            [['kode_mapel', 'nama_mapel', 'kelompok'], 'safe'],
        ];
    }

    public function scenarios()
    {
        return Model::scenarios();
    }

    public function search($params)
    {
        $query = MataPelajaran::find();

        // ISOLASI ROLE & UNIT WAJIB SEBELUM load()/validate()
        $user = (Yii::$app->has('user') && !Yii::$app->user->isGuest) ? Yii::$app->user->identity : null;
        if (!$user instanceof User) {
            $query->where('0=1');
            return new ActiveDataProvider(['query' => $query]);
        }

        $isSuperadmin = $user->isSuperAdmin() || $user->isPengasuh();
        $userUnitId = $user->getMappedUnitId();
        if (!$isSuperadmin) {
            if ($userUnitId !== null && $userUnitId > 0) {
                $query->andWhere(['mata_pelajaran.unit_id' => $userUnitId]);
            } elseif ($userUnitId !== null) {
                $query->where('0=1');
            }
        }

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'sort' => ['defaultOrder' => ['id' => SORT_DESC]],
        ]);

        $this->load($params);
        if (!$this->validate()) {
            $query->where('0=1');
            return $dataProvider;
        }

        $query->andFilterWhere([
            'mata_pelajaran.id' => $this->id,
            'mata_pelajaran.status_aktif' => $this->status_aktif,
        ]);

        if ($isSuperadmin) {
            $query->andFilterWhere(['mata_pelajaran.unit_id' => $this->unit_id]);
        }

        $query->andFilterWhere(['ilike', 'mata_pelajaran.kode_mapel', $this->kode_mapel])
            ->andFilterWhere(['ilike', 'mata_pelajaran.nama_mapel', $this->nama_mapel])
            ->andFilterWhere(['ilike', 'mata_pelajaran.kelompok', $this->kelompok]);

        return $dataProvider;
    }
}