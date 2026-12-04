// Developer 1
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import Card from '@/Components/UI/Card';
import PageHeader from '@/Components/UI/PageHeader';
import { Head } from '@inertiajs/react';
import AvatarForm from './Partials/AvatarForm';
import DeleteUserForm from './Partials/DeleteUserForm';
import ProfileDetailsForm from './Partials/ProfileDetailsForm';
import RolesForm from './Partials/RolesForm';
import SharingForm from './Partials/SharingForm';
import UpdatePasswordForm from './Partials/UpdatePasswordForm';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm';
import VerificationSection from './Partials/VerificationSection';

export default function Edit({ mustVerifyEmail, status, profile, availableRoles, details, isBusiness, regionOptions, idTypeOptions, verifications, sharing, sharingOptions }) {
    return (
        <AuthenticatedLayout header={<PageHeader title="Profile and roles" subtitle="Your details, your roles and your password" />}>
            <Head title="Profile" />
            <div className="mx-auto max-w-5xl space-y-4 px-4 py-6">
                <Card title="Profile picture">
                    <AvatarForm />
                </Card>
                <Card title="Your roles">
                    <RolesForm availableRoles={availableRoles} />
                </Card>
                <Card title="Profile information">
                    <UpdateProfileInformationForm mustVerifyEmail={mustVerifyEmail} status={status} profile={profile} className="max-w-xl" />
                </Card>
                <Card title={isBusiness ? 'Location and business' : 'Location'}>
                    <ProfileDetailsForm details={details} regionOptions={regionOptions} isBusiness={isBusiness} className="max-w-2xl" />
                </Card>
                <div id="community-sharing" className="scroll-mt-20">
                    <Card title="Community sharing">
                        <SharingForm sharing={sharing} options={sharingOptions} />
                    </Card>
                </div>
                {verifications.length > 0 && (
                    <Card title="Verification">
                        <VerificationSection verifications={verifications} idTypeOptions={idTypeOptions} />
                    </Card>
                )}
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
