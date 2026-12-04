# Bước 1 — Phân tích bản Java/React trước khi chuyển sang Laravel 12

Nguồn: đọc trực tiếp `backend-springboot/src/main/java/**`, `db/migration/V1..V24`, `application*.yml`,
`frontend-react/src/{routes,services,pages,data}`. Chưa viết dòng code Laravel nào.

> **Lệch so với prompt cần lưu ý ngay**
> - Backend là **Spring Boot 4.0.5** (pom.xml). Có **V1..V24**, không phải V1..V18. Schema cuối cùng phải tính đến V19–V24
>   (`password_changed_at`, `DELETED`, bỏ `USER` khỏi `user_role`).
> - Không có chức năng **"Danh sách dự án"** ở cả backend lẫn frontend (xem mục 8, câu hỏi Q1).
> - Không có endpoint **thống kê** và **danh sách môi giới công khai**: cả hai đều do React tự tính trên client.

---

## 1. Entity / bảng (schema cuối cùng sau V24)

| Bảng | Cột | Ràng buộc / index | Ghi chú |
|---|---|---|---|
| `users` | `id UUID PK`, `username varchar(50)`, `password_hash`, `full_name varchar(150)`, `phone varchar(30)`, `email varchar(254)`, `role user_role`, `status user_status default ACTIVE`, `avatar_url varchar(2048)`, `facebook_url varchar(2048)`, `tiktok_url varchar(2048)`, `created_at`, `password_changed_at NOT NULL default now()` | `username` UNIQUE, `email` UNIQUE, **UNIQUE trên phone đã bỏ khoảng trắng** (chỉ khi phone khác rỗng), `idx (role,status)`, trigram index trên username/email/full_name | `zalo_url` thêm ở V14, **bị xoá ở V18**. `role` không còn default (V24) |
| `categories` | `id BIGINT identity`, `name varchar(100)`, `slug varchar(100) UNIQUE`, `description text` | | Seed: Trọ/`tro`, Nhà/`nha`, Đất/`dat` |
| `properties` | `id UUID`, `broker_id → users`, `category_id → categories`, `title varchar(255)`, `address varchar(500)`, `price NUMERIC(19,2) CHECK ≥ 0`, `status property_status default AVAILABLE`, `attributes JSONB default {}`, `created_at`, `updated_at` | `idx broker_id`, `idx (category_id,status,created_at DESC)`, `idx (status,created_at DESC)`, GIN(attributes) | Không có cột ward/area riêng — tất cả trong `attributes` |
| `media` | `id UUID`, `property_id → properties ON DELETE CASCADE`, `media_type`, `url varchar(2048)`, `is_thumbnail bool`, `uploaded_at` | `idx property_id`, **UNIQUE partial: 1 video / property** (`VIDEO_LINK`/`VIDEO_FILE`) | |
| `viewing_appointments` | `id UUID`, `property_id → properties ON DELETE CASCADE`, `room_label varchar(100)`, `visitor_name varchar(150)`, `visitor_phone varchar(30)`, `note text`, `expected_move_in varchar(50)`, `occupants int`, `vehicles int`, `pets bool`, `requested_at timestamptz`, `status varchar(20) default PENDING`, `created_at` | `idx property_id`, `idx created_at DESC`, `idx (status,created_at DESC)`, trigram trên visitor_name/phone | `status` là VARCHAR, không phải enum PG |
| `audit_logs` | `id UUID`, `actor_id → users`, `action audit_action`, `entity_name varchar(100)`, `entity_id UUID`, `target_label varchar(255)`, `detail varchar(500)`, `old_value JSONB`, `new_value JSONB`, `"timestamp"` | `idx (actor_id,timestamp DESC)`, `idx (entity_name,entity_id)`, `idx timestamp DESC` | V20: runtime role **không được UPDATE/DELETE** audit_logs (append-only) |
| `reports` | `id BIGINT`, `property_id → properties CASCADE`, `reporter_id → users`, `reason text`, `status report_status default PENDING`, `created_at` | `idx (status,created_at DESC)`, `idx property_id` | **Có entity + repository nhưng không có controller/service nào dùng** — bảng chết |
| ~~`saved_properties`~~ | | | Xoá ở V11 |

