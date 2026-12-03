<?php

namespace App\Http\Controllers\Public;

use App\Exceptions\BusinessException;
use App\Http\Controllers\Controller;
use App\Services\Property\PropertySearchService;
use App\Services\Property\PublicPropertyService;
use App\ViewModels\ListingView;
use App\ViewModels\SearchFilters;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Port of SearchPage.jsx. A rejected search shows the backend message in the results area. */
class PropertySearchController extends Controller
{
    /** Used when the category list is empty (DEFAULT_CATEGORIES). */
    private const DEFAULT_CATEGORIES = [
        ['name' => 'Trọ', 'slug' => 'tro'],
        ['name' => 'Nhà', 'slug' => 'nha'],
        ['name' => 'Đất', 'slug' => 'dat'],
    ];

    public function __construct(
        private readonly PropertySearchService $search,
        private readonly PublicPropertyService $catalog,
    ) {
    }

    public function __invoke(Request $request): View
    {
        $filters = SearchFilters::fromRequest($request);

        $listings = [];
        $totalElements = 0;
        $totalPages = 1;
        $error = '';
        try {
            $page = $this->search->search($filters->toSearchParams());
            $listings = $page->getCollection()->map(fn ($property) => ListingView::from($property))->all();
            $totalElements = $page->total();
            $totalPages = max(1, $page->lastPage());
        } catch (BusinessException $exception) {
            $error = $exception->getMessage();
        }

        $categories = $this->catalog->categories()
            ->map(fn ($category) => ['name' => $category->name, 'slug' => $category->slug])
            ->all();

        return view('public.search', [
            'filters' => $filters,
            'categories' => $categories !== [] ? $categories : self::DEFAULT_CATEGORIES,
            'listings' => $listings,
            'totalElements' => $totalElements,
            'totalPages' => $totalPages,
            'error' => $error,
        ]);
    }
}
