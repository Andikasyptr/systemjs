<?php

namespace App\Http\Controllers;

use App\Models\FinAccount;
use App\Models\FinCategory;
use App\Models\FinSubcategory;
use App\Models\FinTransaction;
use App\Models\FinTransfer;
use Carbon\Carbon;
use Illuminate\Http\Request;

class FinTransactionController extends Controller
{
    public function index(Request $request)
    {
        $year  = (int) $request->input('year', now()->year);
        $month = (int) $request->input('month', now()->month);
        $from  = Carbon::create($year, $month, 1)->startOfDay();
        $to    = $from->copy()->endOfMonth();

        $tx = FinTransaction::visible()->with('category', 'subcategory', 'account')
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->orderByDesc('date')->orderByDesc('id')->get();

        $tf = FinTransfer::visible()->with('from', 'to')
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->orderByDesc('date')->orderByDesc('id')->get();

        $cats = FinCategory::with('subs')->orderBy('name')->get()->map(fn ($c) => [
            'id' => $c->id, 'name' => $c->name, 'type' => $c->type, 'group' => $c->group,
            'subs' => $c->subs->map(fn ($s) => ['id' => $s->id, 'name' => $s->name, 'price' => $s->price])->values(),
        ]);

        return view('fin.transactions', [
            'year' => $year, 'month' => $month,
            'tx' => $tx, 'tf' => $tf,
            'accounts' => FinAccount::visible()->orderBy('name')->get(),
            'catsIn'   => $cats->where('type', 'in')->values(),
            'catsOut'  => $cats->where('type', 'out')->values(),
            'totalIn'  => $tx->where('type', 'in')->sum('net'),
            'totalOut' => $tx->where('type', 'out')->sum('net'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'type'           => 'required|in:in,out',
            'date'           => 'required|date',
            'category_id'    => 'required|exists:fin_categories,id',
            'subcategory_id' => 'nullable|exists:fin_subcategories,id',
            'account_id'     => 'required|exists:fin_accounts,id',
            'qty'            => 'nullable|integer|min:1',
            'amount'         => 'required|integer|min:0',
            'fee'            => 'nullable|integer|min:0',
            'note'           => 'nullable|max:255',
        ]);

        $cat = FinCategory::findOrFail($data['category_id']);
        abort_unless($cat->type === $data['type'], 422, 'Kategori tidak sesuai jenis transaksi.');

        $sub = null;
        if (! empty($data['subcategory_id'])) {
            $sub = FinSubcategory::findOrFail($data['subcategory_id']);
            abort_unless($sub->category_id === $cat->id, 422, 'Sub kategori tidak sesuai kategori.');
        }

        $account = FinAccount::visible()->findOrFail($data['account_id']);

        // Penjualan: nominal = qty x harga jual (dihitung ulang di server)
        $qty = null;
        if ($cat->group === 'penjualan') {
            $qty = $data['qty'] ?? 1;
            if ($sub?->price) {
                $data['amount'] = $qty * $sub->price;
            }
        }

        $fee = $data['fee'] ?? 0;

        FinTransaction::create([
            'branch_id'      => $account->branch_id,
            'type'           => $data['type'],
            'date'           => $data['date'],
            'category_id'    => $cat->id,
            'subcategory_id' => $sub?->id,
            'account_id'     => $account->id,
            'qty'            => $qty,
            'amount'         => $data['amount'],
            'fee'            => $fee,
            'net'            => $data['amount'] - $fee,
            'note'           => $data['note'] ?? null,
            'created_by'     => auth()->id(),
        ]);

        return back()->with('success', 'Transaksi dicatat.');
    }

    public function destroy(FinTransaction $tx)
    {
        $tx->authorizeVisible();
        $tx->delete();

        return back()->with('success', 'Transaksi dihapus.');
    }

    public function storeTransfer(Request $request)
    {
        $data = $request->validate([
            'date'            => 'required|date',
            'from_account_id' => 'required|exists:fin_accounts,id|different:to_account_id',
            'to_account_id'   => 'required|exists:fin_accounts,id',
            'amount'          => 'required|integer|min:1',
            'fee'             => 'nullable|integer|min:0',
            'note'            => 'nullable|max:255',
        ]);

        $from = FinAccount::visible()->findOrFail($data['from_account_id']);
        FinAccount::visible()->findOrFail($data['to_account_id']);

        FinTransfer::create($data + ['branch_id' => $from->branch_id, 'created_by' => auth()->id()]);

        return back()->with('success', 'Transfer dicatat.');
    }

    public function destroyTransfer(FinTransfer $transfer)
    {
        $transfer->authorizeVisible();
        $transfer->delete();

        return back()->with('success', 'Transfer dihapus.');
    }
}