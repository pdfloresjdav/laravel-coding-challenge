<?php

namespace App\Traits;

use Exception;

trait StateMachine
{
    public static $states = [];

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
