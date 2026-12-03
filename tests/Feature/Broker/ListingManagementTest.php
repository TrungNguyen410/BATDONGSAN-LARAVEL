<?php

namespace Tests\Feature\Broker;

use App\Enums\PropertyStatus;
use App\Models\Media;
use App\Models\Property;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/** #/broker/properties: the list, its tabs and search, and saveListing / changeStatus / removeListing. */
class ListingManagementTest extends BrokerTestCase
{
    public function test_every_listing_is_shown_even_past_fifty(): void
    {
        for ($i = 1; $i <= 51; $i++) {
            $this->listing('Tin số '.$i, attributes: ['ward' => 'phuong-tra-vinh']);
        }
        $newest = Property::where('title', 'Tin số 51')->sole();

        $this->get(route('broker.properties', ['q' => 'Tin số 51']))->assertOk()->assertSee('Tin số 51');
        $this->get(route('broker.properties', ['edit' => $newest->id]))->assertOk()->assertSee('value="Tin số 51"', false);
        $this->assertStringContainsString('Tin số 51', $this->get(route('broker.properties.export'))->getContent());
    }

    public function test_a_failed_upload_after_saving_a_new_listing_continues_in_its_edit_form(): void
    {
        // PNG bytes declared as a JPEG: refused by the upload after the listing row is saved.
        $real = UploadedFile::fake()->image('real.png', 10, 10);
        $png = file_get_contents($real->getRealPath());
        $notAnImage = UploadedFile::fake()->createWithContent('cover.jpg', $png);

        $response = $this->from(route('broker.properties'))
            ->post(route('broker.properties.store'), $this->listingForm(['coverFile' => $notAnImage]));

        $saved = Property::sole();
        $response->assertRedirect(route('broker.properties', ['edit' => $saved->id]))
            ->assertSessionHas('notice', 'Đã đăng tin mới.')
            ->assertSessionHas('error');
        // Sending the form again updates that listing instead of posting a second one.
        $this->get(route('broker.properties', ['edit' => $saved->id]))
            ->assertSee(route('broker.properties.update', $saved->id), false);
    }

    public function test_replacing_the_cover_removes_the_previous_one(): void
    {
        $this->post(route('broker.properties.store'), $this->listingForm([
            'coverFile' => UploadedFile::fake()->image('cover.jpg', 800, 600),
            'galleryFiles' => [UploadedFile::fake()->image('a.png', 800, 600), UploadedFile::fake()->image('b.png', 800, 600)],
        ]));
        $property = Property::sole();
        $firstCover = Media::where('property_id', $property->id)->where('is_thumbnail', true)->sole();

        for ($i = 0; $i < 8; $i++) {
            $this->put(route('broker.properties.update', $property->id), $this->listingForm([
                'coverUrl' => $property->fresh()->attributes['image'],
                'coverFile' => UploadedFile::fake()->image("cover{$i}.jpg", 800, 600),
            ]))->assertSessionHas('notice', 'Đã cập nhật tin đăng.')->assertSessionMissing('error');
        }

        $covers = Media::where('property_id', $property->id)->where('is_thumbnail', true)->get();
        $this->assertCount(1, $covers);
        $this->assertSame($covers[0]->url, $property->fresh()->attributes['image']);
        $this->assertSame(3, Media::where('property_id', $property->id)->count());
        Storage::disk('public')->assertMissing(substr($firstCover->url, strlen('/media/')));
    }

    public function test_tabs_split_the_listings_by_status_and_search_filters_them(): void
    {
        $this->listing('Nhà phố trung tâm');
        $this->listing('Đất vườn Long Đức', 'dat', PropertyStatus::SOLD);
        $this->listing('Phòng trọ sinh viên', 'tro', PropertyStatus::HIDDEN);
        $this->listing('Nhà của người khác', broker: $this->otherBroker());

        $this->get(route('broker.properties'))
            ->assertOk()
            ->assertSee('Nhà phố trung tâm')
            ->assertDontSee('Đất vườn Long Đức')
            ->assertDontSee('Nhà của người khác')
            ->assertSee('3/3 tin phù hợp');

        $this->get(route('broker.properties', ['status' => 'SOLD']))
            ->assertSee('Đất vườn Long Đức')
            ->assertDontSee('Nhà phố trung tâm');

        $this->get(route('broker.properties', ['q' => 'trọ', 'status' => 'HIDDEN']))
            ->assertSee('Phòng trọ sinh viên')
            ->assertSee('1/3 tin phù hợp');
    }

    public function test_a_new_listing_needs_a_cover_picture(): void
    {
        $this->from(route('broker.properties'))
            ->post(route('broker.properties.store'), $this->listingForm())
            ->assertRedirect(route('broker.properties'))
            ->assertSessionHas('error', 'Vui lòng chọn ảnh đại diện cho tin đăng.');

        $this->assertSame(0, Property::count());
    }

