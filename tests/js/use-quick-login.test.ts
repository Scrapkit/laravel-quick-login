import { act, cleanup, renderHook } from '@testing-library/react';
import { afterEach, beforeEach, expect, it, vi } from 'vitest';
import { useQuickLogin } from '../../resources/stubs/use-quick-login';

type Visit = { onStart: () => void; onFinish: () => void };

const inertia = vi.hoisted(() => ({
    props: {} as Record<string, unknown>,
    post: vi.fn(),
}));

vi.mock('@inertiajs/react', () => ({
    router: { post: inertia.post },
    usePage: () => ({ props: inertia.props }),
}));

const admin = { name: 'admin', url: 'https://app.test/quick-login/admin' };
const editor = { name: 'editor', url: 'https://app.test/quick-login/editor' };

beforeEach(() => {
    inertia.props = { quickLogin: { roles: [admin, editor] } };
    inertia.post.mockReset();
    inertia.post.mockImplementation((_url: string, _data: object, visit: Visit) =>
        visit.onStart(),
    );
});

afterEach(cleanup);

it('offers the shared roles', () => {
    const { result } = renderHook(() => useQuickLogin());

    expect(result.current.roles).toEqual([admin, editor]);
    expect(result.current.pendingRole).toBeNull();
});

it('offers no roles when the package shares none', () => {
    inertia.props = {};

    const { result } = renderHook(() => useQuickLogin());

    expect(result.current.roles).toEqual([]);
});

it('logs in by posting to the URL of the role', () => {
    const { result } = renderHook(() => useQuickLogin());

    act(() => result.current.logInAs(admin));

    expect(inertia.post).toHaveBeenCalledExactlyOnceWith(admin.url, {}, expect.anything());
    expect(result.current.pendingRole).toBe('admin');
});

it('ignores another login while one is running', () => {
    const { result } = renderHook(() => useQuickLogin());

    act(() => result.current.logInAs(admin));
    act(() => result.current.logInAs(editor));

    expect(inertia.post).toHaveBeenCalledTimes(1);
    expect(result.current.pendingRole).toBe('admin');
});

it('accepts a login again once the running one has finished', () => {
    const { result } = renderHook(() => useQuickLogin());

    act(() => result.current.logInAs(admin));
    act(() => (inertia.post.mock.calls[0][2] as Visit).onFinish());

    expect(result.current.pendingRole).toBeNull();

    act(() => result.current.logInAs(editor));

    expect(inertia.post).toHaveBeenCalledTimes(2);
});
