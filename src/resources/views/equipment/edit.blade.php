<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>備品の編集</title>
    <style>
        body { font-family: sans-serif; margin: 2rem; }
        label { display: block; margin-top: 12px; }
        input[type=text], select { width: 320px; padding: 6px; }
        .error { color: #b3261e; font-size: 0.9em; }
    </style>
</head>
<body>
    <h1>備品の編集</h1>

    @if ($errors->any())
        <ul class="error">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    <form action="{{ route('equipment.update', $equipment) }}" method="POST">
        @csrf
        @method('PUT')

        <label>
            備品名
            <input type="text" name="name" value="{{ old('name', $equipment->name) }}">
        </label>

        <label>
            カテゴリ
            <select name="category_id">
                <option value="">-- 選択してください --</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected(old('category_id', $equipment->category_id) == $category->id)>
                        {{ $category->name }}
                    </option>
                @endforeach
            </select>
        </label>

        <p><button type="submit">更新する</button></p>
    </form>

    <p><a href="{{ route('equipment.index') }}">← 一覧へ戻る</a></p>
</body>
</html>
