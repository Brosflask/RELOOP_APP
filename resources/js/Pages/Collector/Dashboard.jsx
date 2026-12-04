// Developer 2. A collector's jobs.
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import Card from '@/Components/UI/Card';
import EmptyState from '@/Components/UI/EmptyState';
import { Greeting, HomePage, NextStep, Stats, Todo } from '@/Components/Home/HomeParts';
import { formatDate } from '@/lib/format';
import Quantity from '@/Components/UI/Quantity';
import SelectInput from '@/Components/UI/SelectInput';
import StatusBadge from '@/Components/UI/StatusBadge';
import MaterialChips from '@/Components/Collection/MaterialChips';
import PickupWhen from '@/Components/Collection/PickupWhen';
import PrimaryButton from '@/Components/PrimaryButton';
import { Head, Link, router } from '@inertiajs/react';

export default function CollectorDashboard({ available, mine, areas, filters, stats }) {
    const filterArea = (area) => router.get(route('collector.dashboard'), area ? { area } : {}, { preserveState: true, preserveScroll: true });

    const next = mine[0];
    const otherJobs = mine.slice(1);
    const when = next ? [next.preferred_date && formatDate(next.preferred_date), next.preferred_time_slot].filter(Boolean).join(', ') : '';

    return (
        <AuthenticatedLayout>
            <Head title="Collector home" />
            <HomePage>
                <Greeting subtitle={mine.length > 0 ? `You have ${mine.length} ${mine.length === 1 ? 'pickup' : 'pickups'} to do.` : 'Pick up plastic near you.'} />

                {next ? (
                    <NextStep
                        label="Next pickup"
                        title={[next.household?.name, next.area].filter(Boolean).join(' · ') || next.reference}
                        detail={[when, next.items.map((item) => item.material_label).join(', ')].filter(Boolean).join(' · ')}
                        action={next.contact_phone ? { label: 'Call', href: `tel:${next.contact_phone}`, external: true } : { label: 'Open', href: route('collections.show', next.id) }}
                        secondary={next.contact_phone ? { label: 'Open', href: route('collections.show', next.id) } : undefined}
                    />
                ) : available.length > 0 ? (
                    <NextStep
                        label="Pickups near you"
                        title={`${available.length} ${available.length === 1 ? 'household is' : 'households are'} waiting`}
                        detail="Take a pickup from the list below."
                        action={{ label: 'See pickups', href: '#waiting', external: true }}
                    />
                ) : (
                    <NextStep
                        label="Next step"
                        title="Collected plastic?"
                        detail="Weigh it and record it so the household can confirm."
                        action={{ label: 'Record a drop-off', href: route('collector.records.create') }}
                    />
                )}

                <Stats items={[
                    { value: <Quantity value={stats.kg_this_month} />, label: 'collected this month' },
                    { value: <Quantity value={stats.unbatched_kg} />, label: 'ready for the recycler', href: route('collector.batches.index') },
                ]} />

                <Todo items={[
                    { label: 'Disputed weights', detail: 'A household disagreed with a weight', count: stats.disputed, warn: true, href: route('collector.records.index') },
                    { label: 'Waiting for households', detail: 'Weights they still need to confirm', count: stats.awaiting_confirmation, href: route('collector.records.index') },
                    { label: 'Take plastic to a recycler', detail: 'Group your records into a batch', count: Number(stats.unbatched_kg) > 0 ? undefined : 0, href: route('collector.batches.index') },
                ]} empty="Nothing waiting. Take a pickup below." />

                {otherJobs.length > 0 && (
                <Card title="Your other pickups" padded={false}>
                    {(
                        <ul className="divide-y divide-gray-100">
                            {otherJobs.map((job) => (
                                <li key={job.id}>
                                    <Link href={route('collections.show', job.id)} className="flex flex-wrap items-start justify-between gap-3 px-4 py-4 hover:bg-gray-50 sm:px-6">
                                        <JobSummary job={job} />
                                        <StatusBadge status={job.status} label={job.status_label} />
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    )}
                </Card>
                )}

                <div id="waiting" className="scroll-mt-4" />
                <Card title="Pickups waiting for a collector" padded={false}
                    actions={areas.length > 0 && (
                        <SelectInput aria-label="Filter by area" className="text-sm" placeholder="All areas" value={filters.area ?? ''}
                            options={areas.map((area) => ({ value: area, label: area }))} onChange={(event) => filterArea(event.target.value)} />
                    )}>
                    {available.length === 0 ? (
                        <div className="p-4 sm:p-6"><EmptyState title="No open pickups" description="New requests from households will show here." /></div>
                    ) : (
                        <ul className="divide-y divide-gray-100">
                            {available.map((job) => (
                                <li key={job.id} className="flex flex-wrap items-start justify-between gap-3 px-4 py-4 sm:px-6">
                                    <JobSummary job={job} />
                                    <div className="flex items-center gap-3">
                                        <Link href={route('collections.show', job.id)} className="text-sm text-gray-600 hover:underline">Details</Link>
                                        <PrimaryButton onClick={() => router.post(route('collector.jobs.accept', job.id))}>Accept</PrimaryButton>
                                    </div>
                                </li>
                            ))}
                        </ul>
                    )}
                </Card>
            </HomePage>
        </AuthenticatedLayout>
    );
}

function JobSummary({ job }) {
    return (
        <div className="min-w-0 space-y-1">
            <p className="font-medium text-gray-900">{job.area ?? 'Area not given'} <span className="text-sm font-normal text-gray-500">· {job.reference}</span></p>
            <p className="text-sm text-gray-600"><PickupWhen date={job.preferred_date} slot={job.preferred_time_slot} /></p>
            <MaterialChips items={job.items} prefix="about " />
        </div>
    );
}
