<?php

namespace Database\Seeders;

use App\Models\StickyNote;
use App\Models\User;
use Illuminate\Database\Seeder;

class StickyNoteSeeder extends Seeder
{
    public function run(): void
    {
        // Get existing user IDs to ensure foreign key constraints are met
        $userIds = User::pluck('id')->toArray();

        if (empty($userIds)) {
            $this->command->warn('No users found. Skipping sticky notes seeding.');

            return;
        }

        $colors = ['#ffff88', '#ffcccb', '#d1ffd1', '#add8e6'];
        $priorities = [1, 2, 3]; // 1 = low, 2 = medium, 3 = high
        $stickyNotes = [];

        for ($i = 1; $i <= 10; $i++) {
            $stickyNotes[] = [
                'user_id' => $userIds[array_rand($userIds)], // Use existing user IDs
                'title' => "Sticky Note $i",
                'content' => "This is the content of sticky note $i.",
                'color' => $colors[array_rand($colors)],
                'priority' => $priorities[array_rand($priorities)],
                'is_pinned' => (bool) rand(0, 1),
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        StickyNote::insert($stickyNotes);

        $this->command->info('Sticky notes seeded successfully!');
    }
}
