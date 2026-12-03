<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\Property\PropertySearchService;
use App\ViewModels\BrokerCard;
use App\ViewModels\ListingView;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Port of BrokersPage.jsx: brokers are derived from the listings the page loads — fetchProperties()
 * with no filter, i.e. the first backend page of 20 AVAILABLE listings — never from seeded data.
 */
class BrokerDirectoryController extends Controller
{
    public const SORT_OPTIONS = [
        'top-sales' => 'Người bán nhiều nhất',
        'most-listings' => 'Đăng tin nhiều nhất',
    ];

    public function __construct(private readonly PropertySearchService $search)
    {
    }

    public function __invoke(Request $request): View
    {
        $query = is_string($request->query('query')) ? $request->query('query') : '';
        $ward = is_string($request->query('ward')) && $request->query('ward') !== '' ? $request->query('ward') : 'all';
        $sort = is_string($request->query('sort')) && array_key_exists($request->query('sort'), self::SORT_OPTIONS)
            ? $request->query('sort')
            : 'top-sales';

        $listings = $this->search->search([])->getCollection()
            ->map(fn ($property) => ListingView::from($property))
            ->all();

        return view('public.brokers', [
            'brokers' => BrokerCard::filterAndSort(BrokerCard::fromListings($listings), $query, $ward, $sort),
            'query' => $query,
            'ward' => $ward,
            'sort' => $sort,
        ]);
    }
}
