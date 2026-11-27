<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
use App\Models\Skill;
use App\Models\User;
use App\Models\UserSkillListing;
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
            'skills' => Skill::with('category')->orderBy('name')->get()->groupBy('category.name'),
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

            if (! empty($data['teach_skill_id'])) {
                $skill = Skill::findOrFail($data['teach_skill_id']);
                $user->listings()->create([
                    'skill_id' => $skill->id,
                    'proficiency_level' => 'intermediate',
                    'title' => 'I can teach '.$skill->name,
                    'listing_type' => UserSkillListing::TYPE_OFFER,
                    'status' => UserSkillListing::STATUS_ACTIVE,
                    'day_of_week' => $data['teach_day_of_week'],
                    'start_time' => $data['teach_start_time'],
                    'end_time' => $data['teach_end_time'],
                    'timezone' => $data['teach_timezone'],
                ]);
            }
            if (! empty($data['learn_skill_id'])) {
                $skill = Skill::findOrFail($data['learn_skill_id']);
                $user->listings()->create([
                    'skill_id' => $skill->id,
                    'proficiency_level' => UserSkillListing::LEARNING,
                    'title' => 'I want to learn '.$skill->name,
                    'listing_type' => UserSkillListing::TYPE_REQUEST,
                    'status' => UserSkillListing::STATUS_ACTIVE,
                    'day_of_week' => $data['learn_day_of_week'],
                    'start_time' => $data['learn_start_time'],
                    'end_time' => $data['learn_end_time'],
                    'timezone' => $data['learn_timezone'],
                ]);
            }

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('success', 'Welcome to SkillBridge, '.$user->name.'! Start by completing your profile.');
    }
}
