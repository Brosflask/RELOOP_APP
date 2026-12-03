// Developer 1: shell for every signed-in page. Pass the page title as the header prop:
//   <AuthenticatedLayout header={<PageHeader title="Orders" />}>
import ApplicationLogo from '@/Components/ApplicationLogo';
import Dropdown from '@/Components/Dropdown';
import NavLink from '@/Components/NavLink';
import Avatar from '@/Components/UI/Avatar';
import FlashMessages from '@/Components/UI/FlashMessages';
import Icon from '@/Components/UI/Icon';
import InstallAppButton from '@/Components/UI/InstallAppButton';
import OfflineBanner from '@/Components/UI/OfflineBanner';
import RoleSwitcher from '@/Components/UI/RoleSwitcher';
import { actionsFor, menuFor, roleHomes } from '@/lib/navigation';
import { Link, router, usePage } from '@inertiajs/react';
import { useCallback, useEffect, useState } from 'react';

export default function AuthenticatedLayout({ header, children }) {
    const { auth } = usePage().props;
    const user = auth.user;
    const role = auth.active_role?.value;
    const menu = menuFor(role);
    // Phone only: which bottom sheet is open ('create' for the + button, 'menu').
    const [sheet, setSheet] = useState(null);
    const closeSheet = useCallback(() => setSheet(null), []);

    // Public pages (reviews, traceability) can use this layout too: guests get a slim bar.
    if (!user) {
        return <GuestShell header={header}>{children}</GuestShell>;
    }

    // Long menus (admin) keep their own row even on wide screens, so they never run into the user menu.
    const inlineMenu = menu.length <= 7;

    return (
        <div className="min-h-screen bg-gray-100 pb-24 sm:pb-0">
            <OfflineBanner />
            <nav className="border-b border-gray-100 bg-white">
                <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div className="flex h-16 justify-between gap-3">
                        <div className="flex min-w-0 items-center gap-6">
                            <Link href={route('dashboard')} className="shrink-0" aria-label="Reloop dashboard">
                                <ApplicationLogo withText />
                            </Link>
                            <div className={`hidden h-full gap-5 ${inlineMenu ? 'xl:flex' : ''}`}>
                                {menu.map((item) => (
                                    <NavLink key={item.route} href={route(item.route)} active={route().current(item.route)}>
                                        {item.label}
                                    </NavLink>
                                ))}
                            </div>
                        </div>

                        <div className="hidden shrink-0 items-center gap-3 sm:flex">
                            <RoleSwitcher />
                            <Dropdown>
                                <Dropdown.Trigger>
                                    <button type="button" className="inline-flex min-h-10 items-center gap-2 rounded-md px-2 text-sm font-medium text-gray-600 transition hover:text-gray-800 focus:outline-none focus:ring-2 focus:ring-green-600">
                                        <Avatar name={user.name} src={user.avatar_url} className="h-8 w-8 text-xs" tone="bg-gray-100 text-gray-700" />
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

                        {/* Phone: role chip and messages; everything else is in the bottom tab bar. */}
                        <div className="flex min-w-0 items-center gap-2 sm:hidden">
                            <RoleSwitcher />
                            {role !== 'admin' && route().has('messages.index') && (
                                <Link href={route('messages.index')} aria-label="Messages" className="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-gray-100 text-gray-900">
                                    <Icon name="chat" className="h-5 w-5" />
                                </Link>
                            )}
                        </div>
                    </div>

                    {/* Tablet: menu on its own row under the logo. */}
                    {menu.length > 0 && (
                        <div className={`-mb-px hidden gap-5 overflow-x-auto sm:flex ${inlineMenu ? 'xl:hidden' : ''}`}>
                            {menu.map((item) => (
                                <NavLink key={item.route} href={route(item.route)} active={route().current(item.route)} className="h-11 shrink-0">
                                    {item.label}
                                </NavLink>
                            ))}
                        </div>
                    )}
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

            <BottomTabs role={role} user={user} onOpen={setSheet} active={sheet} />
            {sheet === 'create' && <CreateSheet role={role} onClose={closeSheet} />}
            {sheet === 'menu' && <MenuSheet user={user} menu={menu} onClose={closeSheet} />}
        </div>
    );
}

