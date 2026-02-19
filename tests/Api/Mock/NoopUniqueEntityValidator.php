<?php

namespace App\Tests\Api\Mock;

use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;

final class NoopUniqueEntityValidator extends ConstraintValidator
{
    public function validate(mixed $value, Constraint $constraint): void
    {
        // Validator desactive en tests API mock pour eviter tout acces DB.
    }
}
