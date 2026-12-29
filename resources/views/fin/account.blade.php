@extends('layouts.panel')
@section('title', 'Keuangan · Akun')
@section('content')
@include('fin._tabs')
@php $rp = fn ($n) => ($n < 0 ? '-' : '') . 'Rp ' . number_format(abs($n), 0, ',', '.'); $types = ['bank' => '🏦 Bank', 'ewallet' => '📱 E-Wallet', 'tunai' => '💵 Tunai']; @endphp

<div class="rounded-2xl bg-neutral-950 p-5 text-white">
  <p class="text-xs uppercase tracking-widest text-red-400">Total saldo semua akun</p>
  <p class="mt-1 text-3xl font-black">{{ $rp($total) }}</p>
</div>

<form method="POST" action="{{ route('fin.accounts.store') }}" class="card grid gap-3 md:grid-cols-5">
  @csrf
  <div class="md:col-span-2"><label class="label">Nama bank / e-wallet</label><input name="name" class="input" placeholder="BCA, DANA, Kas Toko" required></div>
  <div><label class="label">Jenis</label>
    <select name="type" class="input">@foreach ($types as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
  <div><label class="label">Saldo awal (Rp)</label><input type="number" name="opening_balance" value="0" class="input"></div>
  @if ($branches->count())
    <div><label class="label">Cabang</label>
      <select name="branch_id" class="input"><option value="">Umum</option>@foreach ($branches as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach</select></div>
  @endif
  <div class="flex items-end"><button class="btn w-full">+ Tambah Akun</button></div>
</form>

<div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
  @forelse ($accounts as $a)
    <div class="card">
      <div class="flex items-start justify-between gap-2">
        <div class="min-w-0">
          <p class="font-bold">{{ $a->name }}</p>
          <p class="text-xs text-neutral-500">{{ $types[$a->type] ?? $a->type }} · {{ $a->branch->name ?? 'Umum' }}</p>
        </div>
        <form method="POST" action="{{ route('fin.accounts.destroy', $a) }}" onsubmit="return confirm('Hapus akun ini?')">@csrf @method('DELETE')
          <button class="text-sm text-neutral-400 hover:text-red-600">Hapus</button></form>
      </div>
      <p class="mt-3 text-2xl font-extrabold {{ $a->balance < 0 ? 'text-red-600' : '' }}">{{ $rp($a->balance) }}</p>
      <p class="text-xs text-neutral-500">Saldo awal {{ $rp($a->opening_balance) }}</p>
    </div>
  @empty
    <p class="card col-span-full py-10 text-center text-neutral-500">Belum ada akun. Tambahkan rekening atau e-wallet di atas.</p>
  @endforelse
</div>
@endsection