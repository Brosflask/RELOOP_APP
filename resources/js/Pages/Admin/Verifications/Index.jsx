// Developer 1: the queue of collectors, recyclers and artisans waiting to be checked.
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import Card from '@/Components/UI/Card';
import DateTime from '@/Components/UI/DateTime';
import EmptyState from '@/Components/UI/EmptyState';
import PageHeader from '@/Components/UI/PageHeader';
import Pagination from '@/Components/UI/Pagination';
import SelectInput from '@/Components/UI/SelectInput';
import StatusBadge from '@/Components/UI/StatusBadge';
import { Head, Link, router } from '@inertiajs/react';

export default function AdminVerifications({ verifications, filters, statusOptions, roleOptions, pendingCount }) {
    const apply = (changes) => {
        const params = { ...filters, ...changes };
        Object.keys(params).forEach((k) => params[k] === '' && delete params[k]);
        router.get(route('admin.verifications.index'), params, { preserveState: true, replace: true });
    };

    return (
        <AuthenticatedLayout header={<PageHeader title="Verifications" subtitle={`${pendingCount} waiting for review`} />}>
            <Head title="Verifications" />
            <div className="mx-auto max-w-6xl space-y-4 px-4 py-6">
                <div className="grid gap-3 sm:grid-cols-[14rem_14rem]">
                    <SelectInput value={filters.status} onChange={(e) => apply({ status: e.target.value })} options={statusOptions} aria-label="Status" />
                    <SelectInput value={filters.role} onChange={(e) => apply({ role: e.target.value })} options={roleOptions} placeholder="All roles" aria-label="Role" />
                </div>

                <Card padded={false}>
                    {verifications.data.length === 0 ? (
                        <EmptyState title="Nothing here" description={filters.status === 'pending' ? 'No one is waiting to be checked.' : 'No verifications match.'} />
                    ) : (
                        <ul className="divide-y divide-gray-100">
                            {verifications.data.map((v) => (
                                <li key={v.id}>
                                    <Link href={route('admin.verifications.show', v.id)} className="flex flex-wrap items-center justify-between gap-3 p-4 hover:bg-gray-50">
                                        <div className="min-w-0">
                                            <p className="truncate font-medium text-gray-900">
                                                {v.name}{v.business_name ? ` · ${v.business_name}` : ''}
                                            </p>
                                            <p className="truncate text-sm text-gray-600">{v.role.label} · {v.id_type}{v.location ? ` · ${v.location}` : ''}</p>
                                            <p className="mt-1 text-xs text-gray-500">
                                                Sent <DateTime value={v.submitted_at} withTime />
                                                {v.reviewed_at && <> · reviewed <DateTime value={v.reviewed_at} /></>}
                                            </p>
                                        </div>
                                        <StatusBadge status={v.status} />
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    )}
                </Card>
                <Pagination links={verifications.links} />
            </div>
        </AuthenticatedLayout>
    );
}
