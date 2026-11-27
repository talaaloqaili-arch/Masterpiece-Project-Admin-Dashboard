<?php

namespace Database\Seeders;

use App\Models\Exchange;
use App\Models\ExchangeSession;
use App\Models\Report;
use App\Models\Skill;
use App\Models\SkillListing;
use App\Models\User;
use App\Models\UserSkillListing;
use App\Notifications\ExchangeRequested;
use App\Notifications\ExchangeResponded;
use App\Notifications\NewMessage;
use App\Services\Ai\TemplateRoadmapGenerator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Listings, exchanges in every status, sessions, messages, reviews, notifications, a report and a roadmap. */
class DemoActivitySeeder extends Seeder
{
    private const LISTINGS = [
        // email, skill, type, title, description
        ['maya@skillbridge.test', 'Python', 'offer', 'Python essentials — from first lines to a small project', 'Turn your first lines of code into a small, working project. We will cover variables, loops, functions and finish with a tiny automation script you actually use.'],
        ['leo@skillbridge.test', 'Figma', 'offer', 'Design with Figma: wireframe to clickable prototype', 'From wireframe to a clickable prototype, one screen at a time. Learn frames, auto layout, components and prototyping links.'],
        ['sara@skillbridge.test', 'Social Media Marketing', 'offer', 'Content that connects: plan a social campaign', 'Plan a social campaign and tell a story people want to follow. We will build a content calendar together.'],
        ['noah@skillbridge.test', 'Excel', 'offer', 'Make sense of data with Excel', 'Explore spreadsheets and turn everyday data into clear insights with formulas, pivot tables and charts.'],
        ['lina@skillbridge.test', 'English Conversation', 'offer', 'Conversational English practice', 'Practise speaking with confidence in relaxed sessions. Bring topics you care about and we will talk!'],
        ['omar@skillbridge.test', 'Premiere Pro', 'offer', 'Edit videos that flow in Premiere Pro', 'Cut, pace and polish short videos for social media. Learn the timeline, J/L cuts and basic colour correction.'],
        ['dana@skillbridge.test', 'Laravel', 'offer', 'Build your first Laravel app', 'Routes, controllers, Blade and Eloquent — we will build a small CRUD app together, step by step.'],
        ['leo@skillbridge.test', 'Brand Identity', 'offer', 'Brand identity basics', 'Logos, colours and type that make a project feel real. Bring a project and we will build its mini brand guide.'],
        ['maya@skillbridge.test', 'Figma', 'request', 'Looking for a Figma mentor', 'I want to design the interface for my Python side project. Happy to teach Python or SQL in return.'],
        ['dana@skillbridge.test', 'SEO', 'request', 'Need help with SEO for my side project', 'My Laravel side project gets no search traffic. Looking for someone to walk me through on-page SEO basics.'],
        ['noah@skillbridge.test', 'PHP', 'request', 'Want to learn PHP basics', 'I would like to understand how websites work behind the scenes. I can teach Excel in exchange.'],
        ['sara@skillbridge.test', 'Power BI', 'request', 'Teach me Power BI dashboards', 'I want to report campaign results with nice dashboards. Can teach social media strategy in return.'],
    ];

