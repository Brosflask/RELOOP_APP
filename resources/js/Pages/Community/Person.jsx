// Developer 1: public page of a maker or recycler. Kept short: who, checked or not, impact, products.
import { initials } from '@/Components/Home/HomeParts';
import ListingCard from '@/Components/Marketplace/ListingCard';
import EmptyState from '@/Components/UI/EmptyState';
import Icon from '@/Components/UI/Icon';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { formatQuantity } from '@/lib/format';
import { Head, Link } from '@inertiajs/react';

export default function Person({ person, stats, badges, listings }) {
    const share = encodeURIComponent(`${person.name} makes things from recycled plastic on Reloop: ${typeof window !== 'undefined' ? window.location.href : ''}`);

    return (
        <AuthenticatedLayout>
            <Head title={person.name} />
            <div className="mx-auto max-w-2xl sm:px-4 sm:py-6">
                <div className="h-28 bg-gradient-to-r from-green-700 via-lime-600 to-yellow-400 sm:rounded-t-2xl" />
                <section className="bg-white px-4 pb-5 shadow-sm sm:rounded-b-2xl">
                    <div className="-mt-10 flex items-end justify-between gap-3">
                        <span className="flex h-20 w-20 items-center justify-center rounded-full border-4 border-white bg-green-700 text-2xl font-extrabold text-white">{initials(person.name)}</span>
                        <a href={`https://wa.me/?text=${share}`} target="_blank" rel="noopener noreferrer" className="mb-1 flex min-h-11 items-center gap-2 rounded-xl border border-gray-300 px-4 text-sm font-bold text-gray-800 hover:bg-gray-50">
                            <Icon name="share" className="h-5 w-5" />Share
                        </a>
                    </div>
                    <h1 className="mt-3 flex items-center gap-1.5 text-2xl font-extrabold tracking-tight text-gray-900">
                        {person.name}
                        {person.verified && (
                            <svg viewBox="0 0 24 24" className="h-5 w-5" role="img" aria-label="ID checked by Reloop">
                                <circle cx="12" cy="12" r="11" className="fill-green-700" />
                                <path d="m7 12.5 3.2 3.2L17 9" fill="none" stroke="#fff" strokeWidth="2.4" strokeLinecap="round" strokeLinejoin="round" />
                            </svg>
                        )}
                    </h1>
                    <p className="text-sm text-gray-500">{[person.role_label, person.place, person.verified ? 'ID checked by Reloop' : null].filter(Boolean).join(' · ')}</p>
                    {person.bio && <p className="mt-3 whitespace-pre-line text-[15px] leading-relaxed text-gray-700">{person.bio}</p>}

                    <dl className="mt-4 grid grid-cols-3 gap-2 text-center">
                        <Stat value={formatQuantity(stats.impact_kg, 'kg')} label={stats.impact_label} />
                        <Stat value={stats.sales} label={stats.sales === 1 ? 'sale' : 'sales'} />
                        <Stat
                            value={stats.rating ? `${stats.rating}★` : '–'}
                            label={stats.reviews > 0 ? `${stats.reviews} ${stats.reviews === 1 ? 'review' : 'reviews'}` : 'no reviews yet'}
                            href={stats.reviews > 0 ? route('users.reviews', person.id) : null}
                        />
                    </dl>

                    <ul className="mt-4 flex flex-wrap gap-2">
                        {badges.map((b) => (
                            <li key={b.key} className={`rounded-full px-3 py-1.5 text-xs font-bold ${b.earned ? 'bg-green-50 text-green-800' : 'bg-gray-100 text-gray-400'}`}>
                                {b.earned ? '✓ ' : ''}{b.label}
                            </li>
                        ))}
                    </ul>
                </section>

                <section className="px-4 py-5 sm:px-0">
                    <h2 className="mb-3 text-sm font-bold text-gray-500">For sale</h2>
                    {listings.length === 0 ? (
                        <EmptyState title="Nothing for sale right now" description="Check back soon." />
                    ) : (
                        <div className="grid grid-cols-2 gap-3 sm:grid-cols-3">
                            {listings.map((l) => <ListingCard key={l.id} listing={l} href={route('marketplace.show', l.id)} />)}
                        </div>
                    )}
                </section>
            </div>
        </AuthenticatedLayout>
    );
}

function Stat({ value, label, href }) {
    const body = (
        <>
            <dt className="text-[11px] text-gray-500">{label}</dt>
            <dd className="text-lg font-extrabold text-green-800">{value}</dd>
        </>
    );
    const cls = 'flex flex-col-reverse rounded-xl bg-green-50 px-2 py-3';
    return href ? <Link href={href} className={`${cls} hover:ring-1 hover:ring-green-600`}>{body}</Link> : <div className={cls}>{body}</div>;
}
