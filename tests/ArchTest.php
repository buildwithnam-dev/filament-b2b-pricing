<?php

declare(strict_types=1);

arch('strict types are enabled everywhere')
    ->expect('BuildWithNam\B2BPricing')
    ->toUseStrictTypes();

arch('no debugging helpers remain in source code')
    ->expect(['dd', 'dump', 'ray', 'var_dump', 'print_r'])
    ->not->toBeUsed();

arch('enums are backed enums')
    ->expect('BuildWithNam\B2BPricing\Enums')
    ->toBeEnums()
    ->toBeStringBackedEnums();

arch('domain namespaces do not depend on Filament')
    ->expect([
        'BuildWithNam\B2BPricing\Pricing',
        'BuildWithNam\B2BPricing\Models',
        'BuildWithNam\B2BPricing\Enums',
        'BuildWithNam\B2BPricing\Contracts',
        'BuildWithNam\B2BPricing\Concerns',
        'BuildWithNam\B2BPricing\Exceptions',
        'BuildWithNam\B2BPricing\Support',
    ])
    ->not->toUse('Filament');

arch('pricing DTOs are final readonly')
    ->expect([
        'BuildWithNam\B2BPricing\Pricing\Candidate',
        'BuildWithNam\B2BPricing\Pricing\PriceResult',
        'BuildWithNam\B2BPricing\Pricing\LoadedCandidates',
    ])
    ->toBeFinal()
    ->toBeReadonly();
