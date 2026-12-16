<?php
namespace common\models;

use Yii;

class PengajuanProposal extends \yii\db\ActiveRecord
{
    public static function tableName()
    {
        return 'pengajuan_proposal';
    }

    public $upload_lampiran;

    public function rules()
    {
        return [
            [['nama_pemohon', 'judul_proposal', 'deskripsi_kebutuhan', 'total_dana'], 'required'],
            [['tanggal_pengajuan', 'created_at'], 'safe'],
            [['pemohon_id', 'unit_id'], 'integer'],
            [['deskripsi_kebutuhan'], 'string'],
            [['total_dana'], 'number', 'min' => 0],
            [['no_pengajuan'], 'string', 'max' => 50],
            [['nama_pemohon', 'jabatan_pemohon'], 'string', 'max' => 100],
            [['judul_proposal'], 'string', 'max' => 255],
            [['upload_lampiran'], 'file', 'skipOnEmpty' => true, 'extensions' => 'pdf, doc, docx, xls, xlsx, zip, rar', 'maxSize' => 1024 * 1024 * 5], // Maksimal 5MB
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'no_pengajuan' => 'No. Pengajuan',
            'tanggal_pengajuan' => 'Tanggal Pengajuan',
            'pemohon_id' => 'ID Pemohon',
            'nama_pemohon' => 'Nama Pemohon (Guru/Staf)',
            'jabatan_pemohon' => 'Jabatan / Posisi',
            'unit_id' => 'Unit Pendidikan',
            'judul_proposal' => 'Judul / Tujuan Proposal',
            'deskripsi_kebutuhan' => 'Rincian Deskripsi Kebutuhan',
            'total_dana' => 'Total Estimasi Dana (Rp)',
            'file_lampiran' => 'File Lampiran (PDF / Word / Excel)',
            'status_pengajuan' => 'Status Pengajuan',
            'catatan_kepala' => 'Catatan Review (Kepala Madrasah)',
            'tanggal_keputusan' => 'Tgl Keputusan',
            'disetujui_oleh' => 'Reviewer (Kepala/Admin)',
            'created_by' => 'Dibuat Oleh',
            'created_at' => 'Waktu Dibuat',
        ];
    }

    public function getUnit()
    {
        return $this->hasOne(UnitPendidikan::className(), ['id' => 'unit_id']);
    }

    public function getPemohon()
    {
        return $this->hasOne(User::className(), ['id' => 'pemohon_id']);
    }
}