    public function run(): void
    {
        DB::transaction(function () {
            $users = User::pluck('id', 'email');
            $skills = Skill::pluck('id', 'name');

            $listings = [];
            foreach (self::LISTINGS as [$email, $skill, $type, $title, $description]) {
                $userId = $users[$email];
                $schedule = UserSkillListing::where('user_id', $userId)->first();
                $listings[$title] = SkillListing::updateOrCreate(
                    ['user_id' => $userId, 'title' => $title],
                    [
                        'skill_id' => $skills[$skill],
                        'proficiency_level' => $type === UserSkillListing::TYPE_REQUEST ? UserSkillListing::LEARNING : null,
                        'listing_type' => $type,
                        'description' => $description,
                        'status' => UserSkillListing::STATUS_ACTIVE,
                        'day_of_week' => $schedule?->day_of_week ?? 1,
                        'start_time' => $schedule?->start_time ?? '18:00',
                        'end_time' => $schedule?->end_time ?? '20:00',
                        'timezone' => $schedule?->timezone ?? 'Asia/Amman',
                    ],
                );
            }
            // One inactive listing to demonstrate activation.
            $listings['Brand identity basics']->update(['status' => SkillListing::STATUS_INACTIVE]);

            // Re-seeding: start exchange data from a clean slate.
            Exchange::query()->delete();
            Report::query()->delete();
            DB::table('notifications')->delete();
            DB::table('ai_roadmaps')->delete();

            $user = fn (string $email) => User::where('email', $email)->first();
            $maya = $user('maya@skillbridge.test');
            $leo = $user('leo@skillbridge.test');
            $noah = $user('noah@skillbridge.test');
            $dana = $user('dana@skillbridge.test');
            $lina = $user('lina@skillbridge.test');
            $omar = $user('omar@skillbridge.test');
            $sara = $user('sara@skillbridge.test');

            // 1. ACTIVE: Maya ⇄ Leo (Figma for Python) with sessions + messages.
            $active = $this->exchange($listings['Design with Figma: wireframe to clickable prototype'], $maya, $skills['Python'], Exchange::ACTIVE,
                'Hi Leo! I would love to learn Figma for my side project. I can teach you Python in return.');
            $this->session($active, $skills['Figma'], now()->addDays(2)->setTime(18, 0), 'https://meet.google.com/abc-defg-hij', 'Frames, auto layout and a first wireframe.');
            $this->session($active, $skills['Python'], now()->addDays(5)->setTime(17, 30), 'https://meet.google.com/abc-defg-hij', 'Python basics: variables and loops.');
            $this->session($active, $skills['Figma'], now()->subDays(2)->setTime(18, 0), null, 'Intro call.', ExchangeSession::COMPLETED);
            $this->message($active, $maya, 'Hi Leo! Thanks for accepting. Does Tuesday evening work for our first Figma session?', now()->subDays(3));
            $this->message($active, $leo, 'Tuesday is perfect. I added a Google Meet link to the session. Bring a sketch of your app!', now()->subDays(3)->addHour(), true);
            $last = $this->message($active, $maya, 'Great, see you then. I will prepare a Python exercise for you too 🙂', now()->subHours(5));
            $leo->notify(new NewMessage($last->setRelation('sender', $maya)));

            // 2. PENDING: Noah → Dana (wants Laravel; offers Excel).
            $pending = $this->exchange($listings['Build your first Laravel app'], $noah, $skills['Excel'], Exchange::PENDING,
                'Hi Dana! I am trying to learn PHP and Laravel. I can teach you Excel pivot tables and dashboards in return.');
            $dana->notify(new ExchangeRequested($pending->load(['requester', 'listing'])));

            // 3. PENDING: Lina → Omar (Premiere Pro for English).
            $pending2 = $this->exchange($listings['Edit videos that flow in Premiere Pro'], $lina, $skills['English Conversation'], Exchange::PENDING,
                'Hi Omar! I saw you want to practise English — I would happily help in exchange for some Premiere Pro tips.');
            $omar->notify(new ExchangeRequested($pending2->load(['requester', 'listing'])));

            // 4. COMPLETED with reviews: Omar ⇄ Lina (English).
            $completed = $this->exchange($listings['Conversational English practice'], $omar, $skills['Premiere Pro'], Exchange::COMPLETED,
                'Hello Lina, I want to be more confident speaking English in my videos.');
            $this->session($completed, $skills['English Conversation'], now()->subDays(14)->setTime(12, 0), null, 'Small talk practice.', ExchangeSession::COMPLETED);
            $this->session($completed, $skills['English Conversation'], now()->subDays(7)->setTime(12, 0), null, 'Presenting on camera.', ExchangeSession::COMPLETED);
            $this->message($completed, $omar, 'Thank you Lina, I feel much more confident now!', now()->subDays(6), true);
            $completed->reviews()->create(['reviewer_id' => $omar->id, 'reviewee_id' => $lina->id, 'rating' => 5, 'comment' => 'Patient, friendly and well prepared. Highly recommended!']);
            $completed->reviews()->create(['reviewer_id' => $lina->id, 'reviewee_id' => $omar->id, 'rating' => 4, 'comment' => 'Great student, always on time. Thanks for the editing tips too.']);

            // 5. COMPLETED, awaiting Sara's review: Sara ⇄ Noah (Excel).
            $completed2 = $this->exchange($listings['Make sense of data with Excel'], $sara, $skills['Social Media Marketing'], Exchange::COMPLETED,
                'Hi Noah, I need Excel to report my campaign numbers.');
            $this->session($completed2, $skills['Excel'], now()->subDays(10)->setTime(16, 0), null, 'Pivot tables.', ExchangeSession::COMPLETED);
            $completed2->reviews()->create(['reviewer_id' => $noah->id, 'reviewee_id' => $sara->id, 'rating' => 5, 'comment' => 'Sara learns fast and shared brilliant marketing advice.']);

            // 6–7. Declined and cancelled requests for history.
            $rejected = $this->exchange($listings['Python essentials — from first lines to a small project'], $dana, $skills['PHP'], Exchange::REJECTED,
                'Hey Maya, could you teach me Python? I can help with PHP.');
            $dana->notify(new ExchangeResponded($rejected->load(['recipient', 'listing'])));
            $this->exchange($listings['Content that connects: plan a social campaign'], $leo, $skills['Brand Identity'], Exchange::CANCELLED,
                'Hi Sara, I would like to promote my design portfolio.');

            // A report for the admin queue.
            Report::create([
                'reporter_id' => $sara->id, 'reportable_type' => 'listing',
                'reportable_id' => $listings['Need help with SEO for my side project']->id,
                'reason' => 'other', 'description' => 'Demo report: please check this listing is in the right category.', 'status' => 'pending',
            ]);

            // A saved AI roadmap for Maya.
            $figma = Skill::find($skills['Figma']);
            $plan = app(TemplateRoadmapGenerator::class)->generate($figma, 'beginner', 6, 'Design my Python side project');
            $maya->roadmaps()->create(['skill_id' => $figma->id] + $plan);
        });
    }

