// Developer 1: author, badge and time over the top of a story, with actions on the right.
import Avatar from '@/Components/UI/Avatar';
import { Link } from '@inertiajs/react';
import { CHROME, storyAge } from './storyStyles';

export default function StoryHeader({ author, createdAt, subtitle, ink = 'light', children }) {
    const chrome = CHROME[ink];
    const name = <span className={`truncate text-sm font-bold ${chrome.text} ${chrome.shadow}`}>{author.name}</span>;

    return (
        <div className="flex items-center gap-3">
            <Avatar name={author.name} src={author.avatar_url} className="h-9 w-9 text-xs ring-2 ring-white/20" tone="bg-[#2A2F34] text-white" />
            <div className="min-w-0 flex-1 leading-tight">
                <p className="flex min-w-0 items-center gap-1.5">
                    {author.public_page ? <Link href={route('people.show', author.id)} className="truncate hover:underline">{name}</Link> : name}
                    {author.badge && <span className={`shrink-0 rounded-full px-1.5 py-0.5 text-[10px] font-semibold uppercase tracking-wide ${chrome.badge}`}>{author.badge}</span>}
                </p>
                <p className={`truncate text-xs ${chrome.muted} ${chrome.shadow}`}>{subtitle ?? storyAge(createdAt)}</p>
            </div>
            <div className={`flex shrink-0 items-center ${chrome.text}`}>{children}</div>
        </div>
    );
}
