// Developer 1: full-screen story viewer (like WhatsApp or Instagram stories).
// Tap the right side for the next story, the left side to go back, press and
// hold to pause, swipe down or press Escape to close.
import Icon from '@/Components/UI/Icon';
import ReactionBar from '@/Components/Stories/ReactionBar';
import StoryCanvas from '@/Components/Stories/StoryCanvas';
import StoryHeader from '@/Components/Stories/StoryHeader';
import StoryProgress from '@/Components/Stories/StoryProgress';
import StoryStage from '@/Components/Stories/StoryStage';
import { CHROME, STORY_DURATION_MS, chromeInk } from '@/Components/Stories/storyStyles';
import { Head, Link, router } from '@inertiajs/react';
import { useCallback, useEffect, useRef, useState } from 'react';

const HOLD_TO_PAUSE_MS = 220;
const SWIPE_TO_CLOSE_PX = 90;

export default function StoryShow({ author, stories, start_index, previous_author_id, next_author_id, reactions, can_moderate }) {
    const [activeIndex, setActiveIndex] = useState(Math.min(start_index, stories.length - 1));
    const [progress, setProgress] = useState(0);
    const [held, setHeld] = useState(false);
    const [menuOpen, setMenuOpen] = useState(false);
    const [reacting, setReacting] = useState(false);
    const press = useRef(null);
    const reportedSeen = useRef(new Set());
    const story = stories[activeIndex];
    const paused = held || menuOpen;
    const ink = chromeInk(story);

    const close = useCallback(() => router.visit(route('community.index')), []);
    const goNext = useCallback(() => {
        if (activeIndex < stories.length - 1) { setActiveIndex(activeIndex + 1); setProgress(0); return; }
        next_author_id ? router.visit(route('stories.show', next_author_id)) : close();
    }, [activeIndex, stories.length, next_author_id, close]);
    const goBack = useCallback(() => {
        if (activeIndex > 0) { setActiveIndex(activeIndex - 1); setProgress(0); return; }
        previous_author_id ? router.visit(route('stories.show', previous_author_id)) : setProgress(0);
    }, [activeIndex, previous_author_id]);

    // Tell the server this story was seen (once), so the ring turns grey.
    useEffect(() => {
        if (!story || story.seen || reportedSeen.current.has(story.id)) return;
        reportedSeen.current.add(story.id);
        window.axios.post(route('stories.seen', story.id)).catch(() => reportedSeen.current.delete(story.id));
    }, [story]);

    // The progress bar drives the timer; it stops while paused.
    useEffect(() => {
        if (paused) return undefined;
        let frame;
        let last = performance.now();
        const tick = (now) => {
            const elapsed = now - last;
            last = now;
            setProgress((current) => Math.min(1, current + elapsed / STORY_DURATION_MS));
            frame = requestAnimationFrame(tick);
        };
        frame = requestAnimationFrame(tick);
        return () => cancelAnimationFrame(frame);
    }, [paused, activeIndex]);

    useEffect(() => { if (progress >= 1) goNext(); }, [progress, goNext]);

    useEffect(() => {
        const onKey = (event) => {
            if (event.key === 'ArrowRight') goNext();
            if (event.key === 'ArrowLeft') goBack();
            if (event.key === 'Escape') (menuOpen ? setMenuOpen(false) : close());
            if (event.key === ' ') { event.preventDefault(); setHeld((current) => !current); }
        };
        const onVisibility = () => setHeld(document.hidden);
        window.addEventListener('keydown', onKey);
        document.addEventListener('visibilitychange', onVisibility);
        return () => { window.removeEventListener('keydown', onKey); document.removeEventListener('visibilitychange', onVisibility); };
    }, [goNext, goBack, close, menuOpen]);

    // Press: hold to pause. Release quickly: tap left third = back, elsewhere = next. Drag down: close.
    const onPointerDown = (event) => {
        press.current = { at: Date.now(), x: event.clientX, y: event.clientY, box: event.currentTarget.getBoundingClientRect() };
        setHeld(true);
    };
    const onPointerUp = (event) => {
        const start = press.current;
        press.current = null;
        setHeld(false);
        if (!start || menuOpen) return;
        if (event.clientY - start.y > SWIPE_TO_CLOSE_PX) { close(); return; }
        if (Date.now() - start.at > HOLD_TO_PAUSE_MS) return;
        (start.x - start.box.left < start.box.width * 0.3) ? goBack() : goNext();
    };

    const react = (reaction) => router.post(route('stories.react', story.id), { reaction }, {
        preserveState: true, preserveScroll: true, onStart: () => setReacting(true), onFinish: () => setReacting(false),
    });
    const remove = () => router.delete(route('stories.destroy', story.id));
    const canDelete = story.is_mine || can_moderate;

    return (
        <StoryStage label={`${author.name}'s stories`}>
            <Head title={`${author.name}'s story`} />
            <div className="absolute inset-0 touch-none select-none" onPointerDown={onPointerDown} onPointerUp={onPointerUp} onPointerCancel={() => { press.current = null; setHeld(false); }}>
                <StoryCanvas key={story.id} story={story} />
            </div>

            {/* Top: progress, author, actions. */}
            <div className="pointer-events-none absolute inset-x-0 top-0 z-20 space-y-3 px-3 pt-[max(env(safe-area-inset-top),0.75rem)]">
                <StoryProgress count={stories.length} index={activeIndex} progress={progress} ink={ink} />
                <div className="pointer-events-auto">
                    <StoryHeader author={author} createdAt={story.created_at} ink={ink}>
                        {paused && !menuOpen && <span className={`mr-1 rounded-full px-2 py-0.5 text-[11px] font-semibold ${CHROME[ink].badge}`}>Paused</span>}
                        {canDelete && (
                            <button type="button" onClick={() => setMenuOpen(true)} aria-label="Story options" className={`flex h-11 w-11 items-center justify-center rounded-full ${CHROME[ink].hover}`}>
                                <svg viewBox="0 0 24 24" className="h-6 w-6" fill="currentColor" aria-hidden="true"><circle cx="5" cy="12" r="1.8" /><circle cx="12" cy="12" r="1.8" /><circle cx="19" cy="12" r="1.8" /></svg>
                            </button>
                        )}
                        <button type="button" onClick={close} aria-label="Close stories" className={`flex h-11 w-11 items-center justify-center rounded-full ${CHROME[ink].hover}`}>
                            <Icon name="close" className="h-6 w-6" />
                        </button>
                    </StoryHeader>
                </div>
            </div>

            {/* Bottom: reactions (viewers) or views (author). */}
            <div className="absolute inset-x-0 bottom-0 z-20 px-3 pb-[max(env(safe-area-inset-bottom),0.75rem)]">
                <ReactionBar story={story} reactions={reactions} onReact={react} busy={reacting} />
            </div>

            {menuOpen && (
                <div className="absolute inset-0 z-30 flex items-end bg-black/50" onClick={() => setMenuOpen(false)}>
                    <div className="w-full space-y-2 rounded-t-3xl bg-[#1F2327] p-4 pb-[max(env(safe-area-inset-bottom),1rem)] text-white" onClick={(event) => event.stopPropagation()}>
                        <p className="px-1 pb-1 text-sm text-white/60">{story.is_mine ? 'Your story disappears by itself after 24 hours.' : 'Remove this story for breaking the community rules.'}</p>
                        <button type="button" onClick={remove} className="flex min-h-12 w-full items-center justify-center rounded-2xl bg-red-600 text-sm font-bold hover:bg-red-700">
                            {story.is_mine ? 'Delete this story' : 'Remove story'}
                        </button>
                        {story.is_mine && (
                            <Link href={route('stories.create')} className="flex min-h-12 w-full items-center justify-center rounded-2xl bg-white/10 text-sm font-semibold hover:bg-white/15">Add another story</Link>
                        )}
                        <button type="button" onClick={() => setMenuOpen(false)} className="flex min-h-12 w-full items-center justify-center rounded-2xl text-sm font-semibold text-white/80 hover:bg-white/5">Cancel</button>
                    </div>
                </div>
            )}
        </StoryStage>
    );
}
