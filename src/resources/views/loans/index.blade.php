<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>備品貸出一覧</title>
    <style>
        body { font-family: sans-serif; margin: 2rem; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #ccc; padding: 8px 12px; text-align: left; }
        th { background: #f2f2f2; }
        .status-returned { color: #2c7a2c; }
        .status-lending { color: #b3261e; }
        .status { display: inline-block; }
        button { padding: 4px 10px; }

        /* 延滞の可視化 */
        .badge { padding: 2px 8px; border-radius: 10px; font-weight: bold; }
        .status-overdue { background: #b3261e; color: #fff; }
        tr.is-overdue { background: #fdecea; }
        td.due-overdue { color: #b3261e; font-weight: bold; }

        /* ステータス絞り込み */
        .filter { margin: 1rem 0 0.5rem; }
        .filter select, .filter button { padding: 4px 8px; }
        .result-summary { margin: 0.5rem 0 1rem; color: #555; }
        .empty { padding: 1rem; color: #555; }
    </style>
</head>
<body>
    <h1>備品貸出一覧</h1>

    <p><a href="{{ route('equipment.index') }}">備品管理はこちら →</a></p>

    @if (session('status'))
        <p style="color: green;">{{ session('status') }}</p>
    @endif

    <form class="filter" action="{{ route('loans.index') }}" method="GET">
        <label for="status">ステータス</label>
        <select name="status" id="status">
            @foreach ($statusLabels as $value => $label)
                <option value="{{ $value }}" @selected($status === $value)>{{ $label }} ({{ $counts[$value] }})</option>
            @endforeach
        </select>
        <button type="submit">絞り込む</button>
    </form>

    <p class="result-summary">
        @if ($status === \App\Models\EquipmentLoan::STATUS_ALL)
            全 {{ $loans->count() }} 件
        @else
            表示中: {{ $statusLabels[$status] }} {{ $loans->count() }} 件
            （<a href="{{ route('loans.index') }}">絞り込みを解除</a>）
        @endif
    </p>

    @if ($loans->isEmpty())
        <p class="empty">該当する貸出はありません。</p>
    @else
        <table>
            <thead>
                <tr>
                    <th>備品名</th>
                    <th>カテゴリ</th>
                    <th>借用者</th>
                    <th>貸出日</th>
                    <th>返却期限</th>
                    <th>ステータス</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($loans as $loan)
                    <tr @class(['is-overdue' => $loan->isOverdue()])>
                        <td>{{ $loan->equipment->name }}</td>
                        <td>{{ $loan->equipment->category?->name }}</td>
                        <td>{{ $loan->borrower_name }}</td>
                        <td>{{ $loan->loan_date->format('Y-m-d') }}</td>
                        <td @class(['due-overdue' => $loan->isOverdue()])>{{ $loan->due_date->format('Y-m-d') }}</td>
                        <td>
                            @switch ($loan->status)
                                @case (\App\Models\EquipmentLoan::STATUS_RETURNED)
                                    <span class="status status-returned">返却済み（{{ $loan->returned_at->format('Y-m-d') }}）</span>
                                    @break
                                @case (\App\Models\EquipmentLoan::STATUS_OVERDUE)
                                    <span class="status badge status-overdue">延滞中（{{ $loan->overdue_days }}日超過）</span>
                                    @break
                                @default
                                    <span class="status status-lending">貸出中</span>
                            @endswitch
                        </td>
                        <td>
                            @if (! $loan->returned_at)
                                <form action="{{ route('loans.return', $loan) }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="status" value="{{ $status }}">
                                    <button type="submit">返却する</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</body>
</html>
