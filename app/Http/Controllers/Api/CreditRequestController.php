<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CreditRequest;
use App\Services\CreditService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CreditRequestController extends Controller
{
    public function __construct(private CreditService $credits) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(CreditRequest::STATUSES)],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);
        $status = $filters['status'] ?? CreditRequest::PENDING;
        $requests = $this->withDetails(CreditRequest::query())
            ->where('status', $status)
            ->latest()
            ->paginate($filters['per_page'] ?? 15)
            ->withQueryString();

        return response()->json([
            'data' => collect($requests->items())->map(fn (CreditRequest $request) => $this->requestData($request)),
            'meta' => [
                'current_page' => $requests->currentPage(),
                'last_page' => $requests->lastPage(),
                'total' => $requests->total(),
            ],
        ]);
    }

    public function show(CreditRequest $creditRequest): JsonResponse
    {
        $creditRequest = $this->withDetails(CreditRequest::query())->findOrFail($creditRequest->id);

        return response()->json(['data' => $this->requestData($creditRequest)]);
    }

    public function update(Request $request, CreditRequest $creditRequest): JsonResponse
    {
        $data = $request->validate([
            'decision' => ['required', Rule::in([CreditRequest::APPROVED, CreditRequest::REJECTED])],
            'review_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->credits->reviewRequest(
            $request->user(),
            $creditRequest,
            $data['decision'],
            $data['review_note'] ?? null
        );

        $creditRequest = $this->withDetails(CreditRequest::query())->findOrFail($creditRequest->id);

        return response()->json([
            'message' => 'Credit request '.$creditRequest->status.'.',
            'data' => $this->requestData($creditRequest),
        ]);
    }
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'reason' => ['nullable', 'string', 'max:500'],
            'status' => ['sometimes', 'string', 'max:50'],
        ]);

        $creditRequest = CreditRequest::create([
            'user_id' => $data['user_id'],
            'amount' => $data['amount'],
            'reason' => $data['reason'] ?? null,
            'status' => $data['status'] ?? 'pending',
        ]);

        return response()->json([
            'message' => 'Credit request created.',
            'data' => $creditRequest,
        ], 201);
    }

    private function withDetails(Builder $query): Builder
    {
        return $query->with([
            'user:id,name,email',
            'session.exchange.requester:id,name',
            'session.exchange.recipient:id,name',
            'session.exchange.listing:id,title',
            'session.skill:id,name',
            'reviewer:id,name',
        ]);
    }

    private function requestData(CreditRequest $creditRequest): array
    {
        $session = $creditRequest->session;
        $exchange = $session?->exchange;

        return [
            'id' => $creditRequest->id,
            'status' => $creditRequest->status,
            'created_at' => $creditRequest->created_at,
            'review_note' => $creditRequest->review_note,
            'reviewed_at' => $creditRequest->reviewed_at,
            'user' => $creditRequest->user ? [
                'id' => $creditRequest->user->id,
                'name' => $creditRequest->user->name,
                'email' => $creditRequest->user->email,
            ] : null,
            'reviewer' => $creditRequest->reviewer ? [
                'name' => $creditRequest->reviewer->name,
            ] : null,
            'session' => $session ? [
                'skill' => $session->skill?->name,
                'scheduled_at' => $session->scheduled_at,
                'exchange' => $exchange ? [
                    'requester' => $exchange->requester?->name,
                    'recipient' => $exchange->recipient?->name,
                    'listing' => $exchange->listing?->title,
                ] : null,
            ] : null,
        ];
    }
}
