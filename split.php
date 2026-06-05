<?php

require __DIR__ . '/vendor/autoload.php';

use LeonC\LgPdfSplitter\PdfSplitter;

$splitter = new PdfSplitter(
    __DIR__ . '/input',
    __DIR__ . '/output',
    __DIR__ . '/processed',
    2
);

try {
    $splitter->run();
} catch (Throwable $e) {
    echo 'エラー: ' . $e->getMessage() . PHP_EOL;
    exit(1);
}
