<?php

namespace Tests\Feature\Seller;

use App\Enums\StoreStatus;
use App\Models\Store;
use App\Models\StoreApplication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StoreLocationTest extends TestCase
{
    use RefreshDatabase;

    public function test_application_requires_coordinates_and_renders_the_map_picker(): void
    {
        Storage::fake('local');
        $user = User::factory()->create(['role' => 'pembeli']);

        $this->actingAs($user)
            ->get(route('seller.toko.pengajuan'))
            ->assertOk()
            ->assertSee('data-location-picker', false)
            ->assertSee('leaflet@1.9.4', false);

        $this->actingAs($user)
            ->post(route('seller.toko.pengajuan.store'), $this->applicationPayload())
            ->assertSessionHasErrors([
                'latitude' => 'Pilih lokasi toko di peta.',
                'longitude' => 'Pilih lokasi toko di peta.',
            ]);
    }

    public function test_valid_application_coordinates_are_saved_to_store_and_pending_application(): void
    {
        Storage::fake('local');
        $user = User::factory()->create(['role' => 'pembeli']);

        $this->actingAs($user)
            ->post(route('seller.toko.pengajuan.store'), $this->applicationPayload([
                'latitude' => '-8.1845000',
                'longitude' => '113.6681000',
            ]))
            ->assertRedirect(route('seller.toko.pengajuan'));

        $store = Store::query()->where('user_id', $user->id)->firstOrFail();
        $application = StoreApplication::query()->where('user_id', $user->id)->firstOrFail();

        $this->assertSame(-8.1845, (float) $store->latitude);
        $this->assertSame(113.6681, (float) $store->longitude);
        $this->assertSame(-8.1845, (float) $application->latitude);
        $this->assertSame(113.6681, (float) $application->longitude);
    }

    public function test_application_rejects_coordinates_outside_valid_ranges(): void
    {
        Storage::fake('local');
        $user = User::factory()->create(['role' => 'pembeli']);

        $this->actingAs($user)
            ->post(route('seller.toko.pengajuan.store'), $this->applicationPayload([
                'latitude' => '-91',
                'longitude' => '181',
            ]))
            ->assertSessionHasErrors(['latitude', 'longitude']);

        $this->assertDatabaseMissing('stores', ['user_id' => $user->id]);
    }

    public function test_active_owner_can_save_and_update_store_coordinates(): void
    {
        [$owner, $store] = $this->activeStore();
        [, $otherStore] = $this->activeStore();

        $this->actingAs($owner)
            ->get(route('seller.toko.profil'))
            ->assertOk()
            ->assertSee('data-location-picker', false);

        $this->actingAs($owner)
            ->put(route('seller.toko.profil.update'), $this->profilePayload([
                'latitude' => '-8.2500000',
                'longitude' => '113.7000000',
            ]))
            ->assertSessionHasNoErrors();

        $this->assertSame(-8.25, (float) $store->fresh()->latitude);
        $this->assertSame(113.7, (float) $store->fresh()->longitude);

        $this->actingAs($owner)
            ->put(route('seller.toko.profil.update'), $this->profilePayload([
                'latitude' => '-7.9000000',
                'longitude' => '112.7000000',
            ]))
            ->assertSessionHasNoErrors();

        $this->assertSame(-7.9, (float) $store->fresh()->latitude);
        $this->assertSame(112.7, (float) $store->fresh()->longitude);
        $this->assertNull($otherStore->fresh()->latitude);
        $this->assertNull($otherStore->fresh()->longitude);

        $this->actingAs($owner)
            ->put(route('seller.toko.profil.update'), $this->profilePayload([
                'latitude' => '-8.0000000',
            ]))
            ->assertSessionHasErrors('longitude');

        $this->actingAs($owner)
            ->put(route('seller.toko.profil.update'), $this->profilePayload([
                'latitude' => '-91',
                'longitude' => '181',
            ]))
            ->assertSessionHasErrors(['latitude', 'longitude']);
    }

    public function test_admin_approval_copies_pending_application_coordinates_to_store(): void
    {
        Notification::fake();
        $admin = User::factory()->create(['role' => 'admin']);
        $owner = User::factory()->create(['role' => 'peternak']);
        $store = Store::query()->create([
            'user_id' => $owner->id,
            'name' => 'Peternakan Jember',
            'business_categories' => ['ternak_besar'],
            'city' => 'Jember',
            'province' => 'Jawa Timur',
            'address' => 'Alamat toko',
            'status' => StoreStatus::PendingVerification,
            'submitted_at' => now(),
        ]);
        $application = $this->pendingApplication($owner, [
            'latitude' => '-8.1845000',
            'longitude' => '113.6681000',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.verifikasi-toko.verify', $store), [
                'decision' => 'approve',
                'check_ktp' => 1,
                'check_location' => 1,
                'check_bankbook' => 1,
            ])
            ->assertRedirect(route('admin.verifikasi-toko.show', $store));

        $this->assertSame(-8.1845, (float) $store->fresh()->latitude);
        $this->assertSame(113.6681, (float) $store->fresh()->longitude);
        $this->assertSame(StoreStatus::Active->value, $application->fresh()->status);
    }

    private function applicationPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Peternakan Jember',
            'categories' => ['ternak_besar'],
            'city' => 'Jember',
            'province' => 'Jawa Timur',
            'address' => 'Alamat toko',
            'foto_ktp' => UploadedFile::fake()->image('ktp.png'),
            'foto_lokasi' => UploadedFile::fake()->image('lokasi.png'),
            'buku_rekening' => UploadedFile::fake()->create('rekening.pdf', 100, 'application/pdf'),
            'pernyataan' => '1',
        ], $overrides);
    }

    private function profilePayload(array $overrides = []): array
    {
        $payload = [
            'name' => 'Peternakan Jember',
            'description' => 'Peternakan keluarga di Jember.',
            'categories' => ['ternak_besar'],
            'address' => 'Alamat toko terbaru',
            'hours' => [
                'weekday' => ['open' => '08:00', 'close' => '17:00'],
                'saturday' => ['open' => '08:00', 'close' => '12:00'],
                'sunday' => ['open' => '08:00', 'close' => '12:00', 'closed' => '1'],
            ],
        ];

        return array_merge($payload, $overrides);
    }

    private function pendingApplication(User $user, array $overrides = []): StoreApplication
    {
        return StoreApplication::query()->create(array_merge([
            'user_id' => $user->id,
            'nama_toko' => 'Peternakan Jember',
            'nama_pemilik' => $user->name,
            'kategori_usaha' => ['ternak_besar'],
            'kota_kabupaten' => 'Jember',
            'provinsi' => 'Jawa Timur',
            'alamat' => 'Alamat toko',
            'foto_ktp_path' => 'ktp.jpg',
            'foto_lokasi_path' => 'lokasi.jpg',
            'buku_rekening_path' => 'rekening.pdf',
            'bank_nama' => 'Bank Mandiri',
            'bank_no_rekening' => '1234567890',
            'bank_atas_nama' => $user->name,
            'status' => StoreStatus::PendingVerification->value,
        ], $overrides));
    }

    /** @return array{User, Store} */
    private function activeStore(): array
    {
        $owner = User::factory()->create(['role' => 'peternak']);
        $store = Store::query()->create([
            'user_id' => $owner->id,
            'name' => 'Peternakan Jember',
            'description' => 'Peternakan keluarga.',
            'business_categories' => ['ternak_besar'],
            'city' => 'Jember',
            'province' => 'Jawa Timur',
            'address' => 'Alamat toko',
            'status' => StoreStatus::Active,
        ]);

        return [$owner, $store];
    }
}
