<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
use App\Models\User;
use App\Services\CreditService;
use App\Services\PlatformSettings;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class RegisterController extends Controller
{
    public function __construct(private PlatformSettings $settings, private CreditService $credits) {}

    public function create()
    {
        return view('auth.register', [
            'open' => (bool) $this->settings->get('allow_registration'),
        ]);
    }

    public function store(RegisterRequest $request)
    {
        abort_unless($this->settings->get('allow_registration'), 403, 'Registration is currently closed.');

        $data = $request->validated();

        $user = DB::transaction(function () use ($data) {
            $user = new User([
                'name' => $data['name'],
                'email' => strtolower($data['email']),
                'password' => $data['password'], // hashed by the "hashed" cast
            ]);
            $user->role = User::ROLE_STUDENT; // public registration never creates admins
            $user->is_active = true;
            $user->save();
            $this->credits->grantSignupBonus($user);

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('success', 'Welcome to SkillBridge, '.$user->name.'! Start by completing your profile.');
    }
}
