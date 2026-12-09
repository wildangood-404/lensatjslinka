<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProgramTpbAllocation extends Model
{
    protected $fillable = [
        'tpb_dashboard_id',
        'tahun',
        'rencana_anggaran',
        'realisasi_anggaran',
    ];

    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
            'rencana_anggaran' => 'decimal:2',
            'realisasi_anggaran' => 'decimal:2',
        ];
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function tpb(): BelongsTo
    {
        return $this->belongsTo(TpbDashboard::class, 'tpb_dashboard_id');
    }
}