/** Phone bottom tab bar. Same five places for every role; admin has no + button. */
function BottomTabs({ role, user, onOpen, active }) {
    const tabs = role === 'admin'
        ? [
            { label: 'Home', icon: 'home', route: 'admin.home', current: 'admin.home' },
            { label: 'Users', icon: 'users', route: 'admin.users.index', current: 'admin.users.*' },
            { label: 'Money', icon: 'money', route: 'admin.transactions.index', current: 'admin.transactions.*' },
            { label: 'Menu', icon: 'menu', sheet: 'menu' },
            { label: 'Profile', icon: 'user', route: 'profile.edit', current: 'profile.*' },
        ]
        : [
            { label: 'Home', icon: 'home', route: 'dashboard', current: roleHomes[role] },
            { label: 'Market', icon: 'bag', route: 'marketplace.index', current: 'marketplace.*' },
            { label: 'Create', icon: 'plus', sheet: 'create', big: true },
            { label: 'Menu', icon: 'menu', sheet: 'menu' },
            { label: 'Profile', icon: 'user', route: 'profile.edit', current: 'profile.*' },
        ];

    return (
        <nav aria-label="Main" className="fixed inset-x-0 bottom-0 z-40 border-t border-gray-200 bg-white pb-[env(safe-area-inset-bottom)] sm:hidden">
            <ul className="mx-auto flex h-[68px] max-w-md items-center justify-around px-1">
                {tabs.filter((tabItem) => !tabItem.route || route().has(tabItem.route)).map((tab) => {
                    if (tab.big) {
                        return (
                            <li key={tab.label}>
                                <button type="button" onClick={() => onOpen('create')} aria-label="Create" aria-expanded={active === 'create'}
                                    className="-mt-6 flex h-14 w-14 items-center justify-center rounded-2xl bg-green-700 text-white shadow-lg shadow-green-700/30 transition hover:bg-green-800 focus:outline-none focus:ring-2 focus:ring-green-600 focus:ring-offset-2">
                                    <Icon name="plus" className="h-7 w-7" strokeWidth={2.6} />
                                </button>
                            </li>
                        );
                    }
                    const isCurrent = tab.sheet ? active === tab.sheet : Boolean(tab.current && route().current(tab.current));
                    const cls = `flex min-h-12 min-w-14 flex-col items-center justify-center gap-0.5 rounded-xl text-[11px] font-semibold transition ${isCurrent ? 'text-green-700' : 'text-gray-500 hover:text-gray-800'}`;
                    return (
                        <li key={tab.label}>
                            {tab.sheet ? (
                                <button type="button" onClick={() => onOpen(tab.sheet)} aria-expanded={isCurrent} className={cls}>
                                    <Icon name={tab.icon} />{tab.label}
                                </button>
                            ) : (
                                <Link href={route(tab.route)} aria-current={isCurrent ? 'page' : undefined} className={cls}>
                                    {tab.icon === 'user' && user.avatar_url
                                        ? <img src={user.avatar_url} alt="" className={`h-6 w-6 rounded-full object-cover ${isCurrent ? 'ring-2 ring-green-700' : ''}`} />
                                        : <Icon name={tab.icon} />}
                                    {tab.label}
                                </Link>
                            )}
                        </li>
                    );
                })}
            </ul>
        </nav>
    );
}

