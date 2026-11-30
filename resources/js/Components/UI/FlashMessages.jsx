import { usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';

// Placed once in AuthenticatedLayout. Needs HandleInertiaRequests to share 'flash'.
export default function FlashMessages() {
    const { flash = {} } = usePage().props;
    const [visible, setVisible] = useState(true);

    useEffect(() => setVisible(true), [flash.success, flash.error]);

    if (!visible || (!flash.success && !flash.error)) return null;
    const isError = Boolean(flash.error);

    return (
        <div className="mx-auto max-w-7xl px-4 pt-4">
            <div role={isError ? 'alert' : 'status'}
                className={`flex items-start justify-between gap-3 rounded-md px-4 py-3 text-sm ${isError ? 'bg-red-50 text-red-800' : 'bg-green-50 text-green-800'}`}>
                <p>{flash.error ?? flash.success}</p>
                <button type="button" onClick={() => setVisible(false)} className="font-medium" aria-label="Dismiss message">×</button>
            </div>
        </div>
    );
}
