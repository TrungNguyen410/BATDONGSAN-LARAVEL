<?php

namespace App\Http\Controllers\Public;

use App\Enums\MediaType;
use App\Exceptions\BusinessException;
use App\Http\Controllers\Controller;
use App\Services\Property\PublicPropertyService;
use App\ViewModels\ListingView;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Port of PropertyDetailPage.jsx (detail, image gallery, broker card, booking form). */
class PropertyController extends Controller
{
    public function __construct(private readonly PublicPropertyService $catalog)
    {
    }

    public function show(Request $request, string $propertyId): Response
    {
        try {
            $property = $this->catalog->detail($propertyId);
        } catch (BusinessException $exception) {
            // The React page shows its own "could not load" state instead of a bare error page.
            return response()->view('public.property-unavailable', [], $exception->status());
        }

        try {
            $images = $this->catalog->media($propertyId)
                ->filter(fn ($media) => $media->media_type === MediaType::IMAGE)
                ->pluck('url')
                ->all();
        } catch (BusinessException) {
            $images = [];
        }

        $listing = ListingView::from($property);
        $pending = $request->session()->get(ViewingController::pendingKey($propertyId));

        return response()->view('public.property', [
            'property' => $listing,
            // [property.image, ...media images], blanks removed, duplicates collapsed (ImageGallery.jsx).
            'galleryImages' => array_values(array_unique(array_filter(
                [$listing->image, ...$images],
                fn ($url) => is_string($url) && $url !== '',
            ))),
            'bookingStep' => $request->session()->get(ViewingController::BOOKED_FLASH)
                ? 'success'
                : (is_array($pending) ? 'otp' : 'form'),
            'pendingPhone' => is_array($pending) ? (string) ($pending['visitor_phone'] ?? '') : '',
        ]);
    }
}
