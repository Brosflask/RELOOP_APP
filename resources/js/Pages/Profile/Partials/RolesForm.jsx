// Developer 1: roles the user holds, and adding another everyday role (admin is never offered).
import PrimaryButton from '@/Components/PrimaryButton';
import SelectInput from '@/Components/UI/SelectInput';
import FormField from '@/Components/UI/FormField';
import { roleBlurbs } from '@/lib/navigation';
import { useForm, usePage } from '@inertiajs/react';

export default function RolesForm({ availableRoles = [] }) {
    const { auth } = usePage().props;
    const { data, setData, post, processing, errors, reset } = useForm({ role: availableRoles[0]?.value ?? '' });

    const submit = (event) => {
        event.preventDefault();
        post(route('profile.roles.store'), { preserveScroll: true, onSuccess: () => reset() });
    };

    return (
        <div className="space-y-5">
            <ul className="flex flex-wrap gap-2">
                {auth.roles.map((role) => (
                    <li key={role.value} className={`rounded-full px-3 py-1 text-sm font-medium ${role.value === auth.active_role?.value ? 'bg-green-700 text-white' : 'bg-green-50 text-green-800'}`}>
                        {role.label}{role.value === auth.active_role?.value && ' · in use'}
                    </li>
                ))}
                {auth.roles.length === 0 && <li className="text-sm text-gray-500">You have no roles yet.</li>}
            </ul>

            {availableRoles.length > 0 && (
                <form onSubmit={submit} className="flex max-w-xl flex-wrap items-end gap-3">
                    <FormField id="role" label="Add a role" error={errors.role} hint={roleBlurbs[data.role]} className="min-w-56 flex-1">
                        <SelectInput id="role" value={data.role} onChange={(event) => setData('role', event.target.value)} options={availableRoles} className="block w-full" />
                    </FormField>
                    <PrimaryButton disabled={processing} className="mb-5">{processing ? 'Adding…' : 'Add role'}</PrimaryButton>
                </form>
            )}
        </div>
    );
}
