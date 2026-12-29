<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\FinAsset;
use App\Models\FinTransaction;
use Carbon\Carbon;
use Illuminate\Http\Request;

class FinReportController extends Controller
{
    private function branchId(Request $request): ?int
    {
        $scope = auth()->user()->branchScope();

        return $scope ?? ($request->filled('branch_id') ? (int) $request->branch_id : null);
    }

    private function sum($tx, string $type, string $group): int
    {
        return (int) $tx->filter(fn ($t) => $t->type === $type && $t->category->group === $group)->sum('net');
    }

    public function summary(Request $request)
    {
        $year  = (int) $request->input('year', now()->year);
        $month = $request->has('month') ? $request->input('month') : now()->month;
        $bid   = $this->branchId($request);

        if ($request->filled('from') && $request->filled('to')) {
            $from = Carbon::parse($request->from)->startOfDay();
            $to   = Carbon::parse($request->to)->endOfDay();
        } elseif ($month) {
            $from = Carbon::create($year, (int) $month, 1)->startOfDay();
            $to   = $from->copy()->endOfMonth();
        } else {
            $from = Carbon::create($year, 1, 1)->startOfDay();
            $to   = $from->copy()->endOfYear();
        }

        $tx = FinTransaction::visible()->with('category', 'subcategory')
            ->when($bid, fn ($q) => $q->where('branch_id', $bid))
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->get();

        // Penjualan per produk
        $sales = $tx->filter(fn ($t) => $t->type === 'in' && $t->category->group === 'penjualan');
        $salesBy = $sales->groupBy(fn ($t) => $t->subcategory_id ?? 0)->map(fn ($g) => [
            'name'  => $g->first()->subcategory->name ?? 'Penjualan lain',
            'qty'   => (int) $g->sum('qty'),
            'gross' => (int) $g->sum('amount'),
            'fee'   => (int) $g->sum('fee'),
            'net'   => (int) $g->sum('net'),
        ])->sortByDesc('net')->values();

        // Pengeluaran per kategori
        $outBy = $tx->where('type', 'out')->groupBy(fn ($t) => $t->category->name)->map(fn ($g) => [
            'net'  => (int) $g->sum('net'),
            'subs' => $g->groupBy(fn ($t) => $t->subcategory->name ?? '-')->map->sum('net')->sortDesc(),
        ])->sortByDesc('net');

        // Pemasukan non penjualan
        $inOther = $tx->filter(fn ($t) => $t->type === 'in' && $t->category->group !== 'penjualan')
            ->groupBy(fn ($t) => $t->category->name)->map->sum('net');

        // Laba rugi
        $salesGross  = (int) $sales->sum('amount');
        $salesFee    = (int) $sales->sum('fee');
        $salesNet    = (int) $sales->sum('net');
        $otherIncome = $this->sum($tx, 'in', 'pendapatan');
        $funding     = $this->sum($tx, 'in', 'pendanaan');
        $hpp         = $this->sum($tx, 'out', 'hpp');
        $ops         = $this->sum($tx, 'out', 'operasional');
        $other       = $this->sum($tx, 'out', 'lainnya');

        $dep = FinAsset::visible()->when($bid, fn ($q) => $q->where('branch_id', $bid))->get()
            ->sum(fn ($a) => $a->depreciationBetween($from, $to));

        $netProfit = $salesNet + $otherIncome - $hpp - $ops - $other - $dep;

        return view('fin.summary', [
            'year' => $year, 'month' => $month, 'bid' => $bid, 'from' => $from, 'to' => $to,
            'branches' => auth()->user()->branchScope() === null ? Branch::orderByDesc('is_main')->get() : collect(),
            'salesBy' => $salesBy, 'salesGross' => $salesGross, 'salesFee' => $salesFee, 'salesNet' => $salesNet,
            'outBy' => $outBy, 'inOther' => $inOther,
            'otherIncome' => $otherIncome, 'funding' => $funding,
            'hpp' => $hpp, 'ops' => $ops, 'other' => $other, 'dep' => (int) $dep,
            'netProfit' => $netProfit,
            'cashIn' => (int) $tx->where('type', 'in')->sum('net'),
            'cashOut' => (int) $tx->where('type', 'out')->sum('net'),
        ]);
    }

    public function yearly(Request $request)
    {
        $year = (int) $request->input('year', now()->year);
        $bid  = $this->branchId($request);

        $tx = FinTransaction::visible()->with('category')
            ->when($bid, fn ($q) => $q->where('branch_id', $bid))
            ->whereYear('date', $year)->get();

        $assets = FinAsset::visible()->when($bid, fn ($q) => $q->where('branch_id', $bid))->get();

        $rows = [];
        for ($m = 1; $m <= 12; $m++) {
            $g    = $tx->filter(fn ($t) => $t->date->month === $m);
            $from = Carbon::create($year, $m, 1)->startOfDay();
            $to   = $from->copy()->endOfMonth();

            $sales = $this->sum($g, 'in', 'penjualan');
            $other = $this->sum($g, 'in', 'pendapatan');
            $fund  = $this->sum($g, 'in', 'pendanaan');
            $hpp   = $this->sum($g, 'out', 'hpp');
            $ops   = $this->sum($g, 'out', 'operasional');
            $oth   = $this->sum($g, 'out', 'lainnya');
            $dep   = (int) $assets->sum(fn ($a) => $a->depreciationBetween($from, $to));

            $rows[] = [
                'm' => $m, 'sales' => $sales, 'other' => $other, 'fund' => $fund,
                'in' => $sales + $other + $fund,
                'hpp' => $hpp, 'ops' => $ops, 'oth' => $oth, 'out' => $hpp + $ops + $oth,
                'dep' => $dep,
                'profit' => $sales + $other - $hpp - $ops - $oth - $dep,
            ];
        }

        return view('fin.yearly', [
            'year' => $year, 'bid' => $bid, 'rows' => collect($rows),
            'branches' => auth()->user()->branchScope() === null ? Branch::orderByDesc('is_main')->get() : collect(),
        ]);
    }
}