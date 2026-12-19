<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\VenueController;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class VenueModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_venue_module_schema_and_routes_exist(): void
    {
        $this->assertTrue(Schema::hasTable('venues'));
        $this->assertFalse(Schema::hasTable('studios'));
        $this->assertTrue(Route::has('venues.index'));
        $this->assertFalse(Route::has('studios.index'));

        $venue = Venue::create([
            'uuid' => 'd6d4fe8f-1695-47cb-8b05-30b1fb39e32e',
            'name' => 'Downtown Venue',
            'slug' => 'downtown-venue',
            'address' => '1 Main Street',
            'status' => 'active',
        ]);
        $this->assertDatabaseHas('venues', ['uuid' => $venue->uuid, 'name' => 'Downtown Venue']);
    }

    public function test_venue_index_controller_no_longer_loads_removed_schedule_relationship(): void
    {
        Venue::create([
            'uuid' => '7dc201a5-1ae7-4f85-aaf3-e1f8a2b8b7d1',
            'name' => 'Test Venue',
            'slug' => 'test-venue',
            'address' => 'Test Address',
            'status' => 'active',
        ]);

        $response = app(VenueController::class)->index(Request::create('/backend/venues', 'GET'));

        $this->assertSame('pages.venues.index', $response->name());
        $this->assertFalse(method_exists(Venue::class, 'schedules'));
    }

    public function test_venue_index_filters_by_city_alongside_search_and_status(): void
    {
        $matchingVenue = Venue::create([
            'name' => 'Jakarta Hall',
            'slug' => 'jakarta-hall',
            'address' => 'Central Jakarta',
            'city' => 'Jakarta',
            'status' => 'active',
        ]);
        Venue::create([
            'name' => 'Bogor Hall',
            'slug' => 'bogor-hall',
            'address' => 'Bogor',
            'city' => 'Bogor',
            'status' => 'active',
        ]);
        Venue::create([
            'name' => 'Inactive Jakarta Hall',
            'slug' => 'inactive-jakarta-hall',
            'address' => 'Jakarta',
            'city' => 'Jakarta',
            'status' => 'inactive',
        ]);

        $view = app(VenueController::class)->index(Request::create(
            '/backend/venues',
            'GET',
            ['city' => 'Jakarta', 'q' => 'Hall', 'status' => 'active']
        ));
        $data = $view->getData();

        $this->assertSame('Jakarta', $data['city']);
        $this->assertCount(1, $data['venues']);
        $this->assertSame($matchingVenue->uuid, $data['venues']->first()->uuid);
    }

    public function test_supported_city_is_available_and_persisted_for_venues(): void
    {
        $this->withoutMiddleware();

        $this->from(route('venues.create'))
            ->post(route('venues.store'), [
                'name' => 'Venue Kota',
                'address' => 'Jalan Melati',
                'city' => 'Surabaya',
                'status' => 'active',
            ])
            ->assertSessionHasErrors('city');

        $this->post(route('venues.store'), [
            'name' => 'Venue Kota',
            'address' => 'Jalan Melati',
            'city' => 'Jakarta',
            'status' => 'active',
        ])->assertRedirect(route('venues.index'));

        $venue = Venue::query()->where('name', 'Venue Kota')->firstOrFail();
        $this->assertSame('Jakarta', $venue->city);

        $response = app(VenueController::class)->update(Request::create('/backend/venues/'.$venue->uuid, 'PUT', [
            'name' => 'Venue Kota',
            'address' => 'Jalan Melati',
            'city' => 'Bogor',
            'status' => 'active',
        ]), $venue);

        $this->assertSame(route('venues.index'), $response->getTargetUrl());

        $this->assertDatabaseHas('venues', [
            'uuid' => $venue->uuid,
            'city' => 'Bogor',
        ]);
    }
}
