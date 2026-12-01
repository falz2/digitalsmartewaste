<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class LocaleController extends Controller
{
    public function update(Request $request, string $locale)
    {
        abort_unless(in_array($locale, ['en', 'lg', 'sw'], true), 404);
        $request->session()->put('locale', $locale);

        if ($request->user()) {
            $request->user()->update(['preferred_locale' => $locale]);
        }

        return redirect()->back();
    }
}
