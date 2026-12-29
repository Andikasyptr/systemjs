@extends('layouts.panel')
@section('title', 'Keuangan · Ringkasan')
@section('content')
@include('fin._tabs')
@php
  $rp = fn ($n) => ($n < 0 ? '-' : '') . 'Rp ' . number_format(abs($n), 0, ',', '.');
  $months = [1=>'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
  $bar = fn ($v, $t) => $t > 0 ? round($v / $t * 100, 1) : 0;
  $totalOut = $outBy->sum('net');
@endphp

<form class="card grid gap-3 sm:grid-cols-2 lg:grid-cols-6">
  <div><label class="label">Bulan</label>
    <select name="month" class="input"><option value="">Setahun penuh</option>@foreach ($months as $n => $nm)<option value="{{ $n }}" @selected((string) $month === (string) $n)>{{ $nm }}</option>@endforeach</select></div>
  <div><label class="label">Tahun</label>
    <select name="year" class="input">@for ($y = now()->year + 1; $y >= now()->year - 5; $y--)<option @selected($year == $y)>{{ $y }}</option>@endfor</select></div>
  <div><label class="label">Tanggal awal</label><input type="date" name="from" value="{{ request('from') }}" class="input"></div>
  <div><label class="label">Tanggal akhir</label><input type="date" name="to" value="{{ request('to') }}" class="input"></div>
  @if ($branches->count())
    <div><label class="label">Cabang</label>
      <select name="branch_id" class="input"><option value="">Semua</option>@foreach ($branches as $b)<option value="{{ $b->id }}" @selected($bid == $b->id)>{{ $b->name }}</option>@endforeach</select></div>
  @endif
  <div class="flex items-end"><button class="btn w-full">Tampilkan</button></div>
  <p class="text-xs text-neutral-500 sm:col-span-2 lg:col-span-6">Periode: <b>{{ $from->format('d M Y') }}</b> s/d <b>{{ $to->format('d M Y') }}</b>. Isi tanggal awal dan akhir untuk rentang bebas (mengabaikan bulan/tahun).</p>
</form>

<div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
  <div class="card !p-4"><p class="text-[11px] uppercase text-neutral-500">Penjualan bersih</p><p class="text-lg font-extrabold">{{ $rp($salesNet) }}</p></div>
  <div class="card !p-4"><p class="text-[11px] uppercase text-neutral-500">Uang masuk</p><p class="text-lg font-extrabold text-emerald-600">{{ $rp($cashIn) }}</p></div>
  <div class="card !p-4"><p class="text-[11px] uppercase text-neutral-500">Uang keluar</p><p class="text-lg font-extrabold text-red-600">{{ $rp($cashOut) }}</p></div>
  <div class="card !p-4"><p class="text-[11px] uppercase text-neutral-500">Laba bersih</p><p class="text-lg font-extrabold {{ $netProfit < 0 ? 'text-red-600' : 'text-emerald-600' }}">{{ $rp($netProfit) }}</p></div>
</div>

{{-- Penjualan per produk --}}
<div class="card overflow-x-auto p-0">
  <h3 class="px-4 pt-4 font-bold">Penjualan per Produk</h3>
  <table class="min-w-full divide-y">
    <thead><tr><th class="th">Produk</th><th class="th text-right">Qty</th><th class="th text-right">Pendapatan kotor</th><th class="th text-right">Potongan</th><th class="th text-right">Total</th><th class="th w-56">Persentase</th></tr></thead>
    <tbody class="divide-y">
      @forelse ($salesBy as $s)
        @php $p = $bar($s['net'], $salesNet); @endphp
        <tr>
          <td class="td font-medium">{{ $s['name'] }}</td>
          <td class="td text-right">{{ number_format($s['qty']) }}</td>
          <td class="td text-right">{{ $rp($s['gross']) }}</td>
          <td class="td text-right text-red-600">{{ $rp($s['fee']) }}</td>
          <td class="td text-right font-semibold">{{ $rp($s['net']) }}</td>
          <td class="td"><div class="flex items-center gap-2"><div class="h-2 flex-1 rounded-full bg-neutral-200"><div class="h-2 rounded-full bg-red-600" style="width: {{ $p }}%"></div></div><span class="w-12 text-right text-xs font-semibold">{{ $p }}%</span></div></td>
        </tr>
      @empty
        <tr><td colspan="6" class="td py-8 text-center text-neutral-500">Belum ada penjualan di periode ini.</td></tr>
      @endforelse
    </tbody>
    @if ($salesBy->count())
      <tfoot class="bg-neutral-50 font-bold"><tr>
        <td class="td">Total</td><td class="td text-right">{{ number_format($salesBy->sum('qty')) }}</td>
        <td class="td text-right">{{ $rp($salesGross) }}</td><td class="td text-right text-red-600">{{ $rp($salesFee) }}</td>
        <td class="td text-right">{{ $rp($salesNet) }}</td><td class="td"></td>
      </tr></tfoot>
    @endif
  </table>
</div>

<div class="grid gap-4 lg:grid-cols-2">
  {{-- Pengeluaran --}}
  <div class="card space-y-3">
    <h3 class="font-bold">Pengeluaran</h3>
    @forelse ($outBy as $name => $o)
      @php $p = $bar($o['net'], $totalOut); @endphp
      <div>
        <div class="flex justify-between text-sm"><span class="font-medium">{{ $name }}</span><span class="font-semibold">{{ $rp($o['net']) }}</span></div>
        <div class="mt-1 flex items-center gap-2"><div class="h-2 flex-1 rounded-full bg-neutral-200"><div class="h-2 rounded-full bg-neutral-900" style="width: {{ $p }}%"></div></div><span class="w-12 text-right text-xs">{{ $p }}%</span></div>
        <ul class="mt-1 space-y-0.5 pl-3 text-xs text-neutral-500">
          @foreach ($o['subs'] as $sn => $sv)<li class="flex justify-between"><span>{{ $sn }}</span><span>{{ $rp($sv) }}</span></li>@endforeach
        </ul>
      </div>
    @empty
      <p class="text-sm text-neutral-500">Belum ada pengeluaran.</p>
    @endforelse
  </div>

  {{-- Laba rugi --}}
  <div class="card">
    <h3 class="mb-3 font-bold">Laporan Laba Rugi</h3>
    <table class="w-full text-sm">
      <tr><td class="py-1">Penjualan kotor</td><td class="text-right">{{ $rp($salesGross) }}</td></tr>
      <tr><td class="py-1">Potongan penjualan</td><td class="text-right text-red-600">({{ $rp($salesFee) }})</td></tr>
      <tr class="border-t font-semibold"><td class="py-1">Penjualan bersih</td><td class="text-right">{{ $rp($salesNet) }}</td></tr>
      <tr><td class="py-1">Pendapatan lain</td><td class="text-right">{{ $rp($otherIncome) }}</td></tr>
      <tr><td class="py-1">HPP / COGS</td><td class="text-right text-red-600">({{ $rp($hpp) }})</td></tr>
      <tr class="border-t font-semibold"><td class="py-1">Laba kotor</td><td class="text-right">{{ $rp($salesNet + $otherIncome - $hpp) }}</td></tr>
      <tr><td class="py-1">Operasional</td><td class="text-right text-red-600">({{ $rp($ops) }})</td></tr>
      <tr><td class="py-1">Pengeluaran lainnya</td><td class="text-right text-red-600">({{ $rp($other) }})</td></tr>
      <tr><td class="py-1">Penyusutan aset</td><td class="text-right text-red-600">({{ $rp($dep) }})</td></tr>
      <tr class="border-t-2 text-base font-extrabold {{ $netProfit < 0 ? 'text-red-600' : 'text-emerald-600' }}"><td class="py-2">LABA / (RUGI) BERSIH</td><td class="text-right">{{ $rp($netProfit) }}</td></tr>
    </table>
    <p class="mt-3 text-xs text-neutral-500">Pendanaan ({{ $rp($funding) }}) tidak masuk laba rugi karena bukan pendapatan usaha.</p>

    @if ($inOther->count())
      <h4 class="mt-4 text-sm font-bold">Uang masuk non penjualan</h4>
      <ul class="mt-1 space-y-0.5 text-sm">
        @foreach ($inOther as $n => $v)<li class="flex justify-between"><span>{{ $n }}</span><span>{{ $rp($v) }}</span></li>@endforeach
      </ul>
    @endif
  </div>
</div>
@endsection