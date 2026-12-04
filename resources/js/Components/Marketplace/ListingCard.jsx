// Developer 3 component, Developer 1 design. One compact product card.
// Every card has the same structure and height: photo (4:3), category, two-line name,
// price, availability and place, then the seller and a View button.
// Use LISTING_GRID for the grid around it, so cards never grow past four per row.
import Lightbox from '@/Components/UI/Lightbox';
import Money from '@/Components/UI/Money';
import { formatQuantity } from '@/lib/format';
import { Link } from '@inertiajs/react';
import { useState } from 'react';

const NEW_DAYS = 14;

/** 2 per row on phones, 3 on tablets and laptops, at most 4 on wide screens. */
export const LISTING_GRID = 'grid grid-cols-2 gap-3 sm:gap-4 md:grid-cols-3 xl:grid-cols-4';

export default function ListingCard({ listing, href }) {
    const [zoom, setZoom] = useState(false);
    const target = href ?? route('marketplace.show', listing.id);
    const isNew = listing.published_at && Date.now() - new Date(listing.published_at).getTime() < NEW_DAYS * 86400000;
    const soldOut = listing.status === 'sold_out';
    const category = [listing.listing_type_label, listing.subtitle].filter(Boolean).join(' · ');
    const details = [available(listing), listing.location].filter(Boolean).join(' · ');

    return (
        <article className="flex h-full min-w-0 flex-col overflow-hidden rounded-xl border border-gray-100 bg-white shadow-sm transition hover:shadow-md">
            <div className="relative aspect-[4/3] w-full shrink-0 overflow-hidden bg-gray-100">
                {listing.image_url ? (
                    <button type="button" onClick={() => setZoom(true)} aria-label={`See the whole photo of ${listing.title}`} className="block h-full w-full cursor-zoom-in">
                        {/* Fills the frame without stretching; if trimmed, the bottom goes, never the top. */}
                        <img src={listing.image_url} alt={listing.title} loading="lazy" decoding="async" className="h-full w-full object-cover object-top" />
                    </button>
                ) : (
                    <Link href={target} className="flex h-full items-center justify-center text-xs text-gray-400">No photo yet</Link>
                )}
                {(isNew || soldOut) && (
                    <span className={`pointer-events-none absolute left-2 top-2 rounded-full px-2 py-0.5 text-[10px] font-extrabold uppercase tracking-wide text-white ${soldOut ? 'bg-gray-700' : 'bg-green-700'}`}>
                        {soldOut ? 'Sold out' : 'New'}
                    </span>
                )}
            </div>

            <div className="flex flex-1 flex-col p-3">
                <p className="truncate text-[10px] font-bold uppercase tracking-wide text-green-700">{category}</p>
                {/* Two lines kept for every name, so short names don't make shorter cards. */}
                <Link href={target} className="mt-1 line-clamp-2 min-h-[2.5rem] text-sm font-semibold leading-5 text-gray-900 hover:text-green-800" title={listing.title}>
                    {listing.title}
                </Link>
                {/* One line always: pieces are priced per piece ("3 pieces left" below says so); other units show "/ kg". */}
                <p className="mt-1.5 truncate whitespace-nowrap text-base font-extrabold leading-6 text-gray-900">
                    <Money amount={listing.price} currency={listing.currency} />
                    {listing.unit !== 'piece' && <span className="text-xs font-medium text-gray-500"> / {listing.unit}</span>}
                </p>
                <p className="mt-0.5 truncate text-[11px] text-gray-500" title={details}>{details || ' '}</p>

                <div className="mt-auto pt-3">
                <div className="flex items-center justify-between gap-2 border-t border-gray-100 pt-2.5">
                    <span className="min-w-0 truncate text-[11px] font-medium text-gray-600">{listing.seller?.name ?? ''}</span>
                    <Link href={target} className="inline-flex h-8 shrink-0 items-center rounded-lg bg-green-700 px-3 text-xs font-bold text-white transition hover:bg-green-800">
                        View
                    </Link>
                </div>
                </div>
            </div>

            {zoom && <Lightbox images={[{ url: listing.image_url, alt: listing.title }]} onClose={() => setZoom(false)} />}
        </article>
    );
}

/** "10 pieces left", "68 kg available", or "Sold out". */
function available(listing) {
    const qty = Number(listing.available_quantity);
    if (!(qty > 0)) return listing.status === 'sold_out' ? null : 'None left';
    if (listing.unit === 'piece') return `${formatQuantity(listing.available_quantity, '').trim()} ${qty === 1 ? 'piece' : 'pieces'} left`;
    return `${formatQuantity(listing.available_quantity, listing.unit)} available`;
}
