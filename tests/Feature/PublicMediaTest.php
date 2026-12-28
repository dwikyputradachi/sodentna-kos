<?php

namespace Tests\Feature;

use App\Http\Controllers\Owner\ExtraController;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class PublicMediaTest extends TestCase
{
    use RefreshDatabase;

    private string $mediaRoot;

    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=';

    protected function setUp(): void
    {
        parent::setUp();

        // Never touch real promotional photos, even when running tests locally.
        $this->mediaRoot = sys_get_temp_dir().'/sodentna-media-'.bin2hex(random_bytes(12));
        File::ensureDirectoryExists($this->mediaRoot.'/public/media/kos');
        $this->app->usePublicPath($this->mediaRoot.'/public');
        File::put(public_path('media/kos/photo_main.png'), base64_decode(self::PNG));
    }

    protected function tearDown(): void
    {
        if (isset($this->mediaRoot)) {
            File::deleteDirectory($this->mediaRoot);
        }
        parent::tearDown();
    }

    private function user(string $role): User
    {
        return User::create(['name' => 'Uji '.$role, 'phone' => '6281200000042', 'role' => $role, 'password' => 'rahasia123']);
    }

    private function photo(string $name = 'depan.png', ?string $content = null): UploadedFile
    {
        $temp = tempnam($this->mediaRoot, 'upload-');
        File::put($temp, $content ?? base64_decode(self::PNG));

        return new UploadedFile($temp, $name, 'image/png', null, true);
    }

    public function test_owner_can_replace_and_remove_homepage_photo_separately(): void
    {
        $main = ExtraController::currentMedia()['photo_main'];
        $this->get(route('site.home'))->assertOk()->assertSee($main);

        $this->actingAs($this->user(User::OWNER))
            ->get(route('owner.settings'))->assertOk()->assertSee('Foto Utama Beranda')->assertSee('Pakai foto kamar');

        $this->post(route('owner.settings.media'), ['slot' => 'photo_hero', 'file' => $this->photo()])
            ->assertSessionHas('ok');

        $first = ExtraController::currentMedia()['photo_hero'];
        $this->assertNotNull($first);
        $this->get(route('site.home'))->assertOk()->assertSee($first)
            ->assertSee('aspect-ratio: 4 / 3; min-height: clamp(260px, 29vw, 400px);', false);
        $this->get(route('site.about'))->assertOk()->assertSee($main)->assertDontSee($first);
        $this->get(route('owner.settings'))->assertOk()->assertSee($first)->assertSee('Ganti foto');

        $this->post(route('owner.settings.media'), ['slot' => 'photo_hero', 'file' => $this->photo()])
            ->assertSessionHas('ok');
        $second = ExtraController::currentMedia()['photo_hero'];
        $this->assertNotNull($second);
        $this->assertNotSame($first, $second);
        $this->assertCount(1, glob(public_path('media/kos/photo_hero.*')));
        $this->assertSame($main, ExtraController::currentMedia()['photo_main']);
        $this->get(route('site.home'))->assertOk()->assertSee($second)->assertDontSee($first);

        $this->delete(route('owner.settings.media.delete', 'photo_hero'))->assertSessionHas('ok');
        $this->assertNull(ExtraController::currentMedia()['photo_hero']);
        $this->get(route('site.home'))->assertOk()->assertSee($main)->assertDontSee($second);
    }

    public function test_invalid_or_oversized_upload_keeps_the_current_image(): void
    {
        $this->actingAs($this->user(User::OWNER))
            ->post(route('owner.settings.media'), ['slot' => 'photo_hero', 'file' => $this->photo()])
            ->assertSessionHas('ok');
        $original = ExtraController::currentMedia()['photo_hero'];

        foreach ([
            $this->photo('bad.png', 'not an image'),
            $this->photo('big.png', base64_decode(self::PNG).str_repeat(' ', 5120 * 1024)),
        ] as $file) {
            $this->post(route('owner.settings.media'), ['slot' => 'photo_hero', 'file' => $file])
                ->assertSessionHasErrors('file');
            $this->assertSame($original, ExtraController::currentMedia()['photo_hero']);
        }
    }

    public function test_php_extension_cannot_be_uploaded_to_public_media(): void
    {
        $this->actingAs($this->user(User::OWNER))
            ->post(route('owner.settings.media'), ['slot' => 'photo_hero', 'file' => $this->photo('depan.php')])
            ->assertSessionHasErrors('file');

        $this->assertSame([], glob(public_path('media/kos/photo_hero.*')));
    }

    public function test_guests_and_tenants_cannot_manage_homepage_photo(): void
    {
        $this->post(route('owner.settings.media'), ['slot' => 'photo_hero', 'file' => $this->photo()])
            ->assertRedirect(route('login'));
        $this->actingAs($this->user(User::TENANT))
            ->post(route('owner.settings.media'), ['slot' => 'photo_hero', 'file' => $this->photo()])
            ->assertForbidden();
        $this->delete(route('owner.settings.media.delete', 'photo_hero'))->assertForbidden();
        $this->assertNull(ExtraController::currentMedia()['photo_hero']);
    }
}
