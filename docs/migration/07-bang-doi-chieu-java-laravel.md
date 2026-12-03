# Bước 8 — Bảng đối chiếu hàm Java / React → file Laravel

Bảng tra nhanh: mỗi lớp hoặc hàm của `backend-springboot` (và màn hình của `frontend-react`, repo `trhlow/TraVinh-Shelter`) nằm ở đâu trong
repo này. Chi tiết quy tắc và các điểm lạ được giữ nằm ở tài liệu từng bước (01 → 06).

Đường dẫn Java tính từ `com/travinh/realty/`, đường dẫn Laravel tính từ thư mục gốc của repo này.

## Xác thực và phiên làm việc

| Java | Hàm | Laravel |
|---|---|---|
| `modules/auth/AuthController` | `login`, `verifyLoginOtp`, `logout` | `app/Http/Controllers/Auth/LoginController.php` (`login`, `showMfa`, `verifyMfa`, `logout`) |
| | `forgotPassword`, `resetPassword` | `app/Http/Controllers/Auth/PasswordResetController.php` |
| `modules/auth/AuthService` | `login`, cấp phiên, nâng cấp hash | `app/Services/Auth/AuthService.php` (`login`), `LoginResult.php`, phiên: `SessionManager.php` (`start`, `end`) |
| `modules/auth/LoginMfaService` | gửi và xác minh OTP | `app/Services/Auth/LoginMfaService.php` (`requestOtp`, `verifyOtp`) |
| `modules/auth/PasswordResetService` | `forgotPassword`, `resetPassword` | `app/Services/Auth/PasswordResetService.php` |
| `modules/auth/security/JwtService`, `JwtAuthenticationFilter`, `RevokedTokenStore` | tạo / kiểm JWT, thu hồi `jti` | Session Laravel: `app/Services/Auth/SessionManager.php`, `app/Http/Middleware/ValidateAuthenticatedSession.php` |
| `modules/auth/security/AuthRateLimitFilter`, `ClientIpResolver` | giới hạn theo IP | `app/Http/Middleware/IpRateLimit.php`, `trustProxies` trong `bootstrap/app.php` |
| `modules/auth/security/OtpStore` (+ InMemory / Redis) | lưu OTP dùng một lần | `app/Support/Security/OtpStore.php` (Cache + lock) |
| `modules/auth/security/RateLimiter` (+ InMemory / Redis) | đếm số lần | `app/Support/Security/AttemptLimiter.php` |
| `modules/auth/security/JpaUserDetailsService`, `UserPrincipal` | nạp user | `App\Models\User` (Eloquent, guard `web`) |
| `common/config/SecurityConfig` | `@PreAuthorize`, phân quyền URL | `app/Http/Middleware/EnsureUserHasRole.php` (`role:ADMIN`, `role:BROKER`), `routes/web.php` |
| `modules/auth/dto/LoginRequest`, `VerifyLoginOtpRequest`, `ForgotPasswordRequest`, `ResetPasswordRequest` | validation | `app/Http/Requests/Auth/*.php` |

## Người dùng và hồ sơ

| Java | Hàm | Laravel |
|---|---|---|
| `modules/user/UserProfileController` | `GET/PATCH /users/me` | `app/Http/Controllers/Broker/ProfileController.php`, `WorkspaceController::settings` |
| | `PATCH /users/me/password` | `app/Http/Controllers/Account/PasswordController.php` |
| | `POST /users/me/avatar` | `ProfileController` (trường `avatar`) |
| | `DELETE /users/me` | `ProfileService::deleteCurrentUser` (React không có nút, nên không có route) |
| | `GET /brokers/{id}` | `app/Http/Controllers/Api/PublicApiController.php::broker` |
| `modules/user/UserProfileService` | `currentProfile`, `updateCurrentProfile`, `uploadAvatar`, `deleteCurrentUser`, `createBroker`, `updateUserStatus`, `listUsers`, `listBrokers`, `brokerContact` | `app/Services/User/ProfileService.php`; `brokerContact` ở `app/Services/Property/PublicPropertyService.php` |
| | `changePassword` | `app/Services/User/PasswordChangeService.php` (`change`) |
| `modules/user/UserSpecifications` | lọc `q`, `role`, `status` | `ProfileService::list` (private) |
| `modules/user/UserIdentityConstraints` | nhận diện lỗi trùng email / username / SĐT | `ProfileService::isDuplicatePhone` (private) + tên constraint giữ nguyên trong migration |
| `modules/user/dto/UpdateProfileRequest`, `ChangePasswordRequest`, `CreateBrokerRequest` | validation | `app/Http/Requests/Account/UpdateProfileRequest.php`, `ChangePasswordRequest.php`, `app/Http/Requests/Admin/CreateBrokerRequest.php` |
| `modules/user/model/User`, `UserRole`, `UserStatus` | entity, enum | `app/Models/User.php`, `app/Enums/UserRole.php`, `UserStatus.php` |

