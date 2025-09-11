<?php

namespace App\Services;

use App\Models\User;

/**
 * Dynamic Rule Engine for Policy-like System
 * 
 * This class provides a flexible rule evaluation system that can dynamically check
 * if a user can perform a given action based on JSON rules stored in the database.
 * 
 * The RuleEvaluator supports various operators and can work with nested user attributes
 * using Laravel's data_get() helper function.
 * 
 * @package App\Services
 * @author Laravel Coding Challenges
 * @version 1.0.0
 */
class RuleEvaluator
{
    /**
     * Evaluate a set of rules against a user model
     * 
     * This method processes an array of rules and returns true only if ALL rules
     * are satisfied. If any rule fails, the evaluation stops and returns false.
     * 
     * @param User $user The user model to evaluate rules against
     * @param array $rules Array of rule definitions, each containing:
     *                    - 'field': The user attribute to check (supports dot notation)
     *                    - 'operator': The comparison operator to use
     *                    - 'value': The expected value to compare against
     * 
     * @return bool True if all rules pass, false otherwise
     * 
     * @example
     * ```php
     * $rules = [
     *     ['field' => 'role', 'operator' => '==', 'value' => 'staff'],
     *     ['field' => 'email_verified_at', 'operator' => '!=', 'value' => null],
     *     ['field' => 'profile.age', 'operator' => '>', 'value' => 18]
     * ];
     * 
     * $evaluator = new RuleEvaluator();
     * $canAccess = $evaluator->evaluate($user, $rules);
     * ```
     */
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

    /**
     * Compare a value against an expected value using the specified operator
     * 
     * This method handles all supported comparison operators and provides
     * type-safe comparisons where appropriate.
     * 
     * @param mixed $value The actual value from the user model
     * @param string $operator The comparison operator to use
     * @param mixed $expected The expected value to compare against
     * 
     * @return bool True if the comparison passes, false otherwise
     * 
     * @throws \InvalidArgumentException When an unsupported operator is provided
     * 
     * @example
     * ```php
     * $this->compare('admin', '==', 'admin'); // true
     * $this->compare(25, '>', 18); // true
     * $this->compare('john@example.com', 'contains', '@'); // true
     * ```
     */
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
            default => throw new \InvalidArgumentException("Unsupported operator: {$operator}"),
        };
    }
}
