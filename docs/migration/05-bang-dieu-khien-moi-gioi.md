# Bước 5 — Bảng điều khiển môi giới

Trang React `#/broker/dashboard`, `#/broker/properties`, `#/broker/viewings`, `#/broker/settings`
(`BrokerDashboard.jsx`) được viết lại bằng Blade. Các API Java mà trang này gọi (`/properties/mine`,
`POST/PUT/PATCH/DELETE /properties`, `/media`, `/viewings/mine`, `/users/me`) nay là service PHP, controller gọi trực
tiếp. Nghiệp vụ giữ 1-1, kể cả các điểm lạ ở cuối trang.

## Đối chiếu Java / React → Laravel

| Java / React | Laravel | Ghi chú |
|---|---|---|
| `PropertyService.mine/create/update/updateStatus/delete`, `normalizeAttributes`, `requireWard`, `requireActiveBroker` | `App\Services\Property\PropertyWriteService`, `BrokerAccess` | Tạo tin bắt buộc phường ("Vui lòng chọn phường/xã"), sửa thì không. Tối đa 20 thuộc tính, chuỗi 10000 ký tự, danh sách 100 phần tử, kiểm tra lat/lng. Tin của môi giới khác → 404 "Không tìm thấy bất động sản" |
| `MediaService` + `LocalMediaStorage` | `App\Services\Media\MediaService`, `LocalMediaStorage` | Tối đa 7 ảnh, 1 video mỗi tin. Kiểm tra magic byte (jpeg, png, gif, webp, mp4, webm). Tên tệp là UUID. Lưu trên disk `public` (`MEDIA_DISK`) |
| `StaticMediaConfig` (`GET /media/**`) | `App\Http\Controllers\Public\MediaFileController`, route `media.show` | Thêm `X-Content-Type-Options: nosniff`, chặn `..` |
| `UserProfileService.currentProfile/updateCurrentProfile/uploadAvatar` | `App\Services\User\ProfileService` | BROKER bỏ trống số điện thoại → 422. Số trùng (so theo `phone_normalized`) → 409 "Số điện thoại đã được đăng ký". Ảnh đại diện cũ bị xoá khi tải ảnh mới |
| `UpdateProfileRequest` | `App\Http\Requests\Account\UpdateProfileRequest` | Cùng regex và câu báo lỗi |
| `BookingService.listForBroker`, `updateStatusForBrokerOwner` | `App\Services\Booking\BookingService` | Mới nhất trước. Lịch hẹn của tin người khác → 404 "Không tìm thấy lịch hẹn" |
| State + phép tính của `BrokerDashboard.jsx` (stats, trend, sparkline, notifications, `listingMatchesQuery`, `isAvailableListing`, `statusTone`, `initialsFor`) | `App\ViewModels\BrokerWorkspace` | Hồ sơ và tin đăng tải cùng lúc như `Promise.all`: một bên lỗi thì cả hai rỗng và hiện thông báo lỗi. Lịch hẹn tải riêng, lỗi thì rỗng |
| `propertyPayload()`, `extractGoogleMapsEmbedSrc()`, `EMPTY_FORM`, `editListing()` | `App\Http\Requests\Broker\ListingForm`, `WorkspaceController::formValues` | Diện tích = dài × rộng làm tròn 2 số. Mô tả trống khi sửa → "Thông tin chi tiết đang được cập nhật." Tiện ích ngoài danh sách được giữ nguyên |
| `saveListing()` | `App\Http\Controllers\Broker\ListingController::save` | Cùng chuỗi gọi như React: tạo/sửa → tải ảnh đại diện → tải ảnh phụ → cập nhật lần hai lưu `attributes.image`. Lỗi giữa chừng giữ phần đã lưu và hiện cả thông báo thành công lẫn lỗi |
| `changeStatus()`, `removeListing()` | `ListingController::updateStatus`, `destroy` | "Đã cập nhật trạng thái tin.", "Đã xóa tin đăng." Xoá có hộp xác nhận "Xóa tin đăng này?" |
| `changeViewingStatus()` | `App\Http\Controllers\Broker\ViewingStatusController` | Không có thông báo khi thành công, như React |
| `saveProfile()` | `App\Http\Controllers\Broker\ProfileController` | Cập nhật hồ sơ rồi ảnh đại diện. "Đã cập nhật hồ sơ môi giới." |
| Đổi mật khẩu trong Cài đặt | `account.password.update` (bước 3) | Lỗi hiện cạnh form đổi mật khẩu (trường ẩn `_form=password`) |
| `downloadCsv('tin-dang-cua-toi.csv', …)` | `WorkspaceController::exportCsv` + `App\Support\Dashboard\CsvExport` | BOM UTF-8, dòng CRLF, chỉ đặt ngoặc kép khi ô có `"`, dấu phẩy hoặc xuống dòng. Cột "Ngày tạo" là chuỗi ISO như Jackson |
| `DateRangeFilter.jsx`, `utils/dateRange.js` | `App\Support\Dashboard\DateRange` + `<x-dashboard.date-range-filter>` | Tất cả / 7 ngày / 30 ngày / Quý này / Tùy chọn, theo giờ Việt Nam |
| `Charts.jsx` (`TrendLineChart`, `CategoryBreakdown`, `MiniBarSparkline`), `utils/chartSeries.js` | `resources/views/components/dashboard/*.blade.php`, `App\Support\Dashboard\ChartData` | Xem mục "Biểu đồ" |
| `DashboardWidgets.jsx`, `NotificationBell.jsx`, `ViewingsPanel.jsx` | `<x-dashboard.stat-card>`, `panel`, `state-block`, `status-badge`, `notification-bell`, `viewings-table` | |
| Hành vi trên trình duyệt (phòng trọ, thêm nhanh, xem trước ảnh và bản đồ, chuông, xác nhận xoá, tooltip) | `public/js/dashboard.js` | Form vẫn gửi được khi tắt JS |

