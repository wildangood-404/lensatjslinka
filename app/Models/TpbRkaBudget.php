<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TpbRkaBudget extends Model
{
    protected $fillable = [
        'tpb_dashboard_id',
        'tahun',
        'bulan',
        'pagu_anggaran',
    ];

    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
            'bulan' => 'integer',
            'pagu_anggaran' => 'decimal:2',
        ];
    }

    public function scopeForPeriod(Builder $query, int $year, ?int $month = null): Builder
    {
        return $query->where('tahun', $year)
            ->when($month !== null, fn (Builder $builder): Builder => $builder->where('bulan', $month));
    }

    public function tpb(): BelongsTo
    {
        return $this->belongsTo(TpbDashboard::class, 'tpb_dashboard_id');
    }
}
