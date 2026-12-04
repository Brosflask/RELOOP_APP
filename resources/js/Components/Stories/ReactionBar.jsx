// Developer 1: the bottom bar. Viewers get quick reactions; the author sees who
// has seen the story and the reactions it got.
export default function ReactionBar({ story, reactions, onReact, busy }) {
    if (story.stats) {
        return (
            <div className="flex items-center justify-between gap-3 rounded-full bg-black/45 px-4 py-2.5 text-sm text-white ring-1 ring-white/10 backdrop-blur-md">
                <span className="flex items-center gap-2">
                    <svg viewBox="0 0 24 24" className="h-4 w-4" fill="none" stroke="currentColor" strokeWidth="2" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z" /><circle cx="12" cy="12" r="3" /></svg>
                    Seen by {story.stats.views}
                </span>
                <span className="flex items-center gap-2 text-sm">
                    {story.stats.reactions.length === 0
                        ? <span className="text-white/60">No reactions yet</span>
                        : story.stats.reactions.map((reaction) => <span key={reaction.value}>{reaction.emoji} {reaction.count}</span>)}
                </span>
            </div>
        );
    }

    return (
        <div className="flex items-center justify-between gap-2 rounded-full bg-black/45 p-1.5 pl-4 ring-1 ring-white/10 backdrop-blur-md">
            <span className="truncate text-sm text-white/80">React</span>
            <div className="flex items-center gap-1">
                {reactions.map((reaction) => {
                    const chosen = story.my_reaction === reaction.value;
                    return (
                        <button key={reaction.value} type="button" disabled={busy} aria-pressed={chosen} aria-label={reaction.label}
                            onClick={(event) => { event.stopPropagation(); onReact(reaction.value); }}
                            onPointerDown={(event) => event.stopPropagation()}
                            className={`flex h-11 w-11 items-center justify-center rounded-full text-xl transition active:scale-90 ${chosen ? 'bg-white/90 ring-2 ring-green-500' : 'hover:bg-white/15'}`}>
                            {reaction.emoji}
                        </button>
                    );
                })}
            </div>
        </div>
    );
}
