# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## プロジェクト概要

Claude Code勉強会用のハンズオン環境。Docker Compose上でLaravel 13 + MySQL 8.0の備品貸出管理アプリを動かす。Laravelプロジェクト本体は `src/` 配下に生成される。

## 開発コマンド

### Docker操作

```bash
make build          # ビルド＋バックグラウンド起動
make up             # ビルドなしでバックグラウンド起動（2回目以降）
make down           # 停止
make restart        # down → up
docker compose up --build  # フォアグラウンド起動（初回向け）
```

### artisanコマンド（コンテナ内で実行）

```bash
docker compose exec app php artisan migrate
docker compose exec app php artisan migrate --seed
docker compose exec app php artisan make:model Foo -m
docker compose exec app php artisan tinker
```

### テスト

テストはSQLiteインメモリDB（`phpunit.xml`で設定済み）で実行される。

```bash
docker compose exec app php artisan test                          # 全テスト
docker compose exec app php artisan test --filter=ExampleTest     # 単一テスト
docker compose exec app php artisan test tests/Feature/           # スイート指定
```

### MySQL直接接続

```bash
docker compose exec db mysql -u laravel -psecret laravel
```

### ログ確認

```bash
docker compose logs -f app
```

### 完全リセット

```bash
docker compose down -v && rm -rf src
```

## アーキテクチャ

### 二層構成

- **ルートディレクトリ**: Docker環境定義（`docker-compose.yml`, `Dockerfile`, `Makefile`）とハンズオン資材
- **`src/`**: Laravelプロジェクト本体（初回起動時に`composer create-project`で自動生成）

### 初期機能の組み込み（overlay方式）

`overlay/` ディレクトリにハンズオン用の初期機能一式が格納されている。コンテナ初回起動時に `docker/entrypoint.sh` が `overlay/` の中身を `src/` へコピーし、ルート定義を `routes/web.php` に追記する。2回目以降はこのコピー処理はスキップされる。

### ドメインモデル（備品貸出管理）

- **Category** → Equipment（1:N）
- **Equipment** → EquipmentLoan（1:N）
- `EquipmentLoan.returned_at` がnullなら貸出中、値があれば返却済み

### ルーティング

| パス | コントローラ | 機能 |
|------|-------------|------|
| `GET /loans` | LoanController@index | 貸出一覧 |
| `POST /loans/{loan}/return` | LoanController@returnItem | 返却処理 |
| `GET /equipment` | EquipmentController@index | 備品一覧 |
| `POST /equipment` | EquipmentController@store | 備品登録 |
| `PUT /equipment/{equipment}` | EquipmentController@update | 備品更新 |

### フロントエンド

Bladeテンプレートのみ（SPA無し）。ビューは `src/resources/views/` 配下。

## 注意事項

- コードの編集は `src/` 配下で行う。`overlay/` はコンテナイメージに焼き込まれる初期テンプレートであり、起動後の変更は `src/` 側に反映する
- シーダーは冪等に設計されている（既にデータがあればスキップ）。毎回 `--seed` 付きで実行しても安全
- アプリURL: http://localhost:8000 / 貸出一覧: http://localhost:8000/loans / 備品管理一覧: http://localhost:8000/equipment
