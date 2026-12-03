<?php

namespace App\Services\User;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Exceptions\BusinessException;
use App\Models\User;
use App\Services\Media\LocalMediaStorage;
use App\Services\Property\PageRequest;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Port of UserProfileService, except changePassword (App\Services\User\PasswordChangeService) and
 * brokerContact (App\Services\Property\PublicPropertyService).
 */
class ProfileService
{
    public function __construct(private readonly LocalMediaStorage $storage)
    {
    }

    public function currentProfile(string $userId): User
    {
        return $this->findUser($userId);
    }

    /** @param array{fullName: string, phone?: ?string, facebookUrl?: ?string, tiktokUrl?: ?string} $input */
    public function updateCurrentProfile(string $userId, array $input): User
    {
        $user = $this->findUser($userId);
        $phone = self::normalizeOptional($input['phone'] ?? null);
        if ($user->role === UserRole::BROKER && $phone === null) {
            throw BusinessException::unprocessable('Hồ sơ môi giới yêu cầu số điện thoại');
        }
        if ($phone !== null && $this->phoneTaken($phone, $user->id)) {
            throw BusinessException::conflict('Số điện thoại đã được đăng ký');
        }

        try {
            $user->forceFill([
                'full_name' => trim($input['fullName']),
                'phone' => $phone,
                'facebook_url' => self::normalizeOptional($input['facebookUrl'] ?? null),
                'tiktok_url' => self::normalizeOptional($input['tiktokUrl'] ?? null),
            ])->save();
        } catch (QueryException $exception) {
            if (self::isDuplicatePhone($exception)) {
                throw new BusinessException(409, 'Số điện thoại đã được đăng ký', $exception);
            }
            throw $exception;
        }

        return $user;
    }

    /** The old avatar file is removed once the new one is stored. */
    public function uploadAvatar(string $userId, ?UploadedFile $file): User
    {
        return DB::transaction(function () use ($userId, $file) {
            $user = $this->findUser($userId);
            $previous = $user->avatar_url;
            $user->forceFill(['avatar_url' => $this->storage->storeUserAvatar($user->id, $file)])->save();
            $this->storage->deleteIfLocal($previous);

            return $user;
        });
    }

    /** DELETE /users/me: the account is anonymised, not removed (listings keep their broker row). */
    public function deleteCurrentUser(string $userId): void
    {
        $user = $this->findUser($userId);
        $user->forceFill([
            'full_name' => 'Người dùng đã xoá',
            'phone' => null,
            'avatar_url' => null,
            'facebook_url' => null,
            'tiktok_url' => null,
            'email' => 'deleted-'.$user->id.'@congtinland.local',
            'username' => 'deleted-'.$user->id,
            'status' => UserStatus::DELETED,
            'password_changed_at' => now(),
        ])->save();
    }

    /** @param array{username: string, email: string, password: string, fullName: string, phone: string} $input */
    public function createBroker(array $input): User
    {
        $email = mb_strtolower(trim($input['email']));
        $username = trim($input['username']);
        $phone = trim($input['phone']);
        if (User::where('email', $email)->exists()) {
            throw BusinessException::conflict('Email đã được đăng ký');
        }
        if (User::where('username', $username)->exists()) {
            throw BusinessException::conflict('Tên đăng nhập đã được đăng ký');
        }
        if ($this->phoneTaken($phone)) {
            throw BusinessException::conflict('Số điện thoại đã được đăng ký');
        }

        try {
            return User::create([
                'username' => $username,
                'email' => $email,
                'password_hash' => Hash::make($input['password']),
                'full_name' => trim($input['fullName']),
                'phone' => $phone,
                'role' => UserRole::BROKER,
                'status' => UserStatus::ACTIVE,
                'password_changed_at' => now(),
            ])->refresh();
        } catch (QueryException $exception) {
            $message = $exception->getMessage();
            if (str_contains($message, 'users_email_key') || str_contains($message, 'users_username_key')) {
                throw new BusinessException(409, 'Email hoặc tên đăng nhập đã được đăng ký', $exception);
            }
            if (self::isDuplicatePhone($exception)) {
                throw new BusinessException(409, 'Số điện thoại đã được đăng ký', $exception);
            }
            throw $exception;
        }
    }

    public function updateUserStatus(string $userId, UserStatus $status): User
    {
        $user = $this->findUser($userId);
        if ($user->role === UserRole::ADMIN && $status === UserStatus::LOCKED) {
            throw BusinessException::unprocessable('Không thể khoá tài khoản quản trị viên');
        }
        $user->forceFill(['status' => $status])->save();

        return $user;
    }

    public function listUsers(?string $query, ?UserStatus $status, PageRequest $page): LengthAwarePaginator
    {
        return $this->list(null, $query, $status, $page);
    }

    public function listBrokers(?string $query, ?UserStatus $status, PageRequest $page): LengthAwarePaginator
    {
        return $this->list(UserRole::BROKER, $query, $status, $page);
    }

    /** UserSpecifications: role and status equal, q LIKE on username/email/full_name, no explicit order. */
    private function list(?UserRole $role, ?string $text, ?UserStatus $status, PageRequest $page): LengthAwarePaginator
    {
        $query = User::query()
            ->when($role, fn ($q) => $q->where('role', $role->value))
            ->when($status, fn ($q) => $q->where('status', $status->value))
            ->when($text !== null && trim($text) !== '', function ($q) use ($text) {
                $like = '%'.mb_strtolower(trim($text)).'%';
                $q->where(fn ($inner) => $inner
                    ->whereRaw('LOWER(username) COLLATE utf8mb4_bin LIKE ?', [$like])
                    ->orWhereRaw('LOWER(email) COLLATE utf8mb4_bin LIKE ?', [$like])
                    ->orWhereRaw('LOWER(full_name) COLLATE utf8mb4_bin LIKE ?', [$like]));
            })
            // Postgres LIKE keeps accents (utf8mb4_bin); Java sets no ORDER BY, so creation order stands in.
            ->orderBy('created_at')
            ->orderBy('id');
        $total = (clone $query)->count();
        $items = $query->offset($page->page * $page->size)->limit($page->size)->get();

        return new LengthAwarePaginator($items, $total, $page->size, $page->page + 1);
    }

    private function phoneTaken(string $phone, ?string $exceptUserId = null): bool
    {
        $normalized = preg_replace('/\s+/u', '', $phone);

        return User::where('phone_normalized', $normalized)
            ->when($exceptUserId, fn ($q) => $q->where('id', '<>', $exceptUserId))
            ->exists();
    }

    private function findUser(string $userId): User
    {
        return User::find($userId) ?? throw BusinessException::notFound('Không tìm thấy người dùng');
    }

    private static function normalizeOptional(?string $value): ?string
    {
        return $value === null || trim($value) === '' ? null : trim($value);
    }

    private static function isDuplicatePhone(QueryException $exception): bool
    {
        return str_contains($exception->getMessage(), 'users_phone_normalized_unique');
    }
}
