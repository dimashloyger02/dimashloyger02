<?php
header('Content-Type: text/plain; charset=utf-8');

foreach ([
    'public (рядом со скриптом)' => __DIR__ . '/_test.txt',
    'корень репо'                => __DIR__ . '/../_test.txt',
] as $label => $path) {
    $ok = @file_put_contents($path, 'test ' . date('c'));
    echo $label . ': ' . ($ok !== false ? "ЗАПИСАЛОСЬ ({$ok} байт)" : 'ОТКАЗАНО — нет прав') . "\n";
}