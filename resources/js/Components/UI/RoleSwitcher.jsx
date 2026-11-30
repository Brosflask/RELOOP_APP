// Developer 1: shows the active role and lets the user switch to another role they hold.
// Switching only changes the dashboard; the server still checks every page.
import Dropdown from '@/Components/Dropdown';
import { router, usePage } from '@inertiajs/react';

export default function RoleSwitcher({ className = '' }) {
    const { auth } = usePage().props;
    const roles = auth.roles ?? [];
    const active = auth.active_role;

    if (!active) return null;

    if (roles.length < 2) {
        return (
            <span className={`inline-flex items-center rounded-full bg-green-50 px-3 py-1 text-xs font-medium text-green-800 ${className}`}>
                {active.label}
            </span>
        );
    }

    const switchTo = (value) => router.post(route('roles.switch'), { role: value });

    return (
        <div className={className}>
            <Dropdown>
                <Dropdown.Trigger>
                    <button
                        type="button"
                        className="inline-flex min-h-9 items-center gap-1 rounded-full bg-green-50 px-3 py-1 text-xs font-medium text-green-800 ring-1 ring-inset ring-green-200 transition hover:bg-green-100 focus:outline-none focus:ring-2 focus:ring-green-600"
                        aria-label={`Using Reloop as ${active.label}. Switch role`}
                    >
                        <span className="text-green-600">Using as</span> {active.label}
                        <svg className="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fillRule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clipRule="evenodd" />
                        </svg>
                    </button>
                </Dropdown.Trigger>
                <Dropdown.Content align="left" width="48">
                    <p className="px-4 pb-1 pt-2 text-xs font-semibold uppercase tracking-wide text-gray-400">Switch to</p>
                    {roles.map((role) => (
                        <button
                            key={role.value}
                            type="button"
                            onClick={() => switchTo(role.value)}
                            disabled={role.value === active.value}
                            className="flex w-full items-center justify-between px-4 py-2 text-start text-sm text-gray-700 transition hover:bg-gray-100 focus:bg-gray-100 focus:outline-none disabled:cursor-default disabled:font-semibold disabled:text-green-800 disabled:hover:bg-transparent"
                        >
                            {role.label}
                            {role.value === active.value && <span aria-label="current">✓</span>}
                        </button>
                    ))}
                </Dropdown.Content>
            </Dropdown>
        </div>
    );
}
