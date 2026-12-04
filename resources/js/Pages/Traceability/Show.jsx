// Developer 2. The journey of recycled plastic, from household pickups to this listing or lot.
// Public for listings, so it never shows household names or addresses (the server leaves them out).
import MarketplaceShell from '@/Components/Marketplace/MarketplaceShell';
import Card from '@/Components/UI/Card';
import DateTime from '@/Components/UI/DateTime';
import EmptyState from '@/Components/UI/EmptyState';
import PageHeader from '@/Components/UI/PageHeader';
import Quantity from '@/Components/UI/Quantity';
import { Head, Link } from '@inertiajs/react';
import { useState } from 'react';

export default function TraceabilityShow({ title, subtitle, back, traces }) {
    const backLink = back && <Link href={route(back.route, back.id)} className="text-sm font-medium text-green-700 hover:underline">{back.label}</Link>;

    return (
        <MarketplaceShell header={<PageHeader title={`Where ${title} came from`} subtitle={subtitle} actions={backLink} />}>
            <Head title={`Traceability · ${title}`} />
            <div className="mx-auto max-w-4xl space-y-8 px-4 py-6">
                {traces.length === 0 ? (
                    <EmptyState title="No history yet" description="This item isn’t linked to recycled material lots yet." />
                ) : traces.map((trace, index) => <Journey key={trace.lot.id ?? index} trace={trace} />)}
            </div>
        </MarketplaceShell>
    );
}

function Journey({ trace }) {
    const { lot, ownership, processing, batches } = trace;
    const collected = batches.reduce((sum, batch) => sum + Number(batch.collections.total_kg), 0);
    const households = batches.reduce((sum, batch) => sum + batch.collections.households, 0);

    return (
        <Card title={`${lot.code} · ${lot.material_label}${lot.form ? ` ${lot.form}` : ''}`}>
            {batches.length > 0 && (
                <p className="mb-6 rounded-md bg-green-50 px-4 py-3 text-sm text-green-900">
                    Made from <strong><Quantity value={collected} /></strong> of plastic collected
                    {households > 0 && <> from <strong>{households}</strong> household{households === 1 ? '' : 's'}</>}
                    {batches.flatMap((batch) => batch.collections.areas).length > 0 && <> in {[...new Set(batches.flatMap((batch) => batch.collections.areas))].join(', ')}</>}.
                </p>
            )}
            <ol className="relative space-y-6 border-l-2 border-green-200 pl-6">
                {batches.map((batch) => <BatchStep key={batch.code} batch={batch} />)}
                {processing && (
                    <Step title={`Processed by ${processing.recycler ?? 'a recycler'}`} at={processing.processed_at}>
                        <span className="capitalize">{processing.process_type}</span>: <Quantity value={processing.input_weight_kg} /> in,{' '}
                        <Quantity value={processing.output_weight_kg} /> out, <Quantity value={processing.loss_weight_kg} /> lost ({processing.reference}).
                    </Step>
                )}
                {ownership.map((lot, index) => (
                    <Step key={lot.id} title={index === 0 ? `Lot ${lot.code} made` : `Bought by ${lot.owner ?? 'a buyer'} as ${lot.code}`} at={lot.created_at}>
                        <Quantity value={lot.quantity} unit={lot.unit} /> of {lot.material_label}{lot.grade ? `, grade ${lot.grade}` : ''}{index === 0 && lot.owner ? `, owned by ${lot.owner}` : ''}.
                    </Step>
                ))}
            </ol>
            {!processing && batches.length === 0 && <p className="mt-4 text-sm text-gray-500">This lot has no recorded collection history.</p>}
        </Card>
    );
}

function BatchStep({ batch }) {
    const [open, setOpen] = useState(false);
    const collections = batch.collections;
    return (
        <>
            <Step title={`Collected: ${collections.count} pickup${collections.count === 1 ? '' : 's'}`} at={collections.first_collected_at}>
                <Quantity value={collections.total_kg} /> of {batch.material_label}
                {collections.areas.length > 0 && <> in {collections.areas.join(', ')}</>}
                {collections.last_collected_at && collections.last_collected_at !== collections.first_collected_at && <> until <DateTime value={collections.last_collected_at} /></>}
                {collections.drop_offs > 0 && <>, including {collections.drop_offs} drop-off{collections.drop_offs === 1 ? '' : 's'}</>}.
                {collections.records.length > 0 && (
                    <button type="button" onClick={() => setOpen(!open)} className="ml-2 text-green-700 hover:underline">{open ? 'Hide' : 'Show'} records</button>
                )}
                {open && (
                    <ul className="mt-2 divide-y divide-gray-100 rounded-md border border-gray-100 text-xs">
                        {collections.records.map((record) => (
                            <li key={record.reference} className="flex justify-between gap-2 px-3 py-1.5">
                                <span>{record.reference} · {record.source}{record.area ? ` · ${record.area}` : ''}</span>
                                <span><Quantity value={record.weight_kg} /> · <DateTime value={record.collected_at} /></span>
                            </li>
                        ))}
                    </ul>
                )}
            </Step>
            <Step title={`Batched as ${batch.code}${batch.collector ? ` by ${batch.collector}` : ''}`} at={batch.dispatched_at}>
                <Quantity value={batch.total_weight_kg} /> sent{batch.recycler ? ` to ${batch.recycler}` : ''}
                {batch.merged_batches.length > 0 && <> (merged from {batch.merged_batches.join(', ')})</>}.
            </Step>
            {batch.received_at && (
                <Step title={`Received by ${batch.recycler ?? 'the recycler'}`} at={batch.received_at}>
                    Weighed <Quantity value={batch.received_weight_kg} /> on arrival.
                </Step>
            )}
        </>
    );
}

function Step({ title, at, children }) {
    return (
        <li>
            <span className="absolute -left-[9px] mt-1.5 h-4 w-4 rounded-full border-2 border-white bg-green-600" aria-hidden="true" />
            <p className="font-medium text-gray-900">{title}</p>
            {at && <p className="text-xs text-gray-500"><DateTime value={at} withTime /></p>}
            <div className="mt-1 text-sm text-gray-700">{children}</div>
        </li>
    );
}
