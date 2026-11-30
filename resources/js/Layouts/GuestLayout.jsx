// Developer 1: login, sign-up and password pages. Split screen on desktop, single column on phones.
import ApplicationLogo from '@/Components/ApplicationLogo';
import OfflineBanner from '@/Components/UI/OfflineBanner';
import { Link } from '@inertiajs/react';

export default function GuestLayout({ children, wide = false }) {
    return (
        <div className="flex min-h-screen bg-gray-100">
            <div className="fixed inset-x-0 top-0 z-50"><OfflineBanner /></div>
            <aside className="relative hidden w-2/5 flex-col justify-between overflow-hidden bg-green-800 p-10 text-white lg:flex">
                <div aria-hidden="true" className="absolute -right-24 -top-24 h-80 w-80 rounded-full bg-green-700/60" />
                <div aria-hidden="true" className="absolute -bottom-32 -left-20 h-96 w-96 rounded-full bg-green-900/50" />
                <Link href="/" className="relative z-10 inline-flex items-center gap-2 text-xl font-bold">
                    <ApplicationLogo /> Reloop
                </Link>
                <div className="relative z-10 max-w-sm">
                    <p className="text-3xl font-semibold leading-tight">Every bottle you hand in becomes something new.</p>
                    <p className="mt-4 text-green-100">
                        Households, collectors, recyclers, artisans and buyers on one platform, with every kilo traced from pickup to product.
                    </p>
                </div>
                <p className="relative z-10 text-sm text-green-200">Made in Ghana · Payments with MTN MoMo</p>
            </aside>

            <div className="flex flex-1 flex-col items-center justify-center px-4 py-10 sm:px-6">
                <Link href="/" className="mb-6 lg:hidden" aria-label="Reloop home">
                    <ApplicationLogo withText />
                </Link>
                <div className={`w-full ${wide ? 'max-w-xl' : 'max-w-md'} rounded-lg bg-white px-6 py-8 shadow-sm sm:px-8`}>
                    {children}
                </div>
            </div>
        </div>
    );
}
