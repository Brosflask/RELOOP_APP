// Developer 1: the community feed. Only real activity: pickups, recycling and new products.
import FeedPost from '@/Components/Community/FeedPost';
import StoryStrip from '@/Components/Stories/StoryStrip';
import EmptyState from '@/Components/UI/EmptyState';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, usePage } from '@inertiajs/react';

export default function CommunityIndex({ posts, stories = [] }) {
    const me = usePage().props.auth.user;
    return (
        <AuthenticatedLayout>
            <Head title="Community" />
            <div className="mx-auto max-w-xl space-y-4 px-3 py-5 sm:px-4 sm:py-8">
                <div className="px-1">
                    <h1 className="text-2xl font-extrabold tracking-tight text-gray-900">Community</h1>
                    <p className="mt-1 text-sm text-gray-500">What people are recycling and making on Reloop.</p>
                </div>
                <div className="rounded-2xl bg-white px-3 py-3 shadow-sm">
                    <StoryStrip stories={stories} me={me} />
                </div>
                {posts.length === 0 ? (
                    <EmptyState title="Nothing here yet" description="Pickups, recycling and new products will show up here." />
                ) : (
                    posts.map((post) => <FeedPost key={post.key} post={post} />)
                )}
            </div>
        </AuthenticatedLayout>
    );
}
