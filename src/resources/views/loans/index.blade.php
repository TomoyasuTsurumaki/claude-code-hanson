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
        .status {
            display: inline-block;
            padding: 2px 10px;
            border-radius: 4px;
            font-size: 0.9em;
            font-weight: bold;
        }
        .status-returned { background: #e8f5e9; color: #2e7d32; }
        .status-lending { background: #e3f2fd; color: #1565c0; }
        .status-overdue { background: #ffebee; color: #c62828; }
        .row-overdue { background-color: #fff5f5; }
        .filter-nav { margin-bottom: 1rem; display: flex; gap: 0.5rem; }
        .filter-nav a {
            padding: 6px 14px;
            border: 1px solid #ccc;
            border-radius: 4px;
            text-decoration: none;
            color: #333;
        }
        .filter-nav a.active { background: #333; color: #fff; border-color: #333; }
        button { padding: 4px 10px; }
    </style>
</head>
<body>
    <h1>備品貸出一覧</h1>

    <p><a href="{{ route('equipment.index') }}">備品管理はこちら →</a></p>

    @if (session('status'))
        <p style="color: green;">{{ session('status') }}</p>
    @endif

    <nav class="filter-nav">
        <a href="{{ route('loans.index') }}" class="{{ is_null($status) ? 'active' : '' }}">すべて</a>
        <a href="{{ route('loans.index', ['status' => 'lending']) }}" class="{{ $status === 'lending' ? 'active' : '' }}">貸出中</a>
        <a href="{{ route('loans.index', ['status' => 'returned']) }}" class="{{ $status === 'returned' ? 'active' : '' }}">返却済み</a>
        <a href="{{ route('loans.index', ['status' => 'overdue']) }}" class="{{ $status === 'overdue' ? 'active' : '' }}">延滞中</a>
    </nav>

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
                <tr class="{{ $loan->status === 'overdue' ? 'row-overdue' : '' }}">
                    <td>{{ $loan->equipment->name }}</td>
                    <td>{{ $loan->equipment->category?->name }}</td>
                    <td>{{ $loan->borrower_name }}</td>
                    <td>{{ $loan->loan_date->format('Y-m-d') }}</td>
                    <td>{{ $loan->due_date->format('Y-m-d') }}</td>
                    <td>
                        @if ($loan->status === 'returned')
                            <span class="status status-returned">返却済み（{{ $loan->returned_at->format('Y-m-d') }}）</span>
                        @elseif ($loan->status === 'overdue')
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
