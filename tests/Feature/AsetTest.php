<?php

namespace Tests\Feature;

use App\Models\{Asset, Category, Location, User};
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AsetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function aset(): Asset
    {
        return Asset::create([
            'name' => 'Laptop Tes',
            'category_id' => Category::first()->id,
            'location_id' => Location::first()->id,
        ]);
    }

    private function user(string $role): User
    {
        return User::where('role', $role)->first();
    }

    public function test_serah_terima_ganda_ditolak(): void
    {
        $aset = $this->aset();
        $aset->serahkan($this->user('karyawan')->id);

        $this->expectException(DomainException::class);
        $aset->serahkan($this->user('admin')->id);
    }

    public function test_status_berubah_saat_servis(): void
    {
        $aset = $this->aset();
        $aset->bukaServis($this->user('teknisi')->id, 'rutin', null);
        $this->assertSame('diservis', $aset->status);

        $aset->tutupServis('baik', 'Dibersihkan');
        $this->assertSame('tersedia', $aset->status);
    }

    public function test_karyawan_tidak_bisa_buka_perangkat_orang_lain(): void
    {
        $url = route('assets.show', $this->aset());
        $this->actingAs($this->user('karyawan'))->get($url)->assertForbidden();
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get(route('assets.show', $this->aset()))->assertRedirect(route('login'));
    }
}