<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ImageOptimizeTest extends TestCase
{
    use RefreshDatabase;

    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dir = public_path('wp-content/uploads/test-opt');
        File::ensureDirectoryExists($this->dir);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dir);
        File::deleteDirectory(public_path('uploads/'.date('Y')));
        parent::tearDown();
    }

    /** صورة فيها تفاصيل (مش لون واحد) عشان الحجم يبقى واقعي */
    private function photo(string $path, int $w = 1000, int $h = 600): void
    {
        $img = imagecreatetruecolor($w, $h);
        for ($y = 0; $y < $h; $y += 4) {
            for ($x = 0; $x < $w; $x += 4) {
                imagefilledrectangle($img, $x, $y, $x + 3, $y + 3, imagecolorallocate($img, mt_rand(0, 255), mt_rand(0, 120), mt_rand(60, 255)));
            }
        }
        str_ends_with($path, '.png') ? imagepng($img, $path) : imagejpeg($img, $path, 95);
        imagedestroy($img);
    }

    public function test_admin_upload_is_converted_to_webp(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $tmp = tempnam(sys_get_temp_dir(), 'img').'.png';
        $this->photo($tmp, 2000, 800);

        $res = $this->actingAs($admin)->post('/admin/media', ['file' => new UploadedFile($tmp, 'صورة الغلاف.png', 'image/png', null, true), 'max' => 1200])
            ->assertOk()->json();

        $this->assertStringEndsWith('.webp', $res['url']);
        $this->assertStringStartsWith('/uploads/'.date('Y/m').'/', $res['url']);
        $file = public_path(ltrim($res['url'], '/'));
        $this->assertSame(1200, getimagesize($file)[0]);
        $this->assertLessThan(filesize($tmp), filesize($file));
    }

    public function test_non_staff_cannot_upload(): void
    {
        $user = User::factory()->create(['role' => 'seeker']);
        $this->actingAs($user)->post('/admin/media', ['file' => UploadedFile::fake()->image('a.jpg')])->assertStatus(403);
    }

    public function test_command_converts_used_images_and_rewrites_links(): void
    {
        $this->photo("$this->dir/cover.jpg");
        $this->photo("$this->dir/cover-300x200.jpg", 300, 200);
        $id = DB::table('posts')->insertGetId([
            'title' => 'مقال', 'slug' => 'maqal', 'cover' => '/wp-content/uploads/test-opt/cover.jpg',
            'body' => '<p>نص</p><img src="/wp-content/uploads/test-opt/cover.jpg" srcset="/wp-content/uploads/test-opt/cover-300x200.jpg 300w, /wp-content/uploads/test-opt/missing.jpg 600w">',
        ]);

        $this->artisan('wazafna:optimize-images --dry')->assertSuccessful();
        $this->assertFileDoesNotExist("$this->dir/cover.webp");

        $this->artisan('wazafna:optimize-images')->assertSuccessful();
        $post = DB::table('posts')->find($id);
        $this->assertSame('/wp-content/uploads/test-opt/cover.webp', $post->cover);
        $this->assertStringContainsString('src="/wp-content/uploads/test-opt/cover.webp"', $post->body);
        $this->assertStringContainsString('cover-300x200.webp 300w', $post->body);
        $this->assertStringContainsString('missing.jpg 600w', $post->body); // مش موجودة: تفضل زي ما هي
        $this->assertFileExists("$this->dir/cover.jpg"); // الأصل مااتمسحش

        // تشغيله تاني مابيكسرش حاجة
        $this->artisan('wazafna:optimize-images')->assertSuccessful();
        $this->assertSame('/wp-content/uploads/test-opt/cover.webp', DB::table('posts')->find($id)->cover);
    }
}
