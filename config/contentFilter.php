<?php
function filterBadWords($text) {
    $badWords = require __DIR__ . '/badWords.php';
    $filtered = $text;
    foreach ($badWords as $word) {
        $pattern = '/\b' . preg_quote($word, '/') . '\b/ui';
        $filtered = preg_replace_callback($pattern, function ($m) {
            return str_repeat('*', strlen($m[0]));
        }, $filtered);
    }
    return $filtered;
}
