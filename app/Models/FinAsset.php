<?php

namespace App\Models;

use App\Models\Concerns\BranchVisible;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class FinAsset extends Model
{
    use BranchVisible;

    protected $guarded = [];

    protected $casts = ['purchase_date' => 'date'];

    // Penyusutan per bulan = (harga beli - nilai sisa) / umur ekonomis
    public function getMonthlyDepAttribute(): int
    {
        return $this->life_months > 0
            ? (int) round(($this->purchase_price - $this->salvage_value) / $this->life_months)
            : 0;
    }

    public function getEndDateAttribute(): Carbon
    {
        return $this->purchase_date->copy()->addMonths($this->life_months)->subDay();
    }

    // Beban penyusutan yang jatuh di antara dua tanggal
    public function depreciationBetween(Carbon $from, Carbon $to): int
    {
        $idx   = fn (Carbon $d) => $d->year * 12 + $d->month;
        $start = $idx($this->purchase_date);
        $end   = $start + $this->life_months - 1;

        $months = max(0, min($end, $idx($to)) - max($start, $idx($from)) + 1);

        return $months * $this->monthly_dep;
    }

    // Nilai buku saat ini
    public function getBookValueAttribute(): int
    {
        $used = $this->depreciationBetween($this->purchase_date, now());

        return max((int) $this->salvage_value, (int) $this->purchase_price - $used);
    }
}