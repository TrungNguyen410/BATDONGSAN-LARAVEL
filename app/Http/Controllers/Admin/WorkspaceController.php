<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\BusinessException;
use App\Http\Controllers\Controller;
use App\Services\Admin\AuditService;
use App\Services\Property\PageRequest;
use App\Support\Dashboard\CsvExport;
use App\Support\Dashboard\DataTable;
use App\Support\Dashboard\DateRange;
use App\Support\Format\ViDate;
use App\Support\Http\Input;
use App\Support\Locations;
use App\ViewModels\AdminTables;
use App\ViewModels\AdminWorkspace;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * The six sections of admin/AdminDashboard.jsx (#/admin/overview … #/admin/audit). Filters that were
 * React state are query parameters; every section's "Xuất CSV" re-runs the same filters on the server.
 */
class WorkspaceController extends Controller
{
    public function overview(Request $request): View|Response
    {
        $workspace = AdminWorkspace::load($request->user());
        [$range, $ward, $category] = self::chartFilters($request);
        $overview = $workspace->overview($range, $ward, $category);

        if ($request->query('export') === 'csv') {
            $rows = array_map(fn ($kpi) => [$kpi['title'], $kpi['value']], $overview['kpis']);
            $rows[] = ['Tổng số tin đăng', $overview['filteredCount']];

            return CsvExport::download('bao-cao-tong-quan.csv', ['Chỉ số', 'Giá trị'], $rows);
        }

        return $this->render('overview', $workspace, compact('range', 'ward', 'category', 'overview'));
    }

    public function brokers(Request $request): View|Response
    {
        $workspace = AdminWorkspace::load($request->user());
        $table = DataTable::fromRequest($request, AdminTables::brokerRows($workspace->brokers), AdminTables::BROKER_COLUMNS, AdminTables::BROKER_SEARCH);
        if ($request->query('export') === 'csv') {
            return CsvExport::download('moi-gioi.csv', $table->csvLabels(), $table->csvRows(AdminTables::brokerCsv()));
        }

        return $this->render('brokers', $workspace, ['table' => $table]);
    }

    public function properties(Request $request): View|Response
    {
        $workspace = AdminWorkspace::load($request->user());
        $ward = self::option($request, 'ward', array_column(Locations::WARDS, 'code'));
        $category = self::option($request, 'category', array_merge([Locations::ALL], array_column(Locations::CATEGORIES, 'slug')));
        // React put any ?status= into the select (a notification linked to PENDING), so it is kept as given.
        $status = Input::text($request->query('status'), 'all') ?: 'all';
        $filtered = array_values(array_filter(
            $workspace->filterProperties(null, $ward, $category),
            fn ($listing) => $status === 'all' || $listing->rawStatus === $status,
        ));
        $table = DataTable::fromRequest($request, AdminTables::propertyRows($filtered), AdminTables::PROPERTY_COLUMNS, AdminTables::PROPERTY_SEARCH);
        if ($request->query('export') === 'csv') {
            return CsvExport::download('bai-dang.csv', $table->csvLabels(), $table->csvRows(AdminTables::propertyCsv()));
        }

        return $this->render('properties', $workspace, compact('ward', 'category', 'status', 'table', 'filtered'));
    }

    public function viewings(Request $request): View|Response
    {
        $workspace = AdminWorkspace::load($request->user());
        $lookup = $workspace->propertyLookup();
        if ($request->query('export') === 'csv') {
            return CsvExport::download('lich-hen.csv',
                ['Phòng / tin', 'Môi giới', 'Khách hẹn', 'Số điện thoại', 'Thời gian gửi', 'Thời gian hẹn', 'Trạng thái'],
                array_map(fn ($viewing) => [
                    $lookup[$viewing->property_id]['title'] ?? 'Bài đăng không xác định',
                    ($lookup[$viewing->property_id]['broker']['name'] ?? null) ?: 'Chưa rõ',
                    $viewing->visitor_name,
                    $viewing->visitor_phone,
                    ViDate::isoInstant($viewing->created_at),
                    ViDate::isoInstant($viewing->requested_at),
                    $viewing->status?->value,
                ], $workspace->viewings));
        }

        return $this->render('viewings', $workspace, ['lookup' => $lookup]);
    }

    public function reports(Request $request): View
    {
        $workspace = AdminWorkspace::load($request->user());
        [$range, $ward, $category] = self::chartFilters($request);

        return $this->render('reports', $workspace, [
            'range' => $range,
            'ward' => $ward,
            'category' => $category,
            'reports' => $workspace->reports($range, $ward, $category),
        ]);
    }

    /** AuditLogSection: /admin/audit-logs?size=200, which Spring caps at the newest 50. */
    public function audit(Request $request, AuditService $audit): View|Response
    {
        $workspace = AdminWorkspace::load($request->user());
        try {
            $logs = $audit->list(new PageRequest(0, PageRequest::MAX_PAGE_SIZE))->items();
        } catch (BusinessException) {
            $logs = [];
        }
        $range = DateRange::fromRequest($request);
        $action = self::option($request, 'action', array_merge(['all'], array_keys(AdminWorkspace::AUDIT_ACTION_LABELS)));
        $rows = array_values(array_filter(
            AdminTables::auditRows($logs),
            fn (array $row) => $range->contains($row['createdAtDate']) && ($action === 'all' || $row['action'] === $action),
        ));
        $table = DataTable::fromRequest($request, $rows, AdminTables::AUDIT_COLUMNS, AdminTables::AUDIT_SEARCH);
        if ($request->query('export') === 'csv') {
            return CsvExport::download('nhat-ky.csv', $table->csvLabels(), $table->csvRows(AdminTables::auditCsv()));
        }

        return $this->render('audit', $workspace, compact('range', 'action', 'table'));
    }

    private function render(string $section, AdminWorkspace $workspace, array $data = []): View
    {
        return view('admin.'.$section, array_merge([
            'section' => $section,
            'workspace' => $workspace,
            'monthLabel' => ViDate::monthYear(ViDate::now()),
        ], $data));
    }

    /** @return array{DateRange, string, string} */
    private static function chartFilters(Request $request): array
    {
        return [
            DateRange::fromRequest($request),
            self::option($request, 'ward', array_column(Locations::WARDS, 'code')),
            self::option($request, 'category', array_merge([Locations::ALL], array_column(Locations::CATEGORIES, 'slug'))),
        ];
    }

    /** A select's value from the query, or 'all' when it is not one of the options. */
    private static function option(Request $request, string $name, array $allowed): string
    {
        $value = Input::text($request->query($name), 'all');

        return in_array($value, $allowed, true) ? $value : 'all';
    }
}
