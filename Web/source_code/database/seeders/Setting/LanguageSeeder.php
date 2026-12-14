<?php

namespace Database\Seeders\Setting;

use App\Enums\StatusEnum;
use App\Models\Language;
use App\Repositories\Settings\LanguageRepository;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class LanguageSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        Model::unguard();

        if (
            Schema::hasTable('branches') && DB::table('branches')->count() > 0 &&
            Schema::hasTable('companies') && DB::table('companies')->count() > 0
        ) {

            if (Schema::hasTable('languages') && Language::count() === 0) {
                // Get the first company and branch
                $company = DB::table('companies')->first();
                $branch = DB::table('branches')->first();

                $company_id = $company ? $company->id : 1;
                $branch_id = $branch ? $branch->id : 1;

                $languageRepository = app(LanguageRepository::class);
                $languages = $languageRepository->getLanguageData();

                foreach ($languages as $language) {
                    Language::create([
                        'code' => $language[1],
                        'name' => $language[2],
                        'native' => $language[3],
                        'rtl' => $language[4],
                        'status' => $language[5] ? StatusEnum::ACTIVE : StatusEnum::INACTIVE,
                        'company_id' => $company_id,
                        'branch_id' => $branch_id,
                    ]);
                }

                $english = Language::where('code', 'en')->first();
                if ($english) {
                    $english->status = StatusEnum::ACTIVE;
                    $english->is_default = 1;
                    $english->save();
                }
            }
        }
    }
}
