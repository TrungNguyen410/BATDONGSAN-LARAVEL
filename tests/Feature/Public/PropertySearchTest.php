<?php

namespace Tests\Feature\Public;

use App\Enums\PropertyStatus;

/** PropertyService.search / PropertySearchRepositoryImpl rules, through GET /api/v1/properties. */
class PropertySearchTest extends PublicTestCase
{
    public function test_public_search_lists_only_available_listings_newest_first(): void
    {
        $this->listing('Cũ nhất');
        $this->listing('Đã thuê', status: PropertyStatus::RENTED);
        $this->listing('Đã ẩn', status: PropertyStatus::HIDDEN);
        $this->listing('Mới nhất');

        $this->assertSame(['Mới nhất', 'Cũ nhất'], $this->apiTitles());
    }

    public function test_a_status_filter_shows_that_status_but_never_hidden(): void
    {
        $this->listing('Đang bán');
        $this->listing('Đã bán', status: PropertyStatus::SOLD);
        $this->listing('Đã ẩn', status: PropertyStatus::HIDDEN);

        $this->assertSame(['Đã bán'], $this->apiTitles('status=sold'));
        $this->assertSame([], $this->apiTitles('status=HIDDEN'));
    }

    public function test_the_sort_parameter_is_ignored(): void
    {
        $this->listing('Rẻ', price: 100);
        $this->listing('Đắt', price: 900);

        $this->assertSame(['Đắt', 'Rẻ'], $this->apiTitles('sort=price,asc'));
    }

    public function test_page_shape_defaults_to_20_and_caps_size_at_50(): void
    {
        for ($i = 1; $i <= 52; $i++) {
            $this->listing('Tin '.$i);
        }

        $default = $this->getJson('/api/v1/properties')->assertOk();
        $this->assertSame(20, $default->json('size'));
        $this->assertSame(52, $default->json('totalElements'));
        $this->assertSame(3, $default->json('totalPages'));
        $this->assertTrue($default->json('first'));
        $this->assertFalse($default->json('last'));

        $capped = $this->getJson('/api/v1/properties?size=500&page=1')->assertOk();
        $this->assertSame(50, $capped->json('size'));
        $this->assertSame(1, $capped->json('page'));
        $this->assertSame(['Tin 2', 'Tin 1'], array_column($capped->json('content'), 'title'));
        $this->assertTrue($capped->json('last'));

        $this->assertSame(20, $this->getJson('/api/v1/properties?size=abc&page=-3')->json('size'));
    }

    public function test_unknown_parameters_are_rejected_with_400(): void
    {
        $this->getJson('/api/v1/properties?brokerPhone=0901234567')
            ->assertStatus(400)
            ->assertJsonPath('message', 'Tham số tìm kiếm không được hỗ trợ: brokerPhone')
            ->assertJsonPath('status', 400);
    }

    public function test_listings_can_be_filtered_by_broker_email(): void
    {
        $other = $this->makeBroker('Trần Thị B', 'other@congtinland.vn', '0987654321');
        $this->listing('Tin của A');
        $this->listing('Tin của B', broker: $other);

        $this->assertSame(['Tin của B'], $this->apiTitles('brokerEmail=OTHER%40congtinland.vn'));
        $this->assertSame([], $this->apiTitles('brokerEmail=nobody%40congtinland.vn'));

        // The "Xem tất cả" link on /brokers.
        $this->get(route('properties.search', ['broker' => 'other@congtinland.vn', 'brokerName' => 'Trần Thị B']))
            ->assertOk()
            ->assertSee('Tin đăng của Trần Thị B')
            ->assertSee('Tin của B')
            ->assertDontSee('Tin của A')
            ->assertDontSee('Tham số tìm kiếm không được hỗ trợ');
    }

    public function test_attribute_keys_with_a_trailing_newline_are_rejected(): void
    {
        $this->getJson('/api/v1/properties?attr.ward%0A=x')
            ->assertStatus(400)
            ->assertJsonPath('message', 'Khoá lọc thuộc tính không hợp lệ');
    }

    public function test_invalid_values_are_rejected_with_the_java_messages(): void
    {
        $cases = [
            'status=SELLING' => 'Trạng thái bất động sản không hợp lệ',
            'minPrice=abc' => 'Giá trị số không hợp lệ cho minPrice',
            'attr.area.min=x' => 'Giá trị số không hợp lệ cho attr.area.min',
            'attr.ward=' => 'Giá trị lọc thuộc tính là bắt buộc',
            'attr.w%24rd=a' => 'Khoá lọc thuộc tính không hợp lệ',
        ];
        foreach ($cases as $query => $message) {
            $this->getJson('/api/v1/properties?'.$query)->assertStatus(400)->assertJsonPath('message', $message);
        }
    }

