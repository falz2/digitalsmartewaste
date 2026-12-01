<?php

namespace Tests\Feature;

use App\Models\Bin;
use App\Models\Collection;
use App\Models\Report;
use App\Models\Truck;
use App\Models\User;
use App\Models\WastePicker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OperationsFeaturesTest extends TestCase
{
    use RefreshDatabase;

    public function test_offline_sms_and_ussd_reports_are_created_without_an_account(): void
    {
        $bin = $this->createBin('OFFLINE-01', 10, 0.3136, 32.5811);

        $this->postJson(route('api.reports.offline'), [
            'phone' => '+256700000001',
            'channel' => 'ussd',
            'type' => '3',
            'description' => 'Waste dumped beside the road',
            'bin_code' => $bin->bin_code,
        ])
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('status', 'pending');

        $this->assertDatabaseHas('reports', [
            'user_id' => null,
            'bin_id' => $bin->id,
            'type' => 'illegal_dumping',
            'source' => 'ussd',
            'reporter_phone' => '+256700000001',
        ]);
    }

    public function test_qr_proof_completes_collection_and_counts_toward_scorecard(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $collector = User::factory()->create(['role' => 'collector']);
        $bin = $this->createBin('QR-01', 90, 0.3136, 32.5811);
        $truck = Truck::create([
            'plate_number' => 'QR 100A',
            'driver_name' => 'Driver',
            'driver_phone' => '0700000000',
            'status' => 'available',
        ]);

        $this->actingAs($admin)->post(route('collections.store'), [
            'bin_id' => $bin->id,
            'truck_id' => $truck->id,
            'collector_id' => $collector->id,
        ])->assertRedirect(route('collections.index'));

        $collection = Collection::firstOrFail();
        $this->assertNotEmpty($collection->proof_token);
        $this->get(route('collections.proof', $collection->proof_token))
            ->assertOk()
            ->assertSee('Confirm collection and verify proof');
        $this->post(route('collections.proof.verify', $collection->proof_token))
            ->assertRedirect(route('collections.proof', $collection->proof_token));

        $this->assertDatabaseHas('collections', [
            'id' => $collection->id,
            'status' => 'completed',
        ]);
        $this->assertNotNull($collection->fresh()->proof_verified_at);
        $this->assertDatabaseHas('bins', ['id' => $bin->id, 'fill_level' => 0]);

        $this->actingAs($admin)
            ->get(route('api.contractor-scorecards'))
            ->assertOk()
            ->assertJsonPath('data.0.completed', 1)
            ->assertJsonPath('data.0.verified', 1);
    }

    public function test_weather_alert_marks_nearby_bins_for_flood_priority_and_appears_publicly(): void
    {
        config(['services.weather.ingest_token' => 'test-weather-secret']);
        $near = $this->createBin('FLOOD-NEAR', 85, 0.3136, 32.5811);
        $far = $this->createBin('FLOOD-FAR', 85, 0.5, 32.8);

        $this->withToken('test-weather-secret')
            ->postJson(route('api.weather.alerts'), [
                'area_name' => 'Central Kampala',
                'severity' => 'severe',
                'rainfall_mm' => 80,
                'latitude' => 0.3136,
                'longitude' => 32.5811,
                'radius_km' => 3,
                'valid_until' => now()->addHours(4)->toIso8601String(),
            ])
            ->assertCreated()
            ->assertJsonPath('flood_risk_bins', 1);

        $this->assertDatabaseHas('bins', ['id' => $near->id, 'flood_risk_score' => 100]);
        $this->assertDatabaseHas('bins', ['id' => $far->id, 'flood_risk_score' => 0]);

        $this->get(route('transparency'))
            ->assertOk()
            ->assertSee('Central Kampala');
        $this->actingAs(User::factory()->create(['role' => 'resident']))
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Central Kampala');
    }

    public function test_sensor_readings_flag_bins_predicted_to_reach_collection_threshold(): void
    {
        $bin = $this->createBin('PREDICT-01', 70, 0.3136, 32.5811);
        $bin->update(['fill_rate_updated_at' => now()->subHours(12)]);

        $this->postJson(route('iot.update'), [
            'bin_code' => $bin->bin_code,
            'fill_level' => 75,
        ])
            ->assertOk()
            ->assertJsonPath('predicted_fill_level', 85)
            ->assertJsonPath('predicted_full', true);
    }

    public function test_simulator_advances_by_daily_rate_and_carries_fractional_fill_between_steps(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $bin = $this->createBin('SIM-TIME-01', 0, 0.3136, 32.5811);

        $this->actingAs($admin)
            ->postJson(route('iot.tick'), [
                'hours' => 6,
                'rates' => [$bin->id => 10],
            ])
            ->assertOk()
            ->assertJsonPath('hours_advanced', 6)
            ->assertJsonPath('changes.0.increase', 2)
            ->assertJsonPath('changes.0.fill_level', 2);
        $this->assertDatabaseHas('bins', [
            'id' => $bin->id,
            'simulation_remainder' => 0.5,
        ]);

        $this->postJson(route('iot.tick'), [
            'hours' => 6,
            'rates' => [$bin->id => 10],
        ])
            ->assertOk()
            ->assertJsonPath('changes.0.increase', 3)
            ->assertJsonPath('changes.0.fill_level', 5);

        $this->assertDatabaseHas('bins', [
            'id' => $bin->id,
            'fill_rate_per_day' => 10,
            'simulation_remainder' => 0,
        ]);

        $this->postJson(route('iot.tick'), [
            'hours' => 72,
            'rates' => [$bin->id => 100],
        ])
            ->assertOk()
            ->assertJsonPath('changes.0.increase', 95)
            ->assertJsonPath('changes.0.fill_level', 100);

        $this->postJson(route('iot.reset'))->assertOk();
        $this->assertDatabaseHas('bins', [
            'id' => $bin->id,
            'fill_level' => 0,
            'fill_rate_per_day' => 100,
            'simulation_remainder' => 0,
        ]);
    }

    public function test_simulator_rejects_invalid_time_steps_and_daily_rates(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $bin = $this->createBin('SIM-INVALID-01', 0, 0.3136, 32.5811);

        $this->actingAs($admin)
            ->postJson(route('iot.tick'), [
                'hours' => 0,
                'rates' => [$bin->id => 10],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('hours');

        $this->postJson(route('iot.tick'), [
            'hours' => 1,
            'rates' => [$bin->id => 101],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors("rates.{$bin->id}");
    }

    public function test_picker_registration_is_reviewable_and_language_switch_updates_portal(): void
    {
        $this->post(route('pickers.store'), [
            'name' => 'Community Picker',
            'phone' => '0700000009',
            'service_area' => 'Kampala Central',
            'materials' => 'Plastic and metal',
        ])->assertRedirect(route('pickers.register'));
        $picker = WastePicker::firstOrFail();
        $this->assertSame('pending', $picker->status);

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)
            ->patch(route('pickers.status', $picker), ['status' => 'approved'])
            ->assertRedirect(route('pickers.index'));

        $this->actingAs(User::factory()->create(['role' => 'resident']))
            ->get(route('pickers.index'))
            ->assertForbidden();

        $this->get(route('language.update', 'sw'))->assertRedirect();
        $this->get(route('transparency'))
            ->assertOk()
            ->assertSee('Tovuti ya uwazi kwa umma');
    }

    public function test_public_transparency_api_does_not_expose_reporter_phone_numbers(): void
    {
        $resident = User::factory()->create();
        $bin = $this->createBin('PUBLIC-01', 0, 0.31, 32.58);
        $truck = Truck::create([
            'plate_number' => 'PUB 100A',
            'driver_name' => 'Driver',
            'driver_phone' => '0700000010',
            'status' => 'available',
        ]);
        Report::create([
            'user_id' => $resident->id,
            'type' => 'illegal_dumping',
            'description' => 'Public location report',
            'latitude' => 0.31,
            'longitude' => 32.58,
            'reporter_phone' => '+256700000010',
            'source' => 'web',
            'status' => 'pending',
        ]);
        Collection::create([
            'bin_id' => $bin->id,
            'truck_id' => $truck->id,
            'status' => 'completed',
            'proof_token' => 'private-proof-token',
            'proof_verified_at' => now(),
        ]);

        $this->getJson(route('api.transparency'))
            ->assertOk()
            ->assertJsonMissing(['reporter_phone' => '+256700000010'])
            ->assertDontSee('private-proof-token');
    }

    public function test_admin_can_search_and_filter_bin_report_pickup_and_fleet_lists(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $resident = User::factory()->create(['role' => 'resident']);
        $collector = User::factory()->create(['role' => 'collector']);
        $targetBin = $this->createBin('FILTER-TARGET', 90, 0.31, 32.58);
        $otherBin = $this->createBin('FILTER-OTHER', 20, 0.32, 32.59);
        $targetTruck = Truck::create([
            'plate_number' => 'FLT 100A',
            'driver_name' => 'Target Driver',
            'driver_phone' => '0700000020',
            'status' => 'available',
        ]);
        $otherTruck = Truck::create([
            'plate_number' => 'FLT 200B',
            'driver_name' => 'Other Driver',
            'driver_phone' => '0700000021',
            'status' => 'maintenance',
        ]);
        Report::create([
            'user_id' => null,
            'type' => 'illegal_dumping',
            'description' => 'Target hotspot report',
            'reporter_phone' => '+256700000020',
            'source' => 'ussd',
            'status' => 'pending',
        ]);
        Report::create([
            'user_id' => $resident->id,
            'type' => 'damaged_bin',
            'description' => 'Another web report',
            'source' => 'web',
            'status' => 'resolved',
        ]);
        Collection::create([
            'bin_id' => $targetBin->id,
            'truck_id' => $targetTruck->id,
            'collector_id' => $collector->id,
            'status' => 'assigned',
        ]);
        Collection::create([
            'bin_id' => $otherBin->id,
            'truck_id' => $otherTruck->id,
            'status' => 'completed',
        ]);

        $this->actingAs($admin)
            ->get(route('bins.index', ['q' => 'FILTER-TARGET', 'status' => 'full', 'active' => '1']))
            ->assertOk()
            ->assertSee('FILTER-TARGET')
            ->assertDontSee('FILTER-OTHER');
        $this->get(route('reports.index', ['source' => 'ussd', 'status' => 'pending', 'type' => 'illegal_dumping']))
            ->assertOk()
            ->assertSee('+256700000020')
            ->assertDontSee('Another web report');
        $this->get(route('collections.index', ['q' => 'FILTER-TARGET', 'status' => 'assigned']))
            ->assertOk()
            ->assertSee('FILTER-TARGET')
            ->assertDontSee('FILTER-OTHER');
        $this->get(route('trucks.index', ['q' => 'FLT 200B', 'status' => 'maintenance']))
            ->assertOk()
            ->assertSee('FLT 200B')
            ->assertDontSee('FLT 100A');
    }

    public function test_service_map_includes_fill_forecast_flood_risk_and_dumping_hotspots(): void
    {
        $resident = User::factory()->create(['role' => 'resident']);
        $bin = $this->createBin('MAP-FORECAST', 65, 0.31, 32.58);
        $bin->update([
            'fill_rate_per_day' => 20,
            'flood_risk_score' => 65,
            'flood_risk_expires_at' => now()->addHour(),
        ]);
        Report::create([
            'user_id' => $resident->id,
            'type' => 'illegal_dumping',
            'description' => 'Hotspot for map test',
            'latitude' => 0.31,
            'longitude' => 32.58,
            'source' => 'web',
            'status' => 'pending',
        ]);

        $this->actingAs($resident)
            ->get(route('map'))
            ->assertOk()
            ->assertSee('MAP-FORECAST')
            ->assertSee('"current_flood_risk_score":65', false)
            ->assertSee('illegalDumpingReports');
    }

    private function createBin(string $code, int $fillLevel, float $latitude, float $longitude): Bin
    {
        return Bin::create([
            'bin_code' => $code,
            'location_name' => 'Kampala Central',
            'latitude' => $latitude,
            'longitude' => $longitude,
            'fill_level' => $fillLevel,
            'status' => $fillLevel >= 80 ? 'full' : 'partial',
            'is_active' => true,
        ]);
    }
}
