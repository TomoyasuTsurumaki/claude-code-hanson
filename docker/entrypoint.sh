#!/usr/bin/env bash
set -e

APP_DIR=/var/www/html
OVERLAY_DIR=/opt/overlay
cd "$APP_DIR"

# ------------------------------------------------------------
# 1. Laravel本体が無ければ新規作成 (初回起動時のみ)
# ------------------------------------------------------------
FIRST_BOOT=0
if [ ! -f "$APP_DIR/composer.json" ]; then
  FIRST_BOOT=1
  echo "==> Laravel 13 プロジェクトを新規作成します（初回のみ・数分かかります）..."
  # 空ディレクトリ管理用の .gitkeep 等が残っているとcomposerに
  # 「ディレクトリが空ではない」と判定されて失敗するため、事前に削除する
  find "$APP_DIR" -mindepth 1 -maxdepth 1 -name ".gitkeep" -delete
  composer create-project laravel/laravel:^13.0 . --prefer-dist --no-interaction
fi

# ------------------------------------------------------------
# 2. 依存パッケージのインストール（vendorが無い場合）
# ------------------------------------------------------------
if [ ! -d vendor ]; then
  echo "==> composer install を実行します..."
  composer install --no-interaction --prefer-dist
fi

# ------------------------------------------------------------
# 3. ハンズオン用「備品貸出管理」機能の組み込み（初回起動時のみ）
# ------------------------------------------------------------
if [ "$FIRST_BOOT" = "1" ]; then
  echo "==> ハンズオン用の初期機能（備品貸出管理）を組み込みます..."

  cp -r "$OVERLAY_DIR/app/." app/
  cp -r "$OVERLAY_DIR/resources/." resources/
  cp -r "$OVERLAY_DIR/database/migrations/." database/migrations/
  cp "$OVERLAY_DIR/database/seeders/CategorySeeder.php" database/seeders/CategorySeeder.php
  cp "$OVERLAY_DIR/database/seeders/EquipmentLoanSeeder.php" database/seeders/EquipmentLoanSeeder.php
  cp "$OVERLAY_DIR/database/seeders/DatabaseSeeder.php" database/seeders/DatabaseSeeder.php

  cat "$OVERLAY_DIR/routes/web-additions.txt" >> routes/web.php
fi

# ------------------------------------------------------------
# 4. .env の準備とDocker用DB接続情報の反映
#    Laravel 13のデフォルト .env.example はSQLite想定になっており、
#    DB_HOST等がコメントアウトされているため、単純な sed 置換では反映されない。
#    そのため既存のDB_*系の行（コメントアウト含む）を一旦全て削除してから、
#    MySQL接続用の値を確実に追記する。
# ------------------------------------------------------------
if [ ! -f .env ]; then
  cp .env.example .env
fi

sed -i '/^#\?\s*DB_CONNECTION=/d' .env
sed -i '/^#\?\s*DB_HOST=/d' .env
sed -i '/^#\?\s*DB_PORT=/d' .env
sed -i '/^#\?\s*DB_DATABASE=/d' .env
sed -i '/^#\?\s*DB_USERNAME=/d' .env
sed -i '/^#\?\s*DB_PASSWORD=/d' .env

cat >> .env << EOF
DB_CONNECTION=mysql
DB_HOST=db
DB_PORT=3306
DB_DATABASE=${DB_DATABASE:-laravel}
DB_USERNAME=${DB_USERNAME:-laravel}
DB_PASSWORD=${DB_PASSWORD:-secret}
EOF

# ------------------------------------------------------------
# 5. APP_KEY が無ければ生成
# ------------------------------------------------------------
if ! grep -q "^APP_KEY=base64" .env; then
  php artisan key:generate --force
fi

chmod -R 775 storage bootstrap/cache 2>/dev/null || true

# ------------------------------------------------------------
# 6. DBコンテナの起動待ち
# ------------------------------------------------------------
echo "==> DB(mysql)の起動を待っています..."
until (echo > /dev/tcp/db/3306) 2>/dev/null; do
  sleep 2
done
sleep 3

# ------------------------------------------------------------
# 7. マイグレーション + シード実行
#    毎回 --seed 付きで実行する。
#
#    注意：composer.json の有無で判定する FIRST_BOOT は、
#    「Laravelプロジェクトを新規生成すべきか」の判定には使えるが、
#    「シードすべきか」の判定には使えない。参加者がgit clone してきた場合、
#    composer.json はリポジトリに含まれているため FIRST_BOOT=0 になる一方、
#    MySQLコンテナ（db）は新規に立ち上がるため中身は空、というケースが
#    普通に起こるため。
#
#    そのため、シードするかどうかはDBの中身で判定せず、常に --seed を付けて実行し、
#    重複投入の防止は EquipmentLoanSeeder 側の冪等性（既にデータがあればスキップ）に任せる。
# ------------------------------------------------------------
echo "==> マイグレーション＋初期データ投入を実行します..."
until php artisan migrate --seed --force; do
  echo "失敗しました。5秒後に再試行します..."
  sleep 5
done

# ------------------------------------------------------------
# 8. フロント資材のビルド（初回のみ）
# ------------------------------------------------------------
if [ -f package.json ] && [ ! -d node_modules ]; then
  echo "==> npm install / npm run build を実行します..."
  npm install
  npm run build
fi

echo ""
echo "=================================================="
echo " Laravel 13 起動完了: http://localhost:8000"
echo " 備品貸出一覧        : http://localhost:8000/loans"
echo "=================================================="
echo ""

exec php artisan serve --host=0.0.0.0 --port=8000
