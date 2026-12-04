// Developer 1: shared look for stories. Colours come from App\Enums\StoryBackground
// (each has an "ink": light text on dark/rich cards, dark text on pastel cards).

/** The stage behind every story: charcoal, never brand green. */
export const STAGE_CLASS = 'bg-[#111315]';

export const FONT_CLASSES = {
    clean: 'font-sans font-extrabold tracking-tight',
    serif: 'font-serif font-semibold italic',
    typewriter: 'font-mono font-medium',
};

export const INK_CLASSES = {
    light: 'text-[#F6F7F8]',
    dark: 'text-[#181B1E]',
};

/**
 * Header, progress and buttons over a story. On pastel cards (dark ink) they
 * turn charcoal instead of sitting on a grey scrim, so contrast stays high.
 */
export const CHROME = {
    light: { text: 'text-white', muted: 'text-white/75', badge: 'bg-white/15 text-white/90', hover: 'hover:bg-white/10', track: 'bg-white/25', done: 'bg-white/90', shadow: '[text-shadow:0_1px_2px_rgba(0,0,0,.45)]' },
    dark: { text: 'text-[#181B1E]', muted: 'text-black/60', badge: 'bg-black/10 text-black/75', hover: 'hover:bg-black/5', track: 'bg-black/15', done: 'bg-black/70', shadow: '' },
};

/** Which chrome a story needs: dark only for text stories on pastel cards. */
export function chromeInk(story) {
    return story?.kind === 'text' && story.background?.ink === 'dark' ? 'dark' : 'light';
}

/** Shorter words get bigger lettering, like WhatsApp Status. */
export function textSizeClass(text = '') {
    const length = text.trim().length;
    if (length <= 40) return 'text-4xl leading-tight sm:text-5xl';
    if (length <= 100) return 'text-3xl leading-snug';
    if (length <= 180) return 'text-2xl leading-snug';
    return 'text-xl leading-relaxed';
}

/** "just now", "5m", "3h". Stories never live longer than a day. */
export function storyAge(iso) {
    if (!iso) return '';
    const minutes = Math.max(0, Math.floor((Date.now() - new Date(iso).getTime()) / 60000));
    if (minutes < 1) return 'just now';
    if (minutes < 60) return `${minutes}m`;
    return `${Math.floor(minutes / 60)}h`;
}

/** How long each story stays on screen before moving on, in milliseconds. */
export const STORY_DURATION_MS = 6000;
