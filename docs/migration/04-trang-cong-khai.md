# Bước 4 — Trang công khai và đặt lịch xem nhà

Các trang React `#/`, `#/search`, `#/property/:id`, `#/brokers` được viết lại bằng Blade. Các endpoint GET công
khai của Java được giữ dưới dạng API JSON. Mọi quy tắc nghiệp vụ giữ nguyên 1-1, kể cả các điểm lạ (xem cuối trang).

## Đối chiếu Java / React → Laravel

| Java / React | Laravel | Ghi chú |
|---|---|---|
| `PropertyService.search` + `criteriaFrom` + `PropertySearchRepositoryImpl.buildWhere` | `App\Services\Property\PropertySearchService` | Tham số lạ → 400 "Tham số tìm kiếm không được hỗ trợ: X". `attr.<khoá>` so khớp đúng kiểu (bool, số, chuỗi), chỉ với giá trị đơn. `attr.<khoá>.min/.max` chỉ so khi giá trị là số. Không truyền `status` → chỉ AVAILABLE; HIDDEN không bao giờ hiện. `sort` bị bỏ qua, luôn mới nhất trước (`created_at DESC, id DESC`) |
| Pageable của Spring (`size` mặc định 20, tối đa 50) | `App\Services\Property\PageRequest` | `page` từ 0. Giá trị hỏng → mặc định |
| `PropertyService.publicDetail`, `MediaService.listPublic`, `CategoryService.all`, `UserProfileService.brokerContact` | `App\Services\Property\PublicPropertyService` | HIDDEN → 404 "Không tìm thấy bất động sản"; RENTED/SOLD vẫn xem được. Môi giới không ACTIVE hoặc không phải BROKER → 404 "Không tìm thấy môi giới" |
| `BookingService` (requestOtp, verifyOtpAndCreate, create, validateSchedule) | `App\Services\Booking\BookingService` + `ViewingBookingData` | OTP 10 phút, khoá theo **số điện thoại**. Gửi tối đa 3 / 15 phút, xác minh tối đa 5 / 5 phút. Tin phải AVAILABLE. Kiểm tra "Ngày xem không được ở quá khứ" và "Ngày vào ở không được trước ngày xem" (theo giờ Việt Nam, chỉ khi ngày vào ở là `YYYY-MM-DD`) |
| `app.viewing.otp-required` | `config/viewing.php`, biến `VIEWING_OTP_REQUIRED` (mặc định `false`) | Tắt OTP thì không gửi SMS, lịch được tạo ngay |
| `SmsSender` / `EsmsSmsSender` | `App\Support\Notification\SmsSender`, `EsmsSmsSender` (`Http::`), `LogSmsSender` | Chọn qua `SMS_DRIVER=log\|esms`. eSMS: thành công khi `CodeResult == "100"`, còn lại 503 "Không thể gửi SMS lúc này, vui lòng thử lại sau." Biến môi trường giữ tên như Java: `API_KEY_eSMS`, `ESMS_SECRET_KEY`, `ESMS_BRANDNAME`, `ESMS_SMS_TYPE` |
| `CreateViewingRequest`, `RequestViewingOtpRequest`, `VerifyViewingOtpRequest` | `App\Http\Requests\Viewing\BookViewingRequest`, `VerifyViewingOtpRequest` | Tên và số điện thoại dùng câu báo lỗi của form React (người dùng thấy câu này trước), các giới hạn độ dài dùng câu của Java |
| `normalizeProperty()` (api.js) + `PropertyCard.jsx` | `App\ViewModels\ListingView` | Nhãn giá ("Triệu / tháng", "Tỷ", "Liên hệ"), nhãn trạng thái, khoảng giá theo phòng trọ, dòng "45m² · 2 PN · 1 WC" |
| `SearchPage.jsx` (`filtersFromQuery`, `buildPropertyQuery`, `subtitleFor`) + `Pagination.jsx` | `App\ViewModels\SearchFilters` + `PropertySearchController` | 9 tin mỗi trang. Trọ luôn là thuê |
| `BrokersPage.jsx` (`brokerStatsFrom`) | `App\ViewModels\BrokerCard` + `BrokerDirectoryController` | Danh sách môi giới dựng từ tin đăng công khai, không lấy từ bảng users |
| `components/ui/Icon.jsx` (lucide-react 0.468) | `App\Support\Icon` + `<x-icon>`; SVG lấy từ `lucide-static` 0.468 vào `resources/icons/lucide.php` | Cùng bộ icon và phiên bản, kể cả icon TikTok vẽ tay |
| Hành vi chạy trên trình duyệt (đổi theme, carousel, gallery, bộ lọc động) | `public/js/app.js` (JS thuần, không thư viện) | Trang vẫn dùng được khi tắt JS |

## Route

| Trang / API | Route | Tên |
|---|---|---|
| Trang chủ | `GET /` | `home` |
| Tìm kiếm | `GET /search` | `properties.search` (giới hạn 60 / phút / IP) |
| Chi tiết | `GET /property/{id}` | `properties.show` |
| Môi giới | `GET /brokers` | `brokers.index` |
| Đặt lịch bước 1 | `POST /property/{id}/viewings/request-otp` | `viewings.request-otp` (10 / phút / IP) |
| Đặt lịch bước 2 | `POST /property/{id}/viewings/verify-otp` | `viewings.verify-otp` (10 / phút / IP) |
| Đổi số điện thoại | `POST /property/{id}/viewings/change-phone` | `viewings.change-phone` |
| API: tìm kiếm | `GET /api/v1/properties` | Cùng hạn mức với trang tìm kiếm |
| API: chi tiết, media, danh mục, môi giới | `GET /api/v1/properties/{id}`, `/properties/{id}/media`, `/categories`, `/brokers/{id}` | JSON giống `PropertyResponse`, `MediaResponse`, `CategoryResponse`, `BrokerContactResponse`, `PagedResponse` |

