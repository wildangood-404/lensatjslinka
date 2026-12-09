<?php

namespace App\Services;

use App\Models\Program;
use Illuminate\Support\Collection;

final class ProgramRealizationSummary
{
    /**
     * @return array{cash_real:string,goods_valuation:string,services_valuation:string,used_goods_value:string,valuation_total:string,total_realization:string}
     */
    public function forProgram(Program $program): array
    {
        $items = $program->relationLoaded('actualAssistanceItems')
            ? $program->actualAssistanceItems
            : $program->actualAssistanceItems()->get();
        $goodsValue = $this->sum($items->where('tipe', 'barang'));
        $servicesValue = $this->sum($items->where('tipe', 'jasa'));
        $usedGoodsValue = $this->amount($program->nilai_uang_barang_bekas);
        $cashReal = $this->amount($program->realisasi_bantuan_uang_tunai);
        $goodsAndServicesValue = $program->nilai_valuasi_program !== null
            ? $this->amount($program->nilai_valuasi_program)
            : bcadd($goodsValue, $servicesValue, 2);
        $valuation = bcadd($goodsAndServicesValue, $usedGoodsValue, 2);
        $hasBreakdown = $program->realisasi_bantuan_uang_tunai !== null
            || $program->nilai_uang_barang_bekas !== null
            || $program->nilai_valuasi_program !== null
            || $items->isNotEmpty();
        $total = $hasBreakdown
            ? bcadd($cashReal, $valuation, 2)
            : $this->amount($program->nilai_program_realisasi ?? $program->realisasi_anggaran);

        return [
            'cash_real' => $cashReal,
            'goods_valuation' => $goodsValue,
            'services_valuation' => $servicesValue,
            'used_goods_value' => $usedGoodsValue,
            'valuation_total' => $valuation,
            'total_realization' => $total,
        ];
    }

    private function sum(Collection $items): string
    {
        return $items->reduce(
            fn (string $total, $item): string => bcadd($total, $this->amount($item->nominal), 2),
            '0.00',
        );
    }

    private function amount(mixed $value): string
    {
        return bcadd((string) ($value ?? '0'), '0', 2);
    }
}
