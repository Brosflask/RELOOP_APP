<?php

namespace App\Http\Controllers\Messaging;

use App\Http\Controllers\Controller;
use App\Http\Requests\Messaging\StoreConversationRequest;
use App\Models\Conversation;
use App\Models\Listing;
use App\Services\MessagingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ConversationController extends Controller
{
    public function __construct(private readonly MessagingService $messaging)
    {
    }

    public function index(Request $request): Response
    {
        $user = $request->user();

        $conversations = Conversation::query()
            ->where(fn ($query) => $query->where('buyer_id', $user->id)->orWhere('seller_id', $user->id))
            ->with(['listing:id,title,price', 'buyer:id,name', 'seller:id,name', 'latestOffer'])
            ->withCount(['messages as unread_count' => fn ($query) => $query->whereNull('read_at')->where('sender_id', '!=', $user->id)])
            ->orderByDesc('last_message_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->through(fn (Conversation $conversation) => [
                'id' => $conversation->id,
                'listing' => $conversation->listing ? ['id' => $conversation->listing->id, 'title' => $conversation->listing->title] : null,
                'other_party' => $conversation->buyer_id === $user->id ? $conversation->seller?->only('id', 'name') : $conversation->buyer?->only('id', 'name'),
                'role' => $conversation->buyer_id === $user->id ? 'buyer' : 'seller',
                'latest_offer_status' => $conversation->latestOffer?->status->value,
                'unread_count' => $conversation->unread_count,
                'last_message_at' => $conversation->last_message_at?->toIso8601String(),
            ]);

        return Inertia::render('Messages/Index', ['conversations' => $conversations]);
    }

    public function store(StoreConversationRequest $request): RedirectResponse
    {
        $listing = Listing::findOrFail($request->integer('listing_id'));
        $conversation = $this->messaging->openConversation($request->user(), $listing);

        if ($request->filled('body')) {
            $this->messaging->sendMessage($conversation, $request->user(), $request->string('body'));
        }

        return to_route('messages.show', $conversation);
    }

    public function show(Request $request, Conversation $conversation): Response
    {
        Gate::authorize('view', $conversation);

        $user = $request->user();
        $this->messaging->expireStaleOffers($conversation);
        if ($conversation->isParticipant($user)) {
            $this->messaging->markRead($conversation, $user);
        }

        $conversation->load(['listing:id,title,price,seller_id', 'buyer:id,name', 'seller:id,name', 'orders:id,conversation_id,code,status']);

        $messages = $conversation->messages()->with('sender:id,name')->latest('id')->limit(200)->get()->reverse()->values()
            ->map(fn ($message) => [
                'kind' => 'message',
                'id' => $message->id,
                'sender' => $message->sender->only('id', 'name'),
                'body' => $message->body,
                'created_at' => $message->created_at->toIso8601String(),
            ]);

        $offers = $conversation->offers()->with('maker:id,name')->orderBy('id')->get()
            ->map(fn ($offer) => [
                'kind' => 'offer',
                'id' => $offer->id,
                'maker' => $offer->maker->only('id', 'name'),
                'unit_price' => (string) $offer->unit_price,
                'quantity' => (string) $offer->quantity,
                'message' => $offer->message,
                'status' => $offer->status->value,
                'parent_offer_id' => $offer->parent_offer_id,
                'expires_at' => $offer->expires_at?->toIso8601String(),
                'created_at' => $offer->created_at->toIso8601String(),
                'can_respond' => $offer->isPending() && $offer->made_by !== $user->id && $conversation->isParticipant($user),
                'can_withdraw' => $offer->isPending() && $offer->made_by === $user->id,
            ]);

        return Inertia::render('Messages/Show', [
            'conversation' => [
                'id' => $conversation->id,
                'status' => $conversation->status->value,
                'listing' => $conversation->listing?->only('id', 'title', 'price'),
                'buyer' => $conversation->buyer->only('id', 'name'),
                'seller' => $conversation->seller->only('id', 'name'),
                'orders' => $conversation->orders->map->only('id', 'code', 'status'),
            ],
            'timeline' => $messages->concat($offers)->sortBy('created_at')->values(),
            'can_participate' => $conversation->isParticipant($user),
        ]);
    }
}
