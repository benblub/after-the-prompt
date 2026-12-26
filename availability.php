<?php

declare(strict_types=1);

// The rule from Chapter 23, written by hand in PHP.
// The caller decides whether to keep the new state.
function setAvailability(array $state, array $arguments): array
{
    $actorId = $arguments['actor'];
    $variantId = $arguments['variant'];
    $requested = $arguments['active'];
    $user = $state['User'][$actorId] ?? null;
    $previous = $state['Variant'][$variantId]['active'] ?? null;
    if (!is_bool($requested) || !is_bool($previous)
        || !is_bool($user['active'] ?? null) || !is_string($user['role'] ?? null)) {
        throw new InvalidArgumentException('Check the account, variant, and active fields in the test case.');
    }

    $result = [
        'outcome' => 'rejected',
        'state' => $state,
        'changes' => [],
        'events' => [],
    ];
    if (!$user['active']) {
        return $result + ['error' => 'AccountDisabled'];
    }
    if ($user['role'] !== 'CatalogManager') {
        return $result + ['error' => 'CatalogManagerRequired'];
    }

    $result['outcome'] = 'applied';
    if ($previous !== $requested) {
        $result['state']['Variant'][$variantId]['active'] = $requested;
        $result['changes'][] = ['variant' => $variantId, 'from' => $previous, 'to' => $requested];
        $result['events'][] = [
            'name' => 'Shop.AvailabilityChanged',
            'variant' => $variantId,
            'actor' => $actorId,
            'active' => $requested,
        ];
    }
    return $result;
}

function loadExample(string $path): array
{
    if (!is_file($path) || !is_readable($path)) {
        throw new InvalidArgumentException('The local example file is missing or unreadable.');
    }
    $example = json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
    if (($example['command'] ?? null) !== 'SetAvailability'
        || !is_array($example['initialState'] ?? null)
        || !is_string($example['arguments']['actor'] ?? null)
        || !is_string($example['arguments']['variant'] ?? null)
        || !is_bool($example['arguments']['active'] ?? null)) {
        throw new InvalidArgumentException('Expected a test case for SetAvailability.');
    }
    return $example;
}
