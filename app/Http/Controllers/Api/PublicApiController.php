<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Media;
use App\Models\Property;
use App\Models\User;
use App\Services\Property\PropertySearchService;
use App\Services\Property\PublicPropertyService;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The public GET endpoints of the Java REST API (no login), with the same JSON shapes:
 * /properties, /properties/{id}, /properties/{id}/media, /categories, /brokers/{id}.
 */
class PublicApiController extends Controller
{
    public function __construct(
        private readonly PropertySearchService $search,
        private readonly PublicPropertyService $catalog,
    ) {
    }

    public function properties(Request $request): JsonResponse
    {
        $page = $this->search->search(self::queryParams($request));
        $number = $page->currentPage() - 1;
        $totalPages = (int) ceil($page->total() / max(1, $page->perPage()));

        // PagedResponse.from(Page)
        return $this->json([
            'content' => $page->getCollection()->map(fn (Property $property) => self::propertyJson($property))->all(),
            'page' => $number,
            'size' => $page->perPage(),
            'totalElements' => $page->total(),
            'totalPages' => $totalPages,
            'first' => $number === 0,
            'last' => $number + 1 >= $totalPages,
        ]);
    }

    public function property(string $propertyId): JsonResponse
    {
        return $this->json(self::propertyJson($this->catalog->detail($propertyId)));
    }

    public function media(string $propertyId): JsonResponse
    {
        return $this->json($this->catalog->media($propertyId)->map(fn (Media $media) => [
            'id' => $media->id,
            'propertyId' => $media->property_id,
            'mediaType' => $media->media_type->value,
            'url' => $media->url,
            'thumbnail' => (bool) $media->is_thumbnail,
            'uploadedAt' => self::instant($media->uploaded_at),
        ])->all());
    }

    public function categories(): JsonResponse
    {
        return $this->json($this->catalog->categories()->map(fn (Category $category) => self::category($category))->all());
    }

    public function broker(string $brokerId): JsonResponse
    {
        return $this->json(self::brokerSummary($this->catalog->brokerContact($brokerId)));
    }

    /**
     * Spring's MultiValueMap of request parameters. Read from the raw query string because PHP turns
     * the dots of `attr.ward` into underscores when it fills $_GET.
     *
     * @return array<string, list<string>>
     */
    public static function queryParams(Request $request): array
    {
        $params = [];
        $raw = (string) $request->server('QUERY_STRING', '');
        foreach (explode('&', $raw) as $pair) {
            if ($pair === '') {
                continue;
            }
            [$name, $value] = array_pad(explode('=', $pair, 2), 2, '');
            $params[urldecode($name)][] = urldecode($value);
        }

        return $params;
    }

    /** @return array<string, mixed> PropertyResponse */
    public static function propertyJson(Property $property): array
    {
        return [
            'id' => $property->id,
            'category' => self::category($property->category),
            'broker' => self::brokerSummary($property->broker),
            'title' => $property->title,
            'address' => $property->address,
            'price' => (float) $property->price,
            'status' => $property->status->value,
            'attributes' => (object) ($property->attributes ?? []),
            'createdAt' => self::instant($property->created_at),
            'updatedAt' => self::instant($property->updated_at),
        ];
    }

    /** @return array<string, mixed> CategoryResponse */
    private static function category(Category $category): array
    {
        return [
            'id' => $category->id,
            'name' => $category->name,
            'slug' => $category->slug,
            'description' => $category->description,
        ];
    }

    /** @return array<string, mixed> BrokerSummaryResponse / BrokerContactResponse (same fields) */
    private static function brokerSummary(User $broker): array
    {
        return [
            'id' => $broker->id,
            'fullName' => $broker->full_name,
            'phone' => $broker->phone,
            'avatarUrl' => $broker->avatar_url,
            'email' => $broker->email,
            'facebookUrl' => $broker->facebook_url,
            'tiktokUrl' => $broker->tiktok_url,
        ];
    }

    private static function instant(?DateTimeInterface $value): ?string
    {
        return $value === null ? null : CarbonImmutable::instance($value)->utc()->format('Y-m-d\TH:i:s.u\Z');
    }

    private function json(mixed $body): JsonResponse
    {
        return response()->json($body, 200, [], JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION);
    }
}
