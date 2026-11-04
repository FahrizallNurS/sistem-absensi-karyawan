<?php

namespace Tests\Feature\Admin\Presensi;

use App\Livewire\Admin\Presensi\LocationEditor;
use App\Livewire\Admin\Presensi\Locations;
use App\Models\LokasiKantor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

final class LocationManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]));
    }

    public function test_admin_can_create_office_location(): void
    {
        Livewire::test(LocationEditor::class)
            ->assertSeeHtml('data-auto-locate="true"')
            ->set('form.nama_kantor', 'Kantor Pusat')
            ->set('form.alamat', 'Jalan Jenderal Sudirman Nomor 1')
            ->set('form.radius_meter', 150)
            ->set('form.latitude', -7.7956)
            ->set('form.longitude', 110.3695)
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.presensi.locations'));

        $this->assertDatabaseHas('lokasi_kantor', [
            'nama_kantor' => 'Kantor Pusat',
            'alamat' => 'Jalan Jenderal Sudirman Nomor 1',
            'radius_meter' => 150,
            'is_active' => false,
            'deleted_at' => null,
        ]);

        $location = LokasiKantor::query()->firstOrFail();
        $this->assertEqualsWithDelta(-7.7956, (float) $location->latitude, 1e-7);
        $this->assertEqualsWithDelta(110.3695, (float) $location->longitude, 1e-7);
    }

    public function test_admin_can_update_office_location(): void
    {
        $location = $this->makeLocation(['nama_kantor' => 'Kantor Lama']);

        Livewire::test(LocationEditor::class, ['location' => $location->id])
            ->assertSet('form.nama_kantor', 'Kantor Lama')
            ->assertSeeHtml('data-auto-locate="false"')
            ->set('form.nama_kantor', 'Kantor Baru')
            ->set('form.alamat', 'Jalan Perubahan Nomor 2')
            ->set('form.radius_meter', 250)
            ->set('form.latitude', -7.8001)
            ->set('form.longitude', 110.4001)
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.presensi.locations'));

        $this->assertDatabaseHas('lokasi_kantor', [
            'id' => $location->id,
            'nama_kantor' => 'Kantor Baru',
            'alamat' => 'Jalan Perubahan Nomor 2',
            'radius_meter' => 250,
        ]);
        $this->assertDatabaseCount('lokasi_kantor', 1);

        $location->refresh();
        $this->assertEqualsWithDelta(-7.8001, (float) $location->latitude, 1e-7);
        $this->assertEqualsWithDelta(110.4001, (float) $location->longitude, 1e-7);
    }

    public function test_coordinates_from_map_are_persisted_with_detected_address(): void
    {
        Http::fake([
            'nominatim.openstreetmap.org/*' => Http::response([
                'display_name' => 'Jalan Malioboro, Yogyakarta, Indonesia',
            ]),
        ]);

        Livewire::test(LocationEditor::class)
            ->set('form.nama_kantor', 'Kantor Baru')
            ->set('form.radius_meter', 100)
            ->call('updateCoordinates', -7.8123456, 110.4123456)
            ->assertHasNoErrors()
            ->assertSet(
                'form.alamat',
                'Jalan Malioboro, Yogyakarta, Indonesia'
            )
            ->call('save')
            ->assertHasNoErrors();

        $location = LokasiKantor::query()->firstOrFail();
        $this->assertEqualsWithDelta(-7.8123456, (float) $location->latitude, 1e-7);
        $this->assertEqualsWithDelta(110.4123456, (float) $location->longitude, 1e-7);
        $this->assertSame(
            'Jalan Malioboro, Yogyakarta, Indonesia',
            $location->alamat
        );
    }

    public function test_existing_address_is_preserved_when_map_coordinates_change(): void
    {
        Http::fake([
            'nominatim.openstreetmap.org/*' => Http::response([
                'display_name' => 'Alamat Dari Peta',
            ]),
        ]);

        $location = $this->makeLocation([
            'alamat' => 'Alamat Kantor Tersimpan',
        ]);

        Livewire::test(LocationEditor::class, ['location' => $location->id])
            ->call('updateCoordinates', -7.8123456, 110.4123456)
            ->assertSet('form.alamat', 'Alamat Kantor Tersimpan')
            ->call('save')
            ->assertHasNoErrors();

        $location->refresh();
        $this->assertSame('Alamat Kantor Tersimpan', $location->alamat);
        $this->assertEqualsWithDelta(-7.8123456, (float) $location->latitude, 1e-7);
        Http::assertNothingSent();
    }

    public function test_cleared_address_can_be_filled_again_from_map(): void
    {
        Http::fake([
            'nominatim.openstreetmap.org/*' => Http::response([
                'display_name' => 'Alamat Baru Dari Peta',
            ]),
        ]);

        $location = $this->makeLocation();

        Livewire::test(LocationEditor::class, ['location' => $location->id])
            ->set('form.alamat', '')
            ->call('updateCoordinates', -7.8123456, 110.4123456)
            ->assertSet('form.alamat', 'Alamat Baru Dari Peta');
    }

    public function test_manually_edited_address_is_not_overwritten_by_later_map_updates(): void
    {
        Http::fake([
            'nominatim.openstreetmap.org/*' => Http::response([
                'display_name' => 'Alamat Otomatis',
            ]),
        ]);

        Livewire::test(LocationEditor::class)
            ->call('updateCoordinates', -7.8123456, 110.4123456)
            ->assertSet('form.alamat', 'Alamat Otomatis')
            ->set('form.alamat', 'Alamat Manual')
            ->call('updateCoordinates', -7.8000, 110.4000)
            ->assertSet('form.alamat', 'Alamat Manual');

        Http::assertSentCount(1);
    }

    public function test_office_location_name_must_be_unique(): void
    {
        $this->makeLocation(['nama_kantor' => 'Kantor Pusat']);

        Livewire::test(LocationEditor::class)
            ->set('form.nama_kantor', 'Kantor Pusat')
            ->set('form.alamat', 'Jalan Duplikat Nomor 3')
            ->set('form.radius_meter', 100)
            ->set('form.latitude', -7.7956)
            ->set('form.longitude', 110.3695)
            ->call('save')
            ->assertHasErrors(['form.nama_kantor' => 'unique']);

        $this->assertDatabaseCount('lokasi_kantor', 1);
    }

    public function test_deleted_location_name_can_be_used_again(): void
    {
        $this->makeLocation(['nama_kantor' => 'Kantor Pusat'])->delete();

        Livewire::test(LocationEditor::class)
            ->set('form.nama_kantor', 'Kantor Pusat')
            ->set('form.alamat', 'Jalan Pengganti Nomor 4')
            ->set('form.radius_meter', 100)
            ->set('form.latitude', -7.7956)
            ->set('form.longitude', 110.3695)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseCount('lokasi_kantor', 2);
    }

    public function test_office_location_requires_coordinates(): void
    {
        Livewire::test(LocationEditor::class)
            ->set('form.nama_kantor', 'Kantor Tanpa Titik')
            ->set('form.alamat', 'Jalan Tanpa Titik Nomor 5')
            ->set('form.radius_meter', 100)
            ->call('save')
            ->assertHasErrors([
                'form.latitude' => 'required',
                'form.longitude' => 'required',
            ]);

        $this->assertDatabaseCount('lokasi_kantor', 0);
    }

    public function test_coordinates_must_be_within_valid_range(): void
    {
        Livewire::test(LocationEditor::class)
            ->set('form.nama_kantor', 'Kantor Di Luar Batas')
            ->set('form.alamat', 'Jalan Luar Batas Nomor 6')
            ->set('form.radius_meter', 100)
            ->set('form.latitude', -91.0)
            ->set('form.longitude', 181.0)
            ->call('save')
            ->assertHasErrors([
                'form.latitude' => 'between',
                'form.longitude' => 'between',
            ]);

        $this->assertDatabaseCount('lokasi_kantor', 0);
    }

    public function test_activating_location_deactivates_previous_active_location(): void
    {
        $active = $this->makeLocation(['is_active' => true]);
        $next = $this->makeLocation();

        Livewire::test(Locations::class)
            ->call('requestActivation', $next->id)
            ->assertSet('pendingAction', 'activate')
            ->call('confirmAction')
            ->assertSet('pendingAction', null)
            ->assertSet('noticeTone', 'success');

        $this->assertFalse($active->fresh()->is_active);
        $this->assertTrue($next->fresh()->is_active);
        $this->assertSame(
            1,
            LokasiKantor::query()->where('is_active', true)->count()
        );
    }

    public function test_active_location_cannot_be_deleted(): void
    {
        $active = $this->makeLocation(['is_active' => true]);

        Livewire::test(Locations::class)
            ->call('requestDeletion', $active->id)
            ->call('confirmAction')
            ->assertSet('noticeTone', 'error');

        $this->assertNotSoftDeleted($active);
    }

    public function test_inactive_location_can_be_deleted(): void
    {
        $location = $this->makeLocation();

        Livewire::test(Locations::class)
            ->call('requestDeletion', $location->id)
            ->call('confirmAction')
            ->assertSet('noticeTone', 'success');

        $this->assertSoftDeleted($location);
    }

    private function makeLocation(array $attributes = []): LokasiKantor
    {
        return LokasiKantor::create(array_merge([
            'nama_kantor' => 'Kantor '.fake()->unique()->numerify('###'),
            'alamat' => 'Jalan Pengujian Nomor 1',
            'latitude' => -7.7956,
            'longitude' => 110.3695,
            'radius_meter' => 100,
            'is_active' => false,
        ], $attributes));
    }
}
