<?php

namespace Database\Seeders;

use App\Models\Skill;
use App\Models\User;
use App\Models\UserSkillListing;
use App\Services\CreditService;
use Illuminate\Database\Seeder;

/**
 * Demo accounts. Every password is "Password123" and is stored as a bcrypt hash
 * (via the User model's "hashed" cast) — never as plain text.
 */
class UserSeeder extends Seeder
{
    public const PASSWORD = 'Password123';

    /** name => [email, bio, [skill => level], [wanted skills], [[day, start, end]]] */
    public const STUDENTS = [
        'Maya Haddad' => ['maya@skillbridge.test', 'Computer science student who loves automating boring tasks with Python. Curious about design.',
            ['Python' => 'advanced', 'SQL' => 'intermediate'], ['Figma', 'User Research'], [[1, '18:00', '20:00'], [3, '18:00', '20:00']]],
        'Leo Nasser' => ['leo@skillbridge.test', 'Product design student. I prototype everything in Figma and want to learn to code my designs.',
            ['Figma' => 'expert', 'Brand Identity' => 'advanced'], ['Python', 'JavaScript'], [[2, '17:00', '19:00'], [6, '10:00', '13:00']]],
        'Sara Khalil' => ['sara@skillbridge.test', 'Marketing major running social pages for two student clubs.',
            ['Social Media Marketing' => 'advanced', 'Copywriting' => 'intermediate'], ['Excel', 'Power BI'], [[0, '16:00', '18:00']]],
        'Noah Saleh' => ['noah@skillbridge.test', 'Data analysis enthusiast. Excel wizard, learning to tell stories with data.',
            ['Excel' => 'expert', 'Statistics' => 'intermediate'], ['PHP', 'Social Media Marketing'], [[4, '19:00', '21:00']]],
        'Lina Mansour' => ['lina@skillbridge.test', 'Languages student — happy to help you practise English or Arabic.',
            ['English Conversation' => 'expert', 'Arabic' => 'expert'], ['Premiere Pro'], [[1, '12:00', '14:00'], [5, '15:00', '17:00']]],
        'Omar Fares' => ['omar@skillbridge.test', 'I edit videos for YouTube creators and want to improve my spoken English.',
            ['Premiere Pro' => 'advanced', 'CapCut' => 'expert'], ['English Conversation'], [[2, '20:00', '22:00']]],
        'Dana Yousef' => ['dana@skillbridge.test', 'Full-stack learner building Laravel apps. Looking for marketing tips for my side project.',
            ['PHP' => 'advanced', 'Laravel' => 'intermediate', 'JavaScript' => 'intermediate'], ['SEO', 'Excel'], [[3, '17:00', '19:00']]],
    ];

    public function run(): void
    {
        $admin = User::firstOrNew(['email' => 'admin@skillbridge.test']);
        $admin->fill(['name' => 'SkillBridge Admin', 'password' => self::PASSWORD, 'bio' => 'Platform administrator.']);
        $admin->role = User::ROLE_ADMIN;
        $admin->is_active = true;
        $admin->email_verified_at = now();
        $admin->save();

        $skills = Skill::pluck('id', 'name');

        foreach (self::STUDENTS as $name => [$email, $bio, $known, $wanted, $slots]) {
            $user = User::firstOrNew(['email' => $email]);
            $user->fill(['name' => $name, 'password' => self::PASSWORD, 'bio' => $bio]);
            $user->role = User::ROLE_STUDENT;
            $user->is_active = true;
            $user->email_verified_at = now();
            $user->save();
            app(CreditService::class)->grantSignupBonus($user);
            [$day, $start, $end] = $slots[0] ?? [1, '18:00', '20:00'];

            foreach ($known as $skill => $level) {
                $user->listings()->updateOrCreate([
                    'skill_id' => $skills[$skill],
                    'listing_type' => UserSkillListing::TYPE_OFFER,
                    'title' => 'I can teach '.$skill,
                ], [
                    'proficiency_level' => $level,
                    'description' => null,
                    'status' => UserSkillListing::STATUS_INACTIVE,
                    'day_of_week' => $day,
                    'start_time' => $start,
                    'end_time' => $end,
                    'timezone' => 'Asia/Amman',
                ]);
            }
            foreach ($wanted as $skill) {
                $user->listings()->updateOrCreate([
                    'skill_id' => $skills[$skill],
                    'listing_type' => UserSkillListing::TYPE_REQUEST,
                    'title' => 'I want to learn '.$skill,
                ], [
                    'proficiency_level' => UserSkillListing::LEARNING,
                    'description' => null,
                    'status' => UserSkillListing::STATUS_INACTIVE,
                    'day_of_week' => $day,
                    'start_time' => $start,
                    'end_time' => $end,
                    'timezone' => 'Asia/Amman',
                ]);
            }
        }
    }
}
