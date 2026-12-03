# Bước 3 — Xác thực và phân quyền

JWT stateless của bản Java được thay bằng **session Laravel**. Mọi quy tắc giữ nguyên 1-1.

## Đối chiếu Java → Laravel

| Java | Laravel | Ghi chú |
|---|---|---|
| `POST /auth/login` (`AuthService.login`) | `POST /login` → `LoginController@login` → `App\Services\Auth\AuthService` | Email trim + lowercase. Sai email, sai mật khẩu, tài khoản `LOCKED`/`DELETED` đều trả "Email hoặc mật khẩu không đúng". Sai 5 lần / 15 phút / email → 429. Hash cũ được nâng cấp khi đăng nhập đúng (không đổi `password_changed_at`) |
| MFA admin (`LoginMfaService`) | `App\Services\Auth\LoginMfaService` + `GET/POST /login/verify-otp` | ADMIN không vào thẳng mà nhận OTP qua email (5 phút). Gửi tối đa 3 / 15 phút (OTP **gửi trước rồi mới kiểm giới hạn**, như Java). Xác minh tối đa 5 / 10 phút |
| `POST /auth/logout` (thu hồi `jti`) | `POST /logout` → huỷ session + đổi CSRF token | |
| `POST /auth/forgot-password` | `POST /forgot-password` → `PasswordResetService` | Luôn trả "Nếu email tồn tại, mã OTP đã được gửi.". OTP 10 phút. Gửi tối đa 3 / 15 phút. Lỗi gửi mail chỉ ghi log |
| `POST /auth/reset-password` | `POST /reset-password` | Xác minh tối đa 5 / 10 phút. Không kiểm tra trạng thái tài khoản (như Java). Cập nhật `password_changed_at` |
| `PATCH /users/me/password` | `GET/PATCH /account/password` → `PasswordChangeService` | Mọi vai trò. Sai mật khẩu hiện tại → "Mật khẩu hiện tại không đúng". Java thu hồi token hiện tại + mọi token cũ ⇒ Laravel kết thúc session và chuyển về trang đăng nhập |
| `JwtAuthenticationFilter` + `isTokenValid` | Middleware `ValidateAuthenticatedSession` (nhóm `web`) + `SessionManager::isStillValid` | Mỗi request nạp lại user từ DB. Session mất hiệu lực khi: tài khoản không còn `ACTIVE`; quá 24 giờ kể từ lúc đăng nhập (= hạn JWT, `AUTH_SESSION_LIFETIME_MINUTES`); đăng nhập trước lần đổi mật khẩu gần nhất |
| `@PreAuthorize("hasRole('X')")` | Middleware `role:ADMIN` / `role:BROKER` (`EnsureUserHasRole`) | Chưa đăng nhập → về `/login`. Sai vai trò → 403 "Truy cập bị từ chối" |
| `AuthRateLimitFilter` | Middleware `IpRateLimit` (nhóm `web`) | Cửa sổ 1 phút theo IP: login, verify OTP, quên/đặt lại mật khẩu, OTP đặt lịch: 10; tìm kiếm BĐS: 60 (route `properties.search` của Bước 4); mọi request khác: 300 |
| `ClientIpResolver` (trusted proxies) | `trustProxies` trong `bootstrap/app.php`, biến `TRUSTED_PROXIES` | |
| `OtpStore` (Redis, dùng một lần, fail-closed) | `App\Support\Security\OtpStore` (Laravel Cache + lock) | Lock bảo đảm một mã đúng chỉ dùng được một lần |
| `RateLimiter` (Redis, fixed window, fail-open) | `App\Support\Security\AttemptLimiter` (`RateLimiter::hit`) | |
| `EmailSender` / `SmtpEmailSender` | `App\Support\Notification\EmailSender` / `MailEmailSender` (`Mail::raw`, `MAIL_MAILER=log` khi dev) | |
| `GlobalExceptionHandler` + `ResponseStatusException` | `App\Exceptions\BusinessException` + `ErrorResponder` | Request JSON nhận body `ApiError` như Java; form gửi lỗi → quay lại form kèm thông báo; trang không xem được → trang lỗi cùng mã HTTP |
| Chủ tin / chủ lịch hẹn (`findOwnedProperty`, `updateStatusForBrokerOwner`) | `PropertyPolicy::manage`, `ViewingAppointmentPolicy::updateAsBroker` | Không phải chủ → **404** (không phải 403), như Java. Bước 5 sẽ dùng |

Kiểm tra phía client của React được gộp vào Form Request: mật khẩu đăng nhập ≥ 8 ký tự, ô xác nhận mật khẩu khi
đặt lại/đổi mật khẩu.

## Giao diện

`public/css/*` là bản sao nguyên trạng CSS của React, nạp đúng thứ tự như `main.jsx`. Các trang đăng nhập,
xác minh OTP, quên mật khẩu, đặt lại mật khẩu dùng cùng class (`auth-shell`, `auth-card`, `auth-field`…) và cùng
câu chữ với `LoginPage.jsx`. Ô "Ghi nhớ đăng nhập" vẫn chỉ để hiển thị, như bản React.
Trang chủ, `/broker/dashboard`, `/admin` hiện là trang tạm, sẽ thay ở Bước 4–6.

## Thay đổi cấu hình

- `config/database.php`: kết nối MySQL/MariaDB dùng múi giờ `+00:00` (`DB_TIMEZONE`). Java cũng lưu thời gian
  theo UTC. Nếu không đặt, giá trị mặc định `CURRENT_TIMESTAMP` lấy giờ máy (+7) và làm session bị coi là cũ hơn
  lần đổi mật khẩu.
- `config/auth.php`: `session_absolute_lifetime_minutes` (mặc định 1440).
- `.env`: `SESSION_LIFETIME=1440`, `AUTH_SESSION_LIFETIME_MINUTES`, `TRUSTED_PROXIES`, `MAIL_FROM_ADDRESS`.

## Kết quả kiểm tra

- `php artisan migrate:fresh --seed`: chạy hết, không lỗi.
- `php artisan test`: **44 passed** (35 test mới của Bước 3 trong `tests/Feature/Auth/` và 9 test CSDL).
- Chạy thử trên `php artisan serve` với MySQL thật: broker đăng nhập → `/broker/dashboard` (200), vào `/admin` → 403.
  Admin đăng nhập → `/login/verify-otp`, lấy OTP trong `storage/logs/laravel.log` → `/admin` (200).
