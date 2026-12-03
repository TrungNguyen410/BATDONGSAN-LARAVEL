<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Property;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Demo content from frontend-react/src/services/mockData.js (generated into data/mock_demo.json):
 * 5 brokers, 24 listings with mixed statuses spread over ~6 months, 12 audit entries.
 *
 * mockData.js prices are in "tỷ" (billion VND); they are stored here in whole VND like the backend.
 * MOCK_USERS' extra admin (khoa@congtinland.vn) is not seeded: its phone 02943999888 normalises to the
 * same number as the Flyway admin, which the unique phone index forbids.
 */
class MockDemoSeeder extends Seeder
{
    public function run(): void
    {
        $data = json_decode(file_get_contents(__DIR__.'/data/mock_demo.json'), true, 512, JSON_THROW_ON_ERROR);
        $categoryIds = Category::pluck('id', 'slug');

        $brokerIds = [];
        foreach ($data['brokers'] as $broker) {
            $user = User::firstOrNew(['email' => $broker['email']]);
            $user->forceFill([
                'username' => $broker['username'],
                'password_hash' => AccountSeeder::DEMO_PASSWORD_HASH,
                'full_name' => $broker['fullName'],
                'phone' => $broker['phone'],
                'role' => 'BROKER',
                'status' => $broker['status'],
                'facebook_url' => $broker['facebookUrl'],
            ])->save();
            $brokerIds[$broker['email']] = $user->id;
        }

        foreach ($data['properties'] as $row) {
            $createdAt = now()->subDays($row['createdDaysAgo']);
            Property::create([
                'broker_id' => $brokerIds[$row['brokerEmail']],
                'category_id' => $categoryIds[$row['category']],
                'title' => $row['title'],
                'address' => $row['address'],
                'price' => $row['price'],
                'status' => $row['status'],
                'attributes' => $row['attributes'],
            ])->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt])->save();
        }

        $actorIds = User::pluck('id', 'email');
        foreach ($data['auditLogs'] as $entry) {
            $isUserAction = in_array($entry['action'], ['CREATE_BROKER', 'LOCK_USER', 'UNLOCK_USER'], true);
            $log = new AuditLog([
                'actor_id' => $actorIds[$entry['actorEmail']],
                'action' => $entry['action'],
                'entity_name' => $isUserAction ? 'User' : 'Property',
                'target_label' => $entry['targetLabel'],
                'detail' => $entry['detail'],
            ]);
            $log->timestamp = now()->subHours($entry['hoursAgo']);
            $log->save();
        }
    }
}
