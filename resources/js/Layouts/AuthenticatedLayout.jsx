// Developer 1: shell for every signed-in page. Pass the page title as the header prop:
//   <AuthenticatedLayout header={<PageHeader title="Orders" />}>
import ApplicationLogo from '@/Components/ApplicationLogo';
import Dropdown from '@/Components/Dropdown';
import NavLink from '@/Components/NavLink';
import ResponsiveNavLink from '@/Components/ResponsiveNavLink';
import FlashMessages from '@/Components/UI/FlashMessages';
import InstallAppButton from '@/Components/UI/InstallAppButton';
import OfflineBanner from '@/Components/UI/OfflineBanner';
import RoleSwitcher from '@/Components/UI/RoleSwitcher';
import { menuFor } from '@/lib/navigation';
import { Link, usePage } from '@inertiajs/react';
import { useState } from 'react';

export default function AuthenticatedLayout({ header, children }) {
    const { auth } = usePage().props;
    const user = auth.user;
    const menu = menuFor(auth.active_role?.value);
    const [open, setOpen] = useState(false);

    // Public pages (reviews, traceability) can use this layout too: guests get a slim bar.
    if (!user) {
        return <GuestShell header={header}>{children}</GuestShell>;
    }

    return (
        <div className="min-h-screen bg-gray-100">
            <OfflineBanner />
            <nav className="border-b border-gray-100 bg-white">
                <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div className="flex h-16 justify-between gap-4">
                        <div className="flex min-w-0 items-center gap-6">
                            <Link href={route('dashboard')} className="shrink-0" aria-label="Reloop dashboard">
                                <ApplicationLogo withText />
                            </Link>
                            <div className="hidden h-full gap-5 xl:flex">
                                {menu.map((item) => (
                                    <NavLink key={item.route} href={route(item.route)} active={route().current(item.route)}>
                                        {item.label}
                                    </NavLink>
                                ))}
                            </div>
                        </div>

                        <div className="hidden items-center gap-3 sm:flex">
                            <RoleSwitcher />
                            <Dropdown>
                                <Dropdown.Trigger>
                                    <button type="button" className="inline-flex min-h-10 items-center gap-2 rounded-md px-2 text-sm font-medium text-gray-600 transition hover:text-gray-800 focus:outline-none focus:ring-2 focus:ring-green-600">
                                        <span className="flex h-8 w-8 items-center justify-center rounded-full bg-gray-100 text-xs font-semibold text-gray-700" aria-hidden="true">
                                            {initials(user.name)}
                                        </span>
                                        <span className="max-w-32 truncate">{user.name}</span>
                                        <svg className="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                            <path fillRule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clipRule="evenodd" />
                                        </svg>
                                    </button>
                                </Dropdown.Trigger>
                                <Dropdown.Content>
                                    <div className="border-b border-gray-100 px-4 py-2 text-xs text-gray-500">{user.email}</div>
                                    <Dropdown.Link href={route('profile.edit')}>Profile and roles</Dropdown.Link>
                                    <InstallAppButton className="block w-full px-4 py-2 text-start text-sm leading-5 text-gray-700 hover:bg-gray-100 focus:bg-gray-100 focus:outline-none" />
                                    <Dropdown.Link href={route('logout')} method="post" as="button">Log out</Dropdown.Link>
                                </Dropdown.Content>
                            </Dropdown>
                        </div>

                        <div className="flex items-center sm:hidden">
                            <button
                                type="button"
                                onClick={() => setOpen((v) => !v)}
                                className="inline-flex h-10 w-10 items-center justify-center rounded-md text-gray-500 transition hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-green-600"
                                aria-expanded={open}
                                aria-label="Menu"
                            >
                                <svg className="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                    {open
                                        ? <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M6 18L18 6M6 6l12 12" />
                                        : <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M4 6h16M4 12h16M4 18h16" />}
                                </svg>
                            </button>
                        </div>
                    </div>

                    {/* Tablet: menu on its own row under the logo. */}
                    {menu.length > 0 && (
                        <div className="-mb-px hidden gap-5 overflow-x-auto sm:flex xl:hidden">
                            {menu.map((item) => (
                                <NavLink key={item.route} href={route(item.route)} active={route().current(item.route)} className="h-11 shrink-0">
                                    {item.label}
                                </NavLink>
                            ))}
                        </div>
                    )}
                </div>

                {/* Phone menu */}
                <div className={`${open ? 'block' : 'hidden'} border-t border-gray-100 sm:hidden`}>
                    <div className="px-4 py-3">
                        <RoleSwitcher />
                    </div>
                    <div className="space-y-1 pb-3">
                        {menu.map((item) => (
                            <ResponsiveNavLink key={item.route} href={route(item.route)} active={route().current(item.route)}>
                                {item.label}
                            </ResponsiveNavLink>
                        ))}
                    </div>
                    <div className="border-t border-gray-200 pb-2 pt-4">
                        <div className="px-4">
                            <div className="text-base font-medium text-gray-800">{user.name}</div>
                            <div className="text-sm font-medium text-gray-500">{user.email}</div>
                        </div>
                        <div className="mt-3 space-y-1">
                            <ResponsiveNavLink href={route('profile.edit')}>Profile and roles</ResponsiveNavLink>
                            <InstallAppButton className="flex w-full items-start border-l-4 border-transparent py-2 pe-4 ps-3 text-base font-medium text-green-700 hover:bg-gray-50 focus:outline-none" />
                            <ResponsiveNavLink method="post" href={route('logout')} as="button">Log out</ResponsiveNavLink>
                        </div>
                    </div>
                </div>
            </nav>

            {header && (
                <header className="bg-white shadow-sm">
                    <div className="mx-auto max-w-7xl px-4 py-5 sm:px-6 lg:px-8">{header}</div>
                </header>
            )}

            {auth.active_role?.needs_verification && !auth.active_role.verified && (
                <div className="border-b border-amber-200 bg-amber-50">
                    <p className="mx-auto max-w-7xl px-4 py-2 text-sm text-amber-900 sm:px-6 lg:px-8">
                        Your {auth.active_role.label.toLowerCase()} account isn't verified yet.{' '}
                        <Link href={route('profile.edit')} className="font-medium underline">Send your documents</Link> so others can trust you.
                    </p>
                </div>
            )}

            <FlashMessages />

            <main>{children}</main>
        </div>
    );
}

