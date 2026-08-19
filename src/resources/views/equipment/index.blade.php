<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>備品管理</title>
    <style>
        body { font-family: sans-serif; margin: 2rem; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #ccc; padding: 8px 12px; text-align: left; }
        th { background: #f2f2f2; }
        a.button, button { padding: 4px 10px; }
    </style>
</head>
<body>
    <h1>備品管理</h1>

    @if (session('status'))
        <p style="color: green;">{{ session('status') }}</p>
    @endif

    <p><a href="{{ route('equipment.create') }}" class="button">新規登録</a></p>

    <table>
        <thead>
            <tr>
                <th>備品名</th>
                <th>カテゴリ</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @foreach ($equipment as $item)
                <tr>
                    <td>{{ $item->name }}</td>
                    <td>{{ $item->category?->name }}</td>
                    <td><a href="{{ route('equipment.edit', $item) }}">編集</a></td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <p><a href="{{ route('loans.index') }}">← 貸出一覧へ戻る</a></p>
</body>
</html>
