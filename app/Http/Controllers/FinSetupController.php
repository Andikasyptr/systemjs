<?php

namespace App\Http\Controllers;

use App\Models\FinCategory;
use App\Models\FinSubcategory;
use App\Models\FinTransaction;
use Illuminate\Http\Request;

class FinSetupController extends Controller
{
    public function index()
    {
        return view('fin.setup', [
            'categories' => FinCategory::with('subs')->orderBy('type', 'desc')->orderBy('id')->get(),
        ]);
    }

    public function storeCategory(Request $request)
    {
        $data = $request->validate([
            'name'  => 'required|max:100',
            'type'  => 'required|in:in,out',
            'group' => 'required|in:penjualan,pendapatan,pendanaan,hpp,operasional,lainnya',
        ]);

        // Pastikan kelompok sesuai jenis
        $valid = $data['type'] === 'in' ? ['penjualan', 'pendapatan', 'pendanaan'] : ['hpp', 'operasional', 'lainnya'];
        abort_unless(in_array($data['group'], $valid), 422, 'Kelompok tidak sesuai jenis.');

        FinCategory::create($data);

        return back()->with('success', 'Kategori ditambahkan.');
    }

    public function storeSub(Request $request)
    {
        FinSubcategory::create($this->rules($request));

        return back()->with('success', 'Sub kategori ditambahkan.');
    }

    public function updateSub(Request $request, FinSubcategory $sub)
    {
        $sub->update($this->rules($request, false));

        return back()->with('success', 'Sub kategori diperbarui.');
    }

    public function destroySub(FinSubcategory $sub)
    {
        // Transaksi lama tetap aman: subcategory_id menjadi kosong (nullOnDelete)
        if (FinTransaction::where('subcategory_id', $sub->id)->exists()) {
            return back()->withErrors(['sub' => 'Sudah dipakai di transaksi, tidak bisa dihapus.']);
        }

        $sub->delete();

        return back()->with('success', 'Sub kategori dihapus.');
    }

    private function rules(Request $request, bool $withCategory = true): array
    {
        return $request->validate(array_filter([
            'category_id' => $withCategory ? 'required|exists:fin_categories,id' : null,
            'name'        => 'required|max:100',
            'price'       => 'nullable|integer|min:0',
            'hpp'         => 'nullable|integer|min:0',
        ]));
    }
}