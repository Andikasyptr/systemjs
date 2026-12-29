<div class="-mx-4 overflow-x-auto px-4 sm:mx-0 sm:px-0">
  <div class="inline-flex gap-1 rounded-xl bg-white p-1 ring-1 ring-neutral-200">
    @foreach ([
      ['Akun', 'fin.accounts'], ['Transaksi', 'fin.tx'], ['Aset', 'fin.assets'],
      ['Ringkasan', 'fin.summary'], ['Tahunan', 'fin.yearly'], ['Setup', 'fin.setup'],
    ] as [$label, $route])
      <a href="{{ route($route) }}"
         class="whitespace-nowrap rounded-lg px-4 py-2 text-sm font-semibold {{ request()->routeIs($route . '*') ? 'bg-red-600 text-white' : 'text-neutral-600 hover:bg-neutral-100' }}">{{ $label }}</a>
    @endforeach
  </div>
</div>