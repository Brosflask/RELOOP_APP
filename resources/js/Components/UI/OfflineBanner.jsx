// Developer 1: tells people when their phone has lost its connection.
import { useEffect, useState } from 'react';

export default function OfflineBanner() {
    const [offline, setOffline] = useState(typeof navigator !== 'undefined' && navigator.onLine === false);

    useEffect(() => {
        const markOffline = () => setOffline(true);
        const markOnline = () => setOffline(false);
        window.addEventListener('offline', markOffline);
        window.addEventListener('online', markOnline);
        return () => {
            window.removeEventListener('offline', markOffline);
            window.removeEventListener('online', markOnline);
        };
    }, []);

    if (!offline) return null;

    return (
        <div role="status" className="sticky top-0 z-50 bg-gray-900 px-4 py-2 text-center text-sm text-white">
            You're offline. Changes won't be saved until your connection is back.
        </div>
    );
}
