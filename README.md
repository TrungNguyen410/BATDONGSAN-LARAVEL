# Công Tín Land — bản Laravel 12

*Uy tín — Tận tâm — Hiệu quả.* Sàn bất động sản Trà Vinh, chuyển từ Spring Boot 3 + React 19 sang **Laravel 12 +
Blade**. Chỉ đổi ngôn ngữ: mọi quy tắc nghiệp vụ của bản Java được giữ 1-1, kể cả các điểm lạ (ghi trong
`docs/migration/`).

| | |
|---|---|
| Ngôn ngữ / framework | PHP 8.2+ (đã chạy trên 8.4), Laravel 12 |
| CSDL | MySQL 8 hoặc MariaDB 10.4+ |
| Giao diện | Blade + CSS dùng lại của bản React (`public/css`), JS thuần (`public/js`), không thư viện UI |
| Đăng nhập | Session + middleware vai trò; admin xác minh 2 bước qua email |
| Mail / SMS | Driver `log` khi dev; SMS thật qua eSMS (`SMS_DRIVER=esms`) |
| Tệp tải lên | Disk `public` (`storage/app/public`), phục vụ qua `/media/...` |

Không cần Node hay Vite: CSS và JS đã nằm sẵn trong `public/`.

## Chạy bằng Docker

Chỉ cần Docker Desktop, không cần cài PHP, Composer hay MySQL:

```bash
docker compose up -d --build
```

| Dịch vụ | Địa chỉ |
|---|---|
| Ứng dụng | http://localhost:8000 |
| phpMyAdmin | http://localhost:8081 (`congtinland` / `congtinland_dev_password`) |
| MariaDB 10.4 từ máy | `127.0.0.1:3307` |

Lần chạy đầu, container tự tạo `APP_KEY` (lưu trong volume), chạy migration và nạp dữ liệu mẫu khi CSDL còn
trống. Khởi động lại không nạp trùng dữ liệu. Ảnh tải lên nằm trong volume `congtinland_app_storage`.

- **Mã OTP admin**: `docker compose logs app | grep "Mã xác minh"`
- Xóa sạch dữ liệu, làm lại từ đầu: `docker compose down -v`
- Đổi cổng, tắt dữ liệu mẫu…: đặt biến `CTL_APP_PORT`, `CTL_DB_PORT`, `CTL_PMA_PORT`, `CTL_SEED_DEMO_DATA=false`
  (xem đầu `docker-compose.yml`)

Mật khẩu trong `docker-compose.yml` chỉ dùng cho máy dev.

## Cài đặt không dùng Docker

```bash
git clone https://github.com/TrungNguyen410/BATDONGSAN-LARAVEL.git
cd BATDONGSAN-LARAVEL
composer install
cp .env.example .env
php artisan key:generate
```

Tạo hai CSDL `utf8mb4` (một cho ứng dụng, một cho test):

