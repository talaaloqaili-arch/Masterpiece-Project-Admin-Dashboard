<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Signs out users whose account was suspended by an administrator. */
class EnsureAccountIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->is_active) {
            if ($request->hasSession()) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Your account has been suspended. Please contact the SkillBridge team.',
                ], 403);
            }

            return redirect()->route($user->isAdmin() ? 'admin.login' : 'login')->withErrors([
                'email' => 'Your account has been suspended. Please contact the SkillBridge team.',
            ]);
        }

        if (
            $user
            && $user->role === User::ROLE_STUDENT
            && (! $user->last_active_at || $user->last_active_at->lt(now()->subMinutes(5)))
        ) {
            $user->forceFill(['last_active_at' => now()])->saveQuietly();
        }

        return $next($request);
    }
}
