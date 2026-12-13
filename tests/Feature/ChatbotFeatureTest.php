<?php

namespace Tests\Feature;

use App\Models\ChatConversation;
use App\Models\Category;
use App\Models\Skill;
use App\Models\User;
use App\Models\UserSkillListing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class ChatbotFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.ollama.url' => 'http://ollama.test',
            'services.ollama.model' => 'qwen3:8b',
            'services.ollama.timeout' => 20,
            'services.ollama.keep_alive' => '30m',
        ]);
    }

    public function test_widget_renders_on_home_and_authenticated_dashboard(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('data-chatbot-widget', false)
            ->assertSee('Hello! How can I help you?', false)
            ->assertSee('role="dialog"', false);

        $this->actingAs(User::factory()->create())
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('data-chatbot-widget', false);
    }

    public function test_chatbot_entry_redirects_home_and_opens_the_widget(): void
    {
        $this->get(route('chatbot.index'))
            ->assertRedirect(route('home', ['chat' => 'open']));

        $this->get(route('home', ['chat' => 'open']))
            ->assertOk()
            ->assertSee('data-auto-open="1"', false);
    }

    public function test_new_chat_redirect_does_not_reuse_a_requested_conversation(): void
    {
        $user = User::factory()->create();
        $conversation = ChatConversation::create([
            'user_id' => $user->getKey(),
            'title' => 'Previous conversation',
        ]);

        $this->actingAs($user)
            ->get(route('chatbot.index', [
                'conversation_id' => $conversation->getKey(),
                'new' => 1,
            ]))
            ->assertRedirect(route('home', ['chat' => 'open', 'new' => '1']));

        $this->get(route('home', ['chat' => 'open', 'new' => '1']))
            ->assertOk()
            ->assertSee('data-start-new="1"', false)
            ->assertSee('data-requested-conversation-id=""', false);
    }

    public function test_guest_conversation_is_owned_by_the_hashed_session(): void
    {
        $this->fakeOllama();
        $sessionId = Str::random(40);

        $response = $this->withCredentials()
            ->withCookie(config('session.cookie'), $sessionId)
            ->postJson(route('chatbot.message'), ['message' => 'What can I learn?'])
            ->assertOk()
            ->assertJsonPath('success', true);

        $conversation = ChatConversation::findOrFail($response->json('conversation_id'));

        $this->assertNull($conversation->getAttribute('user_id'));
        $this->assertSame(hash('sha256', $sessionId), $conversation->getAttribute('session_key'));
        $this->withCookie(config('session.cookie'), $sessionId)
            ->getJson(route('chatbot.history', $conversation))
            ->assertOk()
            ->assertJsonPath('id', $conversation->getKey());
    }

    public function test_authenticated_conversation_history_is_persisted_and_private(): void
    {
        $this->fakeOllama('A catalog-based answer.');
        Http::preventStrayRequests();
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $response = $this->actingAs($owner)
            ->postJson(route('chatbot.message'), ['message' => 'Tell me about Figma'])
            ->assertOk();

        $conversation = ChatConversation::findOrFail($response->json('conversation_id'));
        $this->assertSame($owner->getKey(), $conversation->getAttribute('user_id'));
        $this->assertNull($conversation->getAttribute('session_key'));
        $this->assertSame(2, $conversation->messages()->count());

        $this->actingAs($otherUser)
            ->getJson(route('chatbot.history', $conversation))
            ->assertNotFound();
        $this->actingAs($otherUser)
            ->postJson(route('chatbot.message'), [
                'message' => 'Should not be sent',
                'conversation_id' => $conversation->getKey(),
            ])
            ->assertNotFound();

        $this->actingAs($owner)
            ->getJson(route('chatbot.history', $conversation))
            ->assertOk()
            ->assertJsonPath('title', 'Tell me about Figma')
            ->assertJsonPath('messages.0.role', 'user')
            ->assertJsonPath('messages.1.content', 'A catalog-based answer.');

        Http::assertSentCount(1);
    }

    public function test_history_returns_only_the_latest_100_messages(): void
    {
        $user = User::factory()->create();
        $conversation = ChatConversation::create([
            'user_id' => $user->getKey(),
            'title' => 'Long conversation',
        ]);

        for ($number = 1; $number <= 105; $number++) {
            $conversation->messages()->create([
                'role' => $number % 2 ? 'user' : 'assistant',
                'content' => 'message-'.$number,
            ]);
        }

        $response = $this->actingAs($user)
            ->getJson(route('chatbot.history', $conversation))
            ->assertOk();

        $this->assertCount(100, $response->json('messages'));
        $this->assertSame('message-6', $response->json('messages.0.content'));
        $this->assertSame('message-105', $response->json('messages.99.content'));
    }

    public function test_ollama_receives_active_teaching_offers_and_learning_requests_from_database(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->create(['name' => 'DatabaseSkillCategory']);
        $offerSkill = Skill::factory()->create([
            'category_id' => $category->getKey(),
            'name' => 'DatabaseSkillOffer',
            'description' => 'DatabaseSkillOfferDescription',
        ]);
        UserSkillListing::factory()->for($user)->create([
            'skill_id' => $offerSkill->getKey(),
            'title' => 'TeachingOfferMarker',
            'description' => 'TeachingOfferDescription',
            'day_of_week' => 1,
            'start_time' => '18:30',
            'end_time' => '20:00',
            'timezone' => 'Asia/Amman',
        ]);
        $requestSkill = Skill::factory()->create([
            'category_id' => $category->getKey(),
            'name' => 'DatabaseSkillRequest',
            'description' => 'DatabaseSkillRequestDescription',
        ]);
        UserSkillListing::factory()->for($user)->request()->create([
            'skill_id' => $requestSkill->getKey(),
            'title' => 'LearningRequestMarker',
            'description' => 'LearningRequestDescription',
            'day_of_week' => 1,
            'start_time' => '18:30',
            'end_time' => '20:00',
            'timezone' => 'Asia/Amman',
        ]);
        UserSkillListing::factory()->for($user)->inactive()->create([
            'title' => 'InactiveListingMarker',
        ]);
        $inactiveOwner = User::factory()->suspended()->create();
        UserSkillListing::factory()->for($inactiveOwner)->create([
            'title' => 'InactiveOwnerListingMarker',
        ]);
        $this->fakeOllama();

        $this->actingAs($user)
            ->postJson(route('chatbot.message'), ['message' => 'What can I learn and teach?'])
            ->assertOk();

        Http::assertSent(function (ClientRequest $request) {
            $payload = $request->data();
            $systemMessage = $payload['messages'][0]['content'];
            $catalogMarker = "Active SkillBridge teaching offers and learning requests from the database (JSON data):\n";
            $catalog = json_decode(substr($systemMessage, strpos($systemMessage, $catalogMarker) + \strlen($catalogMarker)), true);

            return $request->url() === 'http://ollama.test/api/chat'
                && $payload['model'] === 'qwen3:8b'
                && $payload['stream'] === false
                && $payload['think'] === false
                && $payload['keep_alive'] === '30m'
                && $payload['messages'][0]['role'] === 'system'
                && $payload['messages'][1] === ['role' => 'user', 'content' => 'What can I learn and teach?']
                && $catalog === [
                    [
                        'name' => 'TeachingOfferMarker',
                        'description' => 'TeachingOfferDescription',
                        'type' => 'offer',
                        'skill' => [
                            'name' => 'DatabaseSkillOffer',
                            'description' => 'DatabaseSkillOfferDescription',
                            'category' => 'DatabaseSkillCategory',
                        ],
                        'proficiency_level' => 'intermediate',
                        'schedule' => [
                            'day' => 'Monday',
                            'start_time' => '18:30',
                            'end_time' => '20:00',
                            'timezone' => 'Asia/Amman',
                        ],
                    ],
                    [
                        'name' => 'LearningRequestMarker',
                        'description' => 'LearningRequestDescription',
                        'type' => 'request',
                        'skill' => [
                            'name' => 'DatabaseSkillRequest',
                            'description' => 'DatabaseSkillRequestDescription',
                            'category' => 'DatabaseSkillCategory',
                        ],
                        'proficiency_level' => 'learning',
                        'schedule' => [
                            'day' => 'Monday',
                            'start_time' => '18:30',
                            'end_time' => '20:00',
                            'timezone' => 'Asia/Amman',
                        ],
                    ],
                ]
                && ! str_contains($systemMessage, 'InactiveListingMarker')
                && ! str_contains($systemMessage, 'InactiveOwnerListingMarker');
        });
    }

    public function test_ollama_receives_only_the_latest_20_history_messages(): void
    {
        $user = User::factory()->create();
        $conversation = ChatConversation::create([
            'user_id' => $user->getKey(),
            'title' => 'Context conversation',
        ]);

        for ($number = 1; $number <= 22; $number++) {
            $conversation->messages()->create([
                'role' => $number % 2 ? 'user' : 'assistant',
                'content' => 'history-'.$number,
            ]);
        }

        $this->fakeOllama();
        $this->actingAs($user)
            ->postJson(route('chatbot.message'), [
                'message' => 'latest-user-message',
                'conversation_id' => $conversation->getKey(),
            ])
            ->assertOk();

        Http::assertSent(function (ClientRequest $request) {
            $messages = $request->data()['messages'];

            return \count($messages) === 22
                && $messages[0]['role'] === 'system'
                && $messages[1]['content'] === 'history-3'
                && $messages[20]['content'] === 'history-22'
                && $messages[21] === ['role' => 'user', 'content' => 'latest-user-message'];
        });
    }

    public function test_ollama_response_language_follows_the_latest_message_not_history(): void
    {
        $user = User::factory()->create();
        $conversation = ChatConversation::create([
            'user_id' => $user->getKey(),
            'title' => 'Language preference',
        ]);
        $conversation->messages()->createMany([
            ['role' => 'user', 'content' => 'أجب بالعربية من فضلك'],
            ['role' => 'assistant', 'content' => 'بالطبع، سأجيب بالعربية.'],
        ]);
        Http::fake([
            'ollama.test/*' => Http::sequence()
                ->push(['message' => ['content' => 'Here is an English answer.']])
                ->push(['message' => ['content' => 'Here is an English answer.']])
                ->push(['message' => ['content' => 'هذه إجابة باللغة العربية.']]),
        ]);

        $englishMessage = 'What skills can I learn?';
        $this->actingAs($user)
            ->postJson(route('chatbot.message'), [
                'message' => $englishMessage,
                'conversation_id' => $conversation->getKey(),
            ])
            ->assertOk()
            ->assertJsonPath('reply', 'Here is an English answer.');

        Http::assertSent(fn (ClientRequest $request) =>
            str_contains($request->data()['messages'][0]['content'], 'LANGUAGE REQUIREMENT: Respond entirely in English.')
            && $request->data()['messages'][1]['content'] === 'أجب بالعربية من فضلك'
            && $request->data()['messages'][count($request->data()['messages']) - 1]['content'] === $englishMessage
        );

        $arabicMessage = 'ما المهارات التي يمكنني تعلمها؟';
        $this->postJson(route('chatbot.message'), [
            'message' => $arabicMessage,
            'conversation_id' => $conversation->getKey(),
        ])
            ->assertOk()
            ->assertJsonPath('reply', 'هذه إجابة باللغة العربية.');

        Http::assertSent(fn (ClientRequest $request) =>
            str_contains($request->data()['messages'][0]['content'], 'تعليمات اللغة: أجب باللغة العربية فقط')
            && $request->data()['messages'][count($request->data()['messages']) - 1]['content'] === $arabicMessage
        );
        Http::assertSentCount(3);
    }

    public function test_empty_message_fails_validation_without_calling_ollama(): void
    {
        $this->fakeOllama();

        $this->postJson(route('chatbot.message'), ['message' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('message');

        Http::assertNothingSent();
        $this->assertDatabaseCount('chat_conversations', 0);
    }

    public function test_ollama_failure_returns_502_without_creating_a_conversation(): void
    {
        Http::fake(['ollama.test/*' => Http::response(['error' => 'offline'], 503)]);

        $this->postJson(route('chatbot.message'), ['message' => 'Hello'])
            ->assertStatus(502)
            ->assertJsonPath('success', false);

        $this->assertDatabaseCount('chat_conversations', 0);
        $this->assertDatabaseCount('chat_messages', 0);
    }

    public function test_ollama_connection_failure_returns_502_without_saving(): void
    {
        Http::fake(fn () => throw new ConnectionException('Connection refused.'));

        $this->postJson(route('chatbot.message'), ['message' => 'Hello'])
            ->assertStatus(502)
            ->assertJsonPath('success', false);

        $this->assertDatabaseCount('chat_conversations', 0);
        $this->assertDatabaseCount('chat_messages', 0);
    }

    public function test_empty_ollama_content_fails_safely_without_saving_messages(): void
    {
        Http::fake(['ollama.test/*' => Http::response(['message' => ['content' => '  ']])]);

        $this->postJson(route('chatbot.message'), ['message' => 'Hello'])
            ->assertStatus(502)
            ->assertJsonPath('success', false);

        $this->assertDatabaseCount('chat_conversations', 0);
        $this->assertDatabaseCount('chat_messages', 0);
    }

    public function test_guest_cannot_access_an_authenticated_conversation(): void
    {
        Http::preventStrayRequests();
        $user = User::factory()->create();
        $conversation = ChatConversation::create([
            'user_id' => $user->getKey(),
            'title' => 'Private conversation',
        ]);

        Auth::logout();

        $this->getJson(route('chatbot.history', $conversation))
            ->assertNotFound();
    }

    private function fakeOllama(string $content = 'Hello from SkillBridge.'): void
    {
        Http::fake([
            'ollama.test/*' => Http::response(['message' => ['content' => $content]]),
        ]);
    }
}
