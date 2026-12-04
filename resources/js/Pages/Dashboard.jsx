// Developer 1: shown only when the user has no role yet, or that role's module isn't installed.
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import EmptyState from '@/Components/UI/EmptyState';
import PageHeader from '@/Components/UI/PageHeader';
import { Head, Link } from '@inertiajs/react';

export default function Dashboard({ activeRole }) {
    return (
        <AuthenticatedLayout header={<PageHeader title="Welcome to Reloop" />}>
            <Head title="Dashboard" />
            <div className="mx-auto max-w-5xl space-y-4 px-4 py-6">
                    {activeRole ? (
                        <EmptyState
                            title={`The ${activeRole.toLowerCase()} dashboard isn't available yet`}
                            description="This part of Reloop is still being built. Try again soon, or switch to another role from the menu."
                        />
                    ) : (
                        <EmptyState
                            title="Choose how you'll use Reloop"
                            description="Add a role to your account to see your dashboard."
                            action={<Link href={route('profile.edit')} className="font-medium text-green-700 hover:text-green-800">Add a role</Link>}
                        />
                    )}
            </div>
        </AuthenticatedLayout>
    );
}
