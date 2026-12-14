<?php

namespace App\View\Components\Navbar;

use App\Models\Branch;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class BranchDropdown extends Component
{
    public function render(): View|Closure|string
    {
        $data['branches'] = Branch::where('status', 'active')->get();

        return view('components.navbar.branch-dropdown', $data);
    }
}
