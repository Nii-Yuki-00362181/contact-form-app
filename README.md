# COACHTECH お問い合わせフォーム

## 概要

ユーザーがWebブラウザからお問い合わせを送信し、管理者がログイン後に一覧・検索・詳細確認・削除・CSVエクスポート・タグ管理を行えるお問い合わせ管理アプリケーションです。
Bladeテンプレートとセッション認証（Laravel Fortify）による Traditional Web 構成で実装し、応用機能としてお問い合わせデータをCRUD操作できる公開API（認証不要）を提供します。

### 主な機能

- お問い合わせフォーム（入力 → 確認 → 送信 → サンクスページ）
    - カテゴリ（お問い合わせの種類）の選択、タグの複数選択
    - FormRequest によるバリデーションと日本語エラーメッセージ
- 管理者登録・ログイン・ログアウト（Laravel Fortify、ログイン試行は 5回/分 に制限）
- 管理画面
    - お問い合わせ一覧（7件ごとのページネーション）
    - 名前・メールアドレス（部分一致）、性別、お問い合わせの種類、日付による検索とリセット
    - お問い合わせ詳細表示・削除
    - 検索条件に一致するデータのCSVエクスポート（BOM付きUTF-8）
    - タグの追加・編集・削除
- 公開API（`/api/v1/contacts`）によるお問い合わせの一覧・詳細・作成・更新・削除

## ER図

![ER図](docs/er.png)

## 環境構築手順

### 前提

- Docker Desktop がインストールされ、起動していること
- Windows の場合は WSL2（Ubuntu）上で作業すること

### 1. リポジトリをクローン

```bash
git clone https://github.com/Nii-Yuki-00362181/contact-form-app.git
cd contact-form-app
```

### 2. Composer パッケージのインストール

Sail がまだ使えない状態のため、Composer 入りの Docker イメージで `vendor` を作成します。

```bash
docker run --rm \
    -u "$(id -u):$(id -g)" \
    -v "$(pwd):/var/www/html" \
    -w /var/www/html \
    -e COMPOSER_CACHE_DIR=/tmp/composer_cache \
    laravelsail/php82-composer:latest \
    composer install --ignore-platform-reqs
```

### 3. 環境変数ファイルの作成

```bash
cp .env.example .env
```

`.env` のデータベース接続情報が以下と一致していることを確認します（`DB_HOST` はコンテナ名の `mysql` です）。

```dotenv
DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=laravel
DB_USERNAME=sail
DB_PASSWORD=password
```

### 4. Sail の起動とエイリアス設定

```bash
./vendor/bin/sail up -d

# zsh の場合
echo "alias sail='[ -f sail ] && bash sail || bash vendor/bin/sail'" >> ~/.zshrc
# bash の場合
echo "alias sail='[ -f sail ] && bash sail || bash vendor/bin/sail'" >> ~/.bashrc

exec $SHELL
```

> Apple Silicon の Mac で `no matching manifest for linux/arm64/v8` と表示される場合は、`compose.yaml` の mysql サービスに `platform: 'linux/amd64'` を追加してください。

### 5. アプリケーションキーの生成・マイグレーション・初期データ投入

```bash
sail artisan key:generate
sail artisan migrate --seed
```

データベースを作り直す場合は `sail artisan migrate:fresh --seed` を実行します。

シーディングで投入される初期データは以下のとおりです。

| テーブル   | 件数 | 内容                                                                                         |
| ---------- | ---- | -------------------------------------------------------------------------------------------- |
| users      | 1件  | テスト用管理者（下記参照）                                                                   |
| categories | 5件  | 商品のお届けについて / 商品の交換について / 商品トラブル / ショップへのお問い合わせ / その他 |
| tags       | 5件  | 質問 / 要望 / 不具合報告 / ご意見 / その他                                                   |
| contacts   | 20件 | Faker（ja_JP）によるダミーデータ。各お問い合わせにタグを1〜3件紐付け                         |

### 6. フロントエンドのセットアップ

```bash
sail npm install
sail npm run dev
```

`sail npm run dev` は起動したままにしておきます（ビルド済みファイルで確認する場合は `sail npm run build`）。

### 7. 動作確認

ブラウザで http://localhost にアクセスします。

### テスト用管理者アカウント

シーディングで以下の管理者が作成されます（`/register` から新規登録も可能です）。

| 項目           | 値               |
| -------------- | ---------------- |
| メールアドレス | test@example.com |
| パスワード     | password         |

### テストの実行

テストは MySQL の `testing` データベースを使用します（`phpunit.xml` で `DB_DATABASE=testing` を指定）。

```bash
# すべてのテストを実行
sail artisan test

# カバレッジ付きで実行
sail artisan test --coverage
```

カバレッジの計測には Xdebug が必要です。`.env` に以下が設定されていることを確認し、設定を変更した場合はコンテナを再起動してください。

```dotenv
SAIL_XDEBUG_MODE=develop,debug,coverage
```

```bash
sail down && sail up -d
```

### コード整形の確認

```bash
sail bin pint --test
```

## 使用技術

| 分類           | 技術                                        |
| -------------- | ------------------------------------------- |
| 言語           | PHP 8.2                                     |
| フレームワーク | Laravel 10.x                                |
| 認証           | Laravel Fortify                             |
| データベース   | MySQL 8.0                                   |
| Webサーバー    | Nginx                                       |
| フロントエンド | Blade, Vite, Tailwind CSS ^3.4.0, Alpine.js |
| 開発環境       | Docker, Laravel Sail, phpMyAdmin            |
| コード整形     | Laravel Pint                                |

## APIエンドポイント一覧

