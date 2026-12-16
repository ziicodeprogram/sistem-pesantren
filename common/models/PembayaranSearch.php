<?php

namespace common\models;

use Yii;
use yii\base\Model;
use yii\data\ActiveDataProvider;
use common\models\Pembayaran;
use common\models\Santri;
use common\models\User;

/**
 * PembayaranSearch represents the model behind the search form of `common\models\Pembayaran`.
 */
class PembayaranSearch extends Pembayaran
{
    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id', 'tagihan_id'], 'integer'],
            [['order_id', 'metode_pembayaran', 'status_transaksi', 'waktu_bayar', 'url_pembayaran', 'created_at'], 'safe'],
            [['nominal_bayar'], 'number'],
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
        $query = Pembayaran::find()->joinWith(['tagihan.santri']);

        $user = (Yii::$app->has('user') && !Yii::$app->user->isGuest) ? Yii::$app->user->identity : null;
        if (!$user instanceof User) {
            $query->where('0=1');
            return new ActiveDataProvider(['query' => $query]);
        }

        $isSuperAdmin     = $user->isSuperAdmin() || $user->isPengasuh();
        $isBendaharaPusat = $user->isBendaharaPusat();
        $isUnitAdmin      = $user->isUnitAdmin();
        $isBendaharaUnit  = $user->isBendaharaUnit();

        // MED-06: Unit & role isolation dipusatkan di SearchModel dengan PostgreSQL ilike/not ilike
        if (!$isSuperAdmin && !$isBendaharaPusat) {
            if ($isUnitAdmin || $isBendaharaUnit) {
                $unitId = $user->getMappedUnitId();
                $pesantrenUnitId = User::resolvePesantrenUnitId();

                if ($unitId === $pesantrenUnitId) {
                    $query->andWhere([
                        'or',
                        ['santri.unit_id' => $pesantrenUnitId],
                        ['ilike', 'tagihan.jenis_tagihan', 'MADIN'],
                        ['ilike', 'tagihan.jenis_tagihan', 'PONDOK'],
                        ['ilike', 'tagihan.jenis_tagihan', 'PESANTREN'],
                        ['ilike', 'tagihan.jenis_tagihan', 'DINIYAH'],
                        ['ilike', 'tagihan.jenis_tagihan', 'ASRAMA'],
                        ['ilike', 'tagihan.jenis_tagihan', 'TOP'],
                        ['ilike', 'tagihan.jenis_tagihan', 'SAKU'],
                        ['ilike', 'tagihan.jenis_tagihan', 'SALDO'],
                        ['ilike', 'tagihan.jenis_tagihan', 'DEPOSIT'],
                        ['ilike', 'tagihan.keterangan', 'MADIN'],
                    ]);
                } elseif ($unitId !== null && $unitId > 0) {
                    $query->andWhere(['santri.unit_id' => $unitId]);
                    $query->andWhere([
                        'and',
                        ['not ilike', 'tagihan.jenis_tagihan', 'MADIN'],
                        ['not ilike', 'tagihan.jenis_tagihan', 'PONDOK'],
                        ['not ilike', 'tagihan.jenis_tagihan', 'PESANTREN'],
                        ['not ilike', 'tagihan.jenis_tagihan', 'TOP'],
                        ['not ilike', 'tagihan.jenis_tagihan', 'SAKU'],
                        ['not ilike', 'tagihan.jenis_tagihan', 'SALDO'],
                        ['not ilike', 'tagihan.jenis_tagihan', 'DEPOSIT'],
                    ]);
                } else {
                    $query->where('0=1');
                }
            } else {
                // Wali santri / non-staff: hanya bisa melihat transaksi anaknya sendiri
                $santri = Santri::findByUser($user);
                if ($santri) {
                    $query->andWhere(['tagihan.santri_id' => $santri->id]);
                } else {
                    $query->where('0=1');
                }
            }
        }

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'sort' => [
                'defaultOrder' => ['id' => SORT_DESC],
                'attributes' => [
                    'id' => ['asc' => ['pembayaran.id' => SORT_ASC], 'desc' => ['pembayaran.id' => SORT_DESC]],
                    'tagihan_id' => ['asc' => ['pembayaran.tagihan_id' => SORT_ASC], 'desc' => ['pembayaran.tagihan_id' => SORT_DESC]],
                    'order_id' => ['asc' => ['pembayaran.order_id' => SORT_ASC], 'desc' => ['pembayaran.order_id' => SORT_DESC]],
                    'nominal_bayar' => ['asc' => ['pembayaran.nominal_bayar' => SORT_ASC], 'desc' => ['pembayaran.nominal_bayar' => SORT_DESC]],
                    'metode_pembayaran' => ['asc' => ['pembayaran.metode_pembayaran' => SORT_ASC], 'desc' => ['pembayaran.metode_pembayaran' => SORT_DESC]],
                    'status_transaksi' => ['asc' => ['pembayaran.status_transaksi' => SORT_ASC], 'desc' => ['pembayaran.status_transaksi' => SORT_DESC]],
                    'waktu_bayar' => ['asc' => ['pembayaran.waktu_bayar' => SORT_ASC], 'desc' => ['pembayaran.waktu_bayar' => SORT_DESC]],
                    'created_at' => ['asc' => ['pembayaran.created_at' => SORT_ASC], 'desc' => ['pembayaran.created_at' => SORT_DESC]],
                ],
            ],
        ]);

        $this->load($params, $formName);

        if (!$this->validate()) {
            $query->where('0=1');
            return $dataProvider;
        }

        // grid filtering conditions
        $query->andFilterWhere([
            'pembayaran.id' => $this->id,
            'pembayaran.tagihan_id' => $this->tagihan_id,
            'pembayaran.nominal_bayar' => $this->nominal_bayar,
            'pembayaran.waktu_bayar' => $this->waktu_bayar,
            'pembayaran.created_at' => $this->created_at,
        ]);

        $query->andFilterWhere(['ilike', 'pembayaran.order_id', $this->order_id])
            ->andFilterWhere(['ilike', 'pembayaran.metode_pembayaran', $this->metode_pembayaran])
            ->andFilterWhere(['ilike', 'pembayaran.status_transaksi', $this->status_transaksi])
            ->andFilterWhere(['ilike', 'pembayaran.url_pembayaran', $this->url_pembayaran]);

        return $dataProvider;
    }
}
