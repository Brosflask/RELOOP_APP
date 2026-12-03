// Developer 1: a product's journey as tap-through stories (tap right for next, left for back).
// Data comes from JourneyController, which reads Developer 2's traceability records.
import Avatar from '@/Components/UI/Avatar';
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

    return (
        <div className="flex min-h-[100dvh] justify-center bg-green-900">
            <Head title={`Journey of ${listing.title}`} />
            <div className="relative flex min-h-[100dvh] w-full max-w-md flex-col bg-gradient-to-b from-green-900 via-green-800 to-green-950 text-white">
                {/* Progress bars */}
                <div className="flex gap-1 px-3 pt-3" aria-hidden="true">
                    {steps.map((_, n) => (
                        <span key={n} className={`h-1 flex-1 rounded-full ${n <= activeStep ? 'bg-white' : 'bg-white/30'}`} />
                    ))}
                </div>

                <header className="flex items-center gap-3 px-4 py-3">
                    <Link href={route('people.show', maker.id)} aria-label={maker.name}>
                        <Avatar name={maker.name} src={maker.avatar_url} className="h-9 w-9 text-xs" tone="bg-white text-green-800" />
                    </Link>
                    <div className="min-w-0 flex-1">
                        <p className="truncate text-sm font-bold">{listing.title}</p>
                        <p className="text-xs text-green-100">Its journey · step {activeStep + 1} of {steps.length}</p>
                    </div>
                    <Link href={route('marketplace.show', listing.id)} aria-label="Close" className="flex h-11 w-11 items-center justify-center rounded-full hover:bg-white/10">
                        <Icon name="close" className="h-6 w-6" />
                    </Link>
                </header>

                {/* Story: tap left half to go back, right half for next */}
                <div className="relative flex flex-1 flex-col items-center justify-center gap-5 px-7 text-center">
                    <button type="button" onClick={back} aria-label="Previous step" className="absolute inset-y-0 left-0 w-1/3" disabled={activeStep === 0} />
                    <button type="button" onClick={next} aria-label="Next step" className="absolute inset-y-0 right-0 w-2/3" disabled={activeStep === last} />

                    <div className="flex h-36 w-36 items-center justify-center rounded-full bg-white/10">
                        <div className="flex h-24 w-24 items-center justify-center rounded-full bg-white text-green-700">
                            <svg viewBox="0 0 24 24" className="h-12 w-12" fill="none" stroke="currentColor" strokeWidth="1.6" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
                                {STEP_ICONS[step.kind] ?? STEP_ICONS.ready}
                            </svg>
                        </div>
                    </div>
                    <span className="rounded-full bg-white/15 px-3 py-1.5 text-sm font-bold">Step {activeStep + 1} · {step.label}</span>
                    <h1 className="text-[26px] font-extrabold leading-tight tracking-tight">{step.title}</h1>
                    <p className="text-[15px] leading-relaxed text-green-50">{step.text}</p>
                    {step.place && <p className="text-xs font-semibold uppercase tracking-wide text-green-200">{step.place}</p>}
                    {activeStep === last && more_sources > 0 && <p className="text-xs text-green-200">Plus {more_sources} more {more_sources === 1 ? 'source' : 'sources'} of recycled material.</p>}
                </div>

                {/* All steps at a glance */}
                <ol className="mx-4 space-y-2 rounded-2xl bg-white/10 p-3">
                    {steps.map((step, stepIndex) => (
                        <li key={stepIndex}>
                            <button type="button" onClick={() => setActiveStep(stepIndex)} className={`flex w-full items-center gap-3 text-left text-sm ${stepIndex === activeStep ? 'font-bold' : 'opacity-75'}`}>
                                <span className={`flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-xs font-extrabold ${stepIndex === activeStep ? 'bg-green-200 text-green-900' : 'bg-white text-green-800'}`}>{stepIndex + 1}</span>
                                <span className="min-w-0 flex-1 truncate">{step.label}</span>
                                {step.place && <span className="shrink-0 truncate text-xs opacity-80">{step.place}</span>}
                            </button>
                        </li>
                    ))}
                </ol>

                <div className="flex gap-2 p-4 pb-[calc(1rem+env(safe-area-inset-bottom))]">
                    <a href={`https://wa.me/?text=${share}`} target="_blank" rel="noopener noreferrer" className="flex min-h-12 flex-1 items-center justify-center gap-2 rounded-xl bg-white/15 font-bold hover:bg-white/25">
                        <Icon name="share" className="h-5 w-5" />Share
                    </a>
                    <Link href={route('marketplace.show', listing.id)} className="flex min-h-12 flex-1 items-center justify-center rounded-xl bg-white font-extrabold text-green-800 hover:bg-green-50">
                        {listing.status === 'active' ? <>{'Buy · '}<Money amount={listing.price} currency={listing.currency} /></> : 'View'}
                    </Link>
                </div>
            </div>
        </div>
    );
}
