// Developer 1: the row of story rings at the top of Community. Unseen stories
// get a brand-green ring (the accent); seen ones a quiet grey ring.
import Avatar from '@/Components/UI/Avatar';
import { Link } from '@inertiajs/react';

export default function StoryStrip({ stories, me }) {
    const mine = stories.find((entry) => entry.is_me);
    const others = stories.filter((entry) => !entry.is_me);

    return (
        <nav aria-label="Stories" className="-mx-3 overflow-x-auto px-3 [scrollbar-width:none] sm:mx-0 sm:px-0">
            <ul className="flex gap-3 pb-1">
                <li className="w-[4.5rem] shrink-0">
                    <Link href={mine ? route('stories.show', me.id) : route('stories.create')} className="group flex flex-col items-center gap-1.5">
                        <span className="relative">
                            <Ring state={mine ? (mine.has_unseen ? 'unseen' : 'seen') : 'none'}>
                                <Avatar name={me.name} src={me.avatar_url} className="h-14 w-14 text-sm" tone="bg-gray-200 text-gray-700" />
                            </Ring>
                            {!mine && (
                                <span className="absolute -bottom-0.5 -right-0.5 flex h-6 w-6 items-center justify-center rounded-full bg-green-700 text-base font-bold leading-none text-white ring-2 ring-white">+</span>
                            )}
                        </span>
                        <span className="w-full truncate text-center text-xs text-gray-700">{mine ? 'Your story' : 'Add story'}</span>
                    </Link>
                    {mine && <Link href={route('stories.create')} className="sr-only focus:not-sr-only">Add another story</Link>}
                </li>
                {others.map((entry) => (
                    <li key={entry.author.id} className="w-[4.5rem] shrink-0">
                        <Link href={route('stories.show', entry.author.id)} className="flex flex-col items-center gap-1.5" aria-label={`${entry.author.name}'s story${entry.has_unseen ? ', new' : ''}`}>
                            <Ring state={entry.has_unseen ? 'unseen' : 'seen'}>
                                <Avatar name={entry.author.name} src={entry.author.avatar_url} className="h-14 w-14 text-sm" tone="bg-gray-200 text-gray-700" />
                            </Ring>
                            <span className={`w-full truncate text-center text-xs ${entry.has_unseen ? 'font-semibold text-gray-900' : 'text-gray-500'}`}>{entry.author.name}</span>
                        </Link>
                    </li>
                ))}
            </ul>
        </nav>
    );
}

function Ring({ state, children }) {
    const ring = state === 'unseen' ? 'bg-gradient-to-tr from-green-600 to-emerald-400' : state === 'seen' ? 'bg-gray-300' : 'bg-transparent';
    return (
        <span className={`block rounded-full p-[2.5px] ${ring}`}>
            <span className="block rounded-full bg-white p-[2px]">{children}</span>
        </span>
    );
}
