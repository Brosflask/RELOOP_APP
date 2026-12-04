// Developer 4. The shared audit log: who did what, newest first. Read-only.
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import PageHeader from '@/Components/UI/PageHeader';
import Card from '@/Components/UI/Card';
import Pagination from '@/Components/UI/Pagination';
import EmptyState from '@/Components/UI/EmptyState';
import SelectInput from '@/Components/UI/SelectInput';
import AuditEntry from '@/Components/Admin/AuditEntry';
import { labelFromValue } from '@/lib/format';
import { Head, Link, router } from '@inertiajs/react';

export default function AuditLogIndex({ logs, filters, actionGroups }) {
    const apply = (changes) => {
        const params = { ...filters, ...changes };
        Object.keys(params).forEach((key) => (params[key] === '' || params[key] === null) && delete params[key]);
        router.get(route('admin.audit.index'), params, { preserveState: true, replace: true });
    };

    return (
        <AuthenticatedLayout header={<PageHeader title="Audit log" subtitle="Every important action across Reloop. Entries can't be edited or deleted." />}>
            <Head title="Audit log" />
            <div className="mx-auto max-w-5xl space-y-4 px-4 py-6">
                <div className="flex flex-wrap items-center gap-3">
                    <SelectInput className="sm:w-56" value={filters.action} onChange={(event) => apply({ action: event.target.value })}
                        options={actionGroups.map((group) => ({ value: group, label: labelFromValue(group) }))} placeholder="All actions" aria-label="Action" />
                    {filters.user && (
                        <Link href={route('admin.audit.index', filters.action ? { action: filters.action } : {})} className="text-sm text-green-700 hover:underline">
                            Showing one person only · show everyone
                        </Link>
                    )}
                </div>
                <Card padded={false}>
                    {logs.data.length === 0
                        ? <EmptyState title="Nothing recorded yet" />
                        : <ul className="divide-y divide-gray-100">{logs.data.map((log) => <AuditEntry key={log.id} entry={log} />)}</ul>}
                </Card>
                <Pagination links={logs.links} />
            </div>
        </AuthenticatedLayout>
    );
}
