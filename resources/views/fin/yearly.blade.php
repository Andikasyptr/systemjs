@extends('layouts.panel')
@section('title', 'Keuangan · Tahunan')
@section('content')
@include('fin._tabs')
@php
  $rp = fn ($n) => ($n < 0 ? '-' : '') . number_format(abs($n), 0, ',', '.');
  $names = [1=>'Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
  $max = max(1, $rows->max('in'), $rows->max('out'));
  $sum = fn ($k) => $rows->sum($k);
@endphp

<form class="flex flex-wrap items-end gap-2">
  <div><label class="label">Tahun</label>
    <select name="year" class="input">@for ($y = now()->year + 1; $y >= now()->year - 5; $y--)<option @selected($year == $y)>{{ $y }}</option>@endfor</select></div>
  @if ($branches->count())
    <div><label class="label">Cabang</label>
      <select name="branch_id" class="input"><option value="">Semua</option>@foreach ($branches as $b)<option value="{{ $b->id }}" @selected($bid == $b->id)>{{ $b->name }}</option>@endforeach</select></div>
  @endif
  <button class="btn">Tampilkan</button>
</form>

<div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
  <div class="card !p-4"><p class="text-[11px] uppercase text-neutral-500">Total masuk {{ $year }}</p><p class="text-lg font-extrabold text-emerald-600">Rp {{ $rp($sum('in')) }}</p></div>
  <div class="card !p-4"><p class="text-[11px] uppercase text-neutral-500">Total keluar</p><p class="text-lg font-extrabold text-red-600">Rp {{ $rp($sum('out')) }}</p></div>
  <div class="card !p-4"><p class="text-[11px] uppercase text-neutral-500">Penyusutan</p><p class="text-lg font-extrabold">Rp {{ $rp($sum('dep')) }}</p></div>
  <div class="card !p-4"><p class="text-[11px] uppercase text-neutral-500">Laba bersih</p><p class="text-lg font-extrabold {{ $sum('profit') < 0 ? 'text-red-600' : 'text-emerald-600' }}">Rp {{ $rp($sum('profit')) }}</p></div>
</div>

{{-- Grafik --}}
<div class="card">
  <h3 class="mb-3 font-bold">Uang Masuk vs Keluar per Bulan</h3>
  <div class="flex h-48 items-end gap-1.5 sm:gap-3">
    @foreach ($rows as $r)
      <div class="flex flex-1 flex-col items-center gap-1">
        <div class="flex h-40 w-full items-end justify-center gap-0.5">
          <div class="w-1/2 rounded-t bg-emerald-500" style="height: {{ $r['in'] / $max * 100 }}%" title="Masuk Rp {{ $rp($r['in']) }}"></div>
          <div class="w-1/2 rounded-t bg-red-600" style="height: {{ $r['out'] / $max * 100 }}%" title="Keluar Rp {{ $rp($r['out']) }}"></div>
        </div>
        <span class="text-[10px] text-neutral-500 sm:text-xs">{{ $names[$r['m']] }}</span>
      </div>
    @endforeach
  </div>
  <p class="mt-2 text-xs text-neutral-500"><span class="text-emerald-600">■</span> Masuk &nbsp; <span class="text-red-600">■</span> Keluar</p>
</div>

<div class="card overflow-x-auto p-0">
  <table class="min-w-full divide-y text-sm">
    <thead class="bg-neutral-50"><tr>
      <th class="th">Bulan</th><th class="th text-right">Penjualan</th><th class="th text-right">Pend. lain</th><th class="th text-right">Pendanaan</th><th class="th text-right">Total masuk</th>
      <th class="th text-right">HPP</th><th class="th text-right">Operasional</th><th class="th text-right">Lainnya</th><th class="th text-right">Total keluar</th>
      <th class="th text-right">Penyusutan</th><th class="th text-right">Laba bersih</th>
    </tr></thead>
    <tbody class="divide-y">
      @foreach ($rows as $r)
        <tr>
          <td class="td font-medium">{{ $names[$r['m']] }}</td>
          <td class="td text-right">{{ $rp($r['sales']) }}</td><td class="td text-right">{{ $rp($r['other']) }}</td><td class="td text-right">{{ $rp($r['fund']) }}</td>
          <td class="td text-right font-semibold text-emerald-600">{{ $rp($r['in']) }}</td>
          <td class="td text-right">{{ $rp($r['hpp']) }}</td><td class="td text-right">{{ $rp($r['ops']) }}</td><td class="td text-right">{{ $rp($r['oth']) }}</td>
          <td class="td text-right font-semibold text-red-600">{{ $rp($r['out']) }}</td>
          <td class="td text-right">{{ $rp($r['dep']) }}</td>
          <td class="td text-right font-bold {{ $r['profit'] < 0 ? 'text-red-600' : '' }}">{{ $rp($r['profit']) }}</td>
        </tr>
      @endforeach
    </tbody>
    <tfoot class="bg-neutral-50 font-bold"><tr>
      <td class="td">Total</td>
      @foreach (['sales','other','fund','in','hpp','ops','oth','out','dep','profit'] as $k)<td class="td text-right">{{ $rp($sum($k)) }}</td>@endforeach
    </tr></tfoot>
  </table>
</div>
<p class="text-xs text-neutral-500">Angka dalam Rupiah. Laba bersih = penjualan + pendapatan lain − HPP − operasional − lainnya − penyusutan (pendanaan tidak dihitung).</p>
@endsection