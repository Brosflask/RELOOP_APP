// Developer 1: the community feed. Stories at the top, then "Share this?" cards
// for your own activity, a box to write a post, and the feed. Activity only
// appears with its owner's consent (see App\Services\Community\CommunityFeed).
import FeedPost from '@/Components/Community/FeedPost';
import PendingShare from '@/Components/Community/PendingShare';
import PostComposer from '@/Components/Community/PostComposer';
import StoryStrip from '@/Components/Stories/StoryStrip';
import EmptyState from '@/Components/UI/EmptyState';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, usePage } from '@inertiajs/react';

const SHARING_LABELS = {
    ask: 'You choose what to share',
    automatic: 'Your activity is shared automatically',
    never: 'Your activity is never shared',
};

export default function CommunityIndex({ posts, pending = [], stories = [], sharing = 'ask', products = [] }) {
    const me = usePage().props.auth.user;

    return (
        <AuthenticatedLayout>
            <Head title="Community" />
            <div className="mx-auto max-w-xl space-y-4 px-3 py-5 sm:px-4 sm:py-8">
                <div className="flex items-end justify-between gap-3 px-1">
                    <div>
                        <h1 className="text-2xl font-extrabold tracking-tight text-gray-900">Community</h1>
                        <p className="mt-1 text-sm text-gray-500">What people are recycling and making on Reloop.</p>
                    </div>
                    <Link href={`${route('profile.edit')}#community-sharing`} className="shrink-0 text-xs font-semibold text-gray-500 underline-offset-2 hover:text-gray-800 hover:underline">
                        {SHARING_LABELS[sharing]}
                    </Link>
                </div>
                <div className="rounded-2xl bg-white px-3 py-3 shadow-sm">
                    <StoryStrip stories={stories} me={me} />
                </div>
                {pending.map((item) => <PendingShare key={item.key} item={item} />)}
                <PostComposer me={me} products={products} />
                {posts.length === 0 ? (
                    <EmptyState title="Nothing here yet" description="Posts, and pickups, recycling and products people choose to share, will show up here." />
                ) : (
                    posts.map((post) => <FeedPost key={post.key} post={post} />)
                )}
            </div>
        </AuthenticatedLayout>
    );
}
