<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SkillListing;
use Illuminate\Http\Request;

class ListingController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', 'in:offer,request'],
            'status' => ['nullable', 'in:active,inactive'],
        ]);

        return view('admin.listings', [
            'listings' => SkillListing::with(['user', 'skill'])->withCount('exchanges')
                ->when($filters['q'] ?? null, fn ($q, $t) => $q->where('title', 'like', "%{$t}%"))
                ->when($filters['type'] ?? null, fn ($q, $t) => $q->where('listing_type', $t))
                ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
                ->latest()->paginate(15)->withQueryString(),
            'filters' => $filters,
        ]);
    }

    public function toggle(SkillListing $listing)
    {
        $listing->update(['status' => $listing->isActive() ? SkillListing::STATUS_INACTIVE : SkillListing::STATUS_ACTIVE]);

        return back()->with('success', 'Listing '.($listing->isActive() ? 'activated' : 'deactivated').'.');
    }

    public function destroy(SkillListing $listing)
    {
        $listing->delete();

        return back()->with('success', 'Listing deleted (including its exchange history).');
    }
}
