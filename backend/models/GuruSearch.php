<?php

namespace backend\models;

use Yii;
use yii\base\Model;
use yii\data\ActiveDataProvider;
use common\models\Guru;
use common\models\GuruUnit;
use common\models\User;

class GuruSearch extends Guru
{
    public function rules()
    {
        return [
            [['id', 'unit_id', 'status_aktif', 'created_at', 'updated_at'], 'integer'],
            [['nip', 'nama_lengkap', 'jenis_kelamin', 'pendidikan_terakhir', 'no_telepon'], 'safe'],
        ];
    }

    public function scenarios()
    {
        return Model::scenarios();
    }

    public function search($params)
    {
        $query = Guru::find();

        // ISOLASI ROLE & UNIT WAJIB DITERAPKAN SEBELUM load()/validate()
        $user = (Yii::$app->has('user') && !Yii::$app->user->isGuest) ? Yii::$app->user->identity : null;
        if (!$user instanceof User) {
            $query->where('0=1');
            return new ActiveDataProvider(['query' => $query]);
        }

        $isSuperadmin = $user->isSuperAdmin() || $user->isPengasuh();
        $userUnitId = $user->getMappedUnitId();

        if (!$isSuperadmin) {
            if ($userUnitId !== null && $userUnitId > 0) {
                $guruTitipanIds = GuruUnit::find()->select('guru_id')->where(['unit_id' => $userUnitId])->column();
                $query->andWhere([
                    'or',
                    ['guru.unit_id' => $userUnitId],
                    ['in', 'guru.id', $guruTitipanIds ?: [-1]],
                ]);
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

        // Filter status aktif
        $query->andFilterWhere([
            'guru.id' => $this->id,
            'guru.status_aktif' => $this->status_aktif,
        ]);

        // Filter unit untuk Superadmin
        if ($isSuperadmin && $this->unit_id) {
            $guruTitipanIdsFilter = GuruUnit::find()->select('guru_id')->where(['unit_id' => $this->unit_id])->column();
            $query->andWhere([
                'or',
                ['guru.unit_id' => $this->unit_id],
                ['in', 'guru.id', $guruTitipanIdsFilter ?: [-1]],
            ]);
        }

        // Filter pencarian teks (case-insensitive PostgreSQL)
        $query->andFilterWhere(['ilike', 'guru.nip', $this->nip])
            ->andFilterWhere(['ilike', 'guru.nama_lengkap', $this->nama_lengkap])
            ->andFilterWhere(['ilike', 'guru.jenis_kelamin', $this->jenis_kelamin])
            ->andFilterWhere(['ilike', 'guru.pendidikan_terakhir', $this->pendidikan_terakhir])
            ->andFilterWhere(['ilike', 'guru.no_telepon', $this->no_telepon]);

        return $dataProvider;
    }
}