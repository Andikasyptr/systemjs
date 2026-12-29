@extends('layouts.panel')
@section('title', 'Keuangan · Aset')
@section('content')
@include('fin._tabs')
@php $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.'); @endphp

<div class="card !p-4"><p class="text-[11px] uppercase text-neutral-500">Total penyusutan per bulan</p><p class="text-2xl font-extrabold text-red-600">{{ $rp($totalDep) }}</p></div>

<form method="POST" action="{{ route('fin.assets.store') }}" class="card grid gap-3 md:grid-cols-6"
      x-data="{ price: 0, salvage: 0, life: 0,
        get dep() { return this.life > 0 ? Math.round((this.price - this.salvage) / this.life) : 0 },
        fmt(n) { return 'Rp ' + new Intl.NumberFormat('id-ID').format(n) } }">
  @csrf
  <div class="md:col-span-2"><label class="label">Nama aset</label><input name="name" class="input" placeholder="Mesin pengering" required></div>
  <div><label class="label">Tanggal beli</label><input type="date" name="purchase_date" value="{{ date('Y-m-d') }}" class="input" required></div>
  <div><label class="label">Harga beli</label><input type="number" min="1" name="purchase_price" x-model.number="price" class="input" required></div>
  <div><label class="label">Nilai sisa</label><input type="number" min="0" name="salvage_value" x-model.number="salvage" class="input"></div>
  <div><label class="label">Umur ekonomis (bulan)</label><input type="number" min="1" name="life_months" x-model.number="life" class="input" required></div>
  @if ($branches->count())
    <div class="md:col-span-2"><label class="label">Cabang</label>
      <select name="branch_id" class="input"><option value="">Umum</option>@foreach ($branches as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach</select></div>
  @endif
  <div class="md:col-span-2"><label class="label">Keterangan</label><input name="note" class="input"></div>
  <div><label class="label">Penyusutan / bulan</label><p class="rounded-lg bg-neutral-100 px-3 py-2 text-sm font-bold" x-text="fmt(dep)"></p></div>
  <div class="flex items-end"><button class="btn w-full">+ Tambah Aset</button></div>
</form>

<div class="card overflow-x-auto p-0">
  <table class="min-w-full divide-y">
    <thead class="bg-neutral-50"><tr>
      <th class="th">Aset</th><th class="th">Tgl beli</th><th class="th text-right">Harga beli</th><th class="th text-right">Nilai sisa</th>
      <th class="th text-right">Umur (bln)</th><th class="th">Penyusutan berakhir</th><th class="th text-right">Per bulan</th><th class="th text-right">Nilai buku</th><th class="th"></th>
    </tr></thead>
    <tbody class="divide-y">
      @forelse ($assets as $a)
        <tr>
          <td class="td font-medium">{{ $a->name }}</td>
          <td class="td whitespace-nowrap">{{ $a->purchase_date->format('d/m/Y') }}</td>
          <td class="td text-right">{{ $rp($a->purchase_price) }}</td>
          <td class="td text-right">{{ $rp($a->salvage_value) }}</td>
          <td class="td text-right">{{ $a->life_months }}</td>
          <td class="td whitespace-nowrap">{{ $a->end_date->format('d/m/Y') }}</td>
          <td class="td text-right font-semibold text-red-600">{{ $rp($a->monthly_dep) }}</td>
          <td class="td text-right">{{ $rp($a->book_value) }}</td>
          <td class="td"><form method="POST" action="{{ route('fin.assets.destroy', $a) }}" onsubmit="return confirm('Hapus aset ini?')">@csrf @method('DELETE')<button class="text-neutral-400 hover:text-red-600">Hapus</button></form></td>
        </tr>
      @empty
        <tr><td colspan="9" class="td py-10 text-center text-neutral-500">Belum ada aset.</td></tr>
      @endforelse
    </tbody>
  </table>
</div>
@endsection