## Bất động sản và danh mục

| Java | Hàm | Laravel |
|---|---|---|
| `modules/property/PropertyController` | `GET /properties`, `GET /properties/{id}` | Trang: `app/Http/Controllers/Public/PropertySearchController.php`, `PropertyController.php`; JSON: `PublicApiController::properties`, `property` |
| | `GET /properties/mine` | `app/Http/Controllers/Broker/WorkspaceController.php` (qua `BrokerWorkspace::load`) |
| | `POST`, `PUT /properties/{id}` | `app/Http/Controllers/Broker/ListingController.php::store`, `update` |
| | `PATCH /properties/{id}/status`, `DELETE /properties/{id}` | `ListingController::updateStatus`, `destroy` |
| `modules/property/PropertyService` | `search`, `adminList`, `criteriaFrom` | `app/Services/Property/PropertySearchService.php` |
| | `publicDetail` | `app/Services/Property/PublicPropertyService.php` |
| | `mine`, `create`, `update`, `updateStatus`, `adminUpdateStatus`, `delete`, `normalizeAttributes`, `requireWard`, `findCategory`, `findOwnedProperty` | `app/Services/Property/PropertyWriteService.php` |
| | `requireActiveBroker` | `app/Services/Property/BrokerAccess.php` |
| `modules/property/repository/PropertySearchRepositoryImpl` | `buildWhere` | `PropertySearchService::applyWhere` (toán tử Postgres → MySQL, xem tài liệu bước 4) |
| `modules/property/dto/PropertySearchCriteria` | | `app/Services/Property/PropertySearchCriteria.php` |
| `common/dto/PagedResponse` + Pageable | | `app/Services/Property/PageRequest.php`, `PublicApiController` |
| `modules/property/dto/PropertyResponse`, `BrokerSummaryResponse` | | `PublicApiController::propertyJson`; dữ liệu cho view: `app/ViewModels/ListingView.php` |
| `modules/property/dto/CreatePropertyRequest`, `UpdatePropertyRequest`, `UpdatePropertyStatusRequest` | validation | `app/Http/Requests/Broker/ListingForm.php`, `ListingController::status` |
| `modules/property/CategoryController`, `CategoryService` | `GET /categories` | `PublicApiController::categories`, `PublicPropertyService::categories` |
| `modules/property/model/Property`, `Category`, `PropertyStatus` | | `app/Models/Property.php`, `Category.php`, `app/Enums/PropertyStatus.php` |

## Media

| Java | Hàm | Laravel |
|---|---|---|
| `modules/media/MediaController` | `GET /properties/{id}/media` | `PublicApiController::media` |
| | `POST /properties/{id}/media` (ảnh) | `ListingController::save` → `MediaService::uploadImage` |
| | video tệp / link video, `DELETE /media/{id}` | `MediaService::uploadVideoFile`, `addVideoLink`, `delete` (React không có giao diện, nên không có route) |
| `modules/media/MediaService` | toàn bộ | `app/Services/Media/MediaService.php` |
| `infrastructure/storage/LocalMediaStorage`, `StorageProperties` | lưu tệp, kiểm magic byte | `app/Services/Media/LocalMediaStorage.php`, `config/filesystems.php` (`media_disk`, `media_url_prefix`) |
| `common/config/StaticMediaConfig` | `GET /media/**` | `app/Http/Controllers/Public/MediaFileController.php` |
| `modules/media/model/Media`, `MediaType` | | `app/Models/Media.php`, `app/Enums/MediaType.php` |

## Lịch hẹn xem

| Java | Hàm | Laravel |
|---|---|---|
| `modules/booking/BookingController` | `request-otp`, `verify-otp` | `app/Http/Controllers/Public/ViewingController.php` |
| | `GET /viewings/mine`, `PATCH /viewings/mine/{id}/status` | `Broker\WorkspaceController::viewings`, `app/Http/Controllers/Broker/ViewingStatusController.php` |
| `modules/booking/AdminBookingController` | `GET /admin/viewings`, `PATCH /admin/viewings/{id}/status` | `Admin\WorkspaceController::viewings`, `Admin\ActionController::viewingStatus` |
| `modules/booking/BookingService` | `requestOtp`, `verifyOtpAndCreate`, `create`, `validateSchedule`, `listForBroker`, `updateStatusForBrokerOwner`, `listAll`, `updateStatus` | `app/Services/Booking/BookingService.php`, `ViewingBookingData.php` |
| `modules/booking/ViewingSpecifications` | lọc `q`, `status` | `BookingService::listAll` |
| `modules/booking/ViewingOtpProperties` | `otp-required` | `config/viewing.php` (`VIEWING_OTP_REQUIRED`) |
| `modules/booking/dto/*Request` | validation | `app/Http/Requests/Viewing/*.php`, `ViewingStatusController::status` |
| `modules/booking/model/ViewingAppointment`, `AppointmentStatus` | | `app/Models/ViewingAppointment.php`, `app/Enums/AppointmentStatus.php` |

