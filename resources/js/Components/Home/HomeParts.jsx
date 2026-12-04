// Developer 1: the building blocks of every role's home page, so all portals look the same.
// A home shows, in this order and nothing more:
//   <Greeting> · one <NextStep> · <Stats> with two numbers · a short <Todo> list · optional extras.
import Avatar from '@/Components/UI/Avatar';
import Icon from '@/Components/UI/Icon';
import { Link, usePage } from '@inertiajs/react';

/** Page wrapper with the same width and spacing on every home. */
export function HomePage({ children }) {
    return <div className="mx-auto max-w-2xl space-y-5 px-4 py-5 sm:py-8">{children}</div>;
}

export function Greeting({ title, subtitle }) {
    const { auth } = usePage().props;
    const first = (auth.user?.name ?? '').split(/\s+/)[0];
    return (
        <div className="flex items-center gap-3">
            <Link href={route('profile.edit')} aria-label="Your profile" className="shrink-0">
                <Avatar name={auth.user?.name} src={auth.user?.avatar_url} className="h-12 w-12 text-base" />
            </Link>
            <div className="min-w-0">
                <h1 className="text-2xl font-extrabold tracking-tight text-gray-900">{title ?? `Hi ${first}`}</h1>
                {subtitle && <p className="mt-0.5 text-sm text-gray-500">{subtitle}</p>}
            </div>
        </div>
    );
}

/**
 * The one thing to do next. `action` and `secondary` are { label, href } or
 * { label, onClick }; add `external: true` for tel: and wa.me links.
 */
export function NextStep({ label, title, detail, action, secondary, children }) {
    return (
        <section className="rounded-2xl bg-green-700 p-5 text-white shadow-sm">
            {label && <p className="text-xs font-bold uppercase tracking-wide text-green-100">{label}</p>}
            <h2 className="mt-1 text-xl font-extrabold leading-snug">{title}</h2>
            {detail && <p className="mt-1 text-sm text-green-50">{detail}</p>}
            {children}
            {(action || secondary) && (
                <div className="mt-4 flex gap-2">
                    {action && <CardButton {...action} className="bg-white font-extrabold text-green-800 hover:bg-green-50" />}
                    {secondary && <CardButton {...secondary} className="bg-white/15 font-bold text-white hover:bg-white/25" />}
                </div>
            )}
        </section>
    );
}

function CardButton({ label, href, onClick, external = false, method, className }) {
    const cls = `flex min-h-12 flex-1 items-center justify-center rounded-xl px-3 text-center text-[15px] transition focus:outline-none focus:ring-2 focus:ring-white ${className}`;
    if (onClick) return <button type="button" onClick={onClick} className={cls}>{label}</button>;
    if (external) return <a href={href} className={cls}>{label}</a>;
    return <Link href={href} method={method} as={method ? 'button' : 'a'} className={cls}>{label}</Link>;
}

/** Overlapping initials for "Yaw Ofori and 2 others". */
export function Faces({ names = [], caption }) {
    if (names.length === 0) return null;
    return (
        <span className="mt-3 flex items-center gap-2 text-sm text-green-50">
            <span className="flex">
                {names.slice(0, 3).map((name, i) => (
                    <span key={name + i} className={`flex h-7 w-7 items-center justify-center rounded-full border-2 border-green-700 bg-green-100 text-[11px] font-extrabold text-green-800 ${i ? '-ml-2' : ''}`}>
                        {initials(name)}
                    </span>
                ))}
            </span>
            {caption}
        </span>
    );
}

/** Two numbers side by side, the number above its label. items: [{ value, label, href? }] */
export function Stats({ items }) {
    return (
        <dl className="grid grid-cols-2 gap-3">
            {items.slice(0, 2).map((item) => {
                const body = (
                    <>
                        <dt className="mt-0.5 text-xs text-gray-500">{item.label}</dt>
                        <dd className="text-2xl font-extrabold text-gray-900">{item.value}</dd>
                    </>
                );
                return item.href ? (
                    <Link key={item.label} href={item.href} className="flex flex-col-reverse rounded-2xl bg-white p-4 shadow-sm hover:ring-1 hover:ring-green-600">{body}</Link>
                ) : (
                    <div key={item.label} className="flex flex-col-reverse rounded-2xl bg-white p-4 shadow-sm">{body}</div>
                );
            })}
        </dl>
    );
}

/**
 * Short list of things waiting for the user. Items with count 0 are hidden,
 * items without a count are plain links. items: [{ label, detail, count?, href }]
 */
