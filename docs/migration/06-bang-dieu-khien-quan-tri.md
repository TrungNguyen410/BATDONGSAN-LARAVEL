# Bước 6 — Bảng điều khiển quản trị và nhật ký

Trang React `#/admin/overview`, `/brokers`, `/properties`, `/viewings`, `/reports`, `/audit` (`pages/admin/*.jsx`)
được viết lại bằng Blade. Các API admin của Java (`/admin/users`, `/admin/brokers`, `/admin/properties`,
`/admin/viewings`, `/admin/audit-logs` và các PATCH đổi trạng thái) nay là service PHP. Mỗi thao tác của admin ghi
nhật ký đúng như các controller Java.

## Đối chiếu Java / React → Laravel

| Java / React | Laravel | Ghi chú |
|---|---|---|
| `AdminBrokerController.createBroker` + `CreateBrokerRequest` | `App\Http\Controllers\Admin\ActionController::createBroker`, `App\Http\Requests\Admin\CreateBrokerRequest` | Email đưa về chữ thường. Trùng email / tên đăng nhập / số điện thoại → 409 với câu của Java. Audit `CREATE_BROKER`, "Cấp tài khoản môi giới mới" |
| `AdminBrokerController.updateUserStatus` | `ActionController::userStatus` | Khoá ADMIN → 422 "Không thể khoá tài khoản quản trị viên". Audit `LOCK_USER` / `UNLOCK_USER` |
| `AdminPropertyController.updatePropertyStatus` | `ActionController::propertyStatus` | HIDDEN → `HIDE_PROPERTY` "Gỡ bài đăng khỏi trang công khai", còn lại `UPDATE_PROPERTY_STATUS` "Đổi trạng thái sang X" |
| `AdminBookingController.updateViewingStatus` | `ActionController::viewingStatus` | Audit `UPDATE_VIEWING_STATUS` "Đổi trạng thái lịch hẹn sang X" |
| `AdminBrokerController.listUsers/listBrokers`, `AdminPropertyController.listProperties`, `AdminBookingController.listViewings` | `ProfileService::listUsers/listBrokers`, `PropertySearchService::adminList`, `BookingService::listAll` | |
| `AdminAuditLogController.list` + `AuditService` + `AuditLogResponse` | `App\Services\Admin\AuditService`, `App\ViewModels\AdminTables::auditRows` | Mới nhất trước theo `timestamp` (độ chính xác micro giây). Bảng chỉ ghi thêm, không sửa / xoá |
| `AdminDashboard.jsx` (`loadAll`, `runAction`, `buildAdminNotifications`, `adminTitle`, `adminSubtitle`) | `App\ViewModels\AdminWorkspace`, `App\Http\Controllers\Admin\WorkspaceController` | Bốn danh sách tải cùng lúc, một lỗi thì tất cả rỗng và hiện lỗi |
| `OverviewSection.jsx` | `AdminWorkspace::overview`, `resources/views/admin/overview.blade.php` | KPI, sparkline 7 ngày, so với kỳ trước, phân bổ danh mục, hoạt động 12 tháng, "Log hoạt động hệ thống", "Tình trạng hệ thống", "Xuất báo cáo" (`bao-cao-tong-quan.csv`) |
| `ReportsSection.jsx` (`buildUserGrowthData`, `buildBrokerRows`, `buildTopBrokerData`, `shortName`) | `AdminWorkspace::reports`, `brokerRows`, `shortName` | `RankingList` → `<x-dashboard.ranking-list>`, `WardCategoryMatrix` → `<x-dashboard.ward-matrix>` (4 bậc màu bằng class `.matrix-tier-*`) |
| `BrokersSection.jsx`, `PropertiesSection.jsx`, `ViewingsSection.jsx`, `AuditLogSection.jsx` | `resources/views/admin/*.blade.php`, `App\ViewModels\AdminTables` | Cột, khoá tìm kiếm và định dạng CSV giữ nguyên |
| `components/dashboard/DataTable.jsx` | `App\Support\Dashboard\DataTable` + `<x-dashboard.data-table>` | Tìm (không phân biệt hoa thường), sắp xếp (số so như số, còn lại so theo collation tiếng Việt như `localeCompare(…, 'vi')`), 10 dòng mỗi trang, CSV của các dòng đã lọc |

