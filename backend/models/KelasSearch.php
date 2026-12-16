<?php

namespace backend\models;

use Yii;
use yii\base\Model;
use yii\data\ActiveDataProvider;
use common\models\Kelas;
use common\models\User;

/**
 * KelasSearch represents the model behind the search form of `common\models\Kelas`.
 */
class KelasSearch extends Kelas
{
    public function rules()
    {
        return [
            [['id', 'unit_id', 'tahun_akademik_id', 'guru_id', 'kapasitas', 'created_at', 'updated_at'], 'integer'],
            [['nama_kelas'], 'safe'],
        ];
    }

    public function scenarios()
    {
        return Model::scenarios();
    }

    public function search($params)
    {
        $query = Kelas::find();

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
                $query->andWhere(['kelas.unit_id' => $userUnitId]);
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
            'kelas.id' => $this->id,
            'kelas.tahun_akademik_id' => $this->tahun_akademik_id,
            'kelas.guru_id' => $this->guru_id,
            'kelas.kapasitas' => $this->kapasitas,
        ]);

        if ($isSuperadmin) {
            $query->andFilterWhere(['kelas.unit_id' => $this->unit_id]);
        }

        $query->andFilterWhere(['ilike', 'kelas.nama_kelas', $this->nama_kelas]);

        return $dataProvider;
    }
}