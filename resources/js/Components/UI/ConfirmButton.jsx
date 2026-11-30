import DangerButton from '@/Components/DangerButton';
import SecondaryButton from '@/Components/SecondaryButton';
import Modal from '@/Components/Modal';
import { useState } from 'react';

// Asks before a destructive action. onConfirm usually calls router.delete/post.
export default function ConfirmButton({ children, title = 'Are you sure?', message, confirmLabel = 'Yes, continue', onConfirm, disabled }) {
    const [open, setOpen] = useState(false);
    return (
        <>
            <DangerButton type="button" disabled={disabled} onClick={() => setOpen(true)}>{children}</DangerButton>
            <Modal show={open} onClose={() => setOpen(false)} maxWidth="md">
                <div className="space-y-4 p-6">
                    <h3 className="text-lg font-semibold text-gray-900">{title}</h3>
                    {message && <p className="text-sm text-gray-600">{message}</p>}
                    <div className="flex justify-end gap-2">
                        <SecondaryButton onClick={() => setOpen(false)}>Go back</SecondaryButton>
                        <DangerButton onClick={() => { setOpen(false); onConfirm(); }}>{confirmLabel}</DangerButton>
                    </div>
                </div>
            </Modal>
        </>
    );
}
