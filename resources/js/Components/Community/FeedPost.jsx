// Developer 1: one post in the community feed. Posts come from App\Services\Community\CommunityFeed.
// Activity posts (pickup, recycling, product) only appear with their owner's consent;
// "post" is something a person wrote. `preview` hides cheers (used on "Share this?" cards).
import Icon from '@/Components/UI/Icon';
import Money from '@/Components/UI/Money';
import Avatar from '@/Components/UI/Avatar';
import { formatQuantity } from '@/lib/format';
import { Link, router } from '@inertiajs/react';
import ProductSticker from '@/Components/Stories/ProductSticker';
import { useState } from 'react';

export default function FeedPost({ post, preview = false }) {
    const actor = post.actor ?? {};
    const name = actor.user_id ? (
        <Link href={route('people.show', actor.user_id)} className="hover:underline">{actor.name}</Link>
    ) : actor.name;

    return (
        <article className="overflow-hidden rounded-2xl bg-white shadow-sm">
            <header className="flex items-center gap-3 px-4 pt-4">
                <Avatar name={actor.name ?? '?'} src={actor.avatar_url} className="h-10 w-10 text-sm" tone={post.type === 'pickup' ? 'bg-amber-100 text-amber-800' : 'bg-green-700 text-white'} />
                <div className="min-w-0 flex-1">
                    <p className="truncate text-[15px] font-bold text-gray-900">{name}</p>
                    <p className="truncate text-xs text-gray-500">{[typeLabel(post.type), actor.subtitle, timeAgo(post.at)].filter(Boolean).join(' · ')}</p>
                </div>
                {!preview && (post.is_mine || post.can_remove) && <OwnerMenu post={post} />}
            </header>
            <Body post={post} />
            {preview ? <div className="h-4" /> : <Actions post={post} />}
        </article>
    );
}

function Body({ post }) {
    if (post.type === 'pickup') {
        return (
            <div className="px-4 pt-3">
                <p className="text-[15px] leading-relaxed text-gray-800">
                    Recycled <strong>{formatQuantity(post.weight_kg, 'kg')}</strong> of plastic{post.collector ? <> with <strong>{post.collector}</strong></> : null}.
                </p>
                <div className="mt-2 flex flex-wrap gap-1.5">
                    {post.materials.map((material) => (
                        <span key={material.label} className="rounded-full bg-green-50 px-2.5 py-1 text-xs font-semibold text-green-800">{material.label} · {formatQuantity(material.weight_kg, 'kg')}</span>
                    ))}
                </div>
            </div>
        );
    }

    if (post.type === 'post') {
        return (
            <div className="pt-3">
                {post.body && <p className="whitespace-pre-line break-words px-4 text-[15px] leading-relaxed text-gray-800">{post.body}</p>}
                {post.image_url && <img src={post.image_url} alt="" loading="lazy" decoding="async" className="mt-3 max-h-[32rem] w-full bg-gray-100 object-cover" />}
                {post.listing && <div className="px-4 pt-3"><ProductSticker listing={post.listing} /></div>}
            </div>
        );
    }

    if (post.type === 'recycling') {
        return (
            <div className="px-4 pt-3">
                <p className="text-[15px] leading-relaxed text-gray-800">
                    Turned <strong>{formatQuantity(post.input_kg, 'kg')}</strong> of collected plastic into <strong>{formatQuantity(post.output_kg, 'kg')}</strong> of clean material{post.process_type ? ` (${post.process_type.toLowerCase()})` : ''}.
                </p>
            </div>
        );
    }

    const listing = post.listing;
    return (
        <div className="pt-3">
            <Link href={route('marketplace.show', listing.id)} className="block">
                {listing.image_url ? (
                    <img src={listing.image_url} alt={listing.title} loading="lazy" decoding="async" className="aspect-[4/3] w-full bg-green-50 object-cover" />
                ) : (
                    <span className="flex aspect-[2/1] w-full items-center justify-center bg-green-50 text-green-700"><Icon name="bag" className="h-14 w-14" strokeWidth={1.3} /></span>
                )}
            </Link>
            <div className="flex items-center justify-between gap-3 px-4 pt-3">
                <p className="min-w-0 text-[15px] text-gray-800">New: <strong>{listing.title}</strong></p>
                <p className="shrink-0 font-extrabold text-gray-900"><Money amount={listing.price} currency={listing.currency} /></p>
            </div>
            <div className="flex gap-2 px-4 pt-3">
                <Link href={route('trace.journey', listing.id)} className="flex min-h-11 flex-1 items-center justify-center rounded-xl bg-green-50 text-sm font-bold text-green-800 hover:bg-green-100">See its journey</Link>
                <Link href={route('marketplace.show', listing.id)} className="flex min-h-11 flex-1 items-center justify-center rounded-xl bg-green-700 text-sm font-bold text-white hover:bg-green-800">View</Link>
            </div>
        </div>
    );
}