/** A panel that slides up from the bottom of the phone screen. */
function Sheet({ title, onClose, children }) {
    useEffect(() => {
        const onKey = (event) => event.key === 'Escape' && onClose();
        window.addEventListener('keydown', onKey);
        const stop = router.on('start', onClose);
        return () => { window.removeEventListener('keydown', onKey); stop(); };
    }, [onClose]);

    return (
        <div className="fixed inset-0 z-50 sm:hidden" role="dialog" aria-modal="true" aria-label={title}>
            <button type="button" aria-label="Close" onClick={onClose} className="absolute inset-0 h-full w-full bg-gray-900/50" />
            <div className="absolute inset-x-0 bottom-0 max-h-[85vh] overflow-y-auto rounded-t-3xl bg-white px-4 pb-[calc(1.5rem+env(safe-area-inset-bottom))] pt-2">
                <span className="mx-auto block h-1.5 w-11 rounded-full bg-gray-300" aria-hidden="true" />
                <div className="mt-3 flex items-center justify-between">
                    <h2 className="text-lg font-extrabold text-gray-900">{title}</h2>
                    <button type="button" onClick={onClose} aria-label="Close" className="flex h-11 w-11 items-center justify-center rounded-full bg-gray-100 text-gray-900">
                        <Icon name="close" className="h-5 w-5" />
                    </button>
                </div>
                <div className="mt-3">{children}</div>
            </div>
        </div>
    );
}

/** The + button: the main things this role creates, plus sharing Reloop. */
function CreateSheet({ role, onClose }) {
    const actions = actionsFor(role);
    const shareText = encodeURIComponent(`Join me on Reloop, where our plastic gets a second life: ${window.location.origin}`);

    return (
        <Sheet title="What would you like to do?" onClose={onClose}>
            <ul className="space-y-2">
                {actions.map((action) => (
                    <li key={action.label}>
                        <Link href={route(action.route, action.params ?? {})} className="flex min-h-16 items-center gap-3 rounded-2xl bg-green-50 px-3 py-2 hover:bg-green-100">
                            <span className="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-green-700 text-white"><Icon name={action.icon} className="h-6 w-6" /></span>
                            <span className="min-w-0">
                                <span className="block text-[15px] font-bold text-gray-900">{action.label}</span>
                                <span className="block text-xs text-gray-600">{action.detail}</span>
                            </span>
                        </Link>
                    </li>
                ))}
                <li>
                    <a href={`https://wa.me/?text=${shareText}`} target="_blank" rel="noopener noreferrer" className="flex min-h-16 items-center gap-3 rounded-2xl bg-gray-50 px-3 py-2 hover:bg-gray-100">
                        <span className="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-gray-800 text-white"><Icon name="share" className="h-6 w-6" /></span>
                        <span className="min-w-0">
                            <span className="block text-[15px] font-bold text-gray-900">Share Reloop</span>
                            <span className="block text-xs text-gray-600">Invite neighbours on WhatsApp</span>
                        </span>
                    </a>
                </li>
            </ul>
        </Sheet>
    );
}

/** Every page for this role, plus account links. */
function MenuSheet({ user, menu, onClose }) {
    const row = 'flex min-h-12 w-full items-center justify-between rounded-xl px-3 text-start text-[15px] font-semibold text-gray-800 hover:bg-gray-50';
    return (
        <Sheet title="Menu" onClose={onClose}>
            <ul className="divide-y divide-gray-100">
                {menu.map((item) => (
                    <li key={item.route}>
                        <Link href={route(item.route)} className={`${row} ${route().current(item.route) ? 'text-green-700' : ''}`}>
                            {item.label}<Icon name="chevron" className="h-5 w-5 text-gray-400" />
                        </Link>
                    </li>
                ))}
            </ul>
            <div className="mt-4 border-t border-gray-200 pt-4">
                <p className="px-3 text-sm font-semibold text-gray-900">{user.name}</p>
                <p className="px-3 text-xs text-gray-500">{user.email}</p>
                <div className="mt-2 space-y-1">
                    <InstallAppButton className={`${row} text-green-700`} />
                    <Link href={route('logout')} method="post" as="button" className={row}>Log out</Link>
                </div>
            </div>
        </Sheet>
    );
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
