<?php

namespace App\Validator;

use Symfony\Component\Validator\Constraint;

#[\Attribute]
class ValidIsbn extends Constraint
{
    public string $message = 'The ISBN "{{ value }}" is not valid.';

    public function validatedBy(): string
    {
        return static::class . 'Validator';
    }
}
