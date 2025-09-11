<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Models\User;
use App\Services\RuleEvaluator;

/**
 * RuleEvaluator Test Suite
 * 
 * This test suite validates the RuleEvaluator service functionality,
 * including all supported operators and edge cases.
 * 
 * @package Tests\Unit
 * @author Laravel Coding Challenges
 * @version 1.0.0
 */
class RuleEvaluatorTest extends TestCase
{
    /**
     * Test that all rules pass when conditions are met
     * 
     * This test verifies that the RuleEvaluator returns true when
     * all provided rules are satisfied by the user model.
     * 
     * @test
     */
    public function it_passes_when_all_rules_are_met()
    {
        $user = new User([
            'role' => 'staff',
            'email_verified_at' => now()
        ]);

        $rules = [
            ['field' => 'role', 'operator' => '==', 'value' => 'staff'],
            ['field' => 'email_verified_at', 'operator' => '!=', 'value' => null]
        ];

        $evaluator = new RuleEvaluator();
        $this->assertTrue($evaluator->evaluate($user, $rules));
    }

    /**
     * Test that evaluation fails when any rule is not met
     * 
     * This test verifies that the RuleEvaluator returns false when
     * at least one rule fails, even if others pass.
     * 
     * @test
     */
    public function it_fails_when_a_rule_is_not_met()
    {
        $user = new User([
            'role' => 'guest',
            'email_verified_at' => null
        ]);

        $rules = [
            ['field' => 'role', 'operator' => '==', 'value' => 'staff'],
            ['field' => 'email_verified_at', 'operator' => '!=', 'value' => null]
        ];

        $evaluator = new RuleEvaluator();
        $this->assertFalse($evaluator->evaluate($user, $rules));
    }

    /**
     * Test the 'in' operator functionality
     * 
     * @test
     */
    public function it_supports_in_operator()
    {
        $user = new User(['role' => 'admin']);
        
        $rules = [
            ['field' => 'role', 'operator' => 'in', 'value' => ['admin', 'staff']]
        ];

        $evaluator = new RuleEvaluator();
        $this->assertTrue($evaluator->evaluate($user, $rules));
    }

    /**
     * Test the 'not_in' operator functionality
     * 
     * @test
     */
    public function it_supports_not_in_operator()
    {
        $user = new User(['role' => 'guest']);
        
        $rules = [
            ['field' => 'role', 'operator' => 'not_in', 'value' => ['admin', 'staff']]
        ];

        $evaluator = new RuleEvaluator();
        $this->assertTrue($evaluator->evaluate($user, $rules));
    }

    /**
     * Test the '>' operator functionality
     * 
     * @test
     */
    public function it_supports_greater_than_operator()
    {
        $user = new User(['age' => 25]);
        
        $rules = [
            ['field' => 'age', 'operator' => '>', 'value' => 18]
        ];

        $evaluator = new RuleEvaluator();
        $this->assertTrue($evaluator->evaluate($user, $rules));
    }

    /**
     * Test the '<' operator functionality
     * 
     * @test
     */
    public function it_supports_less_than_operator()
    {
        $user = new User(['age' => 16]);
        
        $rules = [
            ['field' => 'age', 'operator' => '<', 'value' => 18]
        ];

        $evaluator = new RuleEvaluator();
        $this->assertTrue($evaluator->evaluate($user, $rules));
    }

    /**
     * Test the 'contains' operator functionality
     * 
     * @test
     */
    public function it_supports_contains_operator()
    {
        $user = new User(['email' => 'john@example.com']);
        
        $rules = [
            ['field' => 'email', 'operator' => 'contains', 'value' => '@example.com']
        ];

        $evaluator = new RuleEvaluator();
        $this->assertTrue($evaluator->evaluate($user, $rules));
    }

    /**
     * Test that unsupported operators throw an exception
     * 
     * @test
     */
    public function it_throws_exception_for_unsupported_operator()
    {
        $user = new User(['role' => 'admin']);
        
        $rules = [
            ['field' => 'role', 'operator' => 'unsupported', 'value' => 'admin']
        ];

        $evaluator = new RuleEvaluator();
        
        $this->expectException(\InvalidArgumentException::class);
        $evaluator->evaluate($user, $rules);
    }

    /**
     * Test that empty rules array returns true
     * 
     * @test
     */
    public function it_returns_true_for_empty_rules()
    {
        $user = new User(['role' => 'admin']);
        
        $evaluator = new RuleEvaluator();
        $this->assertTrue($evaluator->evaluate($user, []));
    }
}
