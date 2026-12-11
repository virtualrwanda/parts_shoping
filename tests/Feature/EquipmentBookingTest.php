<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EquipmentBookingTest extends TestCase
{
    use RefreshDatabase;

    public function test_booking_summary_renders_estimate_and_signin_preserves_selected_machine(): void
    {
        $id = \Illuminate\Support\Facades\DB::table('machine_listings')->insertGetId([
            'name' => 'Booking preview loader', 'machine' => 'wheel-loader', 'hourly_rate' => 10000,
            'daily_rate' => 70000, 'image' => 'machines/loader.jpg', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->withSession(['_old_input' => ['duration' => 3, 'duration_unit' => 'hours']])
            ->get('/equipment?listing='.$id)->assertOk()->assertSee('30,000')
            ->assertSee('Estimated rental total')->assertSee('Booking preview loader');
        $this->actingAs(User::factory()->create())
            ->get('/equipment/sign-in?listing='.$id)->assertRedirect(route('equipment.index', ['listing' => $id]));
    }

    public function test_landing_page_lists_all_published_machines_with_booking_links_and_rates(): void
    {
        for ($index = 1; $index <= 15; $index++) {
            \Illuminate\Support\Facades\DB::table('machine_listings')->insert([
                'name' => 'Rental loader '.$index, 'machine' => 'wheel-loader', 'hourly_rate' => 10000,
                'daily_rate' => 70000, 'image' => 'machines/loader-'.$index.'.jpg', 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        $this->get('/')->assertOk()->assertViewHas('equipmentListings', fn ($listings) => $listings->count() === 15)
            ->assertSee('Rental loader 1')->assertSee('Rental loader 15')->assertSee('10,000')->assertSee('70,000')
            ->assertSee(route('equipment.index', ['listing' => 15]).'#booking-form', false);
        $this->get('/?q=not-a-product')->assertOk()->assertSee('Rental loader 15');
    }

    public function test_unlisted_equipment_types_are_not_advertised_or_bookable(): void
    {
        $this->get('/')->assertOk()->assertSee('No rental machines are currently listed')->assertDontSee('Request this equipment');
        $this->get('/equipment')->assertOk()->assertSee('No rental machines are currently listed')->assertDontSee('id="booking-form"', false);
        $this->actingAs(User::factory()->create())->post('/equipment', ['machine' => 'excavator'])->assertSessionHasErrors('listing_id');
    }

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
        $listing = \Illuminate\Support\Facades\DB::table('machine_listings')->insertGetId([
            'name' => 'Real excavator', 'machine' => 'excavator', 'hourly_rate' => 10000,
            'daily_rate' => 70000, 'image' => 'machines/excavator.jpg', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->get('/equipment')->assertOk()->assertSee('Real excavator')->assertDontSee('Request by type');
        $customer = User::factory()->create();
        $data = ['listing_id' => $listing, 'machine' => 'excavator', 'activity' => 'Foundation excavation', 'location' => 'Gasabo, site gate',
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