function initials(name = '') {
    return name.split(/\s+/).filter(Boolean).slice(0, 2).map((p) => p[0].toUpperCase()).join('');
}

function GuestShell({ header, children }) {
    return (
        <div className="min-h-screen bg-gray-100">
            <OfflineBanner />
            <nav className="border-b border-gray-100 bg-white">
                <div className="mx-auto flex h-16 max-w-7xl items-center justify-between gap-3 px-4 sm:px-6 lg:px-8">
                    <Link href={route('home')} className="shrink-0" aria-label="Reloop home">
                        <ApplicationLogo withText />
                    </Link>
                    <div className="flex items-center gap-2">
                        <Link href={route('login')} className="inline-flex min-h-10 items-center rounded-md px-3 text-sm font-medium text-gray-700 hover:text-gray-900">Log in</Link>
                        <Link href={route('register')} className="inline-flex min-h-10 items-center rounded-md bg-green-700 px-3 text-sm font-semibold text-white hover:bg-green-800">Sign up</Link>
                    </div>
                </div>
            </nav>
            {header && (
                <header className="bg-white shadow-sm">
                    <div className="mx-auto max-w-7xl px-4 py-5 sm:px-6 lg:px-8">{header}</div>
                </header>
            )}
            <FlashMessages />
            <main>{children}</main>
        </div>
    );
}
