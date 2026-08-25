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
        .status-overdue { color: #b35c00; font-weight: bold; }
        .status { display: inline-block; }
        .overdue { background-color: #fff3cd; }
        button { padding: 4px 10px; }
    </style>
</head>
<body>
    <h1>備品貸出一覧</h1>

    <p><a href="{{ route('equipment.index') }}">備品管理はこちら →</a></p>

    @if (session('status'))
        <p style="color: green;">{{ session('status') }}</p>
    @endif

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
                <tr @class(['overdue' => $loan->isOverdue()])>
                    <td>{{ $loan->equipment->name }}</td>
                    <td>{{ $loan->equipment->category?->name }}</td>
                    <td>{{ $loan->borrower_name }}</td>
                    <td>{{ $loan->loan_date->format('Y-m-d') }}</td>
                    <td>{{ $loan->due_date->format('Y-m-d') }}</td>
                    <td>
                        @if ($loan->returned_at)
                            <span class="status status-returned">返却済み（{{ $loan->returned_at->format('Y-m-d') }}）</span>
                        @elseif ($loan->isOverdue())
                            <span class="status status-overdue">延滞中</span>
                        @else
                            <span class="status status-lending">貸出中</span>
                        @endif
                    </td>
                    <td>
                        @if (! $loan->returned_at)
                            <form action="{{ route('loans.return', $loan) }}" method="POST">
                                @csrf
                                <button type="submit">返却する</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
