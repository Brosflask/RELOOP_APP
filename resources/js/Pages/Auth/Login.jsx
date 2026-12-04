// Developer 1
import Checkbox from '@/Components/Checkbox';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import FormField from '@/Components/UI/FormField';
import GuestLayout from '@/Layouts/GuestLayout';
import { Head, Link, useForm } from '@inertiajs/react';

export default function Login({ status, canResetPassword }) {
    const { data, setData, post, processing, errors, reset } = useForm({ email: '', password: '', remember: false });

    const submit = (event) => {
        event.preventDefault();
        post(route('login'), { onFinish: () => reset('password') });
    };

    return (
        <GuestLayout>
            <Head title="Log in" />
            <h1 className="text-2xl font-semibold text-gray-900">Welcome back</h1>
            <p className="mt-1 text-sm text-gray-500">Log in to continue to your dashboard.</p>

            {status && <div role="status" className="mt-4 rounded-md bg-green-50 px-4 py-3 text-sm text-green-800">{status}</div>}

            <form onSubmit={submit} className="mt-6 space-y-4">
                <FormField id="email" label="Email" error={errors.email}>
                    <TextInput id="email" type="email" name="email" value={data.email} className="block w-full" autoComplete="username" isFocused onChange={(event) => setData('email', event.target.value)} required />
                </FormField>

                <FormField id="password" label="Password" error={errors.password}>
                    <TextInput id="password" type="password" name="password" value={data.password} className="block w-full" autoComplete="current-password" onChange={(event) => setData('password', event.target.value)} required />
                </FormField>

                <div className="flex items-center justify-between gap-3">
                    <label className="flex items-center">
                        <Checkbox name="remember" checked={data.remember} onChange={(event) => setData('remember', event.target.checked)} />
                        <span className="ms-2 text-sm text-gray-600">Remember me</span>
                    </label>
                    {canResetPassword && (
                        <Link href={route('password.request')} className="text-sm font-medium text-green-700 hover:text-green-800">Forgot password?</Link>
                    )}
                </div>

                <PrimaryButton className="w-full" disabled={processing}>{processing ? 'Logging in…' : 'Log in'}</PrimaryButton>
            </form>

            <p className="mt-6 text-center text-sm text-gray-600">
                New to Reloop? <Link href={route('register')} className="font-medium text-green-700 hover:text-green-800">Create an account</Link>
            </p>
        </GuestLayout>
    );
}