認証は不要です。リクエスト・レスポンスはJSON形式で、バリデーションエラー時は `422 Unprocessable Content` と日本語のエラーメッセージを返します。

| メソッド | パス                         | 概要                                                       | 成功時ステータス |
| -------- | ---------------------------- | ---------------------------------------------------------- | ---------------- |
| GET      | `/api/v1/contacts`           | お問い合わせ一覧の取得（新着順、ページネーション・検索可） | 200 OK           |
| GET      | `/api/v1/contacts/{contact}` | お問い合わせ詳細の取得（category・tags をネスト）          | 200 OK           |
| POST     | `/api/v1/contacts`           | お問い合わせの作成                                         | 201 Created      |
| PUT      | `/api/v1/contacts/{contact}` | お問い合わせの更新                                         | 200 OK           |
| DELETE   | `/api/v1/contacts/{contact}` | お問い合わせの削除                                         | 204 No Content   |

### 一覧取得の検索パラメータ

すべて任意です。複数のパラメータを同時に指定できます。

| パラメータ    | 内容                                             |
| ------------- | ------------------------------------------------ |
| `keyword`     | 姓・名・メールアドレスの部分一致（255文字以内）  |
| `gender`      | 性別（1:男性, 2:女性, 3:その他。未指定ですべて） |
| `category_id` | カテゴリID（存在するIDのみ）                     |
| `date`        | 作成日（`YYYY-MM-DD`）                           |
| `page`        | ページ番号（1以上、初期値 1）                    |
| `per_page`    | 1ページあたりの件数（1〜100、初期値 20）         |

例：`GET /api/v1/contacts?keyword=山田&gender=1&category_id=1&date=2026-11-26&page=1&per_page=10`

### 作成・更新のリクエスト例

```json
{
    "first_name": "山田",
    "last_name": "太郎",
    "gender": 1,
    "email": "test@example.com",
    "tel": "08012345678",
    "address": "東京都渋谷区千駄ヶ谷1-2-3",
    "building": "千駄ヶ谷マンション101",
    "category_id": 1,
    "tag_ids": [1, 2],
    "detail": "届いた商品が注文した商品ではありませんでした。"
}
```

### レスポンス例（詳細取得）

```json
{
    "data": {
        "id": 1,
        "category": { "id": 1, "content": "商品のお届けについて" },
        "first_name": "山田",
        "last_name": "太郎",
        "gender": 1,
        "email": "test@example.com",
        "tel": "08012345678",
        "address": "東京都渋谷区千駄ヶ谷1-2-3",
        "building": "千駄ヶ谷マンション101",
        "detail": "届いた商品が注文した商品ではありませんでした。",
        "tags": [
            { "id": 1, "name": "質問" },
            { "id": 2, "name": "要望" }
        ],
        "created_at": "2026-11-26 17:00:00",
        "updated_at": "2026-11-26 17:00:00"
    }
}
```

一覧取得では `data` 配列に加えて、`meta`（`current_page`, `last_page`, `per_page`, `total` など）と `links` が返されます。

削除（`DELETE /api/v1/contacts/{contact}`）に成功した場合は、ボディなしで `204 No Content` を返します。

### エラーレスポンス例

存在しないIDを指定した場合（詳細取得・更新・削除）は `404 Not Found` を返します。

```json
{
    "error": "お問い合わせが見つかりませんでした。"
}
```

バリデーションエラーの場合は `422 Unprocessable Content` を返します。

```json
{
    "message": "姓を入力してください （他 1 件のエラー）",
    "errors": {
        "first_name": ["姓を入力してください"],
        "tel": ["電話番号はハイフンなしの10〜11桁で入力してください"]
    }
}
```

## ルーティング（Web）

| メソッド | パス                        | 概要                                            | 認証 |
| -------- | --------------------------- | ----------------------------------------------- | ---- |
| GET      | `/`                         | お問い合わせフォーム入力ページ                  | 不要 |
| POST     | `/contacts/confirm`         | 入力内容のバリデーション・確認ページ表示        | 不要 |
| POST     | `/contacts`                 | お問い合わせの保存                              | 不要 |
| GET      | `/thanks`                   | サンクスページ                                  | 不要 |
| GET      | `/register`                 | 管理者登録画面                                  | 不要 |
| POST     | `/register`                 | 管理者登録                                      | 不要 |
| GET      | `/login`                    | ログイン画面                                    | 不要 |
| POST     | `/login`                    | ログイン                                        | 不要 |
| POST     | `/logout`                   | ログアウト                                      | 必要 |
| GET      | `/admin`                    | 管理画面（一覧・検索・タグ管理）                | 必要 |
| GET      | `/admin/contacts/{contact}` | お問い合わせ詳細ページ                          | 必要 |
| DELETE   | `/admin/contacts/{contact}` | お問い合わせの削除                              | 必要 |
| GET      | `/contacts/export`          | 検索条件に一致するお問い合わせのCSVエクスポート | 必要 |
| POST     | `/admin/tags`               | タグの追加                                      | 必要 |
| GET      | `/admin/tags/{tag}/edit`    | タグ編集ページ                                  | 必要 |
| PUT      | `/admin/tags/{tag}`         | タグの更新                                      | 必要 |
| DELETE   | `/admin/tags/{tag}`         | タグの削除                                      | 必要 |

## 開発環境URL

| 用途                 | URL                       |
| -------------------- | ------------------------- |
| お問い合わせフォーム | http://localhost/         |
| 管理者登録           | http://localhost/register |
| ログイン             | http://localhost/login    |
| 管理画面             | http://localhost/admin    |
| phpMyAdmin           | http://localhost:8080     |

## 作成者

鈴木　幸成
