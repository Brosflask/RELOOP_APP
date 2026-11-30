// Developer 4. One line of the audit log, used on the audit log and user pages.
import DateTime from '@/Components/UI/DateTime';
import { Link } from '@inertiajs/react';

function describe(metadata) {
    return Object.entries(metadata ?? {})
        .map(([k, v]) => `${k.replaceAll('_', ' ')}: ${typeof v === 'object' && v !== null ? JSON.stringify(v) : v}`)
        .join(' · ');
}

export default function AuditEntry({ entry }) {
    const details = describe(entry.metadata);
    return (
        <li className="space-y-1 p-4">
            <div className="flex flex-wrap items-baseline justify-between gap-2">
                <p className="font-mono text-sm font-medium text-gray-900">{entry.action}</p>
                <DateTime value={entry.created_at} withTime className="text-xs text-gray-500" />
            </div>
            <p className="text-sm text-gray-600">
                {entry.by ? (
                    <Link href={route('admin.users.show', entry.by.id)} className="text-green-700 hover:underline">{entry.by.name}</Link>
                ) : 'System'}
                {entry.subject && (
                    <> on {entry.subject.type === 'User'
                        ? <Link href={route('admin.users.show', entry.subject.id)} className="text-green-700 hover:underline">User #{entry.subject.id}</Link>
                        : `${entry.subject.type}${entry.subject.id ? ` #${entry.subject.id}` : ''}`}</>
                )}
                {entry.ip_address && <span className="text-gray-400"> · {entry.ip_address}</span>}
            </p>
            {details && <p className="break-words text-xs text-gray-500">{details}</p>}
        </li>
    );
}
