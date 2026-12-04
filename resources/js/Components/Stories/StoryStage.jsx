// Developer 1: the full-screen frame for stories. Phones: the story fills the
// screen. Wider screens: a 9:16 card centred on a charcoal stage.
import { STAGE_CLASS } from './storyStyles';

export default function StoryStage({ children, label }) {
    return (
        <div className={`fixed inset-0 z-50 flex items-center justify-center ${STAGE_CLASS}`} role="dialog" aria-modal="true" aria-label={label}>
            <div className="relative flex h-[100dvh] w-full flex-col overflow-hidden bg-[#181B1E] sm:h-[min(100dvh-2rem,860px)] sm:w-auto sm:aspect-[9/16] sm:rounded-3xl sm:shadow-2xl sm:ring-1 sm:ring-white/10">
                {children}
            </div>
        </div>
    );
}
