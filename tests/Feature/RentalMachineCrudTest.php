<?php

namespace Tests\Feature;

use App\Models\MachineListing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RentalMachineCrudTest extends TestCase
{
    use RefreshDatabase;

    private function photo(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('loader.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII='));
    }

    private function data(): array
    {
        return ['name' => 'Site loader', 'machine' => 'wheel-loader', 'hourly_rate' => 10000, 'daily_rate' => 70000];
    }

    public function test_admin_can_create_view_edit_replace_photo_and_delete_machine(): void
    {
        Storage::fake('public');
        $this->asVerifiedAdmin(User::factory()->create(['role' => 'admin']));
        $this->get('/admin/machines/create')->assertOk();
        $this->post('/admin/machines', $this->data() + ['image' => $this->photo()])->assertRedirect(route('admin.machines.index'));
        $machine = MachineListing::firstOrFail();
        $oldImage = $machine->image;
        Storage::disk('public')->assertExists($oldImage);
        $this->get('/admin/machines')->assertOk()->assertSee('Site loader');
        $this->get('/admin/machines/'.$machine->id)->assertOk();
        $this->get('/admin/machines/'.$machine->id.'/edit')->assertOk();
        $this->put('/admin/machines/'.$machine->id, array_merge($this->data(), ['name' => 'Updated loader', 'daily_rate' => 90000, 'image' => $this->photo()]))
            ->assertSessionHasNoErrors()->assertRedirect(route('admin.machines.index'));
        $machine->refresh();
        Storage::disk('public')->assertMissing($oldImage);
        Storage::disk('public')->assertExists($machine->image);
        $this->get('/')->assertSee('Updated loader')->assertSee('90,000');
        $this->delete('/admin/machines/'.$machine->id)->assertRedirect(route('admin.machines.index'));
        $this->assertSoftDeleted('machine_listings', ['id' => $machine->id]);
        $this->get('/')->assertDontSee('Updated loader');
        $this->get('/equipment')->assertDontSee('Updated loader');
        $this->get('/admin/machines/'.$machine->id)->assertNotFound();
        $this->assertDatabaseHas('activity_logs', ['model_type' => MachineListing::class, 'model_id' => $machine->id, 'action' => 'deleted']);
    }

    public function test_rate_edits_and_deletion_preserve_bookings_and_reject_new_archived_bookings(): void
    {
        $machine = MachineListing::create($this->data() + ['image' => 'machines/loader.png']);
        $customer = User::factory()->create(['role' => 'customer']);
        $booking = ['listing_id' => $machine->id, 'machine' => 'wheel-loader', 'location' => 'Kigali', 'activity' => 'Move soil',
            'start_date' => now('Africa/Kigali')->addDay()->toDateString(), 'duration' => 2, 'duration_unit' => 'days', 'land_size' => 1, 'land_unit' => 'ha'];
        $this->actingAs($customer)->post('/equipment', $booking)->assertSessionHasNoErrors();
        $this->asVerifiedAdmin(User::factory()->create(['role' => 'super_admin']));
        $this->put('/admin/machines/'.$machine->id, array_merge($this->data(), ['daily_rate' => 99000]))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('equipment_bookings', ['listing_id' => $machine->id, 'unit_price' => 70000, 'booking_total' => 140000]);
        $this->delete('/admin/machines/'.$machine->id)->assertRedirect();
        $this->get('/admin/equipment')->assertOk()->assertSee('Site loader');
        $this->actingAs($customer)->get('/equipment')->assertOk()->assertSee('Site loader')->assertSee('140,000');
        $this->post('/equipment', $booking)->assertSessionHasErrors('listing_id');
        $this->assertSame(1, DB::table('equipment_bookings')->count());
    }

    public function test_customers_cannot_manage_machines_and_invalid_uploads_are_rejected(): void
    {
        $machine = MachineListing::create($this->data() + ['image' => 'machines/loader.png']);
        $this->actingAs(User::factory()->create(['role' => 'customer']));
        foreach (['/admin/machines', '/admin/machines/create', '/admin/machines/'.$machine->id, '/admin/machines/'.$machine->id.'/edit'] as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->post('/admin/machines', $this->data())->assertForbidden();
        $this->put('/admin/machines/'.$machine->id, $this->data())->assertForbidden();
        $this->delete('/admin/machines/'.$machine->id)->assertForbidden();
        $this->asVerifiedAdmin(User::factory()->create(['role' => 'admin']));
        $this->post('/admin/machines', $this->data() + ['image' => UploadedFile::fake()->create('fake.php', 1, 'text/plain')])
            ->assertSessionHasErrors('image');
        $this->put('/admin/machines/'.$machine->id, array_merge($this->data(), ['daily_rate' => 0]))->assertSessionHasErrors('daily_rate');
        $this->assertSame(1, MachineListing::count());
    }
}
