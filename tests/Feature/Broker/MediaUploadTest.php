<?php

namespace Tests\Feature\Broker;

use App\Enums\MediaType;
use App\Models\Media;
use App\Models\Property;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

/** MediaService / LocalMediaStorage rules as the listing form reaches them, and GET /media/**. */
class MediaUploadTest extends BrokerTestCase
{
    public function test_a_picture_whose_bytes_do_not_match_its_type_is_refused_after_the_listing_is_saved(): void
    {
        // A PNG sent as cover.jpg (declared image/jpeg).
        $real = UploadedFile::fake()->image('real.png', 10, 10);
        $png = file_get_contents($real->getRealPath());
        $fake = UploadedFile::fake()->createWithContent('cover.jpg', $png);

        $this->from(route('broker.properties'))
            ->post(route('broker.properties.store'), $this->listingForm(['coverFile' => $fake]))
            ->assertRedirect(route('broker.properties', ['edit' => Property::sole()->id]))
            // saveListing() is a chain: the listing exists, the upload failed, both messages show.
            ->assertSessionHas('notice', 'Đã đăng tin mới.')
            ->assertSessionHas('error', 'Nội dung tệp không khớp với loại đã khai báo');

        $this->assertSame(1, Property::count());
        $this->assertSame(0, Media::count());
    }

    public function test_an_eighth_image_is_refused(): void
    {
        $property = $this->listing('Nhà nhiều ảnh', attributes: ['ward' => 'phuong-tra-vinh', 'image' => '/media/x.jpg']);
        for ($i = 0; $i < 7; $i++) {
            Media::create(['property_id' => $property->id, 'media_type' => MediaType::IMAGE, 'url' => "/media/properties/{$property->id}/{$i}.jpg", 'is_thumbnail' => $i === 0]);
        }

        $this->from(route('broker.properties'))
            ->put(route('broker.properties.update', $property->id), $this->listingForm([
                'coverUrl' => '/media/x.jpg',
                'galleryFiles' => [UploadedFile::fake()->image('more.png', 800, 600)],
            ]))
            ->assertSessionHas('notice', 'Đã cập nhật tin đăng.')
            ->assertSessionHas('error', 'Mỗi bất động sản chỉ được tối đa 7 ảnh');

        $this->assertSame(7, Media::where('property_id', $property->id)->count());
    }

    public function test_media_route_serves_only_stored_files_inside_its_folders(): void
    {
        Storage::disk('public')->put('properties/abc/photo.png', 'png-bytes');

        $this->get('/media/properties/abc/photo.png')->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get('/media/properties/abc/missing.png')->assertNotFound();
        $this->get('/media/properties/../.env')->assertNotFound();
        $this->get('/media/other/file.png')->assertNotFound();
    }

    public function test_stored_media_is_served_with_the_type_of_its_extension_not_its_bytes(): void
    {
        Storage::disk('public')->put('properties/abc/evil.png', '<!DOCTYPE html><body><script>alert(1)</script></body>');
        Storage::disk('public')->put('users/abc/evil.jpg', '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"/>');

        $this->get('/media/properties/abc/evil.png')
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertHeader('Content-Security-Policy', 'sandbox');
        $this->get('/media/users/abc/evil.jpg')->assertOk()->assertHeader('Content-Type', 'image/jpeg');
    }

    public function test_an_image_upload_whose_bytes_are_not_a_known_image_is_refused(): void
    {
        foreach ([
            '<!DOCTYPE html><body><script>alert(1)</script></body>',
            '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"/>',
            'just some text',
        ] as $bytes) {
            $fake = UploadedFile::fake()->createWithContent('cover.png', $bytes);

            $this->from(route('broker.properties'))
                ->post(route('broker.properties.store'), $this->listingForm(['coverFile' => $fake]))
                ->assertSessionHas('error', 'Nội dung tệp không khớp với loại đã khai báo');
        }

        $this->assertSame(0, Media::count());
    }

    public function test_a_media_folder_is_not_found_rather_than_an_error(): void
    {
        Storage::disk('public')->put('properties/abc/photo.png', 'png-bytes');

        $this->get('/media/properties/abc')->assertNotFound();
        $this->get('/media/properties/abc/')->assertNotFound();
    }

    public function test_uploads_are_served_under_the_configured_url_prefix(): void
    {
        config(['filesystems.media_url_prefix' => '/api/v1/media']);
        // Routes are registered at boot; load them again as a deployment with this setting would.
        Route::middleware('web')->group(base_path('routes/web.php'));
        app('router')->getRoutes()->refreshNameLookups();

        $this->post(route('broker.properties.store'), $this->listingForm([
            'coverFile' => UploadedFile::fake()->image('cover.jpg', 800, 600),
        ]));
        $url = Property::sole()->attributes['image'];

        $this->assertStringStartsWith('/api/v1/media/properties/', $url);
        $this->get($url)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        // Files saved earlier under /media keep working.
        $this->get('/media'.substr($url, strlen('/api/v1/media')))->assertOk();
    }

    public function test_the_broker_root_redirects_to_the_dashboard(): void
    {
        $this->get('/broker')->assertRedirect('/broker/dashboard');
    }
}