/** The author can delete their post or take their activity back; admins can remove posts. */
function OwnerMenu({ post }) {
    const [open, setOpen] = useState(false);
    const isActivity = post.type !== 'post';
    const act = () => {
        setOpen(false);
        if (isActivity) {
            router.post(route('community.activity.decide'), { type: post.type, id: post.id, share: false }, { preserveScroll: true });
        } else {
            router.delete(route('community.posts.destroy', post.id), { preserveScroll: true });
        }
    };
    const label = isActivity ? 'Remove from Community' : post.is_mine ? 'Delete post' : 'Remove post';

    return (
        <div className="relative shrink-0">
            <button type="button" onClick={() => setOpen(!open)} aria-expanded={open} aria-label="Post options" className="flex h-10 w-10 items-center justify-center rounded-full text-gray-500 hover:bg-gray-100">
                <svg viewBox="0 0 24 24" className="h-5 w-5" fill="currentColor" aria-hidden="true"><circle cx="5" cy="12" r="1.8" /><circle cx="12" cy="12" r="1.8" /><circle cx="19" cy="12" r="1.8" /></svg>
            </button>
            {open && (
                <div className="absolute right-0 z-10 mt-1 w-60 rounded-xl bg-white p-1 text-sm shadow-lg ring-1 ring-black/5">
                    <button type="button" onClick={act} className="block w-full rounded-lg px-3 py-2.5 text-left font-semibold text-red-700 hover:bg-red-50">{label}</button>
                    {isActivity && <p className="px-3 pb-2 text-xs text-gray-500">Only you will see it. Change what is shared automatically in your profile.</p>}
                </div>
            )}
        </div>
    );
}

function Actions({ post }) {
    // Optimistic: the heart fills at once; the server stays the source of truth.
    const [state, setState] = useState({ cheered: post.cheered, cheers: post.cheers });
    const toggle = () => {
        setState((previous) => ({ cheered: !previous.cheered, cheers: previous.cheers + (previous.cheered ? -1 : 1) }));
        router.post(route('community.cheer'), { type: post.type, id: post.id }, {
            preserveScroll: true,
            preserveState: true,
            onError: () => setState({ cheered: post.cheered, cheers: post.cheers }),
        });
    };
    const share = encodeURIComponent(`${shareText(post)} ${shareUrl(post)}`);

    return (
        <footer className="mt-2 flex items-center justify-between border-t border-gray-100 px-2">
            <button type="button" onClick={toggle} aria-pressed={state.cheered}
                className={`flex min-h-11 items-center gap-1.5 rounded-xl px-3 text-sm font-bold ${state.cheered ? 'text-green-700' : 'text-gray-600 hover:text-gray-900'}`}>
                <svg viewBox="0 0 24 24" className="h-5 w-5" fill={state.cheered ? 'currentColor' : 'none'} stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
                    <path d="M19 14c1.5-1.5 3-3.2 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.8 0-3 .5-4.5 2-1.5-1.5-2.7-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4 3 5.5l7 7z" />
                </svg>
                {state.cheers > 0 ? `${state.cheers} ${state.cheers === 1 ? 'cheer' : 'cheers'}` : 'Cheer'}
            </button>
            <a href={`https://wa.me/?text=${share}`} target="_blank" rel="noopener noreferrer" className="flex min-h-11 items-center gap-1.5 rounded-xl px-3 text-sm font-bold text-green-700 hover:text-green-800">
                <Icon name="share" className="h-5 w-5" />Share
            </a>
        </footer>
    );
}

function typeLabel(type) {
    return { pickup: 'Household', recycling: 'Recycler', product: 'New product', post: null }[type];
}

function shareText(post) {
    if (post.type === 'pickup') return `${post.actor.name} recycled ${formatQuantity(post.weight_kg, 'kg')} of plastic on Reloop!`;
    if (post.type === 'recycling') return `${post.actor.name} turned ${formatQuantity(post.input_kg, 'kg')} of plastic into new material on Reloop.`;
    if (post.type === 'post') return `${post.actor.name} on Reloop: "${(post.body ?? 'a new photo').slice(0, 120)}"`;
    return `${post.listing.title} by ${post.actor.name}, made from recycled plastic. See its journey:`;
}

function shareUrl(post) {
    return post.type === 'product' ? route('trace.journey', post.listing.id) : window.location.origin;
}

/** "just now", "5 min", "3 h", "2 d", then the date. */
export function timeAgo(iso) {
    if (!iso) return '';
    const seconds = Math.max(0, (Date.now() - new Date(iso).getTime()) / 1000);
    if (seconds < 60) return 'just now';
    if (seconds < 3600) return `${Math.floor(seconds / 60)} min`;
    if (seconds < 86400) return `${Math.floor(seconds / 3600)} h`;
    if (seconds < 7 * 86400) return `${Math.floor(seconds / 86400)} d`;
    return new Date(iso).toLocaleDateString('en-GB', { day: 'numeric', month: 'short' });
}
