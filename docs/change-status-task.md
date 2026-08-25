# 延滞（期限超過）の可視化 - 実装方針

## 概要

返却期限を過ぎた未返却の貸出を一覧上で視覚的に識別できるようにする。

## 延滞の定義

- `returned_at` が NULL（未返却）かつ `due_date` が今日より前の貸出を「延滞」とする

## 変更対象ファイルと内容

### 1. `app/Models/EquipmentLoan.php`

延滞判定のアクセサを追加する。

```php
public function isOverdue(): bool
{
    return is_null($this->returned_at) && $this->due_date->isPast();
}
```

- ビューやコントローラから `$loan->isOverdue()` で判定できるようにする
- ロジックをモデルに集約し、ビューには判定ロジックを書かない

### 2. `resources/views/loans/index.blade.php`

#### 延滞行の黄色背景

`<tr>` にクラスを条件付きで付与し、CSSで黄色背景を適用する。

```blade
<tr @class(['overdue' => $loan->isOverdue()])>
```

```css
.overdue { background-color: #fff3cd; }
```

#### ステータス表示の拡張

延滞時は「貸出中」とは別に「延滞中」と表示する。

```blade
@if ($loan->returned_at)
    <span class="status status-returned">返却済み（{{ $loan->returned_at->format('Y-m-d') }}）</span>
@elseif ($loan->isOverdue())
    <span class="status status-overdue">延滞中</span>
@else
    <span class="status status-lending">貸出中</span>
@endif
```

```css
.status-overdue { color: #b35c00; font-weight: bold; }
```

## 変更しないもの

- `LoanController.php` - 今回のスコープでは変更不要（表示ロジックはモデル+ビューで完結）
- DB/マイグレーション - 既存の `due_date`, `returned_at` カラムで判定可能

## テスト方針

- `EquipmentLoan::isOverdue()` のユニットテストを追加
  - 未返却 + 期限超過 → true
  - 未返却 + 期限内 → false
  - 返却済み + 期限超過 → false
