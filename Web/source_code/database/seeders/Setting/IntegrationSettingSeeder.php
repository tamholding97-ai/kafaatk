<?php

namespace Database\Seeders\Setting;

use Database\Seeders\Setting\Integration\GoogleCalendarIntegrationSeeder;
use Database\Seeders\Setting\Integration\GoogleFontIntegrationSeeder;
use Database\Seeders\Setting\Integration\GoogleMapIntegrationSeeder;
use Database\Seeders\Setting\Integration\MailIntegrationSeeder;
use Database\Seeders\Setting\Integration\PusherIntegrationSeeder;
use Database\Seeders\Setting\Integration\PWAIntegrationSeeder;
use Database\Seeders\Setting\Integration\RecaptchaIntegrationSeeder;
use Database\Seeders\Setting\Integration\StorageIntegrationSeeder;
use Database\Seeders\Setting\Integration\TawkIntegrationSeeder;
use Database\Seeders\Setting\Integration\ZoomIntegrationSeeder;
use Illuminate\Database\Seeder;

class IntegrationSettingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->call(StorageIntegrationSeeder::class);
        $this->call(MailIntegrationSeeder::class);
        $this->call(GoogleFontIntegrationSeeder::class);
        $this->call(GoogleMapIntegrationSeeder::class);
        $this->call(GoogleCalendarIntegrationSeeder::class);
        $this->call(ZoomIntegrationSeeder::class);
        // $this->call(StripeIntegrationSeeder::class);
        $this->call(PusherIntegrationSeeder::class);
        $this->call(RecaptchaIntegrationSeeder::class);
        $this->call(TawkIntegrationSeeder::class);
        $this->call(PWAIntegrationSeeder::class);
    }
}
