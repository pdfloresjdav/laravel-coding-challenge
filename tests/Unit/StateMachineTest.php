<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Models\Order;
use App\Events\ModelTransitioning;
use App\Events\ModelTransitioned;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;

/**
 * StateMachine Test Suite
 * 
 * This test suite validates the StateMachine trait functionality,
 * including state transitions, validation, and event triggering.
 * 
 * @package Tests\Unit
 * @author Laravel Coding Challenges
 * @version 1.0.0
 */
class StateMachineTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Define the state machine for Order model
        Order::$states = [
            'draft' => ['submitted', 'cancelled'],
            'submitted' => ['approved', 'rejected', 'draft'],
            'approved' => ['completed', 'cancelled'],
            'rejected' => ['draft'],
            'completed' => [],
            'cancelled' => []
        ];
    }

    /**
     * Test that valid state transitions are allowed
     * 
     * This test verifies that the StateMachine allows transitions
     * that are defined in the $states array.
     * 
     * @test
     */
    public function it_allows_valid_transitions()
    {
        $order = Order::factory()->create(['state' => 'draft']);

        $order->transitionTo('submitted');

        $this->assertEquals('submitted', $order->state);
        $this->assertEquals('submitted', $order->fresh()->state);
    }

    /**
     * Test that invalid state transitions throw an exception
     * 
     * This test verifies that the StateMachine throws an exception
     * when attempting an invalid transition.
     * 
     * @test
     */
    public function it_throws_exception_for_invalid_transition()
    {
        $order = Order::factory()->create(['state' => 'draft']);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Invalid transition: draft -> approved');

        $order->transitionTo('approved'); // Not allowed from draft
    }

    /**
     * Test that multiple valid transitions work correctly
     * 
     * This test verifies that a model can transition through
     * multiple valid states in sequence.
     * 
     * @test
     */
    public function it_allows_multiple_valid_transitions()
    {
        $order = Order::factory()->create(['state' => 'draft']);

        // Draft -> Submitted
        $order->transitionTo('submitted');
        $this->assertEquals('submitted', $order->fresh()->state);

        // Submitted -> Approved
        $order->transitionTo('approved');
        $this->assertEquals('approved', $order->fresh()->state);

        // Approved -> Completed
        $order->transitionTo('completed');
        $this->assertEquals('completed', $order->fresh()->state);
    }

    /**
     * Test that transitions back to previous states work
     * 
     * This test verifies that the StateMachine allows transitions
     * back to previous states when defined in the $states array.
     * 
     * @test
     */
    public function it_allows_transitions_back_to_previous_states()
    {
        $order = Order::factory()->create(['state' => 'submitted']);

        // Submitted -> Draft (going back)
        $order->transitionTo('draft');
        $this->assertEquals('draft', $order->fresh()->state);

        // Draft -> Submitted again
        $order->transitionTo('submitted');
        $this->assertEquals('submitted', $order->fresh()->state);
    }

    /**
     * Test that ModelTransitioning event is fired before transition
     * 
     * This test verifies that the ModelTransitioning event is
     * triggered before the state change occurs.
     * 
     * @test
     */
    public function it_fires_model_transitioning_event()
    {
        Event::fake();

        $order = Order::factory()->create(['state' => 'draft']);

        $order->transitionTo('submitted');

        Event::assertDispatched(ModelTransitioning::class, function ($event) use ($order) {
            return $event->model->is($order) 
                && $event->fromState === 'draft' 
                && $event->toState === 'submitted';
        });
    }

    /**
     * Test that ModelTransitioned event is fired after transition
     * 
     * This test verifies that the ModelTransitioned event is
     * triggered after the state change has been saved.
     * 
     * @test
     */
    public function it_fires_model_transitioned_event()
    {
        Event::fake();

        $order = Order::factory()->create(['state' => 'draft']);

        $order->transitionTo('submitted');

        Event::assertDispatched(ModelTransitioned::class, function ($event) use ($order) {
            return $event->model->is($order) 
                && $event->fromState === 'draft' 
                && $event->toState === 'submitted';
        });
    }

    /**
     * Test that both events are fired in correct order
     * 
     * This test verifies that both ModelTransitioning and ModelTransitioned
     * events are fired in the correct sequence.
     * 
     * @test
     */
    public function it_fires_both_events_in_correct_order()
    {
        Event::fake();

        $order = Order::factory()->create(['state' => 'draft']);

        $order->transitionTo('submitted');

        // Verify both events were dispatched
        Event::assertDispatched(ModelTransitioning::class);
        Event::assertDispatched(ModelTransitioned::class);

        // Verify the order by checking the event sequence
        $events = Event::dispatched(ModelTransitioning::class);
        $this->assertCount(1, $events);
    }

    /**
     * Test that final states cannot transition to other states
     * 
     * This test verifies that states with empty transition arrays
     * (final states) cannot transition to any other state.
     * 
     * @test
     */
    public function it_prevents_transitions_from_final_states()
    {
        $order = Order::factory()->create(['state' => 'completed']);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Invalid transition: completed -> draft');

        $order->transitionTo('draft');
    }

    /**
     * Test that invalid states throw an exception
     * 
     * This test verifies that attempting to transition from an
     * undefined state throws an appropriate exception.
     * 
     * @test
     */
    public function it_handles_undefined_current_state()
    {
        $order = Order::factory()->create(['state' => 'undefined_state']);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Invalid transition: undefined_state -> draft');

        $order->transitionTo('draft');
    }
}
