// Developer 4. Admin complaint queue.
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import OrderStatusBadge from '@/Components/Orders/OrderStatusBadge';
import { Head, Link, router } from '@inertiajs/react';

export default function AdminComplaints({ complaints, filters, statuses }) {
    return (
        <AuthenticatedLayout header={<h2 className="text-xl font-semibold text-gray-800">Complaints</h2>}>
            <Head title="Complaints" />
            <div className="mx-auto max-w-6xl space-y-4 px-4 py-6">
                <select value={filters.status ?? ''} onChange={(event) => router.get(route('admin.complaints.index'), event.target.value ? { status: event.target.value } : {})}
                    className="rounded-md border-gray-300 text-sm">
                    <option value="">Open and under review</option>
                    {statuses.map((status) => <option key={status} value={status}>{status.replaceAll('_', ' ')}</option>)}
                </select>
                <ul className="divide-y divide-gray-100 rounded-lg bg-white shadow-sm">
                    {complaints.data.map((complaint) => (
                        <li key={complaint.id}>
                            <Link href={route('admin.complaints.show', complaint.id)} className="flex flex-wrap items-center justify-between gap-3 p-4 hover:bg-gray-50">
                                <div className="min-w-0">
                                    <p className="truncate font-medium text-gray-900">#{complaint.id} {complaint.subject}</p>
                                    <p className="text-sm text-gray-600">{complaint.complainant}{complaint.against ? ` about ${complaint.against}` : ''}{complaint.order ? ` · Order ${complaint.order.code}` : ''}</p>
                                </div>
                                <OrderStatusBadge status={complaint.status} />
                            </Link>
                        </li>
                    ))}
                    {complaints.data.length === 0 && <li className="p-6 text-sm text-gray-500">No complaints here.</li>}
                </ul>
            </div>
        </AuthenticatedLayout>
    );
}
