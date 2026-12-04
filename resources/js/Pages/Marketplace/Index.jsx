// Developer 3. Public browse page. Filters live in the URL.
import MarketplaceShell from '@/Components/Marketplace/MarketplaceShell';
import ListingCard, { LISTING_GRID } from '@/Components/Marketplace/ListingCard';
import EmptyState from '@/Components/UI/EmptyState';
import PageHeader from '@/Components/UI/PageHeader';
import Pagination from '@/Components/UI/Pagination';
import SelectInput from '@/Components/UI/SelectInput';
import TextInput from '@/Components/TextInput';
import { Head, router } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';

const SORTS = [
    { value: 'newest', label: 'Newest first' },
    { value: 'price_asc', label: 'Price: low to high' },
    { value: 'price_desc', label: 'Price: high to low' },
];

// Finished products are for everyone. Recycled materials are a separate shelf
// that only artisans and recyclers can open (the server enforces this too).
const SHELVES = [
    { value: 'finished_product', label: 'Products', hint: 'Made by hand from recycled plastic' },
    { value: 'raw_material', label: 'Recycled materials', hint: 'Flakes, pellets and sheets for makers' },
];

export default function MarketplaceIndex({ listings, filters, can_see_materials, material_types, categories }) {
    const onMaterialsShelf = filters.type === 'raw_material';
    const [text, setText] = useState({ q: filters.q ?? '', location: filters.location ?? '', min_price: filters.min_price ?? '', max_price: filters.max_price ?? '' });
    const first = useRef(true);

    const applyFilters = (changes) => {
        const params = { ...filters, ...changes };
        Object.keys(params).forEach((key) => (params[key] === '' || params[key] === null) && delete params[key]);
        delete params.page;
        router.get(route('marketplace.index'), params, { preserveState: true, preserveScroll: true, replace: true });
    };

    useEffect(() => {
        if (first.current) { first.current = false; return; }
        const timer = setTimeout(() => applyFilters(text), 300);
        return () => clearTimeout(timer);
    }, [text.q, text.location, text.min_price, text.max_price]);

    const setField = (field) => (event) => setText((current) => ({ ...current, [field]: event.target.value }));
    const hasFilters = Object.entries(filters).some(([filterName, filterValue]) => !['sort', 'type'].includes(filterName) && filterValue);
    // Phones: only search shows until "Filters" is tapped, so products are on the first screen.
    const [showFilters, setShowFilters] = useState(false);

    return (
        <MarketplaceShell header={<PageHeader title="Marketplace" subtitle={onMaterialsShelf ? "Recycled material from Reloop recyclers, for makers" : "Products made from recycled plastic, traceable to where it was collected"} />}>
            <Head title="Marketplace" />
            <div className="mx-auto max-w-7xl gap-6 px-4 py-6 lg:grid lg:grid-cols-[16rem_1fr]">
                <aside className="mb-4 space-y-4 rounded-2xl bg-white p-4 shadow-sm lg:mb-0 lg:self-start">
                    <div className="flex gap-2">
                        <TextInput type="search" aria-label="Search" placeholder="Search listings" className="block w-full" value={text.q} onChange={setField('q')} />
                        <button type="button" onClick={() => setShowFilters((isShown) => !isShown)} aria-expanded={showFilters}
                            className="inline-flex min-h-11 shrink-0 items-center rounded-md border border-gray-300 px-3 text-sm font-semibold text-gray-700 lg:hidden">
                            Filters{hasFilters ? ' •' : ''}
                        </button>
                    </div>
                    <div className={`${showFilters ? 'block' : 'hidden'} space-y-4 lg:block`}>
                    <div>
                        <p className="mb-1 text-xs font-medium uppercase tracking-wide text-gray-500">Plastic type</p>
                        <SelectInput aria-label="Plastic type" value={filters.material_type ?? ''} placeholder="Any plastic" options={material_types} onChange={(event) => applyFilters({ material_type: event.target.value })} />
                    </div>
                    {!onMaterialsShelf && (
                        <div>
                            <p className="mb-1 text-xs font-medium uppercase tracking-wide text-gray-500">Product category</p>
                            <SelectInput aria-label="Product category" value={filters.category ?? ''} placeholder="Any category" options={categories} onChange={(event) => applyFilters({ category: event.target.value })} />
                        </div>
                    )}
                    <div>
                        <p className="mb-1 text-xs font-medium uppercase tracking-wide text-gray-500">Price per unit (GHS)</p>
                        <div className="flex gap-2">
                            <TextInput type="number" min="0" inputMode="decimal" aria-label="Minimum price" placeholder="Min" className="w-full" value={text.min_price} onChange={setField('min_price')} />
                            <TextInput type="number" min="0" inputMode="decimal" aria-label="Maximum price" placeholder="Max" className="w-full" value={text.max_price} onChange={setField('max_price')} />
                        </div>
                    </div>
                    <div>
                        <p className="mb-1 text-xs font-medium uppercase tracking-wide text-gray-500">Location</p>
                        <TextInput aria-label="Location" placeholder="e.g. Kumasi" className="block w-full" value={text.location} onChange={setField('location')} />
                    </div>
                    {hasFilters && (
                        <button type="button" className="text-sm font-medium text-green-700 hover:underline"
                            onClick={() => { setText({ q: '', location: '', min_price: '', max_price: '' }); router.get(route('marketplace.index', onMaterialsShelf ? { type: 'raw_material' } : {})); }}>
                            Clear filters
                        </button>
                    )}
                    </div>
                </aside>

                <section className="min-w-0 space-y-4">
                    {can_see_materials && (
                        <div role="tablist" aria-label="Marketplace shelves" className="grid grid-cols-2 gap-1 rounded-2xl bg-gray-100 p-1">
                            {SHELVES.map((shelf) => {
                                const active = filters.type === shelf.value;
                                return (
                                    <button key={shelf.value} type="button" role="tab" aria-selected={active}
                                        onClick={() => !active && applyFilters({ type: shelf.value, category: null })}
                                        className={`rounded-xl px-3 py-2 text-left transition ${active ? 'bg-white shadow-sm' : 'hover:bg-white/60'}`}>
                                        <span className={`block text-sm font-bold ${active ? 'text-gray-900' : 'text-gray-600'}`}>{shelf.label}</span>
                                        <span className="block truncate text-xs text-gray-500">{shelf.hint}</span>
                                    </button>
                                );
                            })}
                        </div>
                    )}
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <p className="text-sm text-gray-600">{listings.total} {onMaterialsShelf ? (listings.total === 1 ? 'material' : 'materials') : (listings.total === 1 ? 'product' : 'products')}</p>
                        <SelectInput aria-label="Sort" className="w-48" value={filters.sort ?? 'newest'} options={SORTS} onChange={(event) => applyFilters({ sort: event.target.value })} />
                    </div>
                    {listings.data.length === 0 ? (
                        <EmptyState title={hasFilters ? 'Nothing matches these filters' : 'No listings yet'}
                            description={hasFilters ? 'Try a wider price range or another plastic type.' : (onMaterialsShelf ? 'Recyclers will list their recycled material here.' : 'Artisans will list products made from recycled plastic here.')} />
                    ) : (
                        <div className={LISTING_GRID}>
                            {listings.data.map((listing) => <ListingCard key={listing.id} listing={listing} />)}
                        </div>
                    )}
                    <Pagination links={listings.links} />
                </section>
            </div>
        </MarketplaceShell>
    );
}
