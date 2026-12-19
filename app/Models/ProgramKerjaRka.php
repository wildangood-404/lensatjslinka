<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProgramKerjaRka extends Model
{
    protected $table = 'program_kerja_rka';

    protected $fillable = [
        'tahun',
        'pilar',
        'no_tpb',
        'nama_tpb',
        'nama_program_kerja',
        'rka',
        'jenis_program',
        'prioritas_bidang',
        'is_csv',
        'is_unggulan',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
            'no_tpb' => 'integer',
            'rka' => 'decimal:2',
            'is_csv' => 'boolean',
            'is_unggulan' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function programs(): HasMany
    {
        return $this->hasMany(Program::class, 'program_kerja_id');
    }
}
