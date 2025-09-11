<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Model Transitioning Event
 * 
 * This event is fired before a model transitions to a new state.
 * It can be used to perform validation, logging, or other actions
 * before the state change occurs.
 * 
 * @package App\Events
 * @author Laravel Coding Challenges
 * @version 1.0.0
 */
class ModelTransitioning
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * The model instance that is transitioning
     * 
     * @var mixed
     */
    public $model;

    /**
     * The current state before transition
     * 
     * @var string
     */
    public $fromState;

    /**
     * The target state for transition
     * 
     * @var string
     */
    public $toState;

    /**
     * Create a new event instance
     * 
     * @param mixed $model The model instance transitioning
     * @param string $fromState The current state
     * @param string $toState The target state
     */
    public function __construct($model, string $fromState, string $toState)
    {
        $this->model = $model;
        $this->fromState = $fromState;
        $this->toState = $toState;
    }
}