    private function exchange(SkillListing $listing, User $requester, ?int $offeredSkillId, string $status, string $message): Exchange
    {
        return Exchange::create([
            'listing_id' => $listing->id,
            'requester_id' => $requester->id,
            'recipient_id' => $listing->user_id,
            'offered_skill_id' => $offeredSkillId,
            'message' => $message,
            'status' => $status,
            'started_at' => in_array($status, [Exchange::ACTIVE, Exchange::COMPLETED]) ? now()->subDays(15) : null,
            'completed_at' => $status === Exchange::COMPLETED ? now()->subDays(5) : null,
        ]);
    }

    private function session(Exchange $exchange, int $skillId, $at, ?string $link, string $notes, string $status = ExchangeSession::SCHEDULED): void
    {
        $exchange->sessions()->create([
            'skill_id' => $skillId, 'scheduled_at' => $at, 'duration_minutes' => 60,
            'status' => $status, 'meeting_link' => $link, 'notes' => $notes,
        ]);
    }

    private function message(Exchange $exchange, User $sender, string $text, $at, bool $read = false)
    {
        $message = $exchange->messages()->create(['sender_id' => $sender->id, 'message' => $text, 'read_at' => $read ? $at->copy()->addMinutes(30) : null]);
        $message->forceFill(['created_at' => $at, 'updated_at' => $at])->save();

        return $message;
    }
}
