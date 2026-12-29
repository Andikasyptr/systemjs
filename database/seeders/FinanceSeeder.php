<?php

namespace Database\Seeders;

use App\Models\FinCategory;
use Illuminate\Database\Seeder;

class FinanceSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            ['Penjualan',          'in',  'penjualan',   [
                ['Fast Clean Sepatu', 25000, 8000],
                ['Deep Clean Sepatu', 40000, 12000],
                ['Unyellowing Sol',   60000, 20000],
                ['Cuci Tas',          50000, 15000],
                ['Cuci Helm',         35000, 10000],
            ]],
            ['Pendapatan Lain',    'in',  'pendapatan',  [['Ongkos Kirim'], ['Lain-lain']]],
            ['Pendanaan',          'in',  'pendanaan',   [['Modal Pemilik'], ['Pinjaman']]],
            ['HPP / COGS',         'out', 'hpp',         [['Bahan & Chemical'], ['Kemasan']]],
            ['Operasional',        'out', 'operasional', [['Gaji'], ['Sewa'], ['Listrik & Air'], ['Transport'], ['Marketing']]],
            ['Pengeluaran Lainnya','out', 'lainnya',     [['Lain-lain']]],
        ];

        foreach ($data as [$name, $type, $group, $subs]) {
            $cat = FinCategory::firstOrCreate(['name' => $name], ['type' => $type, 'group' => $group]);

            foreach ($subs as $s) {
                $cat->subs()->firstOrCreate(['name' => $s[0]], ['price' => $s[1] ?? null, 'hpp' => $s[2] ?? null]);
            }
        }
    }
}