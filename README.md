# LG PDF Splitter

`input/` フォルダに入れたPDFを、2ページごとに分割するPHP製の簡易ツールです。

## できること

- `input/` 内のPDFを1件だけ読み込む
- 2ページごとにPDFを分割する
- 分割結果を `output/` に保存する
- 処理後の元PDFを `processed/` に移動する

## 使い方

PDFを `input/` フォルダに1つだけ入れます。

```bash
php split.php
```

フォルダ構成
lg-pdf-splitter/
├── input/
├── output/
├── processed/
├── src/
├── vendor/
├── composer.json
└── split.php
注意

input/ にPDFが0件、または2件以上ある場合は処理を止めます。

コピー機でスキャンしたPDFの一部は、FPDIで読み込めない場合があります。
その場合は、一度「Microsoft Print to PDF」などで保存し直してから実行します。

セットアップ

```bash
composer install
```

## 使用ライブラリ

- setasign/fpdi-fpdf
