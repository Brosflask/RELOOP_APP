// Developer 1: where the person is and, for collectors, recyclers and artisans, their business.
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import FormField from '@/Components/UI/FormField';
import SelectInput from '@/Components/UI/SelectInput';
import TextArea from '@/Components/UI/TextArea';
import { Transition } from '@headlessui/react';
import { useForm } from '@inertiajs/react';

export default function ProfileDetailsForm({ details, regionOptions, isBusiness, className = '' }) {
    const { data, setData, patch, errors, processing, recentlySuccessful } = useForm(details);

    const submit = (event) => {
        event.preventDefault();
        patch(route('profile.details.update'), { preserveScroll: true });
    };

    const field = (name) => ({ id: name, value: data[name], onChange: (event) => setData(name, event.target.value) });

    return (
        <form onSubmit={submit} className={`space-y-4 ${className}`}>
            <div className="grid gap-4 sm:grid-cols-2">
                <FormField id="region" label="Region" error={errors.region}>
                    <SelectInput {...field('region')} options={regionOptions} placeholder="Choose a region" />
                </FormField>
                <FormField id="town" label="Town or area" error={errors.town}>
                    <TextInput {...field('town')} className="block w-full" autoComplete="address-level2" />
                </FormField>
            </div>
            <FormField id="address" label="Address" error={errors.address} hint="A landmark helps collectors find you.">
                <TextInput {...field('address')} className="block w-full" autoComplete="street-address" />
            </FormField>
            <FormField id="gps_address" label="Ghana Post GPS address (optional)" error={errors.gps_address} hint="For example GA-123-4567">
                <TextInput {...field('gps_address')} className="block w-full uppercase" />
            </FormField>

            {isBusiness && (
                <div className="grid gap-4 border-t border-gray-100 pt-4 sm:grid-cols-2">
                    <FormField id="business_name" label="Business or trading name" error={errors.business_name}>
                        <TextInput {...field('business_name')} className="block w-full" autoComplete="organization" />
                    </FormField>
                    <FormField id="business_registration_number" label="Registration number (optional)" error={errors.business_registration_number} hint="From the Office of the Registrar of Companies">
                        <TextInput {...field('business_registration_number')} className="block w-full" />
                    </FormField>
                    <FormField id="bio" label="About your work (optional)" error={errors.bio} className="sm:col-span-2" hint="Shown to buyers and partners.">
                        <TextArea {...field('bio')} rows={3} />
                    </FormField>
                </div>
            )}

            <div className="flex items-center gap-4">
                <PrimaryButton disabled={processing}>{processing ? 'Saving…' : 'Save details'}</PrimaryButton>
                <Transition show={recentlySuccessful} enter="transition ease-in-out" enterFrom="opacity-0" leave="transition ease-in-out" leaveTo="opacity-0">
                    <p className="text-sm text-gray-600">Saved.</p>
                </Transition>
            </div>
        </form>
    );
}
