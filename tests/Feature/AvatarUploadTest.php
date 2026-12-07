<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Tests\TestCase;

class AvatarUploadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
    }

    /** Harmless PHP marker for the upload tests. */
    private function phpPayload(): string
    {
        return '<'.'?php echo "avatar-rce-probe"; ?'.'>';
    }

    public function test_legitimate_image_is_reencoded_and_stored_privately_with_generated_name(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/profile/avatar', ['avatar' => UploadedFile::fake()->image('holiday photo.png', 400, 300)])
            ->assertRedirect()->assertSessionHasNoErrors();

        $path = $user->fresh()->avatar_path;
        $this->assertMatchesRegularExpression('#^avatars/[0-9a-f-]{36}\.jpg$#', $path);
        Storage::disk('local')->assertExists($path);
        $this->assertSame([], Storage::disk('public')->allFiles());

        $info = getimagesizefromstring(Storage::disk('local')->get($path));
        $this->assertSame([256, 256, IMAGETYPE_JPEG], [$info[0], $info[1], $info[2]]);

        $this->get('/profile/avatar')
            ->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_failed_storage_write_preserves_the_previous_avatar(): void
    {
        $previousPath = 'avatars/previous.jpg';
        $user = User::factory()->create(['avatar_path' => $previousPath]);
        $disk = Storage::disk('local');
        $disk->put($previousPath, 'previous picture');

        $failingDisk = Mockery::mock(FilesystemAdapter::class);
        $failingDisk->expects('put')->andReturn(false);
        $failingDisk->shouldNotReceive('delete');
        Storage::shouldReceive('disk')->with('local')->andReturn($failingDisk);

        $this->actingAs($user)->from('/profile')
            ->post('/profile/avatar', ['avatar' => UploadedFile::fake()->image('replacement.jpg', 128, 128)])
            ->assertRedirect('/profile')
            ->assertSessionHasErrors('avatar')
            ->assertSessionMissing('status');

        $this->assertSame($previousPath, $user->fresh()->avatar_path);
        $this->assertSame('previous picture', $disk->get($previousPath));
    }

    public function test_php_file_renamed_to_jpg_is_rejected(): void
    {
        $user = User::factory()->create();
        $file = UploadedFile::fake()->createWithContent('avatar.jpg', $this->phpPayload());

        $this->actingAs($user)
            ->post('/profile/avatar', ['avatar' => $file])
            ->assertSessionHasErrors('avatar');

        $this->assertNull($user->fresh()->avatar_path);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_real_jpeg_with_embedded_php_is_neutralized_by_reencoding(): void
    {
        $user = User::factory()->create();
        $payload = $this->phpPayload();

        // A valid JPEG (passes content sniffing) with PHP code in a comment segment and appended after EOI.
        $image = imagecreatetruecolor(200, 200);
        ob_start();
        imagejpeg($image);
        $jpeg = ob_get_clean();
        $comment = "\xFF\xFE".pack('n', strlen($payload) + 2).$payload;
        $polyglot = substr($jpeg, 0, 2).$comment.substr($jpeg, 2).$payload;
        $this->assertNotFalse(getimagesizefromstring($polyglot), 'Fixture must be a decodable JPEG');

        $this->actingAs($user)
            ->post('/profile/avatar', ['avatar' => UploadedFile::fake()->createWithContent('shell.php.jpg', $polyglot)])
            ->assertSessionHasNoErrors();

        $path = $user->fresh()->avatar_path;
        $this->assertStringNotContainsString('shell', $path);
        $stored = Storage::disk('local')->get($path);
        $this->assertStringNotContainsString('<?php', $stored);
        $this->assertStringNotContainsString('avatar-rce-probe', $stored);
    }

    public function test_disallowed_format_and_oversized_images_are_rejected(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->post('/profile/avatar', ['avatar' => UploadedFile::fake()->image('a.gif', 100, 100)])
            ->assertSessionHasErrors('avatar');
        $this->post('/profile/avatar', ['avatar' => UploadedFile::fake()->createWithContent('a.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>')])
            ->assertSessionHasErrors('avatar');
        $this->post('/profile/avatar', ['avatar' => UploadedFile::fake()->image('big.jpg', 3200, 100)])
            ->assertSessionHasErrors('avatar');
        $this->post('/profile/avatar', ['avatar' => UploadedFile::fake()->image('heavy.jpg', 500, 500)->size(3000)])
            ->assertSessionHasErrors('avatar');

        $this->assertNull($user->fresh()->avatar_path);
    }

    public function test_avatar_is_only_served_to_authenticated_owner(): void
    {
        $this->get('/profile/avatar')->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->get('/profile/avatar')->assertNotFound();
    }
}