## Route

| Trang / thao tác | Route | Tên |
|---|---|---|
| Tổng quan | `GET /admin`, `/admin/overview?range=&from=&to=&ward=&category=` | `admin.overview` |
| Môi giới | `GET /admin/brokers?q=&sort=&dir=&page=` | `admin.brokers` |
| Tin đăng | `GET /admin/properties?ward=&category=&status=&q=&sort=&dir=&page=` | `admin.properties` |
| Giao dịch | `GET /admin/viewings` | `admin.viewings` |
| Báo cáo | `GET /admin/reports?range=&from=&to=&ward=&category=` | `admin.reports` |
| Nhật ký | `GET /admin/audit?range=&from=&to=&action=&q=&sort=&dir=&page=` | `admin.audit` |
| Xuất CSV | thêm `export=csv` vào URL của trang (giữ nguyên bộ lọc) | |
| Cấp môi giới | `POST /admin/brokers` | `admin.brokers.store` |
| Khoá / mở khoá | `PATCH /admin/users/{id}/status` | `admin.users.status` |
| Gỡ / khôi phục / đổi trạng thái tin | `PATCH /admin/properties/{id}/status` | `admin.properties.status` |
| Đổi trạng thái lịch hẹn | `PATCH /admin/viewings/{id}/status` | `admin.viewings.status` |

Đăng nhập admin vẫn qua bước MFA gửi email (bước 3).

## Giữ nguyên các điểm lạ của bản gốc

- React gọi mọi danh sách với `size=1000`, Spring giới hạn 50; nhật ký gọi `size=200`, cũng còn 50. Mọi số liệu,
  biểu đồ, bảng chỉ dựa trên 50 bản ghi đó. Người dùng / môi giới không có ORDER BY trong Java; Laravel dùng
  `created_at, id` tăng dần.
- Lịch hẹn thuộc tin nằm ngoài 50 tin mới nhất hiện "Bài đăng không xác định".
- "Log hoạt động hệ thống" ở trang Tổng quan được dựng từ tin đăng, lịch hẹn và tài khoản, không đọc bảng nhật ký.
- Ở bảng, cột "Giá" được sắp theo chuỗi nhãn giá, cột "Phường" và "Danh mục" theo mã (`phuong-…`, `tro`).
- React yêu cầu icon `ChevronUp` và `Download`, không có trong bộ icon của nó, nên chỉ mũi tên giảm dần hiện ra và
  nút "Xuất CSV" không có icon. Laravel giữ nguyên.
- Thông báo "tin chờ duyệt" không bao giờ xuất hiện (không có PENDING thật). Ô lọc trạng thái nhận mọi giá trị
  `status` trên URL như React.
- Hai trang Tổng quan và Báo cáo gọi nền tảng là "TraVinh Shelter" và nhắc "biểu đồ 3D", giữ nguyên chữ của React.
- Thanh công cụ của bảng xếp mỗi ô một hàng vì `.input` có `width: 100%` trong CSS của React; giữ nguyên.

## Khác biệt kỹ thuật

- Chuyển trang, sắp xếp, tìm kiếm là tải lại trang (query string) thay vì state React. Ô tìm kiếm áp dụng khi nhấn
  Enter hoặc rời ô.
- Một form bị từ chối quyền (ví dụ môi giới gửi PATCH vào route admin) quay về trang trước với thông báo
  "Truy cập bị từ chối", như mọi lỗi của request không phải GET; trang GET vẫn trả 403.
- Biểu đồ: xem mục "Biểu đồ" ở tài liệu bước 5 (không dùng Chart.js).

## Kiểm thử

`tests/Feature/Admin/AdminWorkspaceTest` (8 test): mọi trang hiển thị, lọc / tìm / sắp / phân trang, 4 thao tác có
ghi nhật ký, dữ liệu không hợp lệ và trùng lặp, khoá admin, CSV, môi giới không vào được.
