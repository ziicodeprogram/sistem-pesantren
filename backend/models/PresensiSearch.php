<?php

namespace backend\models;

use Yii;
use yii\base\Model;
use yii\data\ActiveDataProvider;
use common\models\Presensi;
use common\models\User;

class PresensiSearch extends Presensi
{
    public function rules()
    {
        return [
            [['id', 'sesi_id', 'santri_id', 'created_at', 'updated_at'], 'integer'],
            [['waktu_scan', 'status_kehadiran', 'keterangan'], 'safe'],
        ];
    }

    public function scenarios()
    {
        return Model::scenarios();
    }

    public function search($params)
    {
        $query = Presensi::find()->joinWith(['sesi', 'santri']);

        // ISOLASI ROLE & UNIT WAJIB SEBELUM load()/validate()
        $user = (Yii::$app->has('user') && !Yii::$app->user->isGuest) ? Yii::$app->user->identity : null;
        if (!$user instanceof User) {
            $query->where('0=1');
            return new ActiveDataProvider(['query' => $query]);
        }

        if (!$user->isSuperAdmin() && !$user->isPengasuh()) {
            $userUnitId = $user->getMappedUnitId();
            if ($userUnitId !== null && $userUnitId > 0) {
                $query->andWhere(['sesi_absensi.unit_id' => $userUnitId]);
            } else {
                $query->where('0=1');
            }
        }

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'sort' => [
                'defaultOrder' => ['waktu_scan' => SORT_DESC],
                'attributes' => [
                    'id' => ['asc' => ['presensi.id' => SORT_ASC], 'desc' => ['presensi.id' => SORT_DESC]],
                    'sesi_id' => ['asc' => ['presensi.sesi_id' => SORT_ASC], 'desc' => ['presensi.sesi_id' => SORT_DESC]],
                    'santri_id' => ['asc' => ['presensi.santri_id' => SORT_ASC], 'desc' => ['presensi.santri_id' => SORT_DESC]],
                    'waktu_scan' => ['asc' => ['presensi.waktu_scan' => SORT_ASC], 'desc' => ['presensi.waktu_scan' => SORT_DESC]],
                    'status_kehadiran' => ['asc' => ['presensi.status_kehadiran' => SORT_ASC], 'desc' => ['presensi.status_kehadiran' => SORT_DESC]],
                ],
            ],
        ]);

        $this->load($params);

        if (!$this->validate()) {
            $query->where('0=1');
            return $dataProvider;
        }

        $query->andFilterWhere([
            'presensi.id' => $this->id,
            'presensi.sesi_id' => $this->sesi_id,
            'presensi.santri_id' => $this->santri_id,
            'presensi.waktu_scan' => $this->waktu_scan,
        ]);

        $query->andFilterWhere(['ilike', 'presensi.status_kehadiran', $this->status_kehadiran])
            ->andFilterWhere(['ilike', 'presensi.keterangan', $this->keterangan]);

        return $dataProvider;
    }
}