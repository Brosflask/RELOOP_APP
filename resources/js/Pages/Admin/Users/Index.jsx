// Developer 1 (admin user management). Find any account by name, email or phone.
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import PageHeader from '@/Components/UI/PageHeader';
import Card from '@/Components/UI/Card';
import StatusBadge from '@/Components/UI/StatusBadge';
import Pagination from '@/Components/UI/Pagination';
import EmptyState from '@/Components/UI/EmptyState';
import SelectInput from '@/Components/UI/SelectInput';
import TextInput from '@/Components/TextInput';
import PrimaryButton from '@/Components/PrimaryButton';
import DateTime from '@/Components/UI/DateTime';
import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';

export default function AdminUsers({ users, filters, roleOptions, counts }) {
    const [search, setSearch] = useState(filters.search ?? '');

    const apply = (changes) => {
        const params = { ...filters, search, ...changes };
        Object.keys(params).forEach((k) => (params[k] === '' || params[k] === null) && delete params[k]);
        router.get(route('admin.users.index'), params, { preserveState: true, replace: true });
    };

    return (
        <AuthenticatedLayout header={<PageHeader title="Users" subtitle={`${counts.total} accounts · ${counts.suspended} suspended`} />}>
            <Head title="Users" />
            <div className="mx-auto max-w-6xl space-y-4 px-4 py-6">
                <form onSubmit={(e) => { e.preventDefault(); apply({}); }} className="grid gap-3 sm:grid-cols-[1fr_12rem_10rem_auto]">
                    <TextInput value={search} onChange={(e) => setSearch(e.target.value)} placeholder="Name, email or phone" aria-label="Search users" />
                    <SelectInput value={filters.role} onChange={(e) => apply({ role: e.target.value })} options={roleOptions} placeholder="All roles" aria-label="Role" />
                    <SelectInput value={filters.status} onChange={(e) => apply({ status: e.target.value })}
                        options={[{ value: 'active', label: 'Active' }, { value: 'suspended', label: 'Suspended' }]} placeholder="Any status" aria-label="Status" />
                    <PrimaryButton className="justify-center">Search</PrimaryButton>
                </form>

                <Card padded={false}>
                    {users.data.length === 0 ? (
                        <EmptyState title="No accounts match" description="Try a different name, role or status." />
                    ) : (
                        <ul className="divide-y divide-gray-100">
                            {users.data.map((u) => (
                                <li key={u.id}>
                                    <Link href={route('admin.users.show', u.id)} className="flex flex-wrap items-center justify-between gap-3 p-4 hover:bg-gray-50">
                                        <div className="min-w-0">
                                            <p className="truncate font-medium text-gray-900">{u.name}</p>
                                            <p className="truncate text-sm text-gray-600">{u.email}{u.phone ? ` · ${u.phone}` : ''}</p>
                                            <p className="mt-1 text-xs text-gray-500">
                                                {u.roles.length ? u.roles.map((r) => r.label).join(', ') : 'No roles'} · joined <DateTime value={u.created_at} />
                                            </p>
                                        </div>
                                        <StatusBadge status={u.status} />
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    )}
                </Card>
                <Pagination links={users.links} />
            </div>
        </AuthenticatedLayout>
    );
}
