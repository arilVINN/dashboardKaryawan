<?php

namespace Tests\Feature;

use App\Models\Divisi;
use App\Models\Karyawan;
use App\Models\Role;
use App\Models\User2;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SignatureUploadTest extends TestCase
{
    use RefreshDatabase;

    private User2 $kadiv;

    /** @var string[] */
    private array $tempFiles = [];

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('private');

        Role::insert([
            ['id_role' => 'ROLE-KADIV', 'nama_role' => 'kadiv'],
        ]);

        Divisi::create([
            'id_divisi' => 'DIV-IT',
            'kode_divisi' => 'IT',
            'nama_divisi' => 'Teknologi Informasi',
            'status_aktif' => 'Aktif',
        ]);

        $karyawan = Karyawan::create([
            'id_karyawan' => 'KRY-KAD',
            'nama' => 'Kadiv IT',
            'jenis_kelamin' => 'Laki-laki',
            'tanggal_lahir' => '1995-01-01',
            'tanggal_masuk' => '2026-01-01',
            'no_telepon' => '0812',
            'jabatan' => 'Kepala Divisi IT',
            'divisi_id_divisi' => 'DIV-IT',
            'status_aktif' => 'Aktif',
        ]);

        $this->kadiv = User2::create([
            'id_user' => 'USR-KAD',
            'username' => 'kadiv.it',
            'password' => Hash::make('pass123'),
            'role_id_role' => 'ROLE-KADIV',
            'karyawan_id_karyawan' => $karyawan->id_karyawan,
        ]);
    }

    protected function tearDown(): void
    {
        foreach ($this->tempFiles as $file) {
            @unlink($file);
        }

        parent::tearDown();
    }

    public function test_large_beige_photo_signature_is_accepted_and_processed(): void
    {
        $file = $this->makeSignature(2400, 1800, [215, 205, 190], [20, 20, 20]);

        $this->actingAs($this->kadiv)
            ->post(route('kadiv.signature.upload'), ['tanda_tangan' => $file])
            ->assertRedirect()
            ->assertSessionHas('success');

        $employee = $this->kadiv->karyawan()->firstOrFail();
        $this->assertNotNull($employee->tanda_tangan);

        $processed = imagecreatefromstring(Storage::disk('private')->get($employee->tanda_tangan));
        $this->assertNotFalse($processed);
        $this->assertSame(900, imagesx($processed));
        $this->assertSame(300, imagesy($processed));
        imagedestroy($processed);
    }

    public function test_light_ink_signature_is_accepted(): void
    {
        $file = $this->makeSignature(800, 400, [255, 255, 255], [210, 210, 210]);

        $this->actingAs($this->kadiv)
            ->post(route('kadiv.signature.upload'), ['tanda_tangan' => $file])
            ->assertRedirect()
            ->assertSessionHas('success');
    }

    public function test_transparent_png_signature_is_accepted(): void
    {
        $file = $this->makeSignature(800, 400, null, [0, 0, 0]);

        $this->actingAs($this->kadiv)
            ->post(route('kadiv.signature.upload'), ['tanda_tangan' => $file])
            ->assertRedirect()
            ->assertSessionHas('success');
    }

    public function test_blank_image_is_rejected_with_specific_reason(): void
    {
        $file = $this->makeSignature(800, 400, [255, 255, 255], null);

        $this->actingAs($this->kadiv)
            ->post(route('kadiv.signature.upload'), ['tanda_tangan' => $file])
            ->assertSessionHasErrors('tanda_tangan');

        $this->assertStringContainsString(
            'tidak terdeteksi',
            (string) session('errors')->first('tanda_tangan')
        );

        $this->assertNull($this->kadiv->karyawan()->firstOrFail()->tanda_tangan);
    }

    public function test_webp_signature_is_accepted_when_gd_supports_it(): void
    {
        if (! function_exists('imagewebp')) {
            $this->markTestSkipped('GD WebP support is not available.');
        }

        $file = $this->makeSignature(800, 400, [255, 255, 255], [0, 0, 0], 'webp');

        $this->actingAs($this->kadiv)
            ->post(route('kadiv.signature.upload'), ['tanda_tangan' => $file])
            ->assertRedirect()
            ->assertSessionHas('success');
    }

    /**
     * @param  array{0:int,1:int,2:int}|null  $background  null = transparent
     * @param  array{0:int,1:int,2:int}|null  $ink  null = blank image
     */
    private function makeSignature(
        int $width,
        int $height,
        ?array $background,
        ?array $ink,
        string $format = 'png'
    ): UploadedFile {
        $image = imagecreatetruecolor($width, $height);

        if ($background === null) {
            imagealphablending($image, false);
            imagesavealpha($image, true);
            imagefilledrectangle($image, 0, 0, $width - 1, $height - 1, imagecolorallocatealpha($image, 0, 0, 0, 127));
        } else {
            imagefilledrectangle(
                $image,
                0,
                0,
                $width - 1,
                $height - 1,
                imagecolorallocate($image, $background[0], $background[1], $background[2])
            );
        }

        if ($ink !== null) {
            $inkColor = imagecolorallocate($image, $ink[0], $ink[1], $ink[2]);
            imagesetthickness($image, 6);
            imageline($image, (int) ($width * 0.1), (int) ($height * 0.7), (int) ($width * 0.4), (int) ($height * 0.3), $inkColor);
            imageline($image, (int) ($width * 0.4), (int) ($height * 0.3), (int) ($width * 0.6), (int) ($height * 0.65), $inkColor);
            imageline($image, (int) ($width * 0.6), (int) ($height * 0.65), (int) ($width * 0.9), (int) ($height * 0.35), $inkColor);
        }

        $path = tempnam(sys_get_temp_dir(), 'sig-test-').'.'.$format;
        $this->tempFiles[] = $path;

        if ($format === 'webp') {
            imagewebp($image, $path);
            $mime = 'image/webp';
        } else {
            imagepng($image, $path);
            $mime = 'image/png';
        }

        imagedestroy($image);

        return new UploadedFile($path, 'ttd.'.$format, $mime, null, true);
    }
}
