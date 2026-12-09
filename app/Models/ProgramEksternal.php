<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProgramEksternal extends Model
{
    public const STATUS_WAITING = 'menunggu_review';

    public const STATUS_ACCEPTED = 'diterima';

    public const STATUS_REJECTED = 'ditolak';

    protected $table = 'program_eksternal';

    protected $fillable = [
        'created_by',
        'status',
        'tanggal_diterima',
        'asal_proposal',
        'program',
        'deskripsi_kegiatan',
        'contact_person',
        'jenis_bantuan',
        'nominal_uang_tunai',
        'nama_penerima',
        'nama_bank_penerima',
        'nomor_rekening_penerima',
        'rincian_bantuan',
        'survei_file_path',
        'survei_file_name',
        'no_wa_pic',
        'proposal_file_path',
        'proposal_file_name',
        'alasan_penolakan',
        'program_id',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_diterima' => 'date',
            'jenis_bantuan' => 'array',
            'nominal_uang_tunai' => 'decimal:2',
            'rincian_bantuan' => 'array',
        ];
    }

    public function programTjsl(): BelongsTo
    {
        return $this->belongsTo(Program::class, 'program_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
