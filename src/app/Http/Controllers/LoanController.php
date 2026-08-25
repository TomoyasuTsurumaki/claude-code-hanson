<?php

namespace App\Http\Controllers;

use App\Models\EquipmentLoan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LoanController extends Controller
{
    public function index(Request $request): View
    {
        $status = EquipmentLoan::normalizeStatus($request->query('status'));

        $loans = EquipmentLoan::with('equipment.category')
            ->status($status)
            ->orderByDesc('loan_date')
            ->get();

        // 件数は絞り込み結果と無関係に常に全体を集計する
        // （絞り込まずに「延滞が何件あるか」を把握できるようにするため）
        $counts = [
            EquipmentLoan::STATUS_ALL => EquipmentLoan::count(),
            EquipmentLoan::STATUS_LENDING => EquipmentLoan::lending()->count(),
            EquipmentLoan::STATUS_OVERDUE => EquipmentLoan::overdue()->count(),
            EquipmentLoan::STATUS_RETURNED => EquipmentLoan::returned()->count(),
        ];

        return view('loans.index', [
            'loans' => $loans,
            'status' => $status,
            'counts' => $counts,
            'statusLabels' => EquipmentLoan::STATUS_LABELS,
        ]);
    }

    public function returnItem(Request $request, EquipmentLoan $loan): RedirectResponse
    {
        $loan->update([
            'returned_at' => now(),
        ]);

        // 返却後も直前の絞り込みを維持する（連続返却の操作性のため）
        $status = EquipmentLoan::normalizeStatus($request->input('status'));

        return redirect()
            ->route('loans.index', ['status' => $status])
            ->with('status', "「{$loan->equipment->name}」の返却を記録しました。");
    }
}
