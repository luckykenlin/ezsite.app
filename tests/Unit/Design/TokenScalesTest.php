<?php

declare(strict_types=1);

use App\Design\RadiusScale;

it('emits the full DaisyUI radius variable set, growing strictly across the scale', function (): void {
    $boxRadii = [];

    foreach (RadiusScale::cases() as $scale) {
        $variables = $scale->variables();

        expect(array_keys($variables))->toBe(['--radius-selector', '--radius-field', '--radius-box'])
            ->and($variables)->each->toMatch('/^(0|\d+(\.\d+)?rem)$/');

        $boxRadii[] = (float) $variables['--radius-box'];
    }

    // The steps form an ordered scale — each one's box radius strictly grows.
    expect($boxRadii)->toBe(collect($boxRadii)->unique()->sort()->values()->all());
});
