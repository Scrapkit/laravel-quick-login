/**
 * Published by scrapkit/laravel-quick-login. Avoid editing this file, so that
 * you can publish it again to get fixes. The markup is yours to edit, in
 * `components/quick-login.tsx`.
 */
import { router, usePage } from '@inertiajs/react';
import { useState } from 'react';

export type QuickLoginRole = {
    name: string;
    url: string;
};

type QuickLoginProps = {
    quickLogin?: {
        roles: QuickLoginRole[];
    };
};

export type UseQuickLogin = {
    /** Empty when quick login is disabled or the package is not installed. */
    roles: QuickLoginRole[];
    /** Name of the role being logged in as, or null when no login is running. */
    pendingRole: string | null;
    /** Does nothing while a login is running. */
    logInAs: (role: QuickLoginRole) => void;
};

export function useQuickLogin(): UseQuickLogin {
    const { quickLogin } = usePage<QuickLoginProps>().props;
    const [pendingRole, setPendingRole] = useState<string | null>(null);

    const logInAs = (role: QuickLoginRole) => {
        // A second login could lose the page the user was sent to log in from.
        if (pendingRole !== null) {
            return;
        }

        router.post(
            role.url,
            {},
            {
                onStart: () => setPendingRole(role.name),
                onFinish: () => setPendingRole(null),
            },
        );
    };

    return { roles: quickLogin?.roles ?? [], pendingRole, logInAs };
}