export function Todo({ title = 'To do', items, empty = 'Nothing waiting for you. Nice work.' }) {
    const shown = items.filter((item) => item.href && (item.count === undefined || item.count > 0));
    return (
        <section>
            <h2 className="mb-2 text-sm font-bold text-gray-500">{title}</h2>
            {shown.length === 0 ? (
                <p className="rounded-2xl bg-white p-4 text-sm text-gray-500 shadow-sm">{empty}</p>
            ) : (
                <ul className="divide-y divide-gray-100 overflow-hidden rounded-2xl bg-white shadow-sm">
                    {shown.map((item) => (
                        <li key={item.label}>
                            <Link href={item.href} className="flex min-h-[60px] items-center gap-3 px-4 py-2 hover:bg-gray-50">
                                <span className="min-w-0 flex-1">
                                    <span className="block text-[15px] font-bold text-gray-900">{item.label}</span>
                                    {item.detail && <span className="block truncate text-xs text-gray-500">{item.detail}</span>}
                                </span>
                                {item.count !== undefined ? (
                                    <span className={`flex h-7 min-w-7 items-center justify-center rounded-full px-2 text-sm font-extrabold ${item.warn ? 'bg-red-100 text-red-800' : 'bg-green-100 text-green-800'}`}>{item.count}</span>
                                ) : (
                                    <Icon name="chevron" className="h-5 w-5 text-gray-400" />
                                )}
                            </Link>
                        </li>
                    ))}
                </ul>
            )}
        </section>
    );
}

/** A titled section under the to-do list (e.g. "From the community"). */
export function HomeSection({ title, action, children }) {
    return (
        <section>
            <div className="mb-2 flex items-center justify-between">
                <h2 className="text-sm font-bold text-gray-500">{title}</h2>
                {action}
            </div>
            {children}
        </section>
    );
}

/** The newest product from a maker, shown on household and buyer homes. */
export function CommunityProduct({ product }) {
    if (!product) return null;
    return (
        <HomeSection title="From the community" action={<Link href={route('community.index')} className="inline-flex min-h-10 items-center text-sm font-semibold text-green-700">See all</Link>}>
            <Link href={route('trace.journey', product.id)} className="flex items-center gap-3 rounded-2xl bg-white p-3 shadow-sm hover:ring-1 hover:ring-green-600">
                {product.image_url ? (
                    <img src={product.image_url} alt="" loading="lazy" decoding="async" className="h-16 w-16 shrink-0 rounded-xl object-cover" />
                ) : (
                    <span className="flex h-16 w-16 shrink-0 items-center justify-center rounded-xl bg-green-50 text-green-700"><Icon name="bag" className="h-8 w-8" strokeWidth={1.5} /></span>
                )}
                <span className="min-w-0 flex-1 text-sm leading-snug text-gray-700">
                    <strong className="text-gray-900">{product.seller?.name ?? 'A maker'}</strong> made <strong className="text-gray-900">{product.title}</strong> from recycled plastic.
                    <span className="mt-0.5 block font-semibold text-green-700">See its journey</span>
                </span>
            </Link>
        </HomeSection>
    );
}

export function initials(name = '') {
    return name.split(/\s+/).filter(Boolean).slice(0, 2).map((namePart) => namePart[0].toUpperCase()).join('');
}

/** "Yaw Ofori", "Yaw Ofori and Ama", "Yaw Ofori and 2 others" */
export function peopleLine(names = [], total = names.length) {
    if (total === 0 || names.length === 0) return '';
    if (total === 1) return names[0];
    if (total === 2 && names.length > 1) return `${names[0]} and ${names[1]}`;
    return `${names[0]} and ${total - 1} others`;
}

/**
 * Props for <NextStep> from HomeHighlights::inbox(), or null when nothing is unread.
 * Many messages become one card: "3 people asked about your tote bag".
 */
export function inboxStep(inbox) {
    if (!inbox || inbox.count === 0) return null;
    const who = peopleLine(inbox.people, inbox.people_count);
    const title = inbox.people_count > 1
        ? `${inbox.people_count} people ${inbox.same_listing && inbox.listing_title ? `asked about ${inbox.listing_title}` : 'sent you messages'}`
        : `${who} ${inbox.listing_title ? `asked about ${inbox.listing_title}` : 'sent you a message'}`;
    return {
        label: inbox.count === 1 ? 'New message' : `${inbox.count} new messages`,
        title,
        detail: inbox.people_count > 1 ? who : undefined,
        faces: inbox.people,
        action: inbox.conversation_id
            ? { label: 'Reply', href: route('messages.show', inbox.conversation_id) }
            : { label: `See all ${inbox.count}`, href: route('messages.index') },
    };
}

/** <NextStep> for a message summary, with the senders' faces. */
export function InboxStep({ step }) {
    const { faces, ...rest } = step;
    return (
        <NextStep {...rest} detail={undefined}>
            <Faces names={faces} caption={rest.detail} />
        </NextStep>
    );
}