Dữ liệu seed trong migration: 1 broker (`broker@congtinland.vn`, id `1111…`), 1 admin (`admin@congtinland.vn`, id `3333…`), 5 BĐS demo (V3 + V13), link Facebook/TikTok cho broker.
V20, V22, V23 là phân quyền/extension riêng của PostgreSQL — không có tương đương chức năng trong MySQL.

## 2. Enum

| Enum | Giá trị | Dùng ở |
|---|---|---|
| `UserRole` | `BROKER`, `ADMIN` | `users.role` (USER đã bỏ ở V24) |
| `UserStatus` | `ACTIVE`, `LOCKED`, `DELETED` | `users.status`; chỉ ACTIVE mới đăng nhập/dùng JWT được |
| `PropertyStatus` | `AVAILABLE`, `RENTED`, `SOLD`, `HIDDEN` | `properties.status` |
| `MediaType` | `IMAGE`, `VIDEO_LINK`, `VIDEO_FILE` | `media.media_type` |
| `AppointmentStatus` | `PENDING`, `CONFIRMED`, `CANCELLED` | `viewing_appointments.status` |
| `AuditAction` | `CREATE`, `UPDATE`, `DELETE`, `CREATE_BROKER`, `LOCK_USER`, `UNLOCK_USER`, `UPDATE_PROPERTY_STATUS`, `HIDE_PROPERTY`, `UPDATE_VIEWING_STATUS` | `audit_logs.action` (3 giá trị đầu không được ghi ở đâu) |
| `ReportStatus` | `PENDING`, `RESOLVED` | `reports` (không dùng) |

## 3. Endpoint (context path `/api/v1`)

### 3.1 Xác thực — `AuthController`

| Method + path | Quyền | Hành vi |
|---|---|---|
| `POST /auth/login` | công khai | Email trim+lowercase. Sai mật khẩu → 401 "Email hoặc mật khẩu không đúng". Tài khoản `LOCKED`/`DELETED` → không đăng nhập được. **ADMIN → không trả token, mà gửi OTP qua email (MFA) và trả `mfaRequired=true`**. BROKER → trả JWT |
| `POST /auth/login/verify-otp` | công khai | Xác minh OTP MFA của admin → trả JWT. Sai → 401 |
| `POST /auth/logout` | đã đăng nhập | Thu hồi JWT hiện tại (theo `jti`) |
| `POST /auth/forgot-password` | công khai | Luôn trả "Nếu email tồn tại, mã OTP đã được gửi." (không lộ email có tồn tại). Lỗi gửi mail bị nuốt, chỉ ghi log |
| `POST /auth/reset-password` | công khai | OTP đúng → đổi mật khẩu + cập nhật `password_changed_at` (vô hiệu mọi JWT cũ). Sai → 400 |

### 3.2 Hồ sơ người dùng — `UserProfileController`

| Method + path | Quyền | Hành vi |
|---|---|---|
| `GET /users/me` | đã đăng nhập (BROKER/ADMIN) | Hồ sơ hiện tại |
| `PATCH /users/me` | đã đăng nhập | Sửa họ tên, phone, facebookUrl, tiktokUrl. BROKER bắt buộc có phone (422). Phone trùng (so sánh sau khi bỏ khoảng trắng, trừ chính mình) → 409 |
| `PATCH /users/me/password` | đã đăng nhập | Sai mật khẩu hiện tại → 400. Đổi xong: thu hồi token hiện tại + cập nhật `password_changed_at` |
| `DELETE /users/me` | đã đăng nhập | Ẩn danh hoá tài khoản (status `DELETED`, email `deleted-<id>@congtinland.local`…). **Frontend không dùng** |
| `POST /users/me/avatar` | đã đăng nhập | Upload ảnh đại diện (multipart `file`), xoá ảnh cũ nếu là file local |
| `GET /brokers/{id}` | công khai | Chỉ trả nếu role BROKER và ACTIVE, ngược lại 404 "Không tìm thấy môi giới" |

### 3.3 Bất động sản — `PropertyController`, `CategoryController`