    public function test_category_keyword_and_price_filters(): void
    {
        $this->listing('Phòng trọ gần trường', category: 'tro', price: 1_200_000);
        $this->listing('Nhà phố Trà Vinh', price: 2_000_000_000);
        $this->listing('Đất nền', category: 'dat', price: 900_000_000);

        $this->assertSame(['Phòng trọ gần trường'], $this->apiTitles('categorySlug=tro'));
        $this->assertSame([], $this->apiTitles('categorySlug=TRO'));
        $this->assertSame(['Nhà phố Trà Vinh'], $this->apiTitles('q=TRÀ+VINH'));
        // Postgres LIKE keeps accents: "tra vinh" does not match "Trà Vinh".
        $this->assertSame([], $this->apiTitles('q=tra+vinh'));
        $this->assertSame(['Đất nền', 'Phòng trọ gần trường'], $this->apiTitles('maxPrice=1000000000'));
        $this->assertSame(['Nhà phố Trà Vinh'], $this->apiTitles('minPrice=1e9'));
    }

    public function test_attribute_equality_matches_type_and_scalar_only(): void
    {
        $this->listing('Phường Trà Vinh', attributes: ['ward' => 'phuong-tra-vinh', 'bedrooms' => 3, 'furnished' => true]);
        $this->listing('Phường Long Đức', attributes: ['ward' => 'phuong-long-duc', 'bedrooms' => '3']);
        $this->listing('Có danh sách', attributes: ['ward' => ['phuong-tra-vinh']]);

        $this->assertSame(['Phường Trà Vinh'], $this->apiTitles('attr.ward=phuong-tra-vinh'));
        $this->assertSame(['Phường Trà Vinh'], $this->apiTitles('attr.bedrooms=3'));
        $this->assertSame(['Phường Trà Vinh'], $this->apiTitles('attr.bedrooms=3.0'));
        $this->assertSame(['Phường Trà Vinh'], $this->apiTitles('attr.furnished=TRUE'));
    }

    public function test_attribute_ranges_compare_numeric_values_only(): void
    {
        $this->listing('45 m2', attributes: ['area' => 45]);
        $this->listing('120 m2 dạng chuỗi', attributes: ['area' => '120']);
        $this->listing('Không rõ', attributes: ['area' => 'khoảng 100']);
        $this->listing('Không có diện tích');

        $this->assertSame(['120 m2 dạng chuỗi'], $this->apiTitles('attr.area.min=100'));
        $this->assertSame(['45 m2'], $this->apiTitles('attr.area.max=60'));
        $this->assertSame(['120 m2 dạng chuỗi', '45 m2'], $this->apiTitles('attr.area.min=40&attr.area.max=200'));
    }

    public function test_attribute_keys_may_contain_dots(): void
    {
        $this->listing('Có khoá chấm', attributes: ['legal.status' => 'so-hong']);
        $this->listing('Khác');

        $this->assertSame(['Có khoá chấm'], $this->apiTitles('attr.legal.status=so-hong'));
    }

    public function test_search_results_carry_category_and_broker(): void
    {
        $this->listing('Nhà', attributes: ['ward' => 'phuong-tra-vinh']);

        $this->getJson('/api/v1/properties')
            ->assertJsonPath('content.0.category.slug', 'nha')
            ->assertJsonPath('content.0.broker.fullName', 'Nguyễn Văn A')
            ->assertJsonPath('content.0.broker.phone', '0901 234 567')
            ->assertJsonPath('content.0.attributes.ward', 'phuong-tra-vinh')
            ->assertJsonPath('content.0.status', 'AVAILABLE');
    }

    public function test_huge_exponents_are_rejected_instead_of_exhausting_memory(): void
    {
        foreach (['1e999999999', '1e99999999999999999999', '1e-999999999'] as $value) {
            $this->getJson('/api/v1/properties?minPrice='.$value)
                ->assertStatus(400)
                ->assertJsonPath('message', 'Giá trị số không hợp lệ cho minPrice');
            $this->getJson('/api/v1/properties?attr.area.max='.$value)
                ->assertStatus(400)
                ->assertJsonPath('message', 'Giá trị số không hợp lệ cho attr.area.max');
        }
        // An equality value that cannot be a real number is compared as text.
        $this->getJson('/api/v1/properties?attr.bedrooms=1e999999999')->assertOk();
        $this->get('/search?minPrice=1e999999999')->assertOk();
    }
}
