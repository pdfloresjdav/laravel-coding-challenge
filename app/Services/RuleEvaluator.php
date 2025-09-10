<?php

namespace App\Services;

use App\Models\User;

class RuleEvaluator
{
    public function evaluate(User $user, array $rules): bool
    {
        foreach ($rules as $rule) {
            $value = data_get($user, $rule['field']);
            $operator = $rule['operator'];
            $expected = $rule['value'];

            if (!$this->compare($value, $operator, $expected)) {
                return false;
            }
        }
        return true;
    }

    protected function compare($value, string $operator, $expected): bool
    {
        return match($operator) {
            '==' => $value == $expected,
            '!=' => $value != $expected,
            'in' => in_array($value, (array) $expected),
            'not_in' => !in_array($value, (array) $expected),
            '>' => $value > $expected,
            '<' => $value < $expected,
            'contains' => str_contains((string)$value, (string)$expected),
            default => false,
        };
    }
}
