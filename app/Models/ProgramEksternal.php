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