    public function test_creating_a_listing_uploads_the_cover_and_gallery_then_stores_the_cover_url(): void
    {
        $response = $this->post(route('broker.properties.store'), $this->listingForm([
            'coverFile' => UploadedFile::fake()->image('cover.jpg', 800, 600),
            'galleryFiles' => [UploadedFile::fake()->image('a.png', 800, 600)],
            'mapEmbedInput' => '<iframe src="https://www.google.com/maps/embed?pb=abc"></iframe>',
        ]));

        $response->assertRedirect(route('broker.properties'))->assertSessionHas('notice', 'Đã đăng tin mới.');
        $property = Property::sole();
        $cover = Media::where('property_id', $property->id)->where('is_thumbnail', true)->sole();
        $this->assertSame($cover->url, $property->attributes['image']);
        $this->assertSame('phuong-tra-vinh', $property->attributes['ward']);
        $this->assertSame('sale', $property->attributes['transaction']);
        $this->assertSame(100, $property->attributes['area']);
        $this->assertSame('https://www.google.com/maps/embed?pb=abc', $property->attributes['mapEmbedUrl']);
        $this->assertSame(2, Media::where('property_id', $property->id)->count());
        Storage::disk('public')->assertExists(substr($cover->url, strlen('/media/')));

        $this->get($cover->url)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_validation_errors_are_listed_under_the_java_message(): void
    {
        $this->from(route('broker.properties'))
            ->post(route('broker.properties.store'), $this->listingForm([
                'title' => '',
                'coverFile' => UploadedFile::fake()->image('cover.jpg', 800, 600),
            ]))
            ->assertRedirect(route('broker.properties'));

        $this->get(route('broker.properties'))
            ->assertSee('Dữ liệu không hợp lệ')
            ->assertSee('Vui lòng nhập tiêu đề')
            ->assertSee('value="12 Nguyễn Đáng"', false);
        $this->assertSame(0, Property::count());
    }

    public function test_a_broker_without_a_phone_cannot_post(): void
    {
        $this->broker()->forceFill(['phone' => null])->save();

        $this->from(route('broker.properties'))
            ->post(route('broker.properties.store'), $this->listingForm([
                'coverFile' => UploadedFile::fake()->image('cover.jpg', 800, 600),
            ]))
            ->assertSessionHas('error', 'Bạn cần cập nhật họ tên và số điện thoại môi giới trước khi đăng tin.');

        $this->get(route('broker.properties'))->assertSee('Vui lòng hoàn tất hồ sơ môi giới trước khi đăng tin.');
    }

    public function test_editing_prefills_the_form_and_keeps_the_existing_cover(): void
    {
        $property = $this->listing('Dãy trọ Ao Bà Om', 'tro', attributes: [
            'ward' => 'phuong-tra-vinh',
            'image' => '/media/properties/x/cover.jpg',
            'rooms' => [['label' => 'P.01', 'price' => 1500000, 'available' => true]],
        ]);

        $this->get(route('broker.properties', ['edit' => $property->id]))
            ->assertOk()
            ->assertSee('Chỉnh sửa tin')
            ->assertSee('value="Dãy trọ Ao Bà Om"', false)
            ->assertSee('value="P.01"', false)
            ->assertSee('value="1500000"', false);

        $this->put(route('broker.properties.update', $property->id), $this->listingForm([
            'title' => 'Dãy trọ Ao Bà Om (mới)',
            'categorySlug' => 'tro',
            'coverUrl' => '/media/properties/x/cover.jpg',
            'rooms' => [['label' => 'P.01', 'price' => '1600000', 'available' => '0']],
        ]))->assertSessionHas('notice', 'Đã cập nhật tin đăng.');

        $property->refresh();
        $this->assertSame('Dãy trọ Ao Bà Om (mới)', $property->title);
        $this->assertSame('/media/properties/x/cover.jpg', $property->attributes['image']);
        $this->assertSame('rent', $property->attributes['transaction']);
        $this->assertSame([['label' => 'P.01', 'price' => 1600000, 'available' => false]], $property->attributes['rooms']);
    }

    public function test_status_changes_and_deletes_only_touch_own_listings(): void
    {
        $mine = $this->listing('Nhà của tôi');
        $theirs = $this->listing('Nhà của người khác', broker: $this->otherBroker());

        $this->from(route('broker.properties'))
            ->patch(route('broker.properties.status', $mine->id), ['status' => 'HIDDEN'])
            ->assertSessionHas('notice', 'Đã cập nhật trạng thái tin.');
        $this->assertSame(PropertyStatus::HIDDEN, $mine->fresh()->status);

        $this->from(route('broker.properties'))
            ->patch(route('broker.properties.status', $theirs->id), ['status' => 'SOLD'])
            ->assertSessionHas('error', 'Không tìm thấy bất động sản');
        $this->assertSame(PropertyStatus::AVAILABLE, $theirs->fresh()->status);

        $this->from(route('broker.properties'))
            ->delete(route('broker.properties.destroy', $theirs->id))
            ->assertSessionHas('error', 'Không tìm thấy bất động sản');
        $this->from(route('broker.properties'))
            ->delete(route('broker.properties.destroy', $mine->id))
            ->assertSessionHas('notice', 'Đã xóa tin đăng.');
        $this->assertNull(Property::find($mine->id));
        $this->assertNotNull(Property::find($theirs->id));
    }

    public function test_csv_export_lists_every_loaded_listing(): void
    {
        $this->listing('Nhà, có dấu phẩy');
        $this->listing('Đất trống', 'dat', PropertyStatus::SOLD);

        $response = $this->get(route('broker.properties.export'))->assertOk();
        $csv = $response->getContent();

        $this->assertStringContainsString('attachment; filename="tin-dang-cua-toi.csv"', $response->headers->get('Content-Disposition'));
        $this->assertStringStartsWith("\u{FEFF}Tiêu đề,Địa chỉ,Giá,Trạng thái,Ngày tạo\r\n", $csv);
        $this->assertStringContainsString('"Nhà, có dấu phẩy"', $csv);
        $this->assertStringContainsString('Đất trống', $csv);
    }
}
