<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PumkRescheduleVersion extends Model
{
    protected $fillable = [
        'version',
        'nomor_spg',
        'surat_path',
        'surat_nama_asli',
        'surat_mime',
        'surat_size',
        'tanggal_efektif',
        'mulai_angsuran',
        'selesai_angsuran',
        'nilai_angsuran_bulanan',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'surat_size' => 'integer',
            'tanggal_efektif' => 'date',
            'mulai_angsuran' => 'date',
            'selesai_angsuran' => 'date',
            'nilai_angsuran_bulanan' => 'decimal:2',
        ];
    }

    public function pinjaman(): BelongsTo
    {
        return $this->belongsTo(PumkPinjaman::class, 'pinjaman_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
