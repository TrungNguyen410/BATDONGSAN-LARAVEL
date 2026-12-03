<?php

namespace Tests\Feature\Public;

use App\Enums\MediaType;
use App\Enums\PropertyStatus;
use App\Models\Media;

class PublicPagesTest extends PublicTestCase
{
    public function test_home_shows_newest_listings_and_category_rows(): void
    {
        $this->listing('Phòng trọ sinh viên', category: 'tro', price: 1_500_000,
            attributes: ['ward' => 'phuong-nguyet-hoa', 'area' => 20, 'rooms' => [
                ['label' => 'P101', 'price' => 1_200_000, 'available' => true],
                ['label' => 'P102', 'price' => 1_800_000, 'available' => false],
            ]]);
        $this->listing('Nhà mặt tiền', price: 2_500_000_000, attributes: ['area' => 90, 'bedrooms' => 3, 'bathrooms' => 2]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Công Tín Land — Bất động sản Trà Vinh: nhà, đất, phòng trọ', false)
            ->assertSee('Tin đăng mới nhất')
            ->assertSee('Phòng trọ cho thuê')
            ->assertSee('Nhà bán &amp; cho thuê', false)
            // A category row without listings is not shown.
            ->assertDontSee('Đất thổ cư, đất nền pháp lý rõ ràng')
            ->assertSee('1,2 – 1,8 triệu/tháng')
            ->assertSee('Còn 1 phòng')
            ->assertSee('Phường Nguyệt Hóa')
            ->assertSee('2,5 Tỷ')
            ->assertSee('3 PN');
    }

    public function test_home_without_listings_hides_the_carousel_and_rows(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('Tin đăng mới nhất')
            ->assertDontSee('Phòng trọ cho thuê')
            ->assertSee('Khám phá theo loại hình');
    }

    public function test_search_page_maps_its_filters_to_the_backend_search(): void
    {
        $this->listing('Nhà thuê trệt', attributes: ['transaction' => 'rent', 'houseType' => 'tret', 'ward' => 'phuong-long-duc']);
        $this->listing('Nhà thuê lầu', attributes: ['transaction' => 'rent', 'houseType' => 'lau', 'ward' => 'phuong-long-duc']);
        $this->listing('Nhà bán', attributes: ['transaction' => 'sale', 'ward' => 'phuong-long-duc']);

        $this->get(route('properties.search', [
            'category' => 'nha', 'transaction' => 'rent', 'houseType' => 'tret', 'ward' => 'phuong-long-duc',
        ]))
            ->assertOk()
            ->assertSee('Nhà cho thuê tại Trà Vinh')
            ->assertSee('1 kết quả')
            ->assertSee('Nhà thuê trệt')
            ->assertDontSee('Nhà thuê lầu')
            ->assertDontSee('>Nhà bán<', false);
    }

    public function test_search_page_forces_rent_for_tro(): void
    {
        $this->listing('Trọ có giao dịch', category: 'tro', price: 1_000_000, attributes: ['transaction' => 'rent']);
        $this->listing('Trọ không ghi giao dịch', category: 'tro', price: 1_000_000);

        $this->get(route('properties.search', ['category' => 'tro', 'transaction' => 'sale']))
            ->assertOk()
            ->assertSee('Phòng trọ tại Trà Vinh')
            ->assertSee('Trọ có giao dịch')
            ->assertDontSee('Trọ không ghi giao dịch');
    }

    public function test_search_page_paginates_by_nine(): void
    {
        for ($i = 1; $i <= 10; $i++) {
            $this->listing('Tin số '.$i);
        }

        $this->get(route('properties.search'))
            ->assertOk()
            ->assertSee('10 kết quả')
            ->assertSee('Tin số 10')
            ->assertDontSee('Tin số 1<', false)
            ->assertSee('aria-label="Phân trang"', false);

        $this->get(route('properties.search', ['page' => 2]))
            ->assertOk()
            ->assertSee('Tin số 1<', false)
            ->assertDontSee('Tin số 10');
    }

    public function test_every_image_has_a_size_and_a_missing_cover_never_leaves_a_broken_frame(): void
    {
        $this->broker()->forceFill(['avatar_url' => 'https://example.test/avatar.jpg'])->save();
        $withCover = $this->listing('Nhà có ảnh', attributes: ['ward' => 'phuong-tra-vinh', 'image' => 'https://example.test/cover.jpg']);
        Media::create(['property_id' => $withCover->id, 'media_type' => MediaType::IMAGE, 'url' => 'https://example.test/2.jpg', 'is_thumbnail' => false]);
        $this->listing('Nhà chưa có ảnh', attributes: ['ward' => 'phuong-tra-vinh']);

        foreach ([route('home'), route('properties.show', $withCover->id), route('brokers.index'), route('properties.search')] as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            preg_match_all('/<img\b[^>]*>/i', $html, $images);
            foreach ($images[0] as $img) {
                $this->assertMatchesRegularExpression('/\swidth="\d+"/', $img, "{$url}: {$img}");
                $this->assertMatchesRegularExpression('/\sheight="\d+"/', $img, "{$url}: {$img}");
                $this->assertDoesNotMatchRegularExpression('/\ssrc=""/', $img, "{$url}: {$img}");
            }
        }
        $this->get(route('brokers.index'))->assertSee('Chưa có ảnh');
    }

    public function test_navigation_labels_are_vietnamese(): void
    {
        $this->get(route('home'))->assertOk()->assertSee('Trang chủ')->assertDontSee('>Home<', false);
    }

    public function test_property_page_shows_details_gallery_and_broker(): void
    {
        $property = $this->listing('Phòng trọ đầy đủ', category: 'tro', price: 1_500_000, attributes: [
            'ward' => 'phuong-nguyet-hoa',
            'area' => 25,
            'image' => 'https://example.test/cover.jpg',
            'description' => 'Phòng sạch sẽ',
            'amenities' => ['Máy lạnh', 'Wifi'],
            'costs' => ['electricity' => ['value' => '3.500đ/kWh'], 'water' => ['free' => true]],
            'conditions' => ['hours' => 'Tự do'],
            'rooms' => [['label' => 'P201', 'price' => 900_000, 'available' => true]],
            'mapEmbedUrl' => 'https://evil.test/embed',
        ]);
        Media::create(['property_id' => $property->id, 'media_type' => MediaType::IMAGE, 'url' => 'https://example.test/2.jpg', 'is_thumbnail' => false]);
        Media::create(['property_id' => $property->id, 'media_type' => MediaType::VIDEO_LINK, 'url' => 'https://youtube.test/v', 'is_thumbnail' => false]);

        $this->get(route('properties.show', $property->id))
            ->assertOk()
            ->assertSee('Phòng trọ đầy đủ — Công Tín Land', false)
            ->assertSee('Đang hiển thị')
            ->assertSee('1,5 Triệu / tháng')
            ->assertSee('25 m²')
            ->assertSee('3.500đ/kWh')
            ->assertSee('Miễn phí')
            ->assertSee('Tự do')
            ->assertSee('900.000đ/tháng')
            ->assertSee('1 / 2')
            ->assertSee('https://example.test/2.jpg')
            ->assertDontSee('https://youtube.test/v')
            // Only google.com hosts are embedded.
            ->assertDontSee('https://evil.test/embed')
            ->assertSee('Gọi ngay: 0901 234 567')
            ->assertSee('href="tel:0901234567"', false)
            ->assertSee('Đặt lịch xem');
    }

    public function test_rented_listings_stay_visible_but_hidden_and_unknown_ones_do_not(): void
    {
        $rented = $this->listing('Nhà đã thuê', status: PropertyStatus::RENTED);
        $hidden = $this->listing('Nhà đã ẩn', status: PropertyStatus::HIDDEN);

        $this->get(route('properties.show', $rented->id))->assertOk()->assertSee('Đã thuê');
        $this->get(route('properties.show', $hidden->id))->assertNotFound()->assertSee('Không tải được tin đăng');
        $this->get(route('properties.show', 'khong-phai-uuid'))->assertNotFound();
    }

    public function test_property_without_broker_phone_uses_the_react_fallback_number(): void
    {
        $broker = $this->makeBroker('Môi giới không số', 'nophone@congtinland.vn', '');
        $property = $this->listing('Nhà của môi giới không số', broker: $broker);

        $this->get(route('properties.show', $property->id))->assertSee('Gọi ngay: 02943999888');
    }

    public function test_brokers_page_is_built_from_the_listings(): void
    {
        $linh = $this->makeBroker('Trần Thị Linh', 'linh@congtinland.vn', '0912345678');
        $this->listing('Tin của A 1', attributes: ['ward' => 'phuong-tra-vinh']);
        $this->listing('Tin của Linh 1', category: 'dat', attributes: ['ward' => 'phuong-hoa-thuan'], broker: $linh);
        $this->listing('Tin của Linh 2', category: 'tro', price: 1_000_000, broker: $linh);
        $this->listing('Tin đã bán của A', status: PropertyStatus::SOLD);

        $page = $this->get(route('brokers.index', ['sort' => 'most-listings']))->assertOk();
        $page->assertSeeInOrder(['Trần Thị Linh', 'Top 1', 'Nguyễn Văn A', 'Top 2']);
        $page->assertSee('Đất nền')->assertSee('Phòng trọ');
        // Only AVAILABLE listings are loaded, so a SOLD one is neither listed nor counted.
        $page->assertDontSee('Tin đã bán của A');

        $this->get(route('brokers.index', ['ward' => 'phuong-hoa-thuan']))
            ->assertSee('Trần Thị Linh')
            ->assertDontSee('Nguyễn Văn A');
        $this->get(route('brokers.index', ['query' => 'LINH']))
            ->assertSee('Trần Thị Linh')
            ->assertDontSee('Nguyễn Văn A');
        $this->get(route('brokers.index', ['query' => 'không ai']))->assertSee('Chưa tìm thấy môi giới phù hợp.');
    }

    public function test_api_detail_media_categories_and_broker_contact(): void
    {
        $property = $this->listing('Nhà có ảnh');
        $hidden = $this->listing('Nhà ẩn', status: PropertyStatus::HIDDEN);
        $first = Media::create(['property_id' => $property->id, 'media_type' => MediaType::IMAGE, 'url' => 'https://example.test/a.jpg', 'is_thumbnail' => true]);
        $this->travel(1)->minutes();
        Media::create(['property_id' => $property->id, 'media_type' => MediaType::IMAGE, 'url' => 'https://example.test/b.jpg', 'is_thumbnail' => false]);

        $this->getJson('/api/v1/properties/'.$property->id)->assertOk()->assertJsonPath('title', 'Nhà có ảnh');
        $this->getJson('/api/v1/properties/'.$hidden->id)->assertNotFound()
            ->assertJsonPath('message', 'Không tìm thấy bất động sản');
        $this->getJson('/api/v1/properties/'.$property->id.'/media')->assertOk()
            ->assertJsonPath('0.id', $first->id)
            ->assertJsonPath('0.thumbnail', true)
            ->assertJsonPath('1.url', 'https://example.test/b.jpg');
        $this->getJson('/api/v1/properties/'.$hidden->id.'/media')->assertNotFound();
        $this->assertSame(['tro', 'nha', 'dat'], array_column($this->getJson('/api/v1/categories')->json(), 'slug'));

        $this->getJson('/api/v1/brokers/'.$this->broker()->id)->assertOk()
            ->assertJsonPath('fullName', 'Nguyễn Văn A')
            ->assertJsonPath('facebookUrl', $this->broker()->facebook_url);
        $locked = $this->makeBroker('Bị khoá', 'locked@congtinland.vn', '0912000111', 'LOCKED');
        $this->getJson('/api/v1/brokers/'.$locked->id)->assertNotFound()->assertJsonPath('message', 'Không tìm thấy môi giới');
        $this->getJson('/api/v1/brokers/33333333-3333-3333-3333-333333333333')->assertNotFound()
            ->assertJsonPath('message', 'Không tìm thấy môi giới');
        $this->getJson('/api/v1/khong-co')->assertNotFound()->assertJsonPath('message', 'Không tìm thấy tài nguyên');
    }

    public function test_pages_send_the_security_headers(): void
    {
        $response = $this->get(route('home'))
            ->assertOk()
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        $csp = (string) $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
        $this->assertStringContainsString("script-src 'self'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringNotContainsString('unsafe-inline', $csp);
        // Every script is a file: an inline <script> would be blocked by that policy.
        $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*\bsrc=)[^>]*>/i', $response->getContent());
    }

    public function test_the_json_api_is_not_readable_from_other_origins(): void
    {
        $response = $this->getJson('/api/v1/categories', ['Origin' => 'https://evil.example']);

        $response->assertOk();
        $this->assertNotSame('*', $response->headers->get('Access-Control-Allow-Origin'));
        $this->assertNotSame('https://evil.example', $response->headers->get('Access-Control-Allow-Origin'));
    }
}
