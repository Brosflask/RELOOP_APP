// Developer 1: public landing page.
import ApplicationLogo from '@/Components/ApplicationLogo';
import InstallAppButton from '@/Components/UI/InstallAppButton';
import { Head, Link } from '@inertiajs/react';

const steps = [
    { role: 'Households', text: 'Book a pickup for sorted plastic in a few taps.' },
    { role: 'Collectors', text: 'Weigh each collection and group it into batches.' },
    { role: 'Recyclers', text: 'Receive batches, process them into material lots.' },
    { role: 'Artisans', text: 'Turn recycled lots into products people want.' },
    { role: 'Buyers', text: 'Buy material or products and pay with MTN MoMo.' },
];

const promises = [
    { title: 'Traced from pickup to product', text: 'Every lot links back to the batches and collections it came from, so buyers can see where their material started.' },
    { title: 'One account, many roles', text: 'Be a household and a buyer, or a recycler and a seller. Switch dashboards without signing out.' },
    { title: 'Payments you can trust', text: 'MoMo payments are confirmed with MTN before an order counts as paid. Nothing is marked paid on a button click.' },
];

export default function Welcome({ auth, canLogin, canRegister }) {
    return (
        <>
            <Head title="Turn plastic waste into value" />
            <div className="min-h-screen bg-white text-gray-700">
                <header className="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-5 sm:px-6 lg:px-8">
                    <ApplicationLogo withText />
                    <nav className="flex items-center gap-2 text-sm font-medium">
                        <Link href={route('marketplace.index')} className="hidden rounded-md px-3 py-2 text-gray-600 hover:text-gray-900 sm:inline-flex">Marketplace</Link>
                        {auth.user ? (
                            <Link href={route('dashboard')} className="rounded-md bg-green-700 px-4 py-2 text-white hover:bg-green-800">Go to dashboard</Link>
                        ) : (
                            <>
                                {canLogin && <Link href={route('login')} className="rounded-md px-3 py-2 text-gray-600 hover:text-gray-900">Log in</Link>}
                                {canRegister && <Link href={route('register')} className="rounded-md bg-green-700 px-4 py-2 text-white hover:bg-green-800">Join Reloop</Link>}
                            </>
                        )}
                    </nav>
                </header>

                <section className="relative overflow-hidden">
                    <div aria-hidden="true" className="absolute inset-x-0 top-0 -z-10 h-[32rem] bg-gradient-to-b from-green-50 to-white" />
                    <div className="mx-auto grid max-w-7xl items-center gap-10 px-4 pb-16 pt-10 sm:px-6 lg:grid-cols-2 lg:px-8 lg:pt-16">
                        <div>
                            <p className="inline-flex rounded-full bg-green-100 px-3 py-1 text-xs font-semibold uppercase tracking-wide text-green-800">Plastic recycling, connected</p>
                            <h1 className="mt-4 text-4xl font-bold leading-tight tracking-tight text-gray-900 sm:text-5xl">
                                Turn plastic waste into <span className="text-green-700">value</span>.
                            </h1>
                            <p className="mt-5 max-w-xl text-lg text-gray-600">
                                Reloop connects the people who throw plastic away with the people who collect it, recycle it, make with it and buy it. In one place, with every kilo accounted for.
                            </p>
                            <div className="mt-8 flex flex-wrap gap-3">
                                <Link href={auth.user ? route('dashboard') : route('register')} className="inline-flex min-h-11 items-center rounded-md bg-green-700 px-5 text-sm font-semibold text-white shadow-sm hover:bg-green-800">
                                    {auth.user ? 'Open my dashboard' : 'Create a free account'}
                                </Link>
                                <Link href={route('marketplace.index')} className="inline-flex min-h-11 items-center rounded-md bg-white px-5 text-sm font-semibold text-gray-800 shadow-sm ring-1 ring-inset ring-gray-300 hover:bg-gray-50">
                                    Browse the marketplace
                                </Link>
                            </div>
                            <InstallAppButton className="mt-4 inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-green-700 hover:text-green-800" />
                        </div>

                        <ol className="relative space-y-3" aria-label="How material moves through Reloop">
                            {steps.map((step, i) => (
                                <li key={step.role} className="flex items-start gap-4 rounded-lg bg-white p-4 shadow-sm ring-1 ring-gray-100">
                                    <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-green-700 text-sm font-bold text-white">{i + 1}</span>
                                    <div>
                                        <p className="font-semibold text-gray-900">{step.role}</p>
                                        <p className="text-sm text-gray-600">{step.text}</p>
                                    </div>
                                </li>
                            ))}
                        </ol>
                    </div>
                </section>

                <section className="bg-gray-50 py-16">
                    <div className="mx-auto grid max-w-7xl gap-6 px-4 sm:px-6 md:grid-cols-3 lg:px-8">
                        {promises.map((promise) => (
                            <div key={promise.title} className="rounded-lg bg-white p-6 shadow-sm">
                                <div className="h-1 w-10 rounded-full bg-green-600" aria-hidden="true" />
                                <h2 className="mt-4 text-lg font-semibold text-gray-900">{promise.title}</h2>
                                <p className="mt-2 text-sm text-gray-600">{promise.text}</p>
                            </div>
                        ))}
                    </div>
                </section>

                <footer className="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-3 px-4 py-8 text-sm text-gray-500 sm:px-6 lg:px-8">
                    <span>© {new Date().getFullYear()} Reloop</span>
                    <span>Prices in GHS · Payments with MTN Mobile Money</span>
                </footer>
            </div>
        </>
    );
}
