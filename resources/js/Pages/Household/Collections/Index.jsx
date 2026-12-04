// Developer 2. A household's pickup requests.
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import EmptyState from '@/Components/UI/EmptyState';
import Pagination from '@/Components/UI/Pagination';
import Quantity from '@/Components/UI/Quantity';
import StatusBadge from '@/Components/UI/StatusBadge';
import MaterialChips from '@/Components/Collection/MaterialChips';
import PickupWhen from '@/Components/Collection/PickupWhen';
import { CommunityProduct, Greeting, HomePage, HomeSection, NextStep, Stats } from '@/Components/Home/HomeParts';
import { formatQuantity } from '@/lib/format';
import { Head, Link } from '@inertiajs/react';

// Also the household's home page (Developer 1 design: one next step, two numbers, then the list).
export default function HouseholdCollectionsIndex({ requests, open_count, kg_collected, to_confirm, community_product }) {
    const newRequest = (
        <Link href={route('household.collections.create')} className="rounded-md bg-green-700 px-4 py-2 text-sm font-semibold text-white hover:bg-green-800">
            Request a pickup
        </Link>
    );
    const confirm = to_confirm?.first;

    return (
        <AuthenticatedLayout>
            <Head title="My pickups" />
            <HomePage>
                <Greeting subtitle={Number(kg_collected) > 0 ? `You have recycled ${formatQuantity(kg_collected, 'kg')} so far.` : 'Every bottle you recycle gets a second life.'} />

                {confirm ? (
                    <NextStep
                        label={to_confirm.count > 1 ? `${to_confirm.count} weights to check` : 'Please check'}
                        title={`${confirm.collector ?? 'Your collector'} weighed ${formatQuantity(confirm.weight_kg, 'kg')} of ${confirm.material}`}
                        detail="Is that right? Confirm it so it counts towards your total."
                        action={{ label: 'Check it', href: route('collections.show', confirm.request_id) }}
                    />
                ) : (
                    <NextStep
                        label="Next step"
                        title="Got plastic at home?"
                        detail="A collector comes to your door to pick it up."
                        action={{ label: 'Request a pickup', href: route('household.collections.create') }}
                    />
                )}

                <Stats items={[
                    { value: <Quantity value={kg_collected} />, label: 'recycled by you' },
                    { value: open_count, label: open_count === 1 ? 'pickup on the way' : 'pickups on the way' },
                ]} />

                <HomeSection title="Your pickups">

                {requests.data.length === 0 ? (
                    <EmptyState title="No pickups yet" description="Tell us which plastics you have and when to come, and a nearby collector will pick them up." action={newRequest} />
                ) : (
                    <ul className="divide-y divide-gray-100 overflow-hidden rounded-2xl bg-white shadow-sm">
                        {requests.data.map((collectionRequest) => (
                            <li key={collectionRequest.id}>
                                <Link href={route('collections.show', collectionRequest.id)} className="flex flex-wrap items-start justify-between gap-3 px-4 py-4 hover:bg-gray-50 sm:px-6">
                                    <div className="min-w-0 space-y-1">
                                        <p className="font-medium text-green-700">{collectionRequest.reference}</p>
                                        <p className="truncate text-sm text-gray-600">{collectionRequest.pickup_address}</p>
                                        <MaterialChips items={collectionRequest.items} />
                                    </div>
                                    <div className="space-y-1 text-right text-sm">
                                        <StatusBadge status={collectionRequest.status} label={collectionRequest.status_label} />
                                        <p className="text-gray-500"><PickupWhen date={collectionRequest.preferred_date} slot={collectionRequest.preferred_time_slot} /></p>
                                        {collectionRequest.collector && <p className="text-gray-500">Collector: {collectionRequest.collector.name}</p>}
                                    </div>
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}
                <Pagination links={requests.links} />
                </HomeSection>

                <CommunityProduct product={community_product} />
            </HomePage>
        </AuthenticatedLayout>
    );
}