| Method + path | Quyền | Hành vi |
|---|---|---|
| `GET /categories` | công khai | Danh sách 3 danh mục |
| `GET /properties` | công khai | Tìm kiếm + phân trang (mặc định 20, tối đa 50). Xem 3.6 |
| `GET /properties/{id}` | công khai | `HIDDEN` → 404. `RENTED`/`SOLD` vẫn xem được |
| `GET /properties/mine` | BROKER | Tin của chính mình, phân trang (mặc định 50) |
| `POST /properties` | BROKER | Tạo tin, status luôn `AVAILABLE`, **bắt buộc `attributes.ward`** → 201 |
| `PATCH /properties/{id}` | BROKER chủ tin | Sửa category/title/address/price/attributes (thay toàn bộ attributes) |
| `PATCH /properties/{id}/status` | BROKER chủ tin | Đổi sang bất kỳ trạng thái nào, kể cả `HIDDEN` |
| `DELETE /properties/{id}` | BROKER chủ tin | Xoá cứng → 204 (cascade media + lịch hẹn) |

### 3.4 Media — `MediaController`

| Method + path | Quyền | Hành vi |
|---|---|---|
| `GET /properties/{id}/media` | công khai | `HIDDEN` → 404; sắp theo `uploaded_at` tăng |
| `POST /properties/{id}/media/images?thumbnail=` | BROKER chủ tin | Tối đa **7 ảnh**/tin → 422 |
| `POST /properties/{id}/media/video-file` | BROKER chủ tin | Tối đa **1 video** (link hoặc file)/tin → 422. **Frontend không có UI** |
| `POST /properties/{id}/media/video-link` | BROKER chủ tin | URL phải http(s) có host. **Frontend không có UI** |
| `DELETE /properties/{id}/media/{mediaId}` | BROKER chủ tin | Xoá bản ghi + file local |

### 3.5 Lịch hẹn xem — `BookingController`, `AdminBookingController`

| Method + path | Quyền | Hành vi |
|---|---|---|
| `POST /properties/{id}/viewings/request-otp` | công khai | BĐS phải `AVAILABLE` (khác → 404). Nếu cấu hình `otpRequired=false` → trả `{otpRequired:false}` không gửi SMS. Ngược lại gửi OTP qua SMS |
| `POST /properties/{id}/viewings/verify-otp` | công khai | Body `{booking:{…}, otpCode}`. OTP đúng → tạo lịch hẹn `PENDING` → 201. Nếu `otpRequired=false` → tạo luôn, bỏ qua OTP |
| `GET /viewings/mine` | BROKER | Lịch hẹn của mọi tin thuộc broker, mới nhất trước, **không phân trang** |
| `PATCH /viewings/mine/{id}/status` | BROKER chủ tin | Không phải chủ → 404 (cố ý, chống dò). **Không ghi audit** |
| `GET /admin/viewings?q=&status=` | ADMIN | Phân trang 50, sort `created_at desc`; `q` tìm theo tên/SĐT khách |
| `PATCH /admin/viewings/{id}/status` | ADMIN | **Admin đổi được trạng thái** + ghi audit `UPDATE_VIEWING_STATUS`. Frontend admin có dùng (mâu thuẫn với "chỉ đọc" trong prompt — Q3) |

### 3.6 Quản trị — `AdminBrokerController`, `AdminPropertyController`, `AdminAuditLogController`

| Method + path | Quyền | Hành vi |
|---|---|---|
| `POST /admin/brokers` | ADMIN | Tạo broker (role luôn BROKER) + audit `CREATE_BROKER` "Cấp tài khoản môi giới mới" |
| `GET /admin/users?q=&status=` | ADMIN | Mọi tài khoản; `q` khớp username/email/full_name (LIKE, không phân biệt hoa thường) |
| `GET /admin/brokers?q=&status=` | ADMIN | Như trên, chỉ role BROKER |
| `PATCH /admin/users/{id}/status` | ADMIN | Không khoá được ADMIN (422). Audit `LOCK_USER` "Khóa tài khoản" nếu LOCKED, còn lại `UNLOCK_USER` "Mở khóa tài khoản" |
| `GET /admin/properties` | ADMIN | Cùng bộ lọc với tìm kiếm công khai nhưng **thấy cả HIDDEN và mọi trạng thái** |
| `PATCH /admin/properties/{id}/status` | ADMIN | Đổi trạng thái tin bất kỳ. Audit `HIDE_PROPERTY` "Gỡ bài đăng khỏi trang công khai" nếu HIDDEN, còn lại `UPDATE_PROPERTY_STATUS` "Đổi trạng thái sang X" |
| `GET /admin/audit-logs` | ADMIN | Phân trang 50, sort `timestamp desc`; trả `action, actorEmail, targetLabel, detail, createdAt` |

