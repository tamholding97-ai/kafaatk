<?php

namespace Database\Seeders;

use Database\Seeders\Admin\AttendanceConfigurationSeeder;
use Database\Seeders\Admin\CompanySeeder;
use Database\Seeders\Admin\RoleSeeder;
use Database\Seeders\Admin\SalaryConfigurationSeeder;
use Database\Seeders\Admin\UserDutyScheduleSeeder;
use Database\Seeders\Admin\UserInfoSeeder;
use Database\Seeders\Admin\UserSeeder;
use Database\Seeders\Admin\UserWisePermissionSeeder;
use Database\Seeders\Leave\LeaveTypeSeeder;
use Database\Seeders\Setting\BrandSettingSeeder;
use Database\Seeders\Setting\IntegrationSettingSeeder;
use Database\Seeders\Setting\LanguageSeeder;
use Database\Seeders\Setting\SettingsSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class DatabaseSeeder extends Seeder
{
    public function run()
    {
        Schema::disableForeignKeyConstraints();
        Model::unguard();

        $this->syncAssetsToStorage();

        // Then run the rest of the seeders
        $this->runMainSeeders();

        Schema::enableForeignKeyConstraints();
        Model::reguard();
    }

    protected function syncAssetsToStorage()
    {
        $fileStorage = 'public';
        $publicSeederPath = public_path('seeder');
        $storageSeederPath = Storage::disk($fileStorage)->path('seeder');

        Artisan::call('storage:unlink');
        File::deleteDirectory(public_path('storage'));
        Storage::disk($fileStorage)->deleteDirectory('uploads');
        Storage::disk($fileStorage)->deleteDirectory('seeder');

        File::copyDirectory($publicSeederPath, $storageSeederPath);

        Artisan::call('storage:link');
    }

    protected function runMainSeeders()
    {
        $this->call(CountrySeeder::class);
        $this->call(CompanySeeder::class);
        $this->call(BranchSeeder::class);
        $this->call(LanguageSeeder::class);

        $this->call(RoleSeeder::class);
        $this->call(LeaveTypeSeeder::class);
        $this->call(DesignationSeeder::class);
        $this->call(DepartmentSeeder::class);
        $this->call(UserSeeder::class);

        $this->call(SettingsSeeder::class);
        $this->call(DutyScheduleSeeder::class);
        $this->call(WeekendSeeder::class);
        $this->call(BrandSettingSeeder::class);
        $this->call(UserInfoSeeder::class);
        $this->call(UserWisePermissionSeeder::class);
        $this->call(AttendanceConfigurationSeeder::class);
        $this->call(UserDutyScheduleSeeder::class);
        $this->call(SalaryConfigurationSeeder::class);
        $this->call(ModuleSeeder::class);
        $this->call(IntegrationSettingSeeder::class);

        if (config('app.app_demo')) {
            // $this->call(AttendanceSeeder::class);
            // $this->call(LeaveAssignSeeder::class);
            // $this->call(LeaveRequestSeeder::class);
            $this->call(StickyNoteSeeder::class);
            $this->call(HolidaySeeder::class);
            $this->call(NoticeSeeder::class);
        }
    }
}
