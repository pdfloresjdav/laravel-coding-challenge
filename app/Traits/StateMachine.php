<?php

namespace App\Traits;

use Exception;

/**
 * State Machine Trait for Eloquent Models
 * 
 * This trait provides a lightweight state machine implementation for Eloquent models.
 * It allows you to define possible states and allowed transitions, then provides
 * methods to safely transition between states with validation and event triggering.
 * 
 * Features:
 * - State validation before transitions
 * - Event triggering for before/after transitions
 * - Automatic model saving after state changes
 * - Exception throwing for invalid transitions
 * 
 * @package App\Traits
 * @author Laravel Coding Challenges
 * @version 1.0.0
 */
trait StateMachine
{
    /**
     * Define the state machine configuration
     * 
     * This array defines the possible states and their allowed transitions.
     * The key represents the current state, and the value is an array of
     * states that can be transitioned to from the current state.
     * 
     * @var array<string, array<string>>
     * 
     * @example
     * ```php
     * public static $states = [
     *     'draft' => ['submitted', 'cancelled'],
     *     'submitted' => ['approved', 'rejected', 'draft'],
     *     'approved' => ['completed', 'cancelled'],
     *     'rejected' => ['draft'],
     *     'completed' => [],
     *     'cancelled' => []
     * ];
     * ```
     */
    public static $states = [];

    /**
     * Transition the model to a new state
     * 
     * This method validates the transition, triggers events, updates the state,
     * and saves the model. It will throw an exception if the transition is not allowed.
     * 
     * @param string $newState The target state to transition to
     * 
     * @return void
     * 
     * @throws Exception When the transition is not allowed
     * 
     * @example
     * ```php
     * $order = Order::find(1);
     * $order->state = 'draft';
     * 
     * // Valid transition
     * $order->transitionTo('submitted');
     * 
     * // Invalid transition - will throw exception
     * $order->transitionTo('completed'); // Exception!
     * ```
     * 
     * @example
     * ```php
     * // Listen to state transition events
     * Event::listen(ModelTransitioning::class, function ($event) {
     *     Log::info("Model transitioning from {$event->fromState} to {$event->toState}");
     * });
     * 
     * Event::listen(ModelTransitioned::class, function ($event) {
     *     // Send notification, update audit log, etc.
     * });
     * ```
     */
    public function transitionTo(string $newState)
    {
        $current = $this->state;
        $allowed = static::$states[$current] ?? [];

        if (!in_array($newState, $allowed)) {
            throw new Exception("Invalid transition: {$current} -> {$newState}");
        }

        event(new \App\Events\ModelTransitioning($this, $current, $newState));
        $this->state = $newState;
        $this->save();
        event(new \App\Events\ModelTransitioned($this, $current, $newState));
    }
}
