# 実装方針: 延滞の可視化とステータス絞り込み

## 背景

備品貸出一覧において、返却期限を過ぎた貸出が見落とされている問題がある。延滞を視覚的に識別できるようにし、あわせてステータスによる絞り込み機能を追加する。

## 現状

- `EquipmentLoan` には `due_date`（返却期限）と `returned_at`（返却日時）がある
- ビューでは「貸出中 / 返却済み」の2ステータスのみ表示
- 絞り込み機能なし

## 変更内容

### 1. Model層: `EquipmentLoan` にスコープとアクセサを追加

**ファイル**: `src/app/Models/EquipmentLoan.php`

- **延滞判定アクセサ** `is_overdue`: `returned_at === null && due_date < today` で判定
- **ステータスアクセサ** `status`: `returned` / `lending` / `overdue` の3値を返す
- **スコープ3種**:
  - `scopeLending()`: `returned_at IS NULL`
  - `scopeReturned()`: `returned_at IS NOT NULL`
  - `scopeOverdue()`: `returned_at IS NULL AND due_date < today`

### 2. Controller層: クエリパラメータで絞り込み

**ファイル**: `src/app/Http/Controllers/LoanController.php`

- `?status=lending|returned|overdue` のクエリパラメータを受け取る
- 該当するスコープを適用してフィルタリング
- パラメータなしの場合は全件表示（現行通り）

### 3. View層: 延滞表示と絞り込みUI

**ファイル**: `src/resources/views/loans/index.blade.php`

- **絞り込みUI**: テーブル上部にリンクボタンを設置（すべて / 貸出中 / 返却済み / 延滞中）
  - 現在選択中のステータスをアクティブ表示
- **延滞行の可視化**:
  - ステータス表示を「延滞中」に変更（`status-overdue` クラス）
  - 行全体の背景色を薄い赤系にして視覚的に目立たせる
- **CSSクラス追加**:
  - `.status-overdue`: 赤系の文字色 + 太字
  - `.row-overdue`: 行背景を薄い赤（`#fff5f5` 程度）
  - `.filter-nav`: 絞り込みリンクのスタイル

## 変更ファイルまとめ

| ファイル | 変更内容 |
|---|---|
| `src/app/Models/EquipmentLoan.php` | `is_overdue` / `status` アクセサ、3種のスコープ追加 |
| `src/app/Http/Controllers/LoanController.php` | `?status` パラメータによる絞り込みロジック |
| `src/resources/views/loans/index.blade.php` | 絞り込みUI、延滞行ハイライト、ステータスラベル変更 |

## テスト方針

- `EquipmentLoan` のスコープ・アクセサの単体テスト
- `LoanController@index` のフィルタリング動作のFeatureテスト
