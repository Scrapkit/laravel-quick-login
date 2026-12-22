<?php

namespace Scrapkit\QuickLogin\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Scrapkit\QuickLogin\QuickLogin;

class QuickLoginController
{
    public function __invoke(Request $request, string $role): RedirectResponse
    {
        abort_unless(QuickLogin::enabled(), 404);

        abort_unless(QuickLogin::loginAs($role), 404, "Quick login is not available for role [{$role}].");

        $request->session()->regenerate();

        return redirect()->intended(QuickLogin::redirectTo());
    }
}