## 4. Quy tắc validation (DTO + service)

| Form | Trường | Quy tắc | Thông báo |
|---|---|---|---|
| Login | email | bắt buộc, email | "Vui lòng nhập email" / "Email không hợp lệ" |
| | password | bắt buộc | "Vui lòng nhập mật khẩu" |
| Verify MFA / Reset | otpCode | bắt buộc, `^\d{6}$` | "Mã OTP phải gồm 6 chữ số" |
| Reset / Đổi MK | newPassword | bắt buộc, **≥ 8 ký tự** (không giới hạn trên) | "Mật khẩu mới phải có ít nhất 8 ký tự" |
| Đổi MK | currentPassword | bắt buộc | "Vui lòng nhập mật khẩu hiện tại" |
| Tạo broker | username | bắt buộc, 3–50, `^[A-Za-z0-9_.-]+$` | "Tên đăng nhập phải từ 3 đến 50 ký tự" / "…chỉ được chứa chữ, số và các ký tự _.-" |
| | email | bắt buộc, email, ≤ 254; lưu lowercase; trùng → 409 | "Email đã được đăng ký" |
| | password | bắt buộc, **8–72** | "Mật khẩu phải từ 8 đến 72 ký tự" |
| | fullName | bắt buộc, ≤ 150 | |
| | phone | bắt buộc, ≤ 30, `^0(3[2-9]\|5[25689]\|7[06-9]\|8[1-9]\|9[0-46-9])[0-9]{7}$`; trùng → 409 | "Số điện thoại không hợp lệ" / "Số điện thoại đã được đăng ký" |
| Sửa hồ sơ | fullName | bắt buộc, ≤ 150 | |
| | phone | rỗng **hoặc** regex như tạo broker; BROKER bắt buộc có | 422 "Hồ sơ môi giới yêu cầu số điện thoại" |
| | facebookUrl / tiktokUrl | rỗng hoặc `^https?://.*`, ≤ 2048 | "Đường dẫn Facebook/TikTok không hợp lệ" |
| Tạo/sửa BĐS | categoryId / categorySlug | phải có một trong hai; slug ≤ 100 | 400 "Cần cung cấp categoryId hoặc categorySlug"; 404 "Không tìm thấy danh mục" |
| | title | bắt buộc, ≤ 255, trim | "Vui lòng nhập tiêu đề" |
| | address | bắt buộc, ≤ 500, trim | "Vui lòng nhập địa chỉ" |
| | price | bắt buộc, ≥ 0 | "Vui lòng nhập giá" / "Giá không được nhỏ hơn 0" |
| | attributes | ≤ 20 khoá; khoá `^[A-Za-z0-9_.-]+$`; chuỗi ≤ 10 000 ký tự; list ≤ 100 phần tử, chỉ lồng 1 cấp list / 2 cấp map; `lat` ∈ [-90,90], `lng` ∈ [-180,180] | các thông báo tương ứng trong `PropertyService` |
| | attributes.ward | **bắt buộc khi tạo**, không bắt buộc khi sửa | "Vui lòng chọn phường/xã" |
| Đổi trạng thái | status | bắt buộc, thuộc enum | "Vui lòng chọn trạng thái …" |
| Đặt lịch | visitorName | bắt buộc, ≤ 150 | "Vui lòng nhập họ tên" |
| | visitorPhone | bắt buộc, ≤ 30, `^(0\|\+84)(3[2-9]\|5[2689]\|7[06-9]\|8[1-9]\|9[0-9])\d{7}$` (**khác regex của broker**: cho phép +84, đầu 99x/95x, không có 55x) | "Số điện thoại di động không hợp lệ" |
| | roomLabel ≤ 100, note ≤ 1000, expectedMoveIn ≤ 50 (chuỗi tự do), occupants/vehicles int, pets bool, requestedAt instant | | |
| | requestedAt | có thể null; nếu có thì **không ở quá khứ** | "Ngày xem không được ở quá khứ" |
| | expectedMoveIn | nếu parse được dạng `YYYY-MM-DD` thì **không trước ngày xem** (tính theo giờ Asia/Ho_Chi_Minh); không parse được thì bỏ qua | "Ngày vào ở không được trước ngày xem" |
| Upload | file | ảnh: jpeg/png/webp/gif; video: mp4/webm/mov; **kiểm tra magic bytes** khớp loại khai báo, chặn HTML/script/XML/PDF/ZIP/EXE; tối đa 20 MB/file, 25 MB/request | 415 "Chỉ chấp nhận tải ảnh lên"… |
| Video link | url | bắt buộc, ≤ 2048, http(s) có host | |

