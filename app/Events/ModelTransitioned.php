<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Model Transitioned Event
 * 
 * This event is fired after a model has successfully transitioned to a new state.
 * It can be used to trigger notifications, update audit logs, or perform
 * other post-transition actions.
 * 
 * @package App\Events
 * @author Laravel Coding Challenges
 * @version 1.0.0
 */
class ModelTransitioned
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * The model instance that has transitioned
     * 
     * @var mixed
     */
    public $model;

    /**
     * The previous state before transition
     * 
     * @var string
     */
    public $fromState;

    /**
     * The new state after transition
     * 
     * @var string
     */
    public $toState;

    /**
     * Create a new event instance
     * 
     * @param mixed $model The model instance that transitioned
     * @param string $fromState The previous state
     * @param string $toState The new state
     */
    public function __construct($model, string $fromState, string $toState)
    {
        $this->model = $model;
        $this->fromState = $fromState;
        $this->toState = $toState;
    }
}
