// Developer 1: a tagged product on a story. A white card so it reads on any
// photo or colour; tapping it opens the product (not the next story).
import Money from '@/Components/UI/Money';
import { Link } from '@inertiajs/react';

export default function ProductSticker({ listing, interactive = true }) {
    const body = (
        <>
            {listing.image_url
                ? <img src={listing.image_url} alt="" className="h-12 w-12 shrink-0 rounded-xl object-cover" />
                : <span className="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-[#EFE6D8] text-lg" aria-hidden="true">♻️</span>}
            <span className="min-w-0 flex-1 text-left">
                <span className="block truncate text-sm font-bold text-gray-900">{listing.title}</span>
                <span className="block text-xs text-gray-600"><Money amount={listing.price} currency={listing.currency ?? 'GHS'} /></span>
            </span>
            <span className="shrink-0 rounded-full bg-green-700 px-3 py-1.5 text-xs font-bold text-white">View</span>
        </>
    );
    const className = 'flex w-full max-w-[18rem] items-center gap-3 rounded-2xl bg-white/95 p-2 pr-3 shadow-lg ring-1 ring-black/5 backdrop-blur';

    if (!interactive) return <div className={className}>{body}</div>;

    return (
        <Link href={route('marketplace.show', listing.id)} onClick={(event) => event.stopPropagation()} onPointerDown={(event) => event.stopPropagation()} className={className}>
            {body}
        </Link>
    );
}
