<?php

namespace App\Http\Controllers;

class PageController extends Controller
{
    public function privacyPolicy()
    {
        $data['title'] = 'Privacy Policy';

        return view('pages.privacy-policy', compact('data'));
    }

    public function termsAndConditions()
    {
        $data['title'] = 'Terms & Conditions';

        return view('pages.terms-and-conditions', compact('data'));
    }

    public function support24()
    {
        $data['title'] = 'Support 24/7';

        return view('pages.support-24-7', compact('data'));
    }
}
