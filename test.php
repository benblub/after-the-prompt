<?php

declare(strict_types=1);

require __DIR__ . '/availability.php';

function checkCase(string $label, array $actual, array $expected): void
{
    // Ignore field order at the top level of the result.
    ksort($actual);
    ksort($expected);
    if ($actual !== $expected) {
        fwrite(STDERR, "Failed: {$label}\n");
        fwrite(STDERR, "Expected\n" . json_encode($expected, JSON_PRETTY_PRINT) . "\n");
        fwrite(STDERR, "Actual\n" . json_encode($actual, JSON_PRETTY_PRINT) . "\n");
        exit(1);
    }
    echo "OK · $label\n";
}

$allowed = loadExample(__DIR__ . '/tests/catalog-allowed.json');
$denied = loadExample(__DIR__ . '/tests/catalog-denied.json');

$initial = $allowed['initialState'];
$initial['User']['colleague'] = ['active' => true, 'role' => 'CatalogManager'];
$inactive = $initial;
$inactive['Variant']['blue-M']['active'] = false;
$deactivate = ['actor' => 'catalog', 'variant' => 'blue-M', 'active' => false];
$second = ['actor' => 'colleague', 'variant' => 'blue-M', 'active' => false];
$activate = ['actor' => 'colleague', 'variant' => 'blue-M', 'active' => true];

// The three rows in the table in Chapter 25. After each call, check
// the entire state, including the other variants.
$firstResult = setAvailability($initial, $deactivate);
checkCase('First deactivation', $firstResult, [
    'outcome' => 'applied',
    'state' => $inactive,
    'changes' => [['variant' => 'blue-M', 'from' => true, 'to' => false]],
    'events' => [[
        'name' => 'Shop.AvailabilityChanged',
        'variant' => 'blue-M', 'actor' => 'catalog', 'active' => false,
    ]],
]);
$secondResult = setAvailability($firstResult['state'], $second);
checkCase('Second click after the coffee break', $secondResult, [
    'outcome' => 'applied', 'state' => $inactive, 'changes' => [], 'events' => [],
]);
checkCase('Reactivation', setAvailability($secondResult['state'], $activate), [
    'outcome' => 'applied',
    'state' => $initial,
    'changes' => [['variant' => 'blue-M', 'from' => false, 'to' => true]],
    'events' => [[
        'name' => 'Shop.AvailabilityChanged',
        'variant' => 'blue-M', 'actor' => 'colleague', 'active' => true,
    ]],
]);

// Check permissions even when the value would stay the same.
foreach ([true, false] as $active) {
    $before = $denied['initialState'];
    $before['Variant']['blue-M']['active'] = $active;
    checkCase($active ? 'Missing role' : 'Missing role on the second click',
        setAvailability($before, $denied['arguments']), [
            'outcome' => 'rejected', 'state' => $before, 'changes' => [], 'events' => [],
            'error' => 'CatalogManagerRequired',
        ]);
}
$disabled = $denied['initialState'];
$disabled['User']['catalog']['active'] = false;
checkCase('Account status before role', setAvailability($disabled, $denied['arguments']), [
    'outcome' => 'rejected', 'state' => $disabled, 'changes' => [], 'events' => [],
    'error' => 'AccountDisabled',
]);

// The two expectations in the book deliberately check different levels of detail.
foreach ([$allowed, $denied] as $case) {
    $result = setAvailability($case['initialState'], $case['arguments']);
    unset($result['state']);
    if ($case === $allowed) {
        unset($result['changes']);
        $result['events'] = array_map(
            static fn(array $event): array => ['name' => $event['name']],
            $result['events']
        );
    }
    checkCase('JSON expectation for ' . $case['initialState']['User']['catalog']['role'],
        $result, $case['expect']);
}

$disabledManager = $allowed['initialState'];
$disabledManager['User']['catalog']['active'] = false;
checkCase('Disabled account with the CatalogManager role',
    setAvailability($disabledManager, $allowed['arguments']), [
        'outcome' => 'rejected', 'state' => $disabledManager, 'changes' => [], 'events' => [],
        'error' => 'AccountDisabled',
    ]);
