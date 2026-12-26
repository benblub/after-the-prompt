<?php

declare(strict_types=1);

require __DIR__ . '/availability.php';

if (!in_array($argc, [2, 3], true) || ($argc === 3 && $argv[2] !== '--twice')) {
    fwrite(STDERR, "Usage: php example.php tests/catalog-allowed.json [--twice]\n");
    exit(2);
}

try {
    $example = loadExample($argv[1]);
    $state = $example['initialState'];
    $arguments = $example['arguments'];
    $count = $argc === 3 ? 2 : 1;
    $results = [];
    for ($i = 1; $i <= $count; ++$i) {
        $result = setAvailability($state, $arguments);
        $results[] = ['call' => $i, 'before' => $state['Variant'][$arguments['variant']]['active']] + $result;
        $state = $result['state'];
    }
    echo json_encode($results, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR), PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
