<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\FinAccount;
use App\Models\FinTransaction;
use App\Models\FinTransfer;
use Illuminate\Http\Request;

class FinAccountController extends Controller
{
    public function index()
    {
        $scope    = auth()->user()->branchScope();
        $accounts = FinAccount::visible()->with('branch')->orderBy('name')->get();
        $ids      = $accounts->pluck('id');

        $in  = FinTransaction::where('type', 'in')->whereIn('account_id', $ids)->selectRaw('account_id, SUM(net) s')->groupBy('account_id')->pluck('s', 'account_id');
        $out = FinTransaction::where('type', 'out')->whereIn('account_id', $ids)->selectRaw('account_id, SUM(net) s')->groupBy('account_id')->pluck('s', 'account_id');
        $tin = FinTransfer::whereIn('to_account_id', $ids)->selectRaw('to_account_id, SUM(amount) s')->groupBy('to_account_id')->pluck('s', 'to_account_id');
        $tout = FinTransfer::whereIn('from_account_id', $ids)->selectRaw('from_account_id, SUM(amount + fee) s')->groupBy('from_account_id')->pluck('s', 'from_account_id');

        $accounts->each(function ($a) use ($in, $out, $tin, $tout) {
            $a->balance = $a->opening_balance + ($in[$a->id] ?? 0) - ($out[$a->id] ?? 0) + ($tin[$a->id] ?? 0) - ($tout[$a->id] ?? 0);
        });

        return view('fin.accounts', [
            'accounts' => $accounts,
            'total'    => $accounts->sum('balance'),
            'branches' => $scope === null ? Branch::orderByDesc('is_main')->get() : collect(),
        ]);
    }

    public function store(Request $request)
    {
        $scope = auth()->user()->branchScope();

        $data = $request->validate([
            'name'            => 'required|max:100',
            'type'            => 'required|in:bank,ewallet,tunai',
            'opening_balance' => 'nullable|integer',
            'branch_id'       => 'nullable|exists:branches,id',
        ]);

        $data['opening_balance'] = $data['opening_balance'] ?? 0;
        $data['branch_id']       = $scope ?? ($data['branch_id'] ?? null);

        FinAccount::create($data);

        return back()->with('success', 'Akun ditambahkan.');
    }

    public function destroy(FinAccount $account)
    {
        $account->authorizeVisible();

        $used = FinTransaction::where('account_id', $account->id)->exists()
            || FinTransfer::where('from_account_id', $account->id)->orWhere('to_account_id', $account->id)->exists();

        if ($used) {
            return back()->withErrors(['account' => 'Akun ini sudah punya transaksi, tidak bisa dihapus.']);
        }

        $account->delete();

        return back()->with('success', 'Akun dihapus.');
    }
}