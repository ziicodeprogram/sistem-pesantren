<?php

namespace backend\models;

use Yii;
use yii\base\Model;
use yii\data\ActiveDataProvider;
use common\models\Pengampu;
use common\models\User;

/**
 * PengampuSearch represents the model behind the search form of `common\models\Pengampu`.
 */
class PengampuSearch extends Pengampu
{
    public function rules()
    {
        return [
            [['id', 'unit_id', 'tahun_akademik_id', 'created_at', 'updated_at'], 'integer'],
            [['kelas_id', 'mata_pelajaran_id', 'guru_id', 'hari', 'waktu_mulai', 'waktu_selesai'], 'safe'],
        ];
    }

    public function scenarios()
    {
        return Model::scenarios();
    }

    public function search($params)
    {
        $query = Pengampu::find()->joinWith(['unit', 'kelas', 'mataPelajaran', 'guru']);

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
                $query->andWhere(['pengampu.unit_id' => $userUnitId]);
            } elseif ($user->isGuru() && !empty($user->guru_id)) {
                $query->andWhere(['pengampu.guru_id' => (int)$user->guru_id]);
            } else {
                $query->where('0=1');
            }
        }

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'sort' => [
                'defaultOrder' => ['id' => SORT_DESC],
                'attributes' => [
                    'id' => ['asc' => ['pengampu.id' => SORT_ASC], 'desc' => ['pengampu.id' => SORT_DESC]],
                    'unit_id' => ['asc' => ['pengampu.unit_id' => SORT_ASC], 'desc' => ['pengampu.unit_id' => SORT_DESC]],
                    'tahun_akademik_id' => ['asc' => ['pengampu.tahun_akademik_id' => SORT_ASC], 'desc' => ['pengampu.tahun_akademik_id' => SORT_DESC]],
                    'hari' => ['asc' => ['pengampu.hari' => SORT_ASC], 'desc' => ['pengampu.hari' => SORT_DESC]],
                    'waktu_mulai' => ['asc' => ['pengampu.waktu_mulai' => SORT_ASC], 'desc' => ['pengampu.waktu_mulai' => SORT_DESC]],
                    'created_at' => ['asc' => ['pengampu.created_at' => SORT_ASC], 'desc' => ['pengampu.created_at' => SORT_DESC]],
                ],
            ],
        ]);

        $this->load($params);

        if (!$this->validate()) {
            $query->where('0=1');
            return $dataProvider;
        }

        $query->andFilterWhere([
            'pengampu.id' => $this->id,
            'pengampu.tahun_akademik_id' => $this->tahun_akademik_id,
            'pengampu.waktu_mulai' => $this->waktu_mulai,
            'pengampu.waktu_selesai' => $this->waktu_selesai,
        ]);

        if ($isSuperadmin) {
            $query->andFilterWhere(['pengampu.unit_id' => $this->unit_id]);
        }

        // Pencarian Kelas (Mendukung ID integer maupun Teks Nama Kelas)
        if (!empty($this->kelas_id)) {
            if (is_numeric($this->kelas_id)) {
                $query->andWhere(['pengampu.kelas_id' => (int)$this->kelas_id]);
            } else {
                $query->andWhere(['ilike', 'kelas.nama_kelas', trim((string)$this->kelas_id)]);
            }
        }

        // Pencarian Mapel (Mendukung ID integer maupun Teks Nama Mapel)
        if (!empty($this->mata_pelajaran_id)) {
            if (is_numeric($this->mata_pelajaran_id)) {
                $query->andWhere(['pengampu.mata_pelajaran_id' => (int)$this->mata_pelajaran_id]);
            } else {
                $query->andWhere(['ilike', 'mata_pelajaran.nama_mapel', trim((string)$this->mata_pelajaran_id)]);
            }
        }

        // Pencarian Guru (Mendukung ID integer maupun Teks Nama Guru)
        if (!empty($this->guru_id)) {
            if (is_numeric($this->guru_id)) {
                $query->andWhere(['pengampu.guru_id' => (int)$this->guru_id]);
            } else {
                $query->andWhere(['ilike', 'guru.nama_lengkap', trim((string)$this->guru_id)]);
            }
        }

        // Pencarian Hari (Case-Insensitive PostgreSQL)
        if (!empty($this->hari)) {
            $query->andWhere(['ilike', 'pengampu.hari', trim((string)$this->hari)]);
        }

        return $dataProvider;
    }
}