## Quản trị và nhật ký

| Java | Hàm | Laravel |
|---|---|---|
| `modules/admin/AdminBrokerController` | `createBroker`, `updateUserStatus` (+ audit) | `app/Http/Controllers/Admin/ActionController.php::createBroker`, `userStatus` |
| | `listUsers`, `listBrokers` | `Admin\WorkspaceController` qua `app/ViewModels/AdminWorkspace.php` |
| `modules/admin/AdminPropertyController` | `listProperties`, `updatePropertyStatus` (+ audit) | `Admin\WorkspaceController::properties`, `ActionController::propertyStatus` |
| `modules/admin/AdminAuditLogController` | `GET /admin/audit-logs` | `Admin\WorkspaceController::audit` |
| `modules/admin/AuditService` | `record`, `list` | `app/Services/Admin/AuditService.php` |
| `modules/admin/model/AuditLog`, `AuditAction`, `Report`, `ReportStatus` | | `app/Models/AuditLog.php`, `Report.php`, `app/Enums/AuditAction.php`, `ReportStatus.php` |

## Thông báo, lỗi và cấu hình chung

| Java | Laravel |
|---|---|
| `modules/notification/SmsSender`, `EsmsSmsSender`, `EsmsProperties` | `app/Support/Notification/SmsSender.php`, `EsmsSmsSender.php`, `LogSmsSender.php` (chọn bằng `SMS_DRIVER`) |
| `modules/notification/EmailSender`, `SmtpEmailSender` | `app/Support/Notification/EmailSender.php`, `MailEmailSender.php` (`MAIL_MAILER=log` khi dev) |
| `common/exception/GlobalExceptionHandler`, `ApiError`, `ResponseStatusException` | `app/Exceptions/BusinessException.php`, `ErrorResponder.php` |
| `common/logging/RequestCorrelationFilter` | Không chuyển (log của Laravel không cần traceId cho bản một tiến trình) |
| `common/config/OpenApiConfig`, `CorsProperties`, `RestClientConfig` | Không chuyển: không còn SPA gọi API khác origin; `Http::` thay `RestClient` |
| `common/config/ProductionEnvironmentValidator`, `ApplicationPropertiesConfig`, `JwtProperties` | `.env` + `config/*.php` (`config/auth.php` có `session_absolute_lifetime_minutes`) |
| Flyway `db/migration/V1…V24` | `database/migrations/*`, `database/seeders/*` (xem bước 2) |

## Màn hình React → trang Blade

| React | Blade | Controller |
|---|---|---|
| `pages/HomePage.jsx` | `resources/views/public/home.blade.php` | `Public\HomeController` |
| `pages/SearchPage.jsx` | `resources/views/public/search.blade.php` | `Public\PropertySearchController` |
| `pages/PropertyDetailPage.jsx` (+ form đặt lịch) | `resources/views/public/property.blade.php`, `property-unavailable.blade.php` | `Public\PropertyController`, `Public\ViewingController` |
| `pages/BrokersPage.jsx` | `resources/views/public/brokers.blade.php` | `Public\BrokerDirectoryController` |
| `pages/LoginPage.jsx`, quên mật khẩu, MFA, đổi mật khẩu | `resources/views/auth/*.blade.php`, `resources/views/account/password.blade.php` | `Auth\LoginController`, `Auth\PasswordResetController` |
| `pages/BrokerDashboard.jsx` | `resources/views/broker/*.blade.php` | `Broker\WorkspaceController`, `ListingController`, `ViewingStatusController`, `ProfileController` |
| `pages/admin/*.jsx` | `resources/views/admin/*.blade.php` | `Admin\WorkspaceController`, `Admin\ActionController` |
| `components/Charts.jsx`, `DashboardWidgets.jsx`, `components/dashboard/*` | `resources/views/components/dashboard/*.blade.php` | |
| `utils/dateRange.js`, `exportCsv.js`, `chartSeries.js` | `app/Support/Dashboard/DateRange.php`, `CsvExport.php`, `ChartData.php`, `DataTable.php` | |
| `data/locations.js` | `app/Support/Locations.php` | |
| `services/api.js` (`normalizeProperty`) | `app/ViewModels/ListingView.php` | |
