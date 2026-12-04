// Developer 1: "Share this?" card. The person's own activity waits here, seen
// only by them, until they tap Share (it goes to the feed) or Keep private.
import FeedPost from '@/Components/Community/FeedPost';
import { router } from '@inertiajs/react';
import { useState } from 'react';

export default function PendingShare({ item }) {
    const [busy, setBusy] = useState(false);
    const decide = (share) => router.post(route('community.activity.decide'), { type: item.type, id: item.id, share }, {
        preserveScroll: true, onStart: () => setBusy(true), onFinish: () => setBusy(false),
    });

    return (
        <section className="overflow-hidden rounded-2xl border border-dashed border-gray-300 bg-gray-50">
            <div className="flex items-center gap-2 px-4 pt-3 text-sm text-gray-600">
                <svg viewBox="0 0 24 24" className="h-4 w-4 shrink-0" fill="none" stroke="currentColor" strokeWidth="2" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2" /><path d="M8 11V7a4 4 0 0 1 8 0v4" /></svg>
                <span><strong className="text-gray-900">Only you can see this.</strong> Share it with the community?</span>
            </div>
            <div className="p-3">
                <FeedPost post={item} preview />
            </div>
            <div className="flex gap-2 px-3 pb-3">
                <button type="button" disabled={busy} onClick={() => decide(false)} className="flex min-h-11 flex-1 items-center justify-center rounded-xl border border-gray-300 bg-white text-sm font-bold text-gray-700 hover:bg-gray-50">Keep private</button>
                <button type="button" disabled={busy} onClick={() => decide(true)} className="flex min-h-11 flex-1 items-center justify-center rounded-xl bg-green-700 text-sm font-bold text-white hover:bg-green-800">Share</button>
            </div>
        </section>
    );
}
