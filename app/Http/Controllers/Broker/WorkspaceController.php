<?php

namespace App\Http\Controllers\Broker;

use App\Http\Controllers\Controller;
use App\Http\Requests\Broker\ListingForm;
use App\Support\Dashboard\CsvExport;
use App\Support\Dashboard\DateRange;
use App\Support\Format\ViDate;
use App\Support\Format\ViNumber;
use App\Support\Http\Input;
use App\ViewModels\BrokerWorkspace;
use App\ViewModels\ListingView;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/** The four sections of BrokerDashboard.jsx: #/broker/dashboard, /properties, /viewings, /settings. */
class WorkspaceController extends Controller
{
    public function dashboard(Request $request): View
    {
        $workspace = BrokerWorkspace::load($request->user(), withViewings: true);
        $range = DateRange::fromRequest($request);

        return $this->render('dashboard', $workspace, [
            'range' => $range,
            'overview' => $workspace->overview($range),
        ]);
    }

    public function properties(Request $request): View
    {
        $workspace = BrokerWorkspace::load($request->user(), withViewings: false);
        $query = Input::text($request->query('q'));
        $tab = array_key_exists(Input::text($request->query('status')), BrokerWorkspace::STATUS_TABS)
            ? Input::text($request->query('status')) : 'AVAILABLE';
        $matching = $workspace->matching($query);
        $editing = null;
        foreach ($workspace->listings as $listing) {
            if ($listing->id === $request->query('edit')) {
                $editing = $listing;
            }
        }

        return $this->render('properties', $workspace, [
            'query' => $query,
            'tab' => $tab,
            'matching' => $matching,
            'tabListings' => BrokerWorkspace::withStatus($matching, $tab),
            'tabCounts' => array_map(
                fn ($status) => count(BrokerWorkspace::withStatus($matching, $status)),
                array_combine(array_keys(BrokerWorkspace::STATUS_TABS), array_keys(BrokerWorkspace::STATUS_TABS)),
            ),
            'editing' => $editing,
            'form' => self::formValues($editing),
            'amenityOptions' => ListingForm::AMENITIES,
        ]);
    }

    public function viewings(Request $request): View
    {
        return $this->render('viewings', BrokerWorkspace::load($request->user(), withViewings: true));
    }

    public function settings(Request $request): View
    {
        return $this->render('settings', BrokerWorkspace::load($request->user(), withViewings: false));
    }

    /** "Xuất CSV" on #/broker/properties: every loaded listing, not only the filtered ones. */
    public function exportCsv(Request $request): Response
    {
        $workspace = BrokerWorkspace::load($request->user(), withViewings: false);

        return CsvExport::download('tin-dang-cua-toi.csv', ['Tiêu đề', 'Địa chỉ', 'Giá', 'Trạng thái', 'Ngày tạo'], array_map(
            fn (ListingView $l) => [$l->title, $l->address, $l->priceLabel, $l->statusLabel, ViDate::isoInstant($l->createdAt)],
            $workspace->listings,
        ));
    }

    private function render(string $section, BrokerWorkspace $workspace, array $data = []): View
    {
        return view('broker.'.$section, array_merge([
            'section' => $section,
            'workspace' => $workspace,
            'monthLabel' => ViDate::monthYear(ViDate::now()),
        ], $data));
    }

    /** EMPTY_FORM, or editListing() filled from the listing being edited. */
    private static function formValues(?ListingView $listing): array
    {
        if ($listing === null) {
            return [
                'title' => '', 'categorySlug' => 'tro', 'transaction' => 'rent', 'address' => '',
                'ward' => 'phuong-tra-vinh', 'price' => '', 'length' => '', 'width' => '', 'mapEmbedInput' => '',
                'bedrooms' => '', 'bathrooms' => '', 'houseType' => 'tret', 'description' => '',
                'amenities' => [], 'rooms' => [], 'coverUrl' => '',
            ];
        }
        $text = fn (float $value) => $value ? ViNumber::plain($value) : '';

        return [
            'title' => $listing->title,
            'categorySlug' => match ($listing->category) {
                'land', 'dat' => 'dat',
                'house', 'nha', 'apartment' => 'nha',
                default => 'tro',
            },
            'transaction' => $listing->transaction ?: 'rent',
            'address' => $listing->address,
            'ward' => $listing->ward ?: 'all',
            'price' => (string) (int) floor($listing->rawPrice + 0.5),
            'length' => $text($listing->length),
            'width' => $text($listing->width),
            'mapEmbedInput' => $listing->mapEmbedUrl ? '<iframe src="'.$listing->mapEmbedUrl.'"></iframe>' : '',
            'bedrooms' => $text($listing->bedrooms),
            'bathrooms' => $text($listing->bathrooms),
            'houseType' => $listing->houseType ?: 'tret',
            'description' => $listing->description,
            'amenities' => $listing->amenities,
            'rooms' => array_map(fn (array $room) => [
                'label' => (string) ($room['label'] ?? ''),
                'price' => is_numeric($room['price'] ?? null) ? ViNumber::plain((float) $room['price']) : (string) ($room['price'] ?? ''),
                'available' => ($room['available'] ?? true) !== false,
            ], $listing->rooms),
            'coverUrl' => $listing->image,
        ];
    }
}
