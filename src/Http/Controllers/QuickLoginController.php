<?php

namespace Scrapkit\QuickLogin\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Scrapkit\QuickLogin\QuickLogin;

class QuickLoginController
{
    public function __invoke(Request $request, string $role): RedirectResponse
    {
        abort_unless(QuickLogin::enabled(), 404);

        $user = QuickLogin::userFor($role);
        abort_if($user === null, 404, "Quick login is not available for role [{$role}].");

        Auth::guard(config('quick-login.guard'))->login($user);
        $request->session()->regenerate();

        return redirect()->intended(QuickLogin::redirectTo());
    }
}
