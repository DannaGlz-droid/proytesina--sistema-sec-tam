<?php

use App\Models\User;

it('formats a ten-digit Mexican phone without changing its telephone link', function () {
    $user = new User(['phone' => '8341410720']);

    expect($user->formattedPhone())->toBe('(834) 141-0720')
        ->and($user->phoneHref())->toBe('+528341410720');
});

it('recognizes a stored Mexican country code', function () {
    $user = new User(['phone' => '+52 834 141 0720']);

    expect($user->formattedPhone())->toBe('+52 (834) 141-0720')
        ->and($user->formattedPhone(true))->toBe('+52 (834) 141-0720')
        ->and($user->phoneHref())->toBe('+528341410720');
});

it('preserves nonstandard phone values instead of guessing their format', function () {
    $user = new User(['phone' => '12345']);

    expect($user->formattedPhone())->toBe('12345');
});