API đọc query string thô vì PHP đổi dấu chấm trong `attr.ward` thành `_` khi điền `$_GET`.

## Đặt lịch hai bước

Bản React giữ form ở phía trình duyệt. Bản Blade giữ phần đặt lịch đang chờ OTP trong session:

1. Bước 1 kiểm tra form rồi gọi `requestOtp`. Nếu OTP không bắt buộc, controller gọi luôn `verifyOtpAndCreate` với mã
   `000000` như React (Java bỏ qua mã khi tắt OTP), rồi hiện "Đã gửi yêu cầu đặt lịch, môi giới sẽ liên hệ bạn sớm."
2. Nếu OTP bắt buộc, phần đặt lịch được lưu vào session và trang hiện ô nhập OTP. "Đổi số điện thoại" xoá phần đang
   chờ và đưa lại form với dữ liệu cũ.

## Chuyển Postgres → MySQL trong truy vấn tìm kiếm

| Postgres | MySQL |
|---|---|
| `attributes @> '{"k": v}'` | `JSON_CONTAINS(attributes, v, '$."k"')` và giá trị tại khoá không phải mảng/đối tượng (Postgres không coi `["x"]` chứa `"x"` ở cấp lồng) |
| `(attributes ->> k) ~ '^-?[0-9]+(\.[0-9]+)?$'` rồi `::numeric` | `JSON_UNQUOTE(JSON_EXTRACT(...)) REGEXP ...` rồi `CAST(... AS DECIMAL(65,10))` |
| `LOWER(title) LIKE :q` (phân biệt dấu) | `LOWER(title) COLLATE utf8mb4_bin LIKE ?`: collation mặc định `utf8mb4_unicode_ci` bỏ qua dấu, sẽ khớp "tra vinh" với "Trà Vinh" |
| `c.slug = :slug` (phân biệt hoa thường) | `c.slug COLLATE utf8mb4_bin = ?` |

## Giữ nguyên các điểm lạ của bản gốc

- Nút "Xem tất cả" trên thẻ môi giới mở `/search?broker=...`. Trang tìm kiếm gửi `brokerEmail`, backend Java trả 400,
  nên trang hiện "Tham số tìm kiếm không được hỗ trợ: brokerEmail" và không có kết quả, đúng như bản React chạy với
  backend thật.
- Trang môi giới chỉ dựng từ trang đầu (20 tin AVAILABLE mới nhất), nên số "Đã bán" luôn là 0.
- Ô "Sắp xếp" ở trang tìm kiếm và ô "Diện tích" ở thanh tìm kiếm trang chủ không làm thay đổi kết quả.
- Tin không có số điện thoại môi giới hiện số dự phòng `02943999888` (giá trị mặc định trong `normalizeProperty`).
- Tin trọ không có thuộc tính `transaction` không hiện khi lọc "Trọ", vì trang luôn gửi `attr.transaction=rent`.

## Khác biệt có chủ đích

- Thông báo nghiệp vụ (`BusinessException`) không còn bị ghi vào log ở mức ERROR (cũng áp dụng cho Bước 3), giống Java
  không log `ResponseStatusException` đã xử lý.
- `GET /property/abc` (id không phải UUID) trả 404. Java trả 500 vì lỗi chuyển kiểu `UUID` rơi vào handler chung. Đây là
  lỗi kỹ thuật, không phải quy tắc nghiệp vụ.

## Hai lỗi CSS có sẵn từ React (chưa sửa)

CSS được chép nguyên trạng nên hai lỗi sau xuất hiện y như bản React:

1. `.pcard-media` dùng `aspect-ratio: 4 / 3` nhưng thiếu `min-height: 0` / `overflow: hidden`, nên ảnh dọc đẩy khung
   cao hơn 4:3 và các thẻ không đều nhau. Điều này trái với `design.md` ("một tỉ lệ duy nhất").
2. `.broker-grid` dùng `repeat(3, 1fr)` nhưng các ô không có `min-width: 0`, nên ở màn hình rộng 1024–1340px trang môi
   giới bị tràn ngang.

`public/css/blade.css` chỉ chứa những gì Blade cần thêm: ẩn phần tử bằng thuộc tính `hidden`, nút đăng xuất dạng form,
và phân trang dạng link.

## Kết quả kiểm tra

- `php artisan migrate:fresh --seed`: chạy hết, không lỗi.
- `php artisan test`: **76 passed (424 assertions)**: 32 test mới trong `tests/Feature/Public/`, cộng 44 test cũ.
- Chạy thử trên `php artisan serve` với dữ liệu seed, mở bằng Chrome:
  - mọi trang trả 200, id lạ trả 404, không có lỗi console;
  - bộ lọc tìm kiếm đổi tab, nhóm giá, loại nhà, diện tích đúng logic React;
  - URL gửi đi bỏ các giá trị rỗng và `all`;
  - đổi giao diện sáng/tối được lưu vào `travinh-theme`.