## Route

| Trang / thao tác | Route | Tên |
|---|---|---|
| Tổng quan | `GET /broker`, `GET /broker/dashboard?range=&from=&to=` | `broker.dashboard` |
| Tin đăng | `GET /broker/properties?q=&status=&edit=` | `broker.properties` |
| Xuất CSV | `GET /broker/properties/export.csv` | `broker.properties.export` |
| Lịch hẹn | `GET /broker/viewings` | `broker.viewings` |
| Cài đặt | `GET /broker/settings` | `broker.settings` |
| Đăng / sửa tin | `POST /broker/properties`, `PUT /broker/properties/{id}` | `broker.properties.store`, `.update` |
| Đổi trạng thái / xoá tin | `PATCH /broker/properties/{id}/status`, `DELETE /broker/properties/{id}` | `broker.properties.status`, `.destroy` |
| Đổi trạng thái lịch hẹn | `PATCH /broker/viewings/{id}/status` | `broker.viewings.status` |
| Lưu hồ sơ | `PATCH /broker/settings/profile` | `broker.profile.update` |
| Ảnh tải lên | `GET /media/{properties\|users}/...` | `media.show` |

State phía trình duyệt của React chuyển thành query string: khoảng ngày → `range`, `from`, `to`; ô tìm tin → `q`; tab
trạng thái → `status`; tin đang sửa → `edit`.

## Biểu đồ

Prompt gốc yêu cầu Chart.js. Bản React **không dùng Chart.js**: các biểu đồ là SVG tự vẽ trong `Charts.jsx`, và
`design.md` cấm thư viện UI ngoài. Vì vậy Laravel vẽ lại cùng các SVG đó phía server, cùng hình học (viewBox, toạ độ,
nhãn trục, độ đậm). Quy tắc "không inline style" được giữ như sau:

- Phần trăm rộng/cao → class sinh sẵn `.w-pct-0..100`, `.h-pct-0..100` trong `public/css/blade.css`. Thanh của
  sparkline và bảng xếp hạng được làm tròn tới phần trăm nguyên (React giữ số lẻ).
- Màu từng dòng của `CategoryBreakdown` → `.shade-0..4`. React trộn thêm 22% trắng mỗi dòng nên từ dòng thứ 6 màu
  không hợp lệ và thanh rỗng; bản Laravel giữ nguyên (không có class cho dòng ≥ 6).
- Độ rộng lý tưởng của biểu đồ xu hướng và vị trí tooltip → biến CSS do `dashboard.js` đặt.

## Giữ nguyên các điểm lạ của bản gốc

- `/properties/mine?size=100` bị Spring giới hạn còn 50: số liệu chỉ tính trên 50 tin đầu. Java không có ORDER BY;
  Laravel dùng `created_at, id` tăng dần để kết quả ổn định.
- `ViewingResponse` không có tiêu đề tin: bảng lịch hẹn hiện "Bài đăng không xác định", khung "Lịch hẹn sắp tới"
  hiện "Bất động sản", nhãn trạng thái ở khung đó là mã thô (`PENDING`, `CONFIRMED`).
- "Tin chờ duyệt" không bao giờ xuất hiện vì không có trạng thái PENDING thật.
- Khi sửa tin không có phường, React đặt `'all'`, giá trị không có trong ô chọn. Ô `<select>` của Blade sẽ chọn
  phường đầu tiên — khác biệt duy nhất ở form này.
- Lỗi kiểm tra dữ liệu của Java có câu chung "Dữ liệu không hợp lệ"; React chỉ hiện câu này. Bản Blade hiện câu đó
  và liệt kê thêm lỗi từng trường bên dưới.
- Tiêu đề trên topbar (`dashboard-topbar-title`) không có CSS nên xuống dòng ở màn hình hẹp, giống React.
- `<span class="sr-only">` của ô tìm tin không có CSS trong React nên chữ "Tìm tin đăng" hiện ra; Laravel định nghĩa
  `.sr-only` để ẩn đúng ý đồ (khác biệt về giao diện, không về nghiệp vụ).

## Kiểm thử

`tests/Feature/Broker`: `ListingManagementTest` (8 test), `WorkspaceTest` (6 test), cùng 1 test trong
`AuthorizationTest` đã có. Chạy `php artisan test tests/Feature/Broker`.
