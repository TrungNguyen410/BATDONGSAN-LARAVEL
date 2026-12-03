<?php

namespace Tests\Unit;

use App\Http\Requests\Broker\ListingForm;
use App\Support\Dashboard\CsvExport;
use App\Support\Dashboard\DataTable;
use App\Support\Dashboard\DateRange;
use App\ViewModels\AdminWorkspace;
use Carbon\CarbonImmutable;
use Tests\TestCase;

/** The pure helpers ported from utils/*.js and the dashboard components. */
class DashboardSupportTest extends TestCase
{
    private const COLUMNS = [['key' => 'name', 'label' => 'Tên'], ['key' => 'n', 'label' => 'Số']];

    public function test_data_table_searches_case_insensitively_and_sorts_numbers_and_vietnamese_text(): void
    {
        $rows = [['name' => 'Đức', 'n' => 10], ['name' => 'an', 'n' => 9], ['name' => 'Bình', 'n' => 100]];

        $byName = new DataTable($rows, self::COLUMNS, ['name'], sortKey: 'name');
        $this->assertSame(['an', 'Bình', 'Đức'], array_column($byName->visible, 'name'));

        $byNumberDesc = new DataTable($rows, self::COLUMNS, ['name'], sortKey: 'n', sortDir: 'desc');
        $this->assertSame([100, 10, 9], array_column($byNumberDesc->visible, 'n'));

        $search = new DataTable($rows, self::COLUMNS, ['name'], query: '  ĐỨ ');
        $this->assertSame(['Đức'], array_column($search->filtered, 'name'));
    }

    public function test_data_table_pages_by_ten_and_clamps_the_page(): void
    {
        $rows = array_map(fn ($i) => ['name' => "r$i", 'n' => $i], range(1, 23));

        $last = new DataTable($rows, self::COLUMNS, [], page: 99);
        $this->assertSame(3, $last->pageCount);
        $this->assertSame(2, $last->currentPage);
        $this->assertCount(3, $last->visible);

        $empty = new DataTable([], self::COLUMNS, []);
        $this->assertSame(1, $empty->pageCount);
        $this->assertSame(0, $empty->currentPage);
    }

    public function test_text_comparison_works_without_the_intl_extension(): void
    {
        // Without ext-intl there is no Collator: accents are folded and case ignored instead of crashing.
        $this->assertLessThan(0, DataTable::compareText('Bến Tre', 'Đà Nẵng', null));
        $this->assertGreaterThan(0, DataTable::compareText('trà vinh', 'An Giang', null));
        $this->assertSame(0, DataTable::compareText('Ánh', 'anh', null));
        $this->assertLessThan(0, DataTable::compareText('Bến Tre', 'Đà Nẵng', new \Collator('vi')));
    }

    public function test_csv_quotes_only_when_needed(): void
    {
        $this->assertSame('plain', CsvExport::cell('plain'));
        $this->assertSame('"a,b"', CsvExport::cell('a,b'));
        $this->assertSame('"say ""hi"""', CsvExport::cell('say "hi"'));
        $this->assertSame("\"two\nlines\"", CsvExport::cell("two\nlines"));
        $this->assertSame('', CsvExport::cell(null));
        $this->assertSame("\"cr\ronly\"", CsvExport::cell("cr\ronly"));
        // Text that a spreadsheet would run as a formula is kept as text; numbers stay numbers.
        $this->assertSame("'=1+1", CsvExport::cell('=1+1'));
        $this->assertSame("\"'=HYPERLINK(\"\"http://evil\"\",\"\"Xem\"\")\"", CsvExport::cell('=HYPERLINK("http://evil","Xem")'));
        $this->assertSame("'+84 912", CsvExport::cell('+84 912'));
        $this->assertSame("'-x", CsvExport::cell('-x'));
        $this->assertSame("'@SUM(A1)", CsvExport::cell('@SUM(A1)'));
        $this->assertSame("'\tcmd", CsvExport::cell("\tcmd"));
        $this->assertSame('-5', CsvExport::cell(-5));
        $this->assertSame('-1.5', CsvExport::cell(-1.5));

        $body = CsvExport::download('x.csv', ['A', 'B'], [[1, 'x,y']])->getContent();
        $this->assertSame("\u{FEFF}A,B\r\n1,\"x,y\"", $body);
    }

    public function test_date_range_presets_and_previous_period(): void
    {
        $now = CarbonImmutable::parse('2026-12-02 10:00', 'Asia/Ho_Chi_Minh');

        $all = DateRange::resolve('all', now: $now);
        $this->assertFalse($all->bounded());
        $this->assertNull($all->previous());
        $this->assertTrue($all->contains(null));

        $week = DateRange::resolve('7d', now: $now);
        $this->assertTrue($week->contains($now->subDays(3)));
        $this->assertFalse($week->contains($now->subDays(30)));
        $this->assertFalse($week->contains(null));
        $this->assertTrue($week->previous()->contains($now->subDays(10)));

        $custom = DateRange::resolve('custom', '2026-11-01', '2026-11-30', $now);
        $this->assertTrue($custom->contains(CarbonImmutable::parse('2026-11-30 23:59', 'Asia/Ho_Chi_Minh')));
        $this->assertFalse($custom->contains(CarbonImmutable::parse('2026-12-01 00:00', 'Asia/Ho_Chi_Minh')));
    }

    public function test_percent_delta_rounds_like_math_round(): void
    {
        $this->assertNull(DateRange::percentDelta(5, 0));
        $this->assertSame(50, DateRange::percentDelta(3, 2));
        $this->assertSame(-50, DateRange::percentDelta(1, 2));
        $this->assertSame(-33, DateRange::percentDelta(2, 3));
    }

    public function test_short_name_and_google_maps_embed(): void
    {
        $this->assertSame('N.V.An', AdminWorkspace::shortName('Nguyễn Văn An'));
        $this->assertSame('Admin', AdminWorkspace::shortName('Admin'));
        $this->assertSame('MG', AdminWorkspace::shortName(''));

        $this->assertSame(
            'https://www.google.com/maps/embed?pb=1',
            ListingForm::extractGoogleMapsEmbedSrc('<iframe src="https://www.google.com/maps/embed?pb=1"></iframe>'),
        );
        $this->assertNull(ListingForm::extractGoogleMapsEmbedSrc('https://www.google.com/maps/embed?pb=1'));
        $this->assertNull(ListingForm::extractGoogleMapsEmbedSrc('<iframe src="https://evil.example/maps"></iframe>'));
    }
}
