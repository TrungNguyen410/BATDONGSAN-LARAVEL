# Bước 2 — CSDL MySQL, Model, Seeder

Nguyên tắc đã chốt: **chỉ đổi ngôn ngữ/công nghệ, giữ nguyên 1-1 mọi nghiệp vụ của bản Java** (kể cả các
hành vi đã liệt kê ở mục 8 của `01-phan-tich.md`). Schema dưới đây là trạng thái cuối cùng sau Flyway **V24**.

## ERD

```mermaid
erDiagram
    users ||--o{ properties : "broker_id"
    categories ||--o{ properties : "category_id"
    properties ||--o{ media : "property_id (cascade)"
    properties ||--o{ viewing_appointments : "property_id (cascade)"
    properties ||--o{ reports : "property_id (cascade)"
    users ||--o{ reports : "reporter_id"
    users ||--o{ audit_logs : "actor_id"

    users {
        char36 id PK
        varchar50 username UK
        varchar255 password_hash
        varchar150 full_name
        varchar30 phone
        varchar30 phone_normalized UK "generated"
        varchar254 email UK
        varchar20 role "BROKER|ADMIN"
        varchar20 status "ACTIVE|LOCKED|DELETED"
        varchar2048 avatar_url
        varchar2048 facebook_url
        varchar2048 tiktok_url
        timestamp created_at
        timestamp password_changed_at
    }
    categories {
        bigint id PK
        varchar100 name
        varchar100 slug UK
        text description
    }
    properties {
        char36 id PK
        char36 broker_id FK
        bigint category_id FK
        varchar255 title
        varchar500 address
        decimal19_2 price "CHECK >= 0"
        varchar20 status "AVAILABLE|RENTED|SOLD|HIDDEN"
        json attributes
        varchar100 attr_ward "generated, index"
        varchar50 attr_transaction "generated, index"
        timestamp created_at
        timestamp updated_at
    }
    media {
        char36 id PK
        char36 property_id FK
        varchar20 media_type "IMAGE|VIDEO_LINK|VIDEO_FILE"
        varchar2048 url
        boolean is_thumbnail
        timestamp uploaded_at
        tinyint video_flag "generated: 1 nếu là video"
    }
    viewing_appointments {
        char36 id PK
        char36 property_id FK
        varchar100 room_label
        varchar150 visitor_name
        varchar30 visitor_phone
        text note
        varchar50 expected_move_in
        int occupants
        int vehicles
        boolean pets
        datetime requested_at "UTC"
        varchar20 status "PENDING|CONFIRMED|CANCELLED"
        timestamp created_at
    }
    audit_logs {
        char36 id PK
        char36 actor_id FK
        varchar40 action
        varchar100 entity_name
        char36 entity_id
        varchar255 target_label
        varchar500 detail
        json old_value
        json new_value
        timestamp timestamp
    }
    reports {
        bigint id PK
        char36 property_id FK
        char36 reporter_id FK
        text reason
        varchar20 status "PENDING|RESOLVED"
        timestamp created_at
    }
```

Ngoài ra Laravel có thêm `sessions` (`user_id` là UUID), `cache`, `cache_locks`, `jobs`, `job_batches`,
`failed_jobs`, `migrations`. Bảng `password_reset_tokens` mặc định đã bỏ vì đặt lại mật khẩu dùng OTP như bản Java.

## Ánh xạ Java/Flyway → Laravel

| Java / Flyway | Laravel |
|---|---|
| V1, V7, V10, V14, V17–V19, V21, V24 (`users`) | `database/migrations/0001_01_01_000000_create_users_table.php` |
| V1 (`categories`) | `2026_01_01_000100_create_categories_table.php` |
| V1 (`properties`) | `2026_01_01_000200_create_properties_table.php` |
| V1, V2 (`media` + 1 video/tin) | `2026_01_01_000300_create_media_table.php` |
| V12, V15, V16 (`viewing_appointments`) | `2026_01_01_000400_create_viewing_appointments_table.php` |
| V1, V15 (`audit_logs`), V1 (`reports`) | `2026_01_01_000500_create_audit_logs_and_reports_tables.php` |
| V11 (xoá `saved_properties`) | Không tạo bảng |
| V20, V22, V23 (role PG, quyền schema, pg_stat_statements) | Không có tương đương MySQL. Riêng ý "audit log chỉ được thêm, không sửa/xoá" giữ bằng `AuditLog::booted()` |
| Enum Java (7 enum) | `app/Enums/*.php` (backed enum) + `$casts` |
| Entity `User`, `Category`, `Property`, `Media`, `ViewingAppointment`, `AuditLog`, `Report` | `app/Models/*.php` |
| Seed trong V1, V3–V9, V13, V14, V17 | `CategorySeeder`, `AccountSeeder`, `FlywayPropertySeeder` (dữ liệu: `seeders/data/flyway_properties.json`, trích tự động từ file SQL) |
| `frontend-react/src/services/mockData.js` | `MockDemoSeeder` (dữ liệu: `seeders/data/mock_demo.json`, sinh tự động từ `mockData.js`) |

