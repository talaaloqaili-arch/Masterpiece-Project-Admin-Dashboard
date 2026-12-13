<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\ExchangeSession;
use App\Services\CreditService;
use Illuminate\Http\Request;

class CreditRequestController extends Controller
{
    public function __construct(private CreditService $credits) {}

    public function store(Request $request, ExchangeSession $session)
    {
        $this->credits->requestTeachingCredit($request->user(), $session);

        return back()->with('success', 'Your teaching credit request was sent to an administrator.');
    }
}
