<?php

namespace LeonC\LgPdfSplitter;

use setasign\Fpdi\Fpdi;

class PdfSplitter
{
    private string $input_dir;
    private string $output_dir;
    private string $processed_dir;
    private int $split_pages;

    public function __construct(
        string $input_dir,
        string $output_dir,
        string $processed_dir,
        int $split_pages = 2
    ) {
        $this->input_dir = rtrim($input_dir, '/\\');
        $this->output_dir = rtrim($output_dir, '/\\');
        $this->processed_dir = rtrim($processed_dir, '/\\');
        $this->split_pages = $split_pages;
    }

    public function run(): void
    {
        $this->ensureDirectoryExists($this->input_dir);
        $this->ensureDirectoryExists($this->output_dir);
        $this->ensureDirectoryExists($this->processed_dir);

        $input_pdf_path = $this->findSinglePdf();

        $timestamp = date('Ymd_His');
        $output_run_dir = $this->output_dir . DIRECTORY_SEPARATOR . $timestamp;

        $this->ensureDirectoryExists($output_run_dir);

        $base_name = pathinfo($input_pdf_path, PATHINFO_FILENAME);
        $safe_base_name = $this->sanitizeFileName($base_name);

        $page_count = $this->getPageCount($input_pdf_path);

        echo "読み込み対象: {$input_pdf_path}" . PHP_EOL;
        echo "総ページ数: {$page_count}" . PHP_EOL;
        echo "分割単位: {$this->split_pages}ページ" . PHP_EOL;

        for ($start_page = 1; $start_page <= $page_count; $start_page += $this->split_pages) {
            $end_page = min($start_page + $this->split_pages - 1, $page_count);

            $output_file_name = sprintf(
                '%s__pages-%03d-%03d.pdf',
                $safe_base_name,
                $start_page,
                $end_page
            );

            $output_pdf_path = $output_run_dir . DIRECTORY_SEPARATOR . $output_file_name;

            $this->createSplitPdf($input_pdf_path, $output_pdf_path, $start_page, $end_page);

            echo "出力完了: {$output_pdf_path}" . PHP_EOL;
        }

        $processed_pdf_path = $this->buildProcessedPath($input_pdf_path, $timestamp);
        $this->moveToProcessed($input_pdf_path, $processed_pdf_path);

        echo "処理済みへ移動: {$processed_pdf_path}" . PHP_EOL;
        echo "完了" . PHP_EOL;
    }

    private function findSinglePdf(): string
    {
        $pdf_files = glob($this->input_dir . DIRECTORY_SEPARATOR . '*.pdf');

        if ($pdf_files === false) {
            throw new \RuntimeException('inputフォルダの読み取りに失敗しました。');
        }

        if (count($pdf_files) === 0) {
            throw new \RuntimeException('inputフォルダにPDFがありません。');
        }

        if (count($pdf_files) >= 2) {
            throw new \RuntimeException('MVPではinputフォルダ内のPDFは1件だけにしてください。');
        }

        return $pdf_files[0];
    }

    private function getPageCount(string $input_pdf_path): int
    {
        $pdf = new Fpdi();

        return $pdf->setSourceFile($input_pdf_path);
    }

    private function createSplitPdf(
        string $input_pdf_path,
        string $output_pdf_path,
        int $start_page,
        int $end_page
    ): void {
        $pdf = new Fpdi();
        $pdf->setSourceFile($input_pdf_path);

        for ($page = $start_page; $page <= $end_page; $page++) {
            $template_id = $pdf->importPage($page);
            $size = $pdf->getTemplateSize($template_id);

            $orientation = $size['width'] > $size['height'] ? 'L' : 'P';

            $pdf->AddPage($orientation, [$size['width'], $size['height']]);
            $pdf->useTemplate($template_id);
        }

        if (file_exists($output_pdf_path)) {
            throw new \RuntimeException("出力先ファイルが既に存在します: {$output_pdf_path}");
        }

        $pdf->Output('F', $output_pdf_path);
    }

    private function buildProcessedPath(string $input_pdf_path, string $timestamp): string
    {
        $original_file_name = basename($input_pdf_path);
        $safe_file_name = $this->sanitizeFileName($original_file_name);

        return $this->processed_dir . DIRECTORY_SEPARATOR . $timestamp . '__' . $safe_file_name;
    }

    private function moveToProcessed(string $from, string $to): void
    {
        if (file_exists($to)) {
            throw new \RuntimeException("処理済みファイルが既に存在します: {$to}");
        }

        if (!rename($from, $to)) {
            throw new \RuntimeException('処理済みフォルダへの移動に失敗しました。');
        }
    }

    private function ensureDirectoryExists(string $dir): void
    {
        if (is_dir($dir)) {
            return;
        }

        if (!mkdir($dir, 0777, true)) {
            throw new \RuntimeException("フォルダ作成に失敗しました: {$dir}");
        }
    }

    private function sanitizeFileName(string $file_name): string
    {
        // Windowsでファイル名に使えない文字だけを置換する
        $file_name = preg_replace('/[\\\\\/:*?"<>|]/u', '_', $file_name);

        // 前後の空白を削る
        $file_name = trim($file_name);

        // 空になった場合の保険
        if ($file_name === '') {
            return 'untitled';
        }

        return $file_name;
    }
}
