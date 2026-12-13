<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Exchange;
use App\Services\ExchangeService;
use Illuminate\Http\Request;

class MessageController extends Controller
{
    public function __construct(private ExchangeService $exchanges) {}

    /** Inbox: one conversation per exchange; ?exchange= opens a thread. */
    public function index(Request $request)
    {
        $me = $request->user();
        $conversations = $me->exchanges()
            ->whereIn('status', [Exchange::PENDING, Exchange::ACTIVE, Exchange::COMPLETED])
            ->with(['requester', 'recipient', 'listing'])
            ->withCount(['messages as unread_count' => fn ($q) => $q->where('sender_id', '!=', $me->id)->whereNull('read_at')])
            ->withMax('messages', 'created_at')
            ->orderByDesc('messages_max_created_at')->orderByDesc('updated_at')
            ->get();

        $current = null;
        $thread = collect();
        if ($id = $request->integer('exchange')) {
            $current = Exchange::with(['requester', 'recipient', 'listing'])->findOrFail($id);
            $this->authorize('message', $current);
            $this->exchanges->markMessagesRead($current, $me);
            $thread = $current->messages()->with('sender')->get();
            $conversations->firstWhere('id', $current->id)?->setAttribute('unread_count', 0);
        }

        return view('dashboard.messages', [
            'conversations' => $conversations,
            'current' => $current,
            'thread' => $thread,
        ]);
    }

    public function store(Request $request, Exchange $exchange)
    {
        $this->authorize('message', $exchange);
        $data = $request->validate(['message' => ['required', 'string', 'max:2000']]);
        $this->exchanges->sendMessage($exchange, $request->user(), trim($data['message']));

        return redirect()->to(route('messages.index', ['exchange' => $exchange->id]).'#latest');
    }
}
