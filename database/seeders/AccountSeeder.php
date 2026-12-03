<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Final state of the two demo accounts after Flyway V3–V9, V14, V17, V18.
 * Both log in with the password "password".
 */
class AccountSeeder extends Seeder
{
    public const BROKER_ID = '11111111-1111-1111-1111-111111111111';

    public const ADMIN_ID = '33333333-3333-3333-3333-333333333333';

    /**
     * BCrypt hash from V5/V9 ("password"). Java wrote it with the $2a$ prefix; PHP's
     * password_get_info() only recognises $2y$, which is the same algorithm.
     */
    public const DEMO_PASSWORD_HASH = '$2y$10$trl57/1.k5sAHjJprZkggeLT.GSfjIz9wx9C4ZobtczpgTOo/OfYe';

    public function run(): void
    {
        $this->seedUser(self::BROKER_ID, [
            'username' => 'demo-broker',
            'full_name' => 'Nguyễn Văn A',
            'phone' => '0901 234 567',
            'email' => 'broker@congtinland.vn',
            'role' => 'BROKER',
            'facebook_url' => 'https://facebook.com/congtinland.broker',
            'tiktok_url' => 'https://tiktok.com/@congtinland.broker',
        ]);

        $this->seedUser(self::ADMIN_ID, [
            'username' => 'admin@congtinland.vn',
            'full_name' => 'Quản trị Trà Vinh',
            'phone' => '0294 399 9888',
            'email' => 'admin@congtinland.vn',
            'role' => 'ADMIN',
        ]);
    }

    private function seedUser(string $id, array $values): void
    {
        $user = User::find($id) ?? new User();
        $user->forceFill($values + [
            'id' => $id,
            'password_hash' => self::DEMO_PASSWORD_HASH,
            'status' => 'ACTIVE',
        ])->save();
    }
}