```sql
CREATE DATABASE congtinland CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE congtinland_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Sửa `DB_*` trong `.env` nếu cần, rồi:

```bash
php artisan migrate:fresh --seed
php artisan storage:link
php artisan serve            # http://localhost:8000
```

PHP cần các extension `pdo_mysql`, `mbstring`, `intl`, `fileinfo`, `gd` (gd chỉ để test tạo ảnh giả).

## Tài khoản mẫu

Mật khẩu đều là `password`.

| Email | Vai trò |
|---|---|
| `admin@congtinland.vn` | Quản trị. Sau mật khẩu, nhập mã OTP gửi qua email: khi `MAIL_MAILER=log`, mã nằm trong `storage/logs/laravel.log` |
| `broker@congtinland.vn` | Môi giới |
| `toan@`, `linh@`, `khang@`, `huy@`, `nam@congtinland.vn` | Môi giới (dữ liệu demo) |

## Biến môi trường riêng của dự án

| Biến | Mặc định | Ý nghĩa (tương đương Java) |
|---|---|---|
| `VIEWING_OTP_REQUIRED` | `false` | Đặt lịch xem nhà có cần OTP SMS không (`app.viewing.otp-required`) |
| `SMS_DRIVER` | `log` | `log` ghi SMS vào log, `esms` gửi thật |
| `API_KEY_eSMS`, `ESMS_SECRET_KEY`, `ESMS_BRANDNAME`, `ESMS_SMS_TYPE` | | Cấu hình eSMS, giữ tên biến của Java |
| `MAIL_MAILER` | `log` | Email OTP (đăng nhập admin, quên mật khẩu) |
| `MEDIA_DISK`, `MEDIA_PUBLIC_URL_PREFIX` | `public`, `/media` | Nơi lưu và tiền tố URL của ảnh tải lên |
| `AUTH_SESSION_LIFETIME_MINUTES` | `1440` | Phiên hết hạn sau 24 giờ kể từ lúc đăng nhập (= hạn JWT) |
| `TRUSTED_PROXIES` | dải mạng nội bộ | Proxy được tin khi lấy IP để giới hạn tần suất |

## Trang

| Đường dẫn | Ai dùng |
|---|---|
| `/`, `/search`, `/property/{id}`, `/brokers` | Khách (đặt lịch xem nhà ở trang chi tiết) |
| `/login`, `/forgot-password`, `/reset-password`, `/account/password` | Đăng nhập, quên và đổi mật khẩu |
| `/broker/dashboard`, `/broker/properties`, `/broker/viewings`, `/broker/settings` | Môi giới |
| `/admin/overview`, `/admin/brokers`, `/admin/properties`, `/admin/viewings`, `/admin/reports`, `/admin/audit` | Quản trị |
| `/api/v1/properties`, `/api/v1/properties/{id}`, `/api/v1/properties/{id}/media`, `/api/v1/categories`, `/api/v1/brokers/{id}` | API JSON công khai, cùng dạng với Java |

## Kiểm thử

```bash
php artisan test                         # toàn bộ (dùng DB congtinland_test)
php artisan test tests/Feature/Broker    # một nhóm
php artisan test --filter=csv            # theo tên
```

| Nhóm | Nội dung |
|---|---|
| `tests/Feature/Database` | Ràng buộc CSDL tái tạo từ Postgres, dữ liệu seed |
| `tests/Feature/Auth` | Đăng nhập, MFA admin, khoá tài khoản, hết hạn phiên, giới hạn tần suất, quên / đổi mật khẩu, phân quyền |
| `tests/Feature/Public` | Tìm kiếm (trang + API), trang chi tiết, môi giới, đặt lịch và OTP |
| `tests/Feature/Broker` | Tin đăng, ảnh, lịch hẹn, hồ sơ, CSV, đường dẫn `/media` |
| `tests/Feature/Admin` | 6 trang quản trị, lọc / sắp xếp / phân trang, 4 thao tác có ghi nhật ký, CSV |
| `tests/Unit` | DataTable, CSV, khoảng ngày, các hàm định dạng |

## Tài liệu chuyển đổi

| Tài liệu | Nội dung |
|---|---|
| [`01-phan-tich.md`](docs/migration/01-phan-tich.md) | Phân tích bản Java/React: bảng, endpoint, validation, quy tắc nghiệp vụ |
| [`02-csdl.md`](docs/migration/02-csdl.md) | ERD, migration, seeder, ràng buộc Postgres → MySQL |
| [`03-xac-thuc-phan-quyen.md`](docs/migration/03-xac-thuc-phan-quyen.md) | Đăng nhập, MFA, phiên, giới hạn tần suất |
| [`04-trang-cong-khai.md`](docs/migration/04-trang-cong-khai.md) | Trang công khai, tìm kiếm, đặt lịch |
| [`05-bang-dieu-khien-moi-gioi.md`](docs/migration/05-bang-dieu-khien-moi-gioi.md) | Dashboard môi giới, biểu đồ |
| [`06-bang-dieu-khien-quan-tri.md`](docs/migration/06-bang-dieu-khien-quan-tri.md) | Dashboard quản trị, nhật ký |
| [`07-bang-doi-chieu-java-laravel.md`](docs/migration/07-bang-doi-chieu-java-laravel.md) | **Bảng đối chiếu hàm Java → file Laravel** |

## Đối chiếu nhanh Java → Laravel

Bảng đầy đủ theo từng hàm: `docs/migration/07-bang-doi-chieu-java-laravel.md`.

| Java (Spring Boot) | Laravel |
|---|---|
| `@RestController` trong `modules/*` | `app/Http/Controllers/{Public,Auth,Account,Broker,Admin,Api}` + `routes/web.php` |
| `*Service` | `app/Services/{Auth,User,Property,Media,Booking,Admin}` |
| DTO `*Request` + Bean Validation | `app/Http/Requests/*` (cùng câu báo lỗi) |
| Entity JPA + enum | `app/Models/*` + `app/Enums/*` |
| Flyway `V1…V24` | `database/migrations`, `database/seeders` |
| JWT + `JwtAuthenticationFilter` + `@PreAuthorize` | Session + `ValidateAuthenticatedSession` + middleware `role:` |
| Redis OTP / rate limit | Cache + `RateLimiter` (`app/Support/Security`) |
| `SmsSender` / `EsmsSmsSender`, `EmailSender` | `app/Support/Notification` |
| `GlobalExceptionHandler` | `app/Exceptions/BusinessException.php`, `ErrorResponder.php` |
| Trang React (`pages/*.jsx`) | `resources/views/*` + `app/ViewModels/*` |
| Biểu đồ SVG tự vẽ (`Charts.jsx`) | Blade component `resources/views/components/dashboard/*` (không dùng Chart.js) |