## 5. Quy tắc nghiệp vụ

| # | Quy tắc | Nguồn |
|---|---|---|
| R1 | Không tự đăng ký; tài khoản chỉ do admin tạo, role luôn BROKER | `AdminBrokerController`, V24 |
| R2 | Chỉ tài khoản `ACTIVE` đăng nhập/dùng phiên được; khoá giữa chừng → phiên mất hiệu lực ở request kế tiếp | `UserPrincipal.isEnabled`, `JwtAuthenticationFilter` |
| R3 | Không khoá được ADMIN | `UserProfileService.updateUserStatus` |
| R4 | Đổi/đặt lại mật khẩu → mọi phiên phát hành trước đó mất hiệu lực (`password_changed_at`) | `JwtService.isTokenValid` |
| R5 | Mọi thao tác broker trên tin (tạo/sửa/đổi trạng thái/xoá/media) yêu cầu: user tồn tại + ACTIVE (401), role BROKER (403), **có số điện thoại** (422) | `requireActiveBroker` |
| R6 | Broker chỉ thao tác tin của mình; tin người khác trả **404** (không phải 403) | `findOwnedProperty`, `updateStatusForBrokerOwner` |
| R7 | Tìm kiếm công khai: không truyền `status` → chỉ `AVAILABLE`; truyền `status` → theo status đó; `HIDDEN` không bao giờ hiện | `PropertySearchRepositoryImpl.buildWhere` |
| R8 | Chi tiết + media công khai: chỉ chặn `HIDDEN` | `publicDetail`, `findPublicProperty` |
| R9 | Đặt lịch chỉ với BĐS `AVAILABLE` | `BookingService` |
| R10 | Lịch hẹn tạo ra luôn `PENDING`; đổi trạng thái **tự do** giữa 3 giá trị (không có máy trạng thái) | `ViewingAppointment.changeStatus` |
| R11 | Tối đa 7 ảnh, 1 video mỗi tin (khoá dòng `SELECT … FOR UPDATE` khi upload) | `MediaService` |
| R12 | Audit log chỉ ghi cho 4 thao tác admin: tạo broker, khoá/mở khoá user, đổi trạng thái tin, đổi trạng thái lịch hẹn. Thao tác của broker **không** ghi audit | các `Admin*Controller` |
| R13 | Tìm kiếm: `q` khớp LIKE trên title/address; `categorySlug`; `minPrice`/`maxPrice`; `attr.<key>=v` (so khớp JSON, tự nhận bool/số/chuỗi); `attr.<key>.min/.max` (chỉ so khi giá trị là số). **Tham số lạ → 400**. Sắp xếp **cố định** `created_at DESC, id DESC` | `PropertyService.criteriaFrom` |

### OTP & giới hạn tần suất

| Luồng | Kênh | TTL | Giới hạn gửi | Giới hạn xác minh | Khoá |
|---|---|---|---|---|---|
| MFA đăng nhập ADMIN | Email | 5 phút | 3 / 15 phút / email | 5 / 10 phút / email | `login-mfa:<email>` |
| Quên mật khẩu | Email | 10 phút | 3 / 15 phút / email | 5 / 10 phút / email | `password-reset:<email>` |
| Đặt lịch xem | SMS | 10 phút | 3 / 15 phút / SĐT | 5 / **5 phút** / SĐT | `viewing-otp:<phone>` |
| Đăng nhập sai | — | — | 5 lần sai / 15 phút / email → 429 | | `login-account:<email>` |

