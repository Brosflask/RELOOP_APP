// Developer 1
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import FormField from '@/Components/UI/FormField';
import RolePicker from '@/Components/UI/RolePicker';
import GuestLayout from '@/Layouts/GuestLayout';
import { Head, Link, useForm } from '@inertiajs/react';

export default function Register({ roles }) {
    const { data, setData, post, processing, errors, reset } = useForm({
        name: '',
        email: '',
        phone: '',
        roles: [],
        password: '',
        password_confirmation: '',
    });

    const submit = (event) => {
        event.preventDefault();
        post(route('register'), { onFinish: () => reset('password', 'password_confirmation') });
    };

    return (
        <GuestLayout wide>
            <Head title="Create an account" />
            <h1 className="text-2xl font-semibold text-gray-900">Join Reloop</h1>
            <p className="mt-1 text-sm text-gray-500">It takes a minute. You can change your roles later.</p>

            <form onSubmit={submit} className="mt-6 space-y-5">
                <RolePicker roles={roles} value={data.roles} onChange={(selectedRoles) => setData('roles', selectedRoles)} error={errors.roles ?? errors['roles.0']} />

                <div className="grid gap-4 sm:grid-cols-2">
                    <FormField id="name" label="Full name or business name" error={errors.name} className="sm:col-span-2">
                        <TextInput id="name" name="name" value={data.name} className="block w-full" autoComplete="name" isFocused onChange={(event) => setData('name', event.target.value)} required />
                    </FormField>

                    <FormField id="email" label="Email" error={errors.email}>
                        <TextInput id="email" type="email" name="email" value={data.email} className="block w-full" autoComplete="username" onChange={(event) => setData('email', event.target.value)} required />
                    </FormField>

                    <FormField id="phone" label="Phone (MTN MoMo)" error={errors.phone} hint="For example 024 123 4567">
                        <TextInput id="phone" type="tel" name="phone" value={data.phone} className="block w-full" autoComplete="tel" inputMode="tel" onChange={(event) => setData('phone', event.target.value)} />
                    </FormField>

                    <FormField id="password" label="Password" error={errors.password} hint="At least 8 characters">
                        <TextInput id="password" type="password" name="password" value={data.password} className="block w-full" autoComplete="new-password" onChange={(event) => setData('password', event.target.value)} required />
                    </FormField>

                    <FormField id="password_confirmation" label="Confirm password" error={errors.password_confirmation}>
                        <TextInput id="password_confirmation" type="password" name="password_confirmation" value={data.password_confirmation} className="block w-full" autoComplete="new-password" onChange={(event) => setData('password_confirmation', event.target.value)} required />
                    </FormField>
                </div>

                <PrimaryButton className="w-full" disabled={processing}>{processing ? 'Creating account…' : 'Create account'}</PrimaryButton>
            </form>

            <p className="mt-6 text-center text-sm text-gray-600">
                Already have an account? <Link href={route('login')} className="font-medium text-green-700 hover:text-green-800">Log in</Link>
            </p>
        </GuestLayout>
    );
}
