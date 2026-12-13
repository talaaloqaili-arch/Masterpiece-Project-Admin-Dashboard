<?php

namespace Tests\Feature;

use App\Models\Exchange;
use App\Models\ExchangeSession;
use App\Models\ExchangeSessionAdminAction;
use App\Models\SkillListing;
use App\Models\User;
use App\Services\CreditService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SessionRequestsTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;

    private User $learner;

    private Exchange $exchange;

    protected function setUp(): void
    {
        parent::setUp();

        $this->teacher = User::factory()->create();
        $this->learner = User::factory()->create();
        $listing = SkillListing::factory()->for($this->teacher)->create();
        $this->exchange = Exchange::factory()->active()->create([
            'listing_id' => $listing->id,
            'requester_id' => $this->learner->id,
            'recipient_id' => $this->teacher->id,
        ]);
    }

    private function requestSession(?string $at = null)
    {
        return $this->actingAs($this->learner)->post(route('sessions.store', $this->exchange), [
            'skill_id' => $this->exchange->listing->skill_id,
            'scheduled_at' => $at ?? now()->addDays(2)->format('Y-m-d H:i'),
            'duration_minutes' => 60,
            'notes' => 'Please focus on the basics.',
        ]);
    }

    private function grantLearnerCredit(): void
    {
        app(CreditService::class)->grantSignupBonus($this->learner);
    }

    public function test_learner_requests_a_session_and_only_the_provider_can_accept_it(): void
    {
        $this->grantLearnerCredit();

        $this->requestSession()->assertRedirect();
        $session = $this->exchange->sessions()->firstOrFail();

        $this->assertSame(ExchangeSession::PENDING, $session->status);
        $this->assertSame($this->learner->id, $session->requested_by_id);
        $this->assertSame($this->learner->id, $session->learner_id);
        $this->assertSame($this->teacher->id, $session->teacher_id);
        $this->assertSame(0, app(CreditService::class)->balance($this->learner));

        $this->actingAs($this->learner)->patch(route('sessions.accept', $session))->assertForbidden();
        $this->actingAs(User::factory()->create())->patch(route('sessions.accept', $session))->assertForbidden();
        $this->actingAs($this->teacher)->patch(route('sessions.accept', $session))->assertRedirect();

        $this->assertSame(ExchangeSession::ACCEPTED, $session->fresh()->status);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->learner->id,
            'type' => 'SessionStatusChanged',
        ]);
    }

    public function test_provider_rejection_returns_the_learning_credit(): void
    {
        $this->grantLearnerCredit();
        $this->requestSession()->assertRedirect();
        $session = $this->exchange->sessions()->firstOrFail();

        $this->actingAs($this->teacher)->patch(route('sessions.reject', $session))->assertRedirect();

        $this->assertSame(ExchangeSession::REJECTED, $session->fresh()->status);
        $this->assertSame(1, app(CreditService::class)->balance($this->learner));
        $this->assertDatabaseHas('credit_system', [
            'user_id' => $this->learner->id,
            'exchange_session_id' => $session->id,
            'type' => 'learning_refund',
            'amount' => 1,
        ]);
    }

    public function test_learner_can_withdraw_pending_request_and_either_participant_can_cancel_before_start(): void
    {
        $this->grantLearnerCredit();
        $this->requestSession()->assertRedirect();
        $pending = $this->exchange->sessions()->firstOrFail();

        $this->actingAs($this->learner)->patch(route('sessions.cancel', $pending))->assertRedirect();
        $this->assertSame(ExchangeSession::CANCELLED, $pending->fresh()->status);
        $this->assertSame(1, app(CreditService::class)->balance($this->learner));

        $this->requestSession(now()->addDays(3)->format('Y-m-d H:i'))
            ->assertRedirect(route('exchanges.show', $this->exchange).'#sessions')
            ->assertSessionHasNoErrors();
        $accepted = $this->exchange->sessions()->where('status', ExchangeSession::PENDING)->firstOrFail();
        $this->assertSame(ExchangeSession::PENDING, $accepted->status);
        $this->actingAs($this->teacher)->patch(route('sessions.accept', $accepted))->assertRedirect();
        $this->actingAs($this->teacher)->patch(route('sessions.cancel', $accepted))->assertRedirect();

        $this->assertSame(ExchangeSession::CANCELLED, $accepted->fresh()->status);
        $this->assertSame(1, app(CreditService::class)->balance($this->learner));
    }

    public function test_overlapping_accepted_sessions_block_a_provider_from_accepting_a_request(): void
    {
        $this->grantLearnerCredit();
        $start = now()->addDays(2)->setTime(15, 0);
        $this->requestSession($start->format('Y-m-d H:i'))->assertRedirect();
        $request = $this->exchange->sessions()->firstOrFail();

        ExchangeSession::create([
            'exchange_id' => $this->exchange->id,
            'skill_id' => $request->skill_id,
            'teacher_id' => $this->teacher->id,
            'learner_id' => $this->learner->id,
            'requested_by_id' => $this->learner->id,
            'scheduled_at' => $start,
            'duration_minutes' => 60,
            'status' => ExchangeSession::ACCEPTED,
        ]);

        $this->actingAs($this->teacher)->patch(route('sessions.accept', $request))
            ->assertSessionHasErrors('scheduled_at');

        $this->assertSame(ExchangeSession::PENDING, $request->fresh()->status);
    }

    public function test_unrelated_users_cannot_access_session_actions_or_private_session_lists(): void
    {
        $this->grantLearnerCredit();
        $this->requestSession()->assertRedirect();
        $session = $this->exchange->sessions()->firstOrFail();
        $outsider = User::factory()->create();

        $this->actingAs($outsider)->patch(route('sessions.accept', $session))->assertForbidden();
        $this->actingAs($outsider)->get(route('exchanges.show', $this->exchange))->assertForbidden();
        $this->actingAs($outsider)->get(route('sessions.index'))->assertOk()->assertDontSee('Please focus on the basics.');
    }

    public function test_admin_status_changes_require_and_record_a_reason(): void
    {
        $this->grantLearnerCredit();
        $this->requestSession()->assertRedirect();
        $session = $this->exchange->sessions()->firstOrFail();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->patch(route('admin.sessions.update', $session), [
            'status' => ExchangeSession::ACCEPTED,
        ])->assertSessionHasErrors('reason');
        $this->assertSame(ExchangeSession::PENDING, $session->fresh()->status);
        $this->assertDatabaseCount('exchange_session_admin_actions', 0);

        $this->actingAs($admin)->patch(route('admin.sessions.update', $session), [
            'status' => ExchangeSession::ACCEPTED,
            'reason' => 'Provider unavailable; admin verified the request.',
        ])->assertRedirect(route('admin.sessions.show', $session));

        $this->assertSame(ExchangeSession::ACCEPTED, $session->fresh()->status);
        $this->assertDatabaseHas('exchange_session_admin_actions', [
            'exchange_session_id' => $session->id,
            'admin_id' => $admin->id,
            'from_status' => ExchangeSession::PENDING,
            'to_status' => ExchangeSession::ACCEPTED,
            'reason' => 'Provider unavailable; admin verified the request.',
        ]);
        $this->assertInstanceOf(ExchangeSessionAdminAction::class, $session->adminActions()->first());
    }
}
