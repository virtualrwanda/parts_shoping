<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EquipmentBookingTest extends TestCase
{
    use RefreshDatabase;

    public function test_posted_machine_uses_the_admin_rate_for_bookings(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        $photo = \Illuminate\Http\UploadedFile::fake()->createWithContent('loader.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII='));
        $this->asVerifiedAdmin(User::factory()->create(['role' => 'admin']))
            ->post('/admin/equipment/machines', ['name' => 'Loader 12', 'machine' => 'wheel-loader',
                'hourly_rate' => 10000, 'daily_rate' => 70000, 'image' => $photo])->assertSessionHasNoErrors();
        $listing = \Illuminate\Support\Facades\DB::table('machine_listings')->first();
        \Illuminate\Support\Facades\Storage::disk('public')->assertExists($listing->image);
        $this->actingAs(User::factory()->create())->get('/equipment?listing='.$listing->id)
            ->assertOk()->assertSee('Loader 12')->assertSee('70,000 RWF/day');
        $this->post('/equipment', ['machine' => 'wheel-loader', 'listing_id' => $listing->id, 'duration' => 3,
            'duration_unit' => 'days', 'booking_total' => 1, 'location' => 'Kigali', 'activity' => 'Move soil',
            'start_date' => now()->addDay()->toDateString(), 'land_size' => 1, 'land_unit' => 'ha'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('equipment_bookings', ['listing_id' => $listing->id, 'unit_price' => 70000, 'booking_total' => 210000]);
    }

    public function test_customer_request_and_staff_confirmation(): void
    {
        $this->get('/equipment')->assertOk()->assertSee('Excavators');
        foreach (array_keys(config('equipment')) as $machine) {
            $this->assertFileExists(public_path("images/equipment/$machine.svg"));
        }
        $customer = User::factory()->create();
        $data = ['machine' => 'excavator', 'activity' => 'Foundation excavation', 'location' => 'Gasabo, site gate',
            'start_date' => now('Africa/Kigali')->addDay()->toDateString(), 'duration' => 2, 'duration_unit' => 'days',
            'land_size' => '0.75', 'land_unit' => 'ha'];
        $this->post('/equipment', $data)->assertRedirect(route('login'));
        $this->actingAs($customer)->post('/equipment', $data)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('equipment_bookings', $data + ['status' => 'requested', 'user_id' => $customer->id]);
        $this->actingAs(User::factory()->create())->get('/equipment')->assertDontSee('Gasabo, site gate');
        $this->patch('/admin/equipment/1', ['status' => 'confirmed'])->assertForbidden();
        $this->asVerifiedAdmin(User::factory()->create(['role' => 'admin']))->get('/admin/equipment')->assertOk()->assertSee('Gasabo, site gate');
        $this->patch('/admin/equipment/1', ['status' => 'confirmed'])->assertSessionHasNoErrors();
        $this->actingAs($customer)->get('/equipment')->assertSee('Confirmed');
    }
}
