<?php

declare(strict_types=1);

namespace Vitamin2\Juicebox\Features\SchemaOrg\Contracts;

use Generator;
use Spatie\SchemaOrg\BaseType;
use Spatie\SchemaOrg\Contracts\ThingContract;

interface Schema
{
    public static function label(): string;

    /** @return (BaseType&ThingContract)|array<int, BaseType&ThingContract>|Generator<int, BaseType&ThingContract> */
    public function schema(): (BaseType&ThingContract)|iterable;
}
