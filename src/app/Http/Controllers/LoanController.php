<?php

namespace App\Http\Controllers;

use App\Models\EquipmentLoan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LoanController extends Controller
{
    public function index(): View
    {
        $loans = EquipmentLoan::with('equipment.category')
            ->orderByDesc('loan_date')
            ->get();

        return view('loans.index', compact('loans'));
    }

    public function returnItem(Request $request, EquipmentLoan $loan): RedirectResponse
    {
        $loan->update([
            'returned_at' => now(),
        ]);

        return redirect()->route('loans.index')->with('status', "「{$loan->equipment->name}」の返却を記録しました。");
    }
}
