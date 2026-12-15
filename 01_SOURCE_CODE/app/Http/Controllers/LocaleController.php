<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;

class LocaleController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $validated = $request->validate(['locale' => ['required', Rule::in(['en', 'id'])]]);
        $previous = URL::previous();
        $origin = $request->getSchemeAndHttpHost();

        if (! str_starts_with($previous, $origin.'/') || str_contains($previous, '\\')) {
            $previous = $request->user() ? route('dashboard') : route('login');
        }

        return redirect()->to($previous)->withCookie(cookie('lajurin_locale', $validated['locale'], 525600));
    }
}
