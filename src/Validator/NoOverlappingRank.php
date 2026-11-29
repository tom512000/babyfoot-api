<?php

namespace App\Validator;

use Attribute;
use Symfony\Component\Validator\Constraint;

#[Attribute(Attribute::TARGET_CLASS)]
final class NoOverlappingRank extends Constraint
{
    public string $message = 'Ce palier chevauche le rang « {{ rank }} » ({{ min }} – {{ max }} points).';

    public function getTargets(): string
    {
        return self::CLASS_CONSTRAINT;
    }
}
