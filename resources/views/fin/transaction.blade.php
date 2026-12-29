@extends('layouts.panel')
@section('title', 'Keuangan · Transaksi')
@section('content')
@include('fin._tabs')
@php
  $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
  $months = [1=>'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];

  $rows = collect()
    ->merge($tx->map(fn ($t) => ['k' => $t->type, 'date' => $t->date, 'id' => $t->id, 'o' => $t]))
    ->merge($tf->map(fn ($t) => ['k' => 'tf', 'date' => $t->date, 'id' => $t->id, 'o' => $t]))
    ->sortByDesc(fn ($r) => $r['date']->timestamp . str_pad($r['id'], 8, '0', STR_PAD_LEFT));
@endphp

<script>
  function finForm(cats) {
    return {
      cats, catId: '', subId: '', qty: 1, amount: '', fee: 0,
      get cat() { return this.cats.find(c => c.id == this.catId) },
      get subs() { return this.cat ? this.cat.subs : [] },
      get sub() { return this.subs.find(s => s.id == this.subId) },
      get isSale() { return this.cat && this.cat.group === 'penjualan' },
      get auto() { return this.isSale && this.sub && this.sub.price },
      get gross() { return this.auto ? this.qty * this.sub.price : Number(this.amount || 0) },
      get net() { return this.gross - Number(this.fee || 0) },
      fmt(n) { return 'Rp ' + new Intl.NumberFormat('id-ID').format(n) }
    }
  }
</script>

{{-- Filter periode --}}
<form class="flex flex-wrap items-end gap-2">
  <div><label class="label">Bulan</label>
    <select name="month" class="input">@foreach ($months as $n => $nm)<option value="{{ $n }}" @selected($month == $n)>{{ $nm }}</option>@endforeach</select></div>
  <div><label class="label">Tahun</label>
    <select name="year" class="input">@for ($y = now()->year + 1; $y >= now()->year - 5; $y--)<option @selected($year == $y)>{{ $y }}</option>@endfor</select></div>
  <button class="btn">Tampilkan</button>
</form>

<div class="grid grid-cols-3 gap-3">
  <div class="card !p-4"><p class="text-[11px] uppercase text-neutral-500">Uang masuk</p><p class="text-lg font-extrabold text-emerald-600">{{ $rp($totalIn) }}</p></div>
  <div class="card !p-4"><p class="text-[11px] uppercase text-neutral-500">Uang keluar</p><p class="text-lg font-extrabold text-red-600">{{ $rp($totalOut) }}</p></div>
  <div class="card !p-4"><p class="text-[11px] uppercase text-neutral-500">Selisih</p><p class="text-lg font-extrabold">{{ $rp($totalIn - $totalOut) }}</p></div>
</div>

{{-- Form input --}}
<div class="card" x-data="{ tab: 'in' }">
  <div class="mb-4 inline-flex rounded-xl bg-neutral-100 p-1 text-sm font-semibold">
    <button type="button" @click="tab='in'" :class="tab==='in' ? 'bg-emerald-600 text-white' : 'text-neutral-600'" class="rounded-lg px-4 py-2">＋ Uang Masuk</button>
    <button type="button" @click="tab='out'" :class="tab==='out' ? 'bg-red-600 text-white' : 'text-neutral-600'" class="rounded-lg px-4 py-2">－ Uang Keluar</button>
    <button type="button" @click="tab='tf'" :class="tab==='tf' ? 'bg-neutral-900 text-white' : 'text-neutral-600'" class="rounded-lg px-4 py-2">⇄ Transfer</button>
  </div>

  @foreach (['in' => $catsIn, 'out' => $catsOut] as $type => $cats)
    <form x-show="tab==='{{ $type }}'" x-cloak method="POST" action="{{ route('fin.tx.store') }}" class="grid gap-3 md:grid-cols-6"
          x-data="finForm(@js($cats))">
      @csrf
      <input type="hidden" name="type" value="{{ $type }}">
      <div><label class="label">Tanggal</label><input type="date" name="date" value="{{ date('Y-m-d') }}" class="input" required></div>

      <div class="md:col-span-2"><label class="label">Kategori</label>
        <select name="category_id" x-model="catId" @change="subId = ''" class="input" required>
          <option value="">- pilih -</option>
          <template x-for="c in cats" :key="c.id"><option :value="c.id" x-text="c.name"></option></template>
        </select></div>

      <div class="md:col-span-2"><label class="label" x-text="isSale ? 'Produk' : 'Sub kategori'"></label>
        <select name="subcategory_id" x-model="subId" class="input">
          <option value="">-</option>
          <template x-for="s in subs" :key="s.id"><option :value="s.id" x-text="s.name + (s.price ? ' — ' + fmt(s.price) : '')"></option></template>
        </select></div>

      <div><label class="label">Akun</label>
        <select name="account_id" class="input" required>
          <option value="">- pilih -</option>
          @foreach ($accounts as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach
        </select></div>

      <div x-show="isSale"><label class="label">Qty</label><input type="number" min="1" name="qty" x-model.number="qty" class="input"></div>

      <div><label class="label">Jumlah (Rp)</label>
        <input type="number" min="0" name="amount" :value="auto ? gross : amount" @input="amount = $event.target.value" :readonly="auto" :class="auto ? 'bg-neutral-100' : ''" class="input" required></div>

      <div><label class="label">Potongan / biaya</label><input type="number" min="0" name="fee" x-model.number="fee" class="input"></div>

      <div><label class="label">Jumlah bersih</label><p class="rounded-lg bg-neutral-100 px-3 py-2 text-sm font-bold" x-text="fmt(net)"></p></div>

      <div class="md:col-span-4"><label class="label">Keterangan</label><input name="note" class="input" maxlength="255"></div>
      <div class="flex items-end"><button class="btn w-full {{ $type === 'in' ? '!bg-emerald-600 hover:!bg-emerald-700' : '' }}">Simpan</button></div>
    </form>
  @endforeach

  <form x-show="tab==='tf'" x-cloak method="POST" action="{{ route('fin.transfer.store') }}" class="grid gap-3 md:grid-cols-6">
    @csrf
    <div><label class="label">Tanggal</label><input type="date" name="date" value="{{ date('Y-m-d') }}" class="input" required></div>
    <div class="md:col-span-2"><label class="label">Dari akun</label>
      <select name="from_account_id" class="input" required><option value="">- pilih -</option>@foreach ($accounts as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach</select></div>
    <div class="md:col-span-2"><label class="label">Ke akun</label>
      <select name="to_account_id" class="input" required><option value="">- pilih -</option>@foreach ($accounts as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach</select></div>
    <div><label class="label">Jumlah</label><input type="number" min="1" name="amount" class="input" required></div>
    <div><label class="label">Biaya admin</label><input type="number" min="0" name="fee" value="0" class="input"></div>
    <div class="md:col-span-4"><label class="label">Keterangan</label><input name="note" class="input"></div>
    <div class="flex items-end md:col-span-1"><button class="btn w-full">Transfer</button></div>
  </form>
</div>

{{-- Daftar --}}
<div class="card overflow-x-auto p-0">
  <table class="min-w-full divide-y">
    <thead class="bg-neutral-50"><tr>
      <th class="th">Tanggal</th><th class="th">Jenis</th><th class="th">Kategori</th><th class="th">Akun</th><th class="th">Keterangan</th>
      <th class="th text-right">Qty</th><th class="th text-right">Jumlah</th><th class="th text-right">Potongan</th><th class="th text-right">Bersih</th><th class="th"></th>
    </tr></thead>
    <tbody class="divide-y">
      @forelse ($rows as $r)
        @php $o = $r['o']; @endphp
        <tr>
          <td class="td whitespace-nowrap">{{ $o->date->format('d/m/Y') }}</td>
          @if ($r['k'] === 'tf')
            <td class="td"><span class="badge bg-neutral-900 text-white">Transfer</span></td>
            <td class="td">Transfer antar akun</td>
            <td class="td">{{ $o->from->name }} → {{ $o->to->name }}</td>
            <td class="td">{{ $o->note }}</td>
            <td class="td"></td>
            <td class="td text-right">{{ $rp($o->amount) }}</td>
            <td class="td text-right">{{ $rp($o->fee) }}</td>
            <td class="td text-right font-semibold">{{ $rp($o->amount) }}</td>
            <td class="td"><form method="POST" action="{{ route('fin.transfer.destroy', $o) }}" onsubmit="return confirm('Hapus transfer ini?')">@csrf @method('DELETE')<button class="text-neutral-400 hover:text-red-600">Hapus</button></form></td>
          @else
            <td class="td"><span class="badge {{ $r['k'] === 'in' ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700' }}">{{ $r['k'] === 'in' ? 'Masuk' : 'Keluar' }}</span></td>
            <td class="td">{{ $o->category->name }}@if ($o->subcategory)<span class="block text-xs text-neutral-500">{{ $o->subcategory->name }}</span>@endif</td>
            <td class="td">{{ $o->account->name }}</td>
            <td class="td">{{ $o->note }}</td>
            <td class="td text-right">{{ $o->qty }}</td>
            <td class="td text-right">{{ $rp($o->amount) }}</td>
            <td class="td text-right">{{ $rp($o->fee) }}</td>
            <td class="td text-right font-semibold {{ $r['k'] === 'in' ? 'text-emerald-600' : 'text-red-600' }}">{{ $rp($o->net) }}</td>
            <td class="td"><form method="POST" action="{{ route('fin.tx.destroy', $o) }}" onsubmit="return confirm('Hapus transaksi ini?')">@csrf @method('DELETE')<button class="text-neutral-400 hover:text-red-600">Hapus</button></form></td>
          @endif
        </tr>
      @empty
        <tr><td colspan="10" class="td py-10 text-center text-neutral-500">Belum ada transaksi di periode ini.</td></tr>
      @endforelse
    </tbody>
  </table>
</div>
@endsection