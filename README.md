# Claude Code勉強会 ハンズオン環境（Laravel 13 + Docker Compose）

`docker compose up --build -d` だけで、Laravel 13の環境構築から
ハンズオン用の初期機能（備品貸出管理）の組み込みまで自動で完了します。

## 構成

- **PHP**: 8.3（Laravel 13の要件 `^8.3` を満たすバージョン）
- **フレームワーク**: Laravel 13（コンテナ初回起動時に自動で `composer create-project` されます）
- **DB**: MySQL 8.0
- **フロント**: Bladeのみ
- **Webサーバー**: `php artisan serve`（学習用途のため、Nginx等は使わずシンプルな構成）
- **初期機能**: 備品貸出管理（一覧表示＋返却ボタン）― ハンズオンの土台となる、あらかじめ用意された「既存機能」

## 必要なもの

- Docker / Docker Compose が使える環境（Docker Desktop など）
- 空きポート: `8000`（Laravel）、`3306`（MySQL）

## 使い方

### 1. 起動

```bash
docker compose up --build -d
```

`Makefile` を使ってもOKです（バックグラウンド起動）。

```bash
make init      # 初回起動（build と同じ）
make build     # ビルドしてバックグラウンド起動
make up        # ビルドせずバックグラウンド起動（2回目以降）
make down      # 停止
make restart   # down → up
make ps        # コンテナの状態確認
```

初回のみ、コンテナ起動時に以下が**全自動**で実行されます（数分かかります）。

1. `composer create-project laravel/laravel:^13.0` で `src/` 配下にLaravel本体を生成
2. ハンズオン用の初期機能（`app/Models`、`Controller`、Bladeビュー、マイグレーション、シーダー、ルート）を組み込み
3. `.env` をDocker用のDB接続情報（`DB_HOST=db` 等）で自動設定
4. `php artisan key:generate`
5. DBの起動待ち → `php artisan migrate --seed`（初期の貸出データを投入）
6. `npm install && npm run build`
7. `php artisan serve` でサーバー起動

ターミナルに以下が表示されたら起動完了です。

```
Laravel 13 起動完了: http://localhost:8000
備品貸出一覧        : http://localhost:8000/loans
```

`http://localhost:8000/loans` にアクセスし、備品の貸出一覧と「返却する」ボタンが
表示されれば準備完了です。

### 2. 2回目以降の起動

```bash
docker compose up
```

`src/` 配下には既にLaravelプロジェクトが存在するため、上記の初回セットアップ（1〜2, 6）はスキップされ、
マイグレーション確認とサーバー起動のみが行われます。
シードは毎回実行されますが、既にデータが入っている場合は自動的にスキップされるため、
重複してデータが増えることはありません。

### 3. 停止・リセット

```bash
docker compose down
```

DBデータも含めて完全に削除し、まっさらな状態に戻したい場合:

```bash
docker compose down -v
rm -rf src
```

## ハンズオンの進め方

このリポジトリは「初期機能（備品貸出管理）が既にある状態のプロジェクト」です。
お第に沿ってご自身でコードを書かずClaude Codeのみで実装していきます。

## よく使う操作

Laravelプロジェクト本体は `src/` 配下に生成されます。以降はこのディレクトリを
普段のエディタ（VS Code等）やClaude Codeで直接編集してください。

### artisanコマンドを実行する

```bash
docker compose exec app php artisan migrate
docker compose exec app php artisan make:model Foo -m
docker compose exec app php artisan tinker
```

### composerパッケージを追加する

```bash
docker compose exec app composer require xxxxx/yyyyy
```

### MySQLに直接接続する

```bash
docker compose exec db mysql -u laravel -psecret laravel
```

接続情報（GUIツールから接続する場合）:

| 項目 | 値 |
|---|---|
| Host | localhost |
| Port | 3306 |
| Database | laravel |
| Username | laravel |
| Password | secret |

### ログを見る

```bash
docker compose logs -f app
```

## ディレクトリ構成

```
.
├── docker-compose.yml     # コンテナ定義（app / db）
├── Dockerfile             # PHP 8.3 + Composer + Node.js 22系 のイメージ定義
├── Makefile               # docker compose操作のショートカット
├── docker/
│   └── entrypoint.sh      # Laravel生成〜初期機能組み込み〜DB待機〜migrate/seed〜サーバー起動を自動化
├── overlay/                # ハンズオン用の初期機能一式（コンテナに同梱され、初回起動時にsrc/へ自動コピーされる）
│   ├── app/
│   ├── resources/
│   ├── database/
│   └── routes/
├── src/                    # Laravel本体（初回起動時に自動生成される。今は空）
├── SPEC-01-return-comment.md    # お題1（全員）：返却時コメント必須化
├── SPEC-02-status-filter.md     # お題2（発展）：延滞可視化＋ステータス絞り込み
├── SPEC-03-refactor-to-convention.md # お題3（さらに発展）：既存規約への統一
├── facilitator-guide.md    # 主催者向け進行ガイド
└── README.md
```

## トラブルシューティング

- **`docker compose up` 後、8000番にアクセスできない**
  → 初回はLaravelのインストールに数分かかります。ターミナルのログで
  `Laravel 13 起動完了` と表示されるまでお待ちください。

- **ポートが衝突する（Address already in use）**
  → `docker-compose.yml` の `ports` を `"8000:8000"` → `"8001:8000"` のように変更してください。

- **マイグレーションが失敗し続ける**
  → `docker compose logs -f db` でMySQL側のログを確認してください。
  一度 `docker compose down -v` でDBデータを作り直すと解決することが多いです。

- **一からやり直したい**
  → `docker compose down -v && rm -rf src` で完全に初期状態に戻せます。
  次回 `docker compose up --build` 時に、初期機能の組み込みからやり直されます。

- **`npm run build` で `styleText` 関連のエラーが出る**
  → イメージのビルドキャッシュが古いままの可能性があります。
  `docker compose build --no-cache app` で作り直してください。
