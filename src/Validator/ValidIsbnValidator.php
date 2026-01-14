<?php

namespace App\Validator;

use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

class ValidIsbnValidator extends ConstraintValidator
{
    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof ValidIsbn) {
            throw new UnexpectedTypeException($constraint, ValidIsbn::class);
        }

        if (null === $value || '' === $value) {
            return;
        }

        if (!is_string($value)) {
            throw new UnexpectedTypeException($value, 'string');
        }

        // Remove hyphens and spaces
        $isbn = str_replace(['-', ' '], '', $value);

        // Check if it's a valid ISBN-10 or ISBN-13
        if (!$this->isValidIsbn10($isbn) && !$this->isValidIsbn13($isbn)) {
            $this->context->buildViolation($constraint->message)
                ->setParameter('{{ value }}', $value)
                ->addViolation();
        }
    }

    private function isValidIsbn10(string $isbn): bool
    {
        if (strlen($isbn) !== 10) {
            return false;
        }

        $sum = 0;
        for ($i = 0; $i < 9; $i++) {
            if (!is_numeric($isbn[$i])) {
                return false;
            }
            $sum += (int)$isbn[$i] * (10 - $i);
        }

        $lastChar = $isbn[9];
        if ($lastChar === 'X') {
            $sum += 10;
        } elseif (is_numeric($lastChar)) {
            $sum += (int)$lastChar;
        } else {
            return false;
        }

        return $sum % 11 === 0;
    }

    private function isValidIsbn13(string $isbn): bool
    {
        if (strlen($isbn) !== 13) {
            return false;
        }

        if (!is_numeric($isbn)) {
            return false;
        }

        $sum = 0;
        for ($i = 0; $i < 12; $i++) {
            $multiplier = ($i % 2 === 0) ? 1 : 3;
            $sum += (int)$isbn[$i] * $multiplier;
        }

        $checkDigit = (10 - ($sum % 10)) % 10;
        return $checkDigit === (int)$isbn[12];
    }
}
