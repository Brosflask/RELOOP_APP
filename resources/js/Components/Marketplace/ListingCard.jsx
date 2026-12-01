// Developer 3 component, Developer 1 design: photo (tap to see it whole), title and price,
// a category pill, a two-line description, and the seller with a View button.
import Lightbox from '@/Components/UI/Lightbox';
import Money from '@/Components/UI/Money';
import { Link } from '@inertiajs/react';
import { useState } from 'react';

const NEW_DAYS = 14;

export default function ListingCard({ listing, href }) {
    const [zoom, setZoom] = useState(false);
    const target = href ?? route('marketplace.show', listing.id);
    const isNew = listing.published_at && Date.now() - new Date(listing.published_at).getTime() < NEW_DAYS * 86400000;
    const soldOut = listing.status === 'sold_out';

    return (
        <article className="flex min-w-0 flex-col overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-gray-100 transition hover:shadow-md">
            <div className="relative aspect-[4/3] w-full bg-gray-100">
                {listing.image_url ? (
                    <button type="button" onClick={() => setZoom(true)} aria-label={`See the whole photo of ${listing.title}`} className="block h-full w-full cursor-zoom-in">
                        {/* object-top: if the photo is cropped to fit, the bottom goes, never the top. */}
                        <img src={listing.image_url} alt={listing.title} loading="lazy" decoding="async" className="h-full w-full object-cover object-top" />
                    </button>
                ) : (
                    <Link href={target} className="flex h-full items-center justify-center text-sm text-gray-400">No photo yet</Link>
                )}
                {(isNew || soldOut) && (
                    <span className={`pointer-events-none absolute left-2 top-2 rounded-full px-2.5 py-0.5 text-[11px] font-extrabold uppercase tracking-wide text-white ${soldOut ? 'bg-gray-700' : 'bg-green-700'}`}>
                        {soldOut ? 'Sold out' : 'New'}
                    </span>
                )}
            </div>

            <div className="flex flex-1 flex-col gap-2 p-3 sm:p-4">
                <div className="flex flex-col gap-0.5 sm:flex-row sm:items-start sm:justify-between sm:gap-3">
                    <Link href={target} className="line-clamp-2 text-[15px] font-bold leading-snug text-gray-900 hover:text-green-800">{listing.title}</Link>
                    <p className="shrink-0 text-[15px] font-extrabold text-green-700">
                        <Money amount={listing.price} currency={listing.currency} />
                        {listing.unit !== 'piece' && <span className="text-xs font-semibold text-gray-500"> /{listing.unit}</span>}
                    </p>
                </div>

                {listing.subtitle && (
                    <span className="w-fit max-w-full truncate rounded-full bg-green-50 px-2.5 py-0.5 text-[11px] font-bold text-green-800">{listing.subtitle}</span>
                )}

                {listing.summary && <p className="line-clamp-2 text-xs leading-relaxed text-gray-600">{listing.summary}</p>}

                <div className="mt-auto flex items-center justify-between gap-2 pt-1">
                    <span className="min-w-0 truncate text-xs text-gray-500">{listing.seller?.name ?? listing.location}</span>
                    <Link href={target} className="inline-flex min-h-9 shrink-0 items-center rounded-lg bg-green-700 px-3 text-xs font-bold text-white hover:bg-green-800">View</Link>
                </div>
            </div>

            {zoom && <Lightbox images={[{ url: listing.image_url, alt: listing.title }]} onClose={() => setZoom(false)} />}
        </article>
    );
}
