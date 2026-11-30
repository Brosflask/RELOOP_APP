// Developer 1
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import Card from '@/Components/UI/Card';
import PageHeader from '@/Components/UI/PageHeader';
import { Head } from '@inertiajs/react';
import DeleteUserForm from './Partials/DeleteUserForm';
import RolesForm from './Partials/RolesForm';
import UpdatePasswordForm from './Partials/UpdatePasswordForm';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm';

export default function Edit({ mustVerifyEmail, status, profile, availableRoles }) {
    return (
        <AuthenticatedLayout header={<PageHeader title="Profile and roles" subtitle="Your details, your roles and your password" />}>
            <Head title="Profile" />
            <div className="mx-auto max-w-5xl space-y-4 px-4 py-6">
                <Card title="Your roles">
                    <RolesForm availableRoles={availableRoles} />
                </Card>
                <Card title="Profile information">
                    <UpdateProfileInformationForm mustVerifyEmail={mustVerifyEmail} status={status} profile={profile} className="max-w-xl" />
                </Card>
                <Card>
                    <UpdatePasswordForm className="max-w-xl" />
                </Card>
                <Card>
                    <DeleteUserForm className="max-w-xl" />
                </Card>
            </div>
        </AuthenticatedLayout>
    );
}
