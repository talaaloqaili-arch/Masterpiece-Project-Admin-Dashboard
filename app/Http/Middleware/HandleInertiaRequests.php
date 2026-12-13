<?php

namespace App\Http\Middleware;

use App\Models\CreditRequest;
use App\Models\ExchangeSession;
use App\Models\Message;
use App\Models\Report;
use App\Services\PlatformSettings;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'inertia';

    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'auth' => fn () => [
                'user' => $request->user() ? [
                    'id' => $request->user()->id,
                    'name' => $request->user()->name,
                    'email' => $request->user()->email,
                    'role' => $request->user()->role,
                    'photoUrl' => $request->user()->photoUrl(),
                    'initials' => $request->user()->initials(),
                ] : null,
            ],
            'csrfToken' => fn () => csrf_token(),
            'flash' => fn () => [
                'success' => $request->session()->get('success'),
                'error' => $request->session()->get('error'),
            ],
            'old' => fn () => [
                'name' => $request->session()->getOldInput('name'),
                'email' => $request->session()->getOldInput('email'),
                'skill_id' => $request->session()->getOldInput('skill_id'),
                'title' => $request->session()->getOldInput('title'),
                'description' => $request->session()->getOldInput('description'),
                'proficiency_level' => $request->session()->getOldInput('proficiency_level'),
                'day_of_week' => $request->session()->getOldInput('day_of_week'),
                'timezone' => $request->session()->getOldInput('timezone'),
                'start_time' => $request->session()->getOldInput('start_time'),
                'end_time' => $request->session()->getOldInput('end_time'),
                'listing_type' => $request->session()->getOldInput('listing_type'),
                'status' => $request->session()->getOldInput('status'),
                'target_level' => $request->session()->getOldInput('target_level'),
                'duration' => $request->session()->getOldInput('duration'),
                'custom_weeks' => $request->session()->getOldInput('custom_weeks'),
                'hours_per_week' => $request->session()->getOldInput('hours_per_week'),
                'goal' => $request->session()->getOldInput('goal'),
            ],
            'navigation' => fn () => $this->navigationCounts($request),
            'platform' => fn () => app(PlatformSettings::class)->all(),
            'urls' => fn () => [
                'home' => route('home'),
                'exploreSkills' => route('explore.skills'),
                'listingsBrowse' => route('listings.browse'),
                'how' => route('how'),
                'about' => route('about'),
                'assistant' => route('assistant'),
                'login' => route('login'),
                'loginStore' => route('login.store'),
                'googleRedirect' => route('auth.google.redirect'),
                'register' => route('register'),
                'adminLogin' => route('admin.login'),
                'adminLoginStore' => route('admin.login.store'),
                'logout' => route('logout'),
                'adminLogout' => route('admin.logout'),
                'notifications' => route('notifications.index'),
                'dashboard' => route('dashboard'),
                'profile' => route('profile.edit'),
                'profileUpdate' => route('profile.update'),
                'mySkills' => route('my-skills.index'),
                'learningSkills' => route('my-skills.learning'),
                'skillStore' => route('my-skills.store'),
                'availability' => route('availability.index'),
                'myListings' => route('listings.mine'),
                'createListing' => route('listings.create'),
                'students' => route('students.index'),
                'matches' => route('students.matches'),
                'exchangeRequests' => route('exchanges.requests'),
                'activeExchanges' => route('exchanges.active'),
                'sessions' => route('sessions.index'),
                'messages' => route('messages.index'),
                'reviews' => route('reviews.index'),
                'roadmaps' => route('roadmaps.index'),
                'settings' => route('settings.edit'),
                'settingsEmail' => route('settings.email'),
                'settingsPassword' => route('settings.password'),
                'settingsDestroy' => route('settings.destroy'),
                'notificationsReadAll' => route('notifications.read-all'),
                'reports' => route('reports.store'),
                'adminDashboard' => route('admin.dashboard'),
                'adminUsers' => route('admin.users.index'),
                'adminCategories' => route('admin.categories.index'),
                'adminSkills' => route('admin.skills.index'),
                'adminListings' => route('admin.listings.index'),
                'adminExchanges' => route('admin.exchanges.index'),
                'adminPayments' => route('admin.payments.index'),
                'adminSessions' => route('admin.sessions.index'),
                'adminReports' => route('admin.reports.index'),
                'adminCredits' => route('admin.credits.index'),
                'adminSettings' => route('admin.settings.edit'),
            ],
            'logoUrl' => fn () => asset('images/logo-footer.png'),
            'assets' => fn () => [
                'heroImage' => asset('images/skillbridge-hero-illustration.jpg'),
                'authVideo' => asset('vedio/istockphoto-2261192314-640_adpp_is.mp4'),
            ],
            'currentRoute' => fn () => $request->route()?->getName(),
        ];
    }

    private function navigationCounts(Request $request): array
    {
        $user = $request->user();

        if (! $user) {
            return [];
        }

        $counts = [
            'unreadNotifications' => $user->unreadNotifications()->count(),
        ];

        if ($user->isAdmin()) {
            return $counts + [
                'pendingReports' => Report::where('status', 'pending')->count(),
                'pendingCredits' => CreditRequest::where('status', CreditRequest::PENDING)->count(),
                'pendingSessions' => ExchangeSession::where('status', ExchangeSession::PENDING)->count(),
            ];
        }

        return $counts + [
            'pendingExchanges' => $user->receivedExchanges()->where('status', 'pending')->count(),
            'unreadMessages' => Message::whereIn('exchange_id', $user->exchanges()->select('id'))
                ->where('sender_id', '!=', $user->id)
                ->whereNull('read_at')
                ->count(),
        ];
    }
}
