// Developer 3. Recyclers list raw material (from a lot or their own stock); artisans list products, optionally linked to lots they own.
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import Card from '@/Components/UI/Card';
import FormField from '@/Components/UI/FormField';
import PageHeader from '@/Components/UI/PageHeader';
import SelectInput from '@/Components/UI/SelectInput';
import { BasicFields, MaterialsPicker, ProductFields } from '@/Components/Marketplace/ListingFields';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import TextInput from '@/Components/TextInput';
import InputError from '@/Components/InputError';
import { Head, Link, useForm } from '@inertiajs/react';

export default function ListingsCreate({ type, lots, selected_lot_id, categories, conditions, material_types = [], forms = [] }) {
    const raw = type === 'raw_material';
    const form = useForm(raw
        ? { source: lots.length ? 'lot' : 'own', material_lot_id: selected_lot_id ?? lots[0]?.id ?? '',
            own_material_type: '', own_form: '', own_quantity: '', own_source_note: '', title: '', description: '', price: '', location: '', minimum_order_quantity: '', images: [], publish: false }
        : { title: '', description: '', price: '', location: '', product_category: '', product_condition: 'new', production_quantity: '1',
            materials: [{ material_lot_id: lots[0]?.id ?? '', quantity_used: '' }], images: [], publish: false });
    const own = raw && form.data.source === 'own';
    const lot = raw && !own ? lots.find((lot) => String(lot.id) === String(form.data.material_lot_id)) : null;

    const submit = (publish) => {
        form.transform((formData) => ({ ...formData, publish }));
        form.post(route(raw ? 'listings.store-raw-material' : 'listings.store-product'));
    };
    const title = raw ? 'List raw material' : 'List a product';

    return (
        <AuthenticatedLayout header={<PageHeader title={title} />}>
            <Head title={title} />
            <form onSubmit={(event) => { event.preventDefault(); submit(false); }} className="mx-auto max-w-3xl space-y-6 px-4 py-6">
                {raw ? (
                    <Card title="What are you selling?">
                        <div className="mb-4 flex flex-wrap gap-2">
                            {[['lot', 'A lot I processed on Reloop'], ['own', 'My own material']].map(([value, label]) => (
                                <button key={value} type="button" onClick={() => form.setData('source', value)} disabled={value === 'lot' && lots.length === 0}
                                    className={`rounded-full border px-4 py-2 text-sm font-medium disabled:opacity-40 ${form.data.source === value ? 'border-green-700 bg-green-700 text-white' : 'border-gray-300 text-gray-700 hover:border-green-700'}`}>
                                    {label}
                                </button>
                            ))}
                        </div>
                        <div className="grid gap-4 sm:grid-cols-2">
                            {own ? (
                                <>
                                    <FormField id="own_material_type" label="Plastic type" error={form.errors.own_material_type}>
                                        <SelectInput id="own_material_type" value={form.data.own_material_type} placeholder="Choose" options={material_types}
                                            onChange={(event) => form.setData('own_material_type', event.target.value)} />
                                    </FormField>
                                    <FormField id="own_form" label="Form (optional)" error={form.errors.own_form}>
                                        <SelectInput id="own_form" value={form.data.own_form} placeholder="Choose" options={forms}
                                            onChange={(event) => form.setData('own_form', event.target.value)} />
                                    </FormField>
                                    <FormField id="own_quantity" label="Quantity you have (kg)" error={form.errors.own_quantity}>
                                        <TextInput id="own_quantity" type="number" min="0" step="0.001" className="block w-full" value={form.data.own_quantity}
                                            onChange={(event) => form.setData('own_quantity', event.target.value)} />
                                    </FormField>
                                    <FormField id="own_source_note" label="Where it came from (optional)" error={form.errors.own_source_note}
                                        hint="Buyers see this, e.g. “Collected by our own team in Tema”">
                                        <TextInput id="own_source_note" className="block w-full" maxLength={255} value={form.data.own_source_note}
                                            onChange={(event) => form.setData('own_source_note', event.target.value)} />
                                    </FormField>
                                </>
                            ) : (
                                <FormField id="material_lot_id" label="Lot" error={form.errors.material_lot_id} className="sm:col-span-2">
                                    <SelectInput id="material_lot_id" value={form.data.material_lot_id} options={lots.map((lot) => ({ value: lot.id, label: lot.label }))}
                                        onChange={(event) => form.setData('material_lot_id', event.target.value)} />
                                </FormField>
                            )}
                            <FormField id="minimum_order_quantity" label="Minimum order (kg, optional)" error={form.errors.minimum_order_quantity}
                                hint={lot ? `Up to ${Number(lot.available_quantity)} kg in this lot` : null}>
                                <TextInput id="minimum_order_quantity" type="number" min="0" step="0.001" className="block w-full" value={form.data.minimum_order_quantity}
                                    onChange={(event) => form.setData('minimum_order_quantity', event.target.value)} />
                            </FormField>
                        </div>
                    </Card>
                ) : (
                    <Card title="Product details"><ProductFields form={form} categories={categories} conditions={conditions} withQuantity /></Card>
                )}

                <Card title="What buyers see"><BasicFields form={form} unit={raw ? 'kg' : 'piece'} /></Card>

                {!raw && (
                    <Card title="Made from">
                        <p className="mb-3 text-sm text-gray-600">If you used recycled material bought on Reloop, pick its lot so buyers can see where the plastic came from.</p>
                        <MaterialsPicker form={form} lots={lots} />
                    </Card>
                )}

                <Card title="Photos">
                    <FormField id="images" label="Add up to 5 photos" hint="JPG, PNG or WebP, up to 4 MB each. Square, daylight, plain background looks best."
                        error={form.errors.images ?? Object.entries(form.errors).find(([key]) => key.startsWith('images.'))?.[1]}>
                        <input id="images" type="file" multiple accept="image/jpeg,image/png,image/webp" className="block text-sm"
                            onChange={(event) => form.setData('images', Array.from(event.target.files).slice(0, 5))} />
                    </FormField>
                    {form.data.images.length > 0 && (
                        <div className="mt-3 grid grid-cols-3 gap-3 sm:grid-cols-5">
                            {form.data.images.map((file, index) => (
                                <img key={index} src={URL.createObjectURL(file)} alt="" className="aspect-square w-full rounded-md object-cover" />
                            ))}
                        </div>
                    )}
                </Card>

                <InputError message={form.errors.general} />
                <div className="flex flex-wrap items-center justify-end gap-3">
                    <Link href={route('listings.index')} className="text-sm text-gray-600 hover:underline">Cancel</Link>
                    <SecondaryButton type="submit" disabled={form.processing}>Save as draft</SecondaryButton>
                    <PrimaryButton type="button" disabled={form.processing} onClick={() => submit(true)}>Publish now</PrimaryButton>
                </div>
            </form>
        </AuthenticatedLayout>
    );
}
