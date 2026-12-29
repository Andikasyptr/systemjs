@extends('layouts.panel')
@section('title', 'Keuangan · Setup')
@section('content')
@include('fin._tabs')
@php $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.'); @endphp

<div class="grid gap-4 lg:grid-cols-2">
  @foreach ($categories as $c)
    <div class="card space-y-3">
      <div class="flex items-center justify-between">
        <h3 class="font-bold">{{ $c->name }}</h3>
        <span class="badge {{ $c->type === 'in' ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700' }}">{{ $c->type === 'in' ? 'Uang masuk' : 'Uang keluar' }} · {{ $c->group }}</span>
      </div>

      @foreach ($c->subs as $s)
        <div class="rounded-xl border border-neutral-200 p-3">
          <form method="POST" action="{{ route('fin.setup.sub.update', $s) }}" class="grid gap-2 {{ $c->group === 'penjualan' ? 'sm:grid-cols-4' : 'sm:grid-cols-2' }}">
            @csrf @method('PUT')
            <input name="name" value="{{ $s->name }}" class="input" required>
            @if ($c->group === 'penjualan')
              <input type="number" name="price" value="{{ $s->price }}" class="input" placeholder="Harga jual">
              <input type="number" name="hpp" value="{{ $s->hpp }}" class="input" placeholder="HPP">
            @endif
            <button class="btn-light justify-center">Simpan</button>
          </form>
          <div class="mt-1 flex items-center justify-between text-xs text-neutral-500">
            @if ($c->group === 'penjualan')<span>Margin {{ $rp(($s->price ?? 0) - ($s->hpp ?? 0)) }} per unit</span>@else<span></span>@endif
            <form method="POST" action="{{ route('fin.setup.sub.destroy', $s) }}" onsubmit="return confirm('Hapus?')">@csrf @method('DELETE')
              <button class="text-neutral-400 hover:text-red-600">Hapus</button></form>
          </div>
        </div>
      @endforeach

      <form method="POST" action="{{ route('fin.setup.sub') }}" class="grid gap-2 border-t pt-3 {{ $c->group === 'penjualan' ? 'sm:grid-cols-4' : 'sm:grid-cols-2' }}">
        @csrf
        <input type="hidden" name="category_id" value="{{ $c->id }}">
        <input name="name" class="input" placeholder="{{ $c->group === 'penjualan' ? 'Nama produk' : 'Sub kategori baru' }}" required>
        @if ($c->group === 'penjualan')
          <input type="number" name="price" class="input" placeholder="Harga jual">
          <input type="number" name="hpp" class="input" placeholder="HPP">
        @endif
        <button class="btn justify-center">+ Tambah</button>
      </form>
    </div>
  @endforeach
</div>

<form method="POST" action="{{ route('fin.setup.category') }}" class="card grid gap-3 md:grid-cols-4"
      x-data="{ type: 'in' }">
  @csrf
  <div><label class="label">Kategori baru</label><input name="name" class="input" required></div>
  <div><label class="label">Jenis</label>
    <select name="type" x-model="type" class="input"><option value="in">Uang masuk</option><option value="out">Uang keluar</option></select></div>
  <div><label class="label">Kelompok</label>
    <select name="group" class="input">
      <template x-if="type === 'in'"><optgroup label="Masuk"><option value="penjualan">Penjualan</option><option value="pendapatan">Pendapatan lain</option><option value="pendanaan">Pendanaan</option></optgroup></template>
      <template x-if="type === 'out'"><optgroup label="Keluar"><option value="hpp">HPP / COGS</option><option value="operasional">Operasional</option><option value="lainnya">Lainnya</option></optgroup></template>
    </select></div>
  <div class="flex items-end"><button class="btn w-full">+ Tambah Kategori</button></div>
</form>
@endsection