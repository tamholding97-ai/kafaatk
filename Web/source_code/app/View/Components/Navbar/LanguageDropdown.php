<?php

namespace App\View\Components\Navbar;

use App\Enums\StatusEnum;
use App\Models\Language;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\Component;

class LanguageDropdown extends Component
{
    public function render(): View|Closure|string
    {
        $languages = Cache::rememberForever('languages', function () {
            return Language::where('status', StatusEnum::ACTIVE)->get();
        });

        $data['languages'] = $languages;
        $data['activeLanguage'] = Auth::user()->lang ?? globalSetting('lang', 'base');

        return view('components.navbar.language-dropdown', $data);
    }
}