OTP 6 chữ số, sinh bằng SecureRandom, **dùng một lần** (xoá khi đúng), nhập sai không xoá (được thử lại trong TTL).
Gửi OTP mới ghi đè mã cũ.

Rate-limit theo IP (cửa sổ 1 phút): `POST /auth/login`, `/auth/login/verify-otp`, `/auth/forgot-password`,
`/auth/reset-password`, `/properties/*/viewings/request-otp`, `/viewings/verify-otp`: **10/phút**; `GET /properties`:
**60/phút**; mọi request khác: **300/phút**. Vượt → 429 "Quá nhiều yêu cầu. Vui lòng thử lại sau."

SMS qua eSMS.vn: POST JSON `{ApiKey, SecretKey, Phone, Content, SmsType, IsUnicode:"1", Brandname?}`, thành công khi
`CodeResult == "100"`, lỗi → 503 "Không thể gửi SMS lúc này…". Nội dung SMS không dấu.
**Java không có bản LogSmsSender** — sẽ thêm theo yêu cầu prompt (hạ tầng, không đổi nghiệp vụ).

## 6. Màn hình React → trang Blade dự kiến

| Route React | Trang | Nguồn dữ liệu |
|---|---|---|
| `/` | Trang chủ: ô tìm (khu vực, loại, khoảng giá) + các hàng BĐS theo loại | `GET /properties` |
| `/search` | Bộ lọc (q, loại, giao dịch thuê/bán, phường, loại nhà, giá, diện tích, sắp xếp) + phân trang 9/trang | `GET /properties` |
| `/property/:id` | Chi tiết + gallery + form đặt lịch 2 bước | `GET /properties/{id}`, `/media`, viewings OTP |
| `/brokers` | Danh sách môi giới: **tính từ danh sách tin công khai** (gom theo broker, đếm tin, "đã bán" = số tin SOLD, lọc phường, tìm tên, sắp xếp) | `GET /properties` |
| `/login`, `/forgot-password` | Đăng nhập (+ bước OTP admin), quên mật khẩu | auth |
| `/broker/{dashboard,properties,viewings,settings}` | Bảng điều khiển broker: thống kê tin, CRUD tin + upload ảnh, lịch hẹn, hồ sơ/avatar/MXH/đổi MK | `/properties/mine`, `/viewings/mine`, `/users/me` |
| `/admin/{overview,brokers,properties,viewings,reports,audit}` | Tổng quan + biểu đồ, quản lý broker/user, tin, lịch hẹn, báo cáo phân tích (theo phường/loại/thời gian), audit log | các `/admin/*` — **thống kê tính trên client** |

Phường/xã: `frontend-react/src/data/locations.js` hiện chỉ có **4 phường** (`phuong-tra-vinh`, `phuong-long-duc`,
`phuong-nguyet-hoa`, `phuong-hoa-thuan`) + "Tất cả Trà Vinh".

## 7. Ánh xạ kỹ thuật PostgreSQL → MySQL cần chú ý

| PostgreSQL | MySQL 8 | Ghi chú |
|---|---|---|
| `UUID` PK | `CHAR(36)` + `HasUuids` | Giữ UUID để seed giữ đúng id demo |
| Enum type PG | `VARCHAR` + PHP backed enum + `$casts` | Tránh `ENUM` MySQL để đổi giá trị dễ |
| `NUMERIC(19,2)` | `DECIMAL(19,2)` | Giữ đúng độ chính xác bản gốc (prompt gợi ý `DECIMAL(15,0)` — xem Q8) |
| `JSONB` + `@>` | `JSON` + `JSON_CONTAINS` | |
| `attributes ->> k ~ regex` rồi so số | `JSON_UNQUOTE(JSON_EXTRACT(...)) REGEXP` + `CAST AS DECIMAL` | |
| GIN(attributes), trigram index | Không có tương đương | Có thể thêm cột sinh (generated) cho `ward` để index — Q8 |
| UNIQUE trên `regexp_replace(phone,'\s+','')` | Cột sinh `phone_normalized` + UNIQUE | MySQL cho phép NULL trùng trong UNIQUE ⇒ khớp điều kiện "chỉ khi phone khác rỗng" nếu chuỗi rỗng được đổi thành NULL |
| UNIQUE partial 1 video/tin | Cột sinh `video_flag = IF(type IN video, 1, NULL)` + `UNIQUE (property_id, video_flag)` | Không sinh từ `property_id`: MySQL 8 cấm khóa ngoại cascade trên cột gốc của cột sinh STORED |
| `SELECT … FOR UPDATE` | `lockForUpdate()` | |
| JWT + revoke `jti` | Session Laravel; đổi MK → `Auth::logoutOtherDevices` + kiểm `password_changed_at` | |
| Mật khẩu Argon2/BCrypt | `Hash` bcrypt | Hash BCrypt `$2a$/$2b$` trong seed PHP kiểm tra được |