### Ràng buộc PostgreSQL được tái tạo

| PostgreSQL | MySQL |
|---|---|
| `UNIQUE (regexp_replace(phone,'\s+',''))` khi phone khác rỗng | Cột sinh `phone_normalized` (bỏ space/tab/xuống dòng, rỗng → NULL) + `UNIQUE users_phone_normalized_unique` |
| `UNIQUE (property_id) WHERE media_type IN (video)` | Cột sinh `video_flag` (1 nếu là video, còn lại NULL) + `UNIQUE uk_media_single_video_per_property (property_id, video_flag)` (cùng tên constraint với Java) |
| `CHECK (price >= 0)` | `CHECK chk_properties_price` |
| GIN(attributes), trigram index | Cột sinh `attr_ward`, `attr_transaction` có index; index thường trên `price`, `visitor_phone` |
| Tên constraint `users_email_key`, `users_username_key` | Giữ nguyên tên để Service bắt lỗi trùng như `UserIdentityConstraints` |

## Tài khoản mẫu (mật khẩu đều là `password`)

| Email | Vai trò | Nguồn |
|---|---|---|
| `admin@congtinland.vn` | ADMIN (đăng nhập cần OTP email) | Flyway V4–V9 |
| `broker@congtinland.vn` | BROKER, có Facebook/TikTok | Flyway V3–V17 |
| `toan@`, `linh@`, `khang@`, `huy@`, `nam@congtinland.vn` | BROKER | `mockData.js` |

Hash BCrypt của Java có tiền tố `$2a$`. PHP chỉ nhận diện `$2y$` (cùng thuật toán), nên seeder đổi tiền tố.
Admin thứ hai trong `MOCK_USERS` (`khoa@congtinland.vn`) **không seed** được, vì SĐT trùng với admin Flyway
và vi phạm ràng buộc SĐT duy nhất của bản Java.

## Môi trường chạy thực tế

XAMPP trên máy là **MariaDB 10.4** (không phải MySQL 8) và **PHP 8.4** (`F:\xampp\php84`).

Bản đầu của migration `media` sinh `video_slot = IF(video, property_id, NULL)`. Cách này chỉ chạy được trên MariaDB
10.4: MySQL 8 báo lỗi 1215 (khóa ngoại cascade trên cột gốc của cột sinh STORED), MariaDB 10.11 và 11.4 báo lỗi 1901
(`IF()` trả về cột `CHAR`). Từ 04/12/2026, migration dùng `video_flag = IF(video, 1, NULL)` + `UNIQUE (property_id,
video_flag)`. Migration `2026_12_04_000100_replace_media_video_slot_with_video_flag` chuyển các CSDL đã tạo trước đó
sang cột mới. Toàn bộ test chạy qua trên MySQL 8.0, 8.4 và MariaDB 10.4, 10.11, 11.4.

## Kết quả kiểm tra

- `php artisan migrate:fresh --seed`: 8 migration và 4 seeder đều DONE. Kết quả: 7 tài khoản (1 ADMIN, 6 BROKER),
  29 tin (17 AVAILABLE, 6 RENTED, 3 SOLD, 3 HIDDEN), 12 dòng audit log.
- `php artisan test` (DB `congtinland_test`): **9 passed**. Test (`tests/Feature/Database/SchemaTest.php`) kiểm tra:
  seed danh mục, mật khẩu demo, thuộc tính JSON, SĐT duy nhất sau khi bỏ khoảng trắng, SĐT rỗng không đụng nhau,
  tối đa 1 video, giá không âm, xoá cascade, audit log không sửa được.
