// Developer 1: one bar per story at the top. Seen stories are white, the one
// playing fills in brand green (the accent), the rest are faint.
import { CHROME } from './storyStyles';

export default function StoryProgress({ count, index, progress, ink = 'light' }) {
    const chrome = CHROME[ink];
    return (
        <div className="flex gap-1" aria-hidden="true">
            {Array.from({ length: count }, (_, position) => {
                const fill = position < index ? 1 : position === index ? progress : 0;
                return (
                    <span key={position} className={`h-[3px] flex-1 overflow-hidden rounded-full ${chrome.track}`}>
                        <span
                            className={`block h-full rounded-full ${position === index ? 'bg-green-500' : chrome.done}`}
                            style={{ width: `${Math.round(fill * 100)}%` }}
                        />
                    </span>
                );
            })}
        </div>
    );
}
