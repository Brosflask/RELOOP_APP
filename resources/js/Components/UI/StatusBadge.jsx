import { labelFromValue } from '@/lib/format';

// One colour meaning across every module. Add new statuses to the right group.
const GROUPS = {
    waiting: ['pending', 'awaiting_payment', 'draft', 'requested', 'scheduled'],
    progress: ['paid', 'in_transit', 'processing', 'countered', 'shipped', 'assigned', 'reserved'],
    good: ['active', 'completed', 'successful', 'received', 'accepted', 'delivered', 'available', 'verified', 'approved'],
    problem: ['failed', 'rejected', 'disputed', 'suspended', 'revoked'],
    ended: ['cancelled', 'closed', 'sold_out', 'expired', 'withdrawn', 'reversed', 'paused', 'depleted'],
};

const STYLES = {
    waiting: 'bg-amber-100 text-amber-800',
    progress: 'bg-sky-100 text-sky-800',
    good: 'bg-green-100 text-green-800',
    problem: 'bg-red-100 text-red-800',
    ended: 'bg-gray-200 text-gray-700',
};

function styleFor(status) {
    const group = Object.keys(GROUPS).find((groupName) => GROUPS[groupName].includes(status));
    return group ? STYLES[group] : 'bg-gray-100 text-gray-700';
}

export default function StatusBadge({ status, label }) {
    return (
        <span className={`inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ${styleFor(status)}`}>
            {label ?? labelFromValue(status)}
        </span>
    );
}
