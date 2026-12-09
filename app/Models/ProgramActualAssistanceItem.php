<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProgramActualAssistanceItem extends Model
{
    protected $fillable = [
        'program_id',
        'tipe',
        'nama_item',
        'jumlah',
        'nominal',
        'tanggal_keluar',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'nominal' => 'decimal:2',
            'tanggal_keluar' => 'date',
        ];
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }
}
