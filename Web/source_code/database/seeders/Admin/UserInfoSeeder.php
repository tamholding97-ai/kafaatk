<?php

namespace Database\Seeders\Admin;

use App\Models\Country;
use App\Models\User;
use App\Models\UserInfo;
use Illuminate\Database\Seeder;

class UserInfoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $users = User::get('id');

        foreach ($users as $user) {
            UserInfo::create([
                'user_id' => $user->id,
                'address' => fake()->address(),
                'birth_date' => fake()->date('Y-m-d', '2005-01-01'),
                'blood_group' => fake()->randomElement(['A+', 'A-', 'B+', 'B-', 'O+', 'O-', 'AB+', 'AB-']),
                'religion' => fake()->randomElement(['Christianity', 'Islam', 'Hinduism', 'Buddhism', 'None']),
                'marital_status' => fake()->randomElement(['Single', 'Married', 'Divorced']),
                'emergency_contact' => fake()->name(),
                'emergency_contact_number' => fake()->phoneNumber(),
                'emergency_contact_relation' => fake()->randomElement(['Spouse', 'Parent', 'Sibling', 'Friend']),
                'speak_language' => fake()->randomElement(['English', 'Spanish', 'French', 'Arabic', 'Hindi']),
                'country_id' => Country::inRandomOrder()->value('id'),
                'profile_percentage' => 61,
            ]);
        }
    }
}
