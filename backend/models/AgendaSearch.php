<?php

namespace backend\models;

use Yii;
use yii\base\Model;
use yii\data\ActiveDataProvider;
use common\models\Agenda;
use common\models\User;

/**
 * AgendaSearch represents the model behind the search form of `common\models\Agenda`.
 */
class AgendaSearch extends Agenda
{
    /**
     * {@inheritdoc}
     */
    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id', 'unit_id'], 'integer'],
            [['nama_kegiatan', 'tanggal_mulai', 'tanggal_selesai', 'kategori', 'warna', 'keterangan', 'created_at'], 'safe'],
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
        $query = Agenda::find();

        // KONTROL ISOLASI ROLE & UNIT WAJIB SEBELUM load()/validate()
        $user = (Yii::$app->has('user') && !Yii::$app->user->isGuest) ? Yii::$app->user->identity : null;
        if (!$user instanceof User) {
            $query->where('0=1');
            return new ActiveDataProvider(['query' => $query]);
        }

        $isSuperAdmin = $user->isSuperAdmin() || $user->isPengasuh() || $user->isKepala();
        if (!$isSuperAdmin) {
            $userUnitId = $user->getMappedUnitId();
            if ($userUnitId !== null && $userUnitId > 0) {
                $query->andWhere(['or', ['agenda.unit_id' => $userUnitId], ['agenda.unit_id' => null]]);
            } else {
                $query->andWhere(['agenda.unit_id' => null]);
            }
        }

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'sort' => [
                'defaultOrder' => ['tanggal_mulai' => SORT_DESC],
            ],
        ]);

        $this->load($params, $formName);

        if (!$this->validate()) {
            $query->where('0=1');
            return $dataProvider;
        }

        if ($isSuperAdmin && $this->unit_id !== null && $this->unit_id !== '') {
            if ((int)$this->unit_id === 0) {
                $query->andWhere(['agenda.unit_id' => null]);
            } else {
                $query->andFilterWhere(['agenda.unit_id' => $this->unit_id]);
            }
        }

        // Grid filtering conditions
        $query->andFilterWhere([
            'agenda.id' => $this->id,
            'agenda.tanggal_mulai' => $this->tanggal_mulai,
            'agenda.tanggal_selesai' => $this->tanggal_selesai,
            'agenda.created_at' => $this->created_at,
        ]);

        $query->andFilterWhere(['ilike', 'agenda.nama_kegiatan', $this->nama_kegiatan])
            ->andFilterWhere(['ilike', 'agenda.kategori', $this->kategori])
            ->andFilterWhere(['ilike', 'agenda.warna', $this->warna])
            ->andFilterWhere(['ilike', 'agenda.keterangan', $this->keterangan]);

        return $dataProvider;
    }
}
