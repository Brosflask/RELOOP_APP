// Developer 1: a product's journey as tap-through stories (tap right for next, left for back).
// Same neutral stage as people's stories: each step gets its own muted canvas,
// and brand green is kept for the progress bar and the Buy button.
// Data comes from JourneyController, which reads Developer 2's traceability records.
import StoryHeader from '@/Components/Stories/StoryHeader';
import StoryProgress from '@/Components/Stories/StoryProgress';
import StoryStage from '@/Components/Stories/StoryStage';
import { CHROME, INK_CLASSES } from '@/Components/Stories/storyStyles';
import Icon from '@/Components/UI/Icon';
import Money from '@/Components/UI/Money';
import { Head, Link } from '@inertiajs/react';
import { useEffect, useState } from 'react';

const STEP_ICONS = {
    home: <path d="m3 10 9-7 9 7v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z" />,
    pickup: <><path d="M3 6h11v10H3zM14 10h4l3 3v3h-7z" /><circle cx="7" cy="18" r="2" /><circle cx="17" cy="18" r="2" /></>,
    recycle: <path d="M2 20h20M4 20V10l5 3V10l5 3V6h6v14" />,
    made: <><path d="M6 8h12l-1 13H7z" /><path d="M9 8V6a3 3 0 0 1 6 0v2" /></>,
    ready: <><path d="M21 8 12 3 3 8v8l9 5 9-5z" /><path d="M3 8l9 5 9-5M12 13v8" /></>,
};

// Each step has its own muted card so the journey feels varied, never all green.
const STEP_CANVAS = {
    home: { background: '#EFE6D8', ink: 'dark' },
    pickup: { background: '#3B4754', ink: 'light' },
    recycle: { background: '#1D4A6E', ink: 'light' },
    made: { background: '#A9503A', ink: 'light' },
    ready: { background: 'linear-gradient(160deg, #23303D 0%, #4A3F5C 100%)', ink: 'light' },
};

export default function Journey({ listing, maker, steps, more_sources }) {
    const [activeStep, setActiveStep] = useState(0);
    const last = steps.length - 1;
    const step = steps[activeStep];
    const next = () => setActiveStep((current) => Math.min(current + 1, last));
    const back = () => setActiveStep((current) => Math.max(current - 1, 0));

    useEffect(() => {
        const onKey = (event) => { if (event.key === 'ArrowRight') next(); if (event.key === 'ArrowLeft') back(); };
        window.addEventListener('keydown', onKey);
        return () => window.removeEventListener('keydown', onKey);
    });

    const share = encodeURIComponent(`${listing.title} by ${maker.name} was made from recycled plastic. See its journey: ${window.location.href}`);
    // The last step shows the product photo itself, with a scrim so the words stay readable.
    const photo = step.kind === 'ready' && listing.image_url ? listing.image_url : null;
    const canvas = STEP_CANVAS[step.kind] ?? STEP_CANVAS.ready;
    const ink = photo ? 'light' : canvas.ink;
    const muted = ink === 'light' ? 'text-white/75' : 'text-black/60';

    return (
        <StoryStage label={`Journey of ${listing.title}`}>
            <Head title={`Journey of ${listing.title}`} />
            <div className="absolute inset-0 transition-[background] duration-300" style={{ background: canvas.background }}>
                {photo && (
                    <>
                        <img src={photo} alt="" className="h-full w-full object-cover" />
                        <div className="absolute inset-0 bg-gradient-to-t from-black/80 via-black/40 to-black/50" />
                    </>
                )}
            </div>

            {/* Story: tap left third to go back, the rest for next */}
            <button type="button" onClick={back} aria-label="Previous step" className="absolute inset-y-0 left-0 z-10 w-1/3" disabled={activeStep === 0} />
            <button type="button" onClick={next} aria-label="Next step" className="absolute inset-y-0 right-0 z-10 w-2/3" disabled={activeStep === last} />

            <div className="absolute inset-x-0 top-0 z-20 space-y-3 px-3 pt-[max(env(safe-area-inset-top),0.75rem)]">
                <StoryProgress count={steps.length} index={activeStep} progress={1} ink={ink} />
                <StoryHeader author={{ ...maker, badge: 'Maker', public_page: true }} subtitle={[listing.title, maker.town].filter(Boolean).join(' · ')} ink={ink}>
                    <Link href={route('marketplace.show', listing.id)} aria-label="Close" className={`flex h-11 w-11 items-center justify-center rounded-full ${CHROME[ink].hover}`}>
                        <Icon name="close" className="h-6 w-6" />
                    </Link>
                </StoryHeader>
            </div>

            <div className={`pointer-events-none relative z-0 flex flex-1 flex-col items-center justify-center gap-5 px-8 text-center ${INK_CLASSES[ink]}`}>
                <div className={`flex h-24 w-24 items-center justify-center rounded-full ${ink === 'light' ? 'bg-white/15' : 'bg-black/10'}`}>
                    <svg viewBox="0 0 24 24" className="h-12 w-12" fill="none" stroke="currentColor" strokeWidth="1.6" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
                        {STEP_ICONS[step.kind] ?? STEP_ICONS.ready}
                    </svg>
                </div>
                <span className={`rounded-full px-3 py-1.5 text-xs font-bold uppercase tracking-wide ${ink === 'light' ? 'bg-white/15' : 'bg-black/10'}`}>Step {activeStep + 1} of {steps.length} · {step.label}</span>
                <h1 className="text-[28px] font-extrabold leading-tight tracking-tight">{step.title}</h1>
                <p className={`max-w-sm text-[15px] leading-relaxed ${muted}`}>{step.text}</p>
                {step.place && <p className={`text-xs font-semibold uppercase tracking-wide ${muted}`}>{step.place}</p>}
                {activeStep === last && more_sources > 0 && <p className={`text-xs ${muted}`}>Plus {more_sources} more {more_sources === 1 ? 'source' : 'sources'} of recycled material.</p>}
            </div>

            <div className="relative z-20 flex gap-2 px-3 pb-[max(env(safe-area-inset-bottom),0.75rem)] pt-3">
                <a href={`https://wa.me/?text=${share}`} target="_blank" rel="noopener noreferrer" className="flex min-h-12 flex-1 items-center justify-center gap-2 rounded-full bg-black/40 text-sm font-bold text-white ring-1 ring-white/15 backdrop-blur hover:bg-black/55">
                    <Icon name="share" className="h-5 w-5" />Share
                </a>
                <Link href={route('marketplace.show', listing.id)} className="flex min-h-12 flex-1 items-center justify-center gap-1 rounded-full bg-green-700 text-sm font-extrabold text-white hover:bg-green-800">
                    {listing.status === 'active' ? <><span>Buy ·</span><Money amount={listing.price} currency={listing.currency} /></> : 'View product'}
                </Link>
            </div>
        </StoryStage>
    );
}
