import { useId } from 'react';
import { Button } from '@/components/ui/button';
import { useQuickLogin } from '@/hooks/use-quick-login';

export default function QuickLogin({
    label = 'Quick login (dev)',
}: {
    label?: string;
}) {
    const { roles, pendingRole, logInAs } = useQuickLogin();
    const labelId = useId();

    if (roles.length === 0) {
        return null;
    }

    return (
        <div
            role="group"
            aria-labelledby={labelId}
            className="grid grid-cols-1 gap-4"
        >
            <div className="flex items-center gap-2 text-xs text-muted-foreground uppercase before:flex-1 before:border-t before:border-border after:flex-1 after:border-t after:border-border">
                <span id={labelId}>{label}</span>
            </div>
            <div className="grid grid-cols-1 gap-2">
                {roles.map((role) => (
                    <Button
                        key={role.name}
                        type="button"
                        variant="outline"
                        size="sm"
                        title={role.name}
                        disabled={pendingRole !== null}
                        aria-busy={pendingRole === role.name}
                        onClick={() => logInAs(role)}
                        data-test={`quick-login-${role.name}`}
                    >
                        <span
                            className={
                                pendingRole === role.name
                                    ? 'animate-pulse truncate'
                                    : 'truncate'
                            }
                        >
                            {role.name}
                        </span>
                    </Button>
                ))}
            </div>
        </div>
    );
}
