<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\Property\PropertySearchService;
use App\ViewModels\ListingView;
use Illuminate\View\View;

/** Port of HomePage.jsx: newest listings carousel plus one row per category. */
class HomeController extends Controller
{
    /** Category showcase rows, each filled by its own search. */
    private const SHOWCASE_ROWS = [
        ['slug' => 'tro', 'title' => 'Phòng trọ cho thuê', 'subtitle' => 'Phòng trọ mới, đã xác thực tại Trà Vinh'],
        ['slug' => 'nha', 'title' => 'Nhà bán & cho thuê', 'subtitle' => 'Nhà phố, nhà riêng tại Trà Vinh'],
        ['slug' => 'dat', 'title' => 'Đất nền', 'subtitle' => 'Đất thổ cư, đất nền pháp lý rõ ràng'],
    ];

    public function __construct(private readonly PropertySearchService $search)
    {
    }

    public function __invoke(): View
    {
        $rows = [];
        foreach (self::SHOWCASE_ROWS as $row) {
            // fetchProperties({ category, transaction: 'all' }) = first backend page, then slice(0, 8) and slice(0, 4).
            $items = $this->search->search(['categorySlug' => [$row['slug']]])->getCollection()->take(8)->take(4);
            $rows[] = $row + ['items' => $items->map(fn ($property) => ListingView::from($property))->all()];
        }

        // React asks for sort=createdAt,desc&size=12; Java ignores sort and orders newest first anyway.
        $newest = $this->search->search(['sort' => ['createdAt,desc'], 'size' => ['12']])->getCollection();

        return view('public.home', [
            'rows' => $rows,
            'newest' => $newest->map(fn ($property) => ListingView::from($property))->all(),
        ]);
    }
}
