<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Models\Appointment;
use App\Models\Patient;
use App\Models\Location;
use App\Services\NestedFilter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Database\Eloquent\Builder;

/**
 * NestedFilter Test Suite
 * 
 * This test suite validates the NestedFilter service functionality,
 * including relationship filtering, direct field filtering, and edge cases.
 * 
 * @package Tests\Unit
 * @author Laravel Coding Challenges
 * @version 1.0.0
 */
class NestedFilterTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test filtering on nested relationships using dot notation
     * 
     * This test verifies that the NestedFilter correctly applies
     * filters across multiple relationships using dot notation.
     * 
     * @test
     */
    public function it_filters_on_nested_relationships()
    {
        $patient = Patient::factory()->create(['name' => 'John']);
        $location = Location::factory()->create(['city' => 'Dallas']);
        $appointment = Appointment::factory()
            ->for($patient)
            ->for($location)
            ->create(['status' => 'confirmed']);

        $filters = [
            'patient.name' => 'John',
            'appointment.status' => 'confirmed',
            'location.city' => 'Dallas'
        ];

        $results = NestedFilter::apply(Appointment::query(), $filters)->get();

        $this->assertCount(1, $results);
        $this->assertTrue($results->first()->is($appointment));
    }

    /**
     * Test filtering on direct model fields
     * 
     * This test verifies that the NestedFilter correctly applies
     * filters to direct model attributes without dot notation.
     * 
     * @test
     */
    public function it_filters_on_direct_model_fields()
    {
        $appointment1 = Appointment::factory()->create(['status' => 'confirmed']);
        $appointment2 = Appointment::factory()->create(['status' => 'pending']);

        $filters = [
            'status' => 'confirmed'
        ];

        $results = NestedFilter::apply(Appointment::query(), $filters)->get();

        $this->assertCount(1, $results);
        $this->assertEquals('confirmed', $results->first()->status);
    }

    /**
     * Test mixed filtering with both direct and nested fields
     * 
     * This test verifies that the NestedFilter can handle a combination
     * of direct model fields and nested relationship fields in the same filter.
     * 
     * @test
     */
    public function it_handles_mixed_direct_and_nested_filters()
    {
        $patient = Patient::factory()->create(['name' => 'Jane']);
        $location = Location::factory()->create(['city' => 'Austin']);
        $appointment = Appointment::factory()
            ->for($patient)
            ->for($location)
            ->create(['status' => 'confirmed', 'priority' => 'high']);

        // Create another appointment that should not match
        $otherPatient = Patient::factory()->create(['name' => 'Bob']);
        $otherLocation = Location::factory()->create(['city' => 'Houston']);
        Appointment::factory()
            ->for($otherPatient)
            ->for($otherLocation)
            ->create(['status' => 'confirmed', 'priority' => 'low']);

        $filters = [
            'patient.name' => 'Jane',  // Nested filter
            'status' => 'confirmed',   // Direct filter
            'priority' => 'high'       // Direct filter
        ];

        $results = NestedFilter::apply(Appointment::query(), $filters)->get();

        $this->assertCount(1, $results);
        $this->assertTrue($results->first()->is($appointment));
    }

    /**
     * Test that empty filters return all results
     * 
     * This test verifies that when no filters are provided,
     * the original query is returned unchanged.
     * 
     * @test
     */
    public function it_returns_original_query_with_empty_filters()
    {
        Appointment::factory()->count(3)->create();

        $results = NestedFilter::apply(Appointment::query(), [])->get();

        $this->assertCount(3, $results);
    }

    /**
     * Test that non-matching filters return no results
     * 
     * This test verifies that when filters don't match any records,
     * an empty result set is returned.
     * 
     * @test
     */
    public function it_returns_empty_results_for_non_matching_filters()
    {
        $patient = Patient::factory()->create(['name' => 'John']);
        Appointment::factory()->for($patient)->create(['status' => 'confirmed']);

        $filters = [
            'patient.name' => 'NonExistent',
            'status' => 'pending'
        ];

        $results = NestedFilter::apply(Appointment::query(), $filters)->get();

        $this->assertCount(0, $results);
    }

    /**
     * Test that the method returns a Builder instance for chaining
     * 
     * This test verifies that the NestedFilter::apply method returns
     * a Builder instance that can be used for method chaining.
     * 
     * @test
     */
    public function it_returns_builder_for_method_chaining()
    {
        $appointment = Appointment::factory()->create(['status' => 'confirmed']);

        $filters = ['status' => 'confirmed'];

        $query = NestedFilter::apply(Appointment::query(), $filters);

        $this->assertInstanceOf(Builder::class, $query);

        // Test that we can chain additional methods
        $results = $query->orderBy('created_at', 'desc')->get();
        $this->assertCount(1, $results);
    }
}
