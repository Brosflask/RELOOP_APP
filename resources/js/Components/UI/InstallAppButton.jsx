// Developer 1: "Install app" (Add to Home screen). Hidden once installed or when the browser can't install.
import { canPromptInstall, isIos, isStandalone, onInstallChange, promptInstall } from '@/lib/pwa';
import { useEffect, useState } from 'react';

export default function InstallAppButton({ className = '' }) {
    const [available, setAvailable] = useState(canPromptInstall());
    const [showIosHelp, setShowIosHelp] = useState(false);

    useEffect(() => onInstallChange(() => setAvailable(canPromptInstall())), []);

    if (isStandalone()) return null;

    if (available) {
        return (
            <button type="button" onClick={promptInstall} className={className}>
                Install the Reloop app
            </button>
        );
    }

    // iPhones have no install prompt: explain the two taps instead.
    if (isIos()) {
        return (
            <div>
                <button type="button" onClick={() => setShowIosHelp((isShown) => !isShown)} className={className} aria-expanded={showIosHelp}>
                    Install the Reloop app
                </button>
                {showIosHelp && (
                    <p className="px-4 pb-2 text-sm text-gray-600">In Safari, tap the Share button, then <strong>Add to Home Screen</strong>.</p>
                )}
            </div>
        );
    }

    return null;
}
