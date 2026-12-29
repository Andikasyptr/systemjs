<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\FinAsset;
use Illuminate\Http\Request;

class FinAssetController extends Controller
{
    public function index()
    {
        $scope = auth()->user()->branchScope();

        $assets = FinAsset::visible()->orderByDesc('purchase_date')->get();

        return view('fin.assets', [
            'assets'   => $assets,
            'branches' => $scope === null ? Branch::orderByDesc('is_main')->get() : collect(),
            'totalDep' => $assets->sum('monthly_dep'),
        ]);
    }

    public function store(Request $request)
    {
        $scope = auth()->user()->branchScope();

        $data = $request->validate([
            'name'           => 'required|max:100',
            'purchase_price' => 'required|integer|min:1',
            'purchase_date'  => 'required|date',
            'salvage_value'  => 'nullable|integer|min:0|lte:purchase_price',
            'life_months'    => 'required|integer|min:1|max:600',
            'note'           => 'nullable|max:255',
            'branch_id'      => 'nullable|exists:branches,id',
        ]);

        $data['salvage_value'] = $data['salvage_value'] ?? 0;
        $data['branch_id']     = $scope ?? ($data['branch_id'] ?? null);

        FinAsset::create($data);

        return back()->with('success', 'Aset ditambahkan.');
    }

    public function destroy(FinAsset $asset)
    {
        $asset->authorizeVisible();
        $asset->delete();

        return back()->with('success', 'Aset dihapus.');
    }
}