## 8. Điểm chưa rõ / không chuyển 1-1 được

> **Đã chốt (2026-12-02):** chỉ đổi ngôn ngữ, **giữ nguyên toàn bộ hành vi của code Java** cho mọi mục dưới đây.
> Bỏ qua cột "Đề xuất": không thêm trang dự án, cờ OTP mặc định `false`, admin đổi được trạng thái lịch hẹn, giữ MFA admin,
> giữ video/xoá tài khoản/bảng reports, giữ nguyên các lỗi ở Q7. Giao diện dùng lại CSS của bản React.

| # | Vấn đề | Đề xuất của tôi |
|---|---|---|
| **Q1** | "Danh sách dự án" không tồn tại trong code Java lẫn React | **Bỏ**, vì thêm là tạo chức năng mới |
| **Q2** | OTP đặt lịch có cờ `VIEWING_OTP_REQUIRED`, **mặc định `false`** (đặt lịch không cần OTP). Prompt yêu cầu "chỉ khi OTP đúng mới tạo lịch hẹn" | Giữ cờ trong `.env`, **mặc định `true`** |
| **Q3** | Admin **đổi được** trạng thái lịch hẹn (có audit), prompt ghi "chỉ đọc" | Giữ như code (đổi được + audit) |
| **Q4** | Admin đăng nhập có **MFA OTP qua email** — prompt không nhắc | Giữ |
| **Q5** | Thống kê admin và danh sách môi giới công khai tính trên client từ API phân trang (bị chặn **tối đa 50 bản ghi** ⇒ số liệu thật đang sai khi > 50) | Tính bằng truy vấn SQL tổng hợp ở Service, cùng chỉ số |
| **Q6** | Chức năng backend có nhưng frontend không có UI: upload video/link video, xoá tài khoản của chính mình, bảng `reports` | Video: làm UI trong form tin; xoá tài khoản + `reports`: **bỏ** |
| **Q7** | Lỗi/hành vi lạ trong code gốc: (a) frontend gửi `brokerEmail` → backend trả 400; (b) tham số `sort` bị bỏ qua (luôn mới nhất trước) nên "sắp xếp theo giá" không chạy với backend thật; (c) MFA admin gửi email **trước** khi kiểm giới hạn (lần thứ 4 vẫn gửi rồi mới báo 429); (d) sau 5 lần sai, nhập đúng mật khẩu vẫn vào được (chỉ đếm lần sai); (e) OTP đặt lịch gắn theo SĐT, không theo BĐS; (f) admin đặt `DELETED` thì audit ghi `UNLOCK_USER`; (g) sửa tin không bắt buộc `ward` | Sửa (a), (b), (c) vì là lỗi kỹ thuật; **giữ nguyên** (d)–(g) vì là quy tắc nghiệp vụ hiện hành |
| **Q8** | Kiểu giá và index | `DECIMAL(19,2)`; thêm cột sinh + index cho `ward`, `transaction` |
| **Q9** | CSS: prompt nói Bootstrap 5 hoặc Tailwind, nhưng `design.md` cấm thư viện UI ngoài và đã có hệ token CSS riêng | Mang nguyên `tokens.css` + CSS hiện có sang Blade, **không** dùng Bootstrap/Tailwind |
| **Q10** | Seed từ `mockData.js` (8 tin × nhiều biến thể, 5 broker giả) hay từ migration V3/V13 (5 tin, 1 broker) | Seed migration V3/V13 + 2 broker mẫu; dữ liệu mockData.js đặt trong seeder riêng `DemoSeeder` (tuỳ chọn) |
