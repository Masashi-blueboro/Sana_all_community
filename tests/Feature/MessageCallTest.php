<?php

namespace Tests\Feature;

use App\Jobs\SendWebPushJob;
use App\Models\Message;
use App\Models\MessageCall;
use App\Models\User;
use App\Models\UserBlock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Tests\TestCase;

class MessageCallTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_messages_page_renders_call_controls_and_endpoints(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('messages.index'))
            ->assertOk()
            ->assertSee('data-message-call-start="audio"', false)
            ->assertSee('data-message-call-start="video"', false)
            ->assertSee('id="message-call-overlay"', false)
            ->assertSee('aria-modal="true"', false)
            ->assertSee('data-call-action="answer"', false)
            ->assertSee('data-call-action="decline"', false)
            ->assertSee('data-failure-url-template="'.route('messages.calls.failure', '__USER__').'"', false)
            ->assertSee('data-call-started-label="'.__('Call started').'"', false)
            ->assertSee('id="message-call-permission-status"', false)
            ->assertSee('data-call-sidebar-toggle', false)
            ->assertSee('data-call-action="toggle-microphone"', false)
            ->assertSee('aria-pressed="false"', false)
            ->assertSee('data-message-chat-view="files"', false)
            ->assertSee(route('messages.calls.incoming'), false)
            ->assertSee(route('messages.calls.store', '__USER__'), false)
            ->assertSee(route('messages.calls.answer', '__CALL__'), false)
            ->assertSee(route('messages.calls.candidates', '__CALL__'), false)
            ->assertSee(route('messages.calls.poll', '__CALL__'), false)
            ->assertSee(route('messages.calls.update', '__CALL__'), false);
    }

    public function test_participants_can_exchange_webrtc_signals_and_end_a_call(): void
    {
        $caller = User::factory()->create();
        $callee = User::factory()->create();
        $stranger = User::factory()->create();
        $offerSdp = "v=0\r\no=caller 1 1 IN IP4 127.0.0.1\r\n";
        $answerSdp = "v=0\r\no=callee 1 1 IN IP4 127.0.0.1\r\n";
        $candidate = [
            'candidate' => 'candidate:1 1 UDP 1 192.0.2.1 12345 typ host',
            'sdpMid' => '0',
            'sdpMLineIndex' => 0,
        ];

        $created = $this->actingAs($caller)
            ->postJson(route('messages.calls.store', $callee), [
                'media_type' => 'video',
                'offer_sdp' => $offerSdp,
            ])
            ->assertCreated()
            ->assertJsonPath('call.status', 'ringing');

        $callId = $created->json('call.id');
        $this->assertDatabaseHas('message_calls', [
            'id' => $callId,
            'caller_id' => $caller->id,
            'callee_id' => $callee->id,
            'media_type' => 'video',
        ]);
        $this->assertDatabaseHas('messages', [
            'sender_id' => $caller->id,
            'receiver_id' => $callee->id,
            'call_event' => 'started',
            'call_media_type' => 'video',
        ]);

        $this->actingAs($callee)
            ->getJson(route('messages.calls.incoming'))
            ->assertOk()
            ->assertJsonPath('call.id', $callId)
            ->assertJsonPath('call.caller_id', $caller->id)
            ->assertJsonPath('call.caller_name', $caller->username);

        $this->postJson(route('messages.calls.answer', $callId), [
            'answer_sdp' => $answerSdp,
        ])->assertOk()
            ->assertJsonPath('status', 'accepted');

        $this->postJson(route('messages.calls.answer', $callId), [
            'answer_sdp' => $answerSdp,
        ])->assertConflict();

        $this->assertDatabaseHas('message_calls', [
            'id' => $callId,
            'status' => 'accepted',
        ]);

        $this->postJson(route('messages.calls.candidates', $callId), [
            'candidate' => $candidate,
        ])->assertCreated();

        $this->actingAs($caller)
            ->postJson(route('messages.calls.poll', $callId), ['after_signal_id' => 0])
            ->assertOk()
            ->assertJsonPath('call.status', 'accepted')
            ->assertJsonPath('call.answer_sdp', $answerSdp)
            ->assertJsonPath('signals.0.candidate.candidate', $candidate['candidate']);

        $this->actingAs($stranger)
            ->postJson(route('messages.calls.poll', $callId), ['after_signal_id' => 0])
            ->assertNotFound();

        $this->actingAs($callee)
            ->patchJson(route('messages.calls.update', $callId), ['status' => 'ended'])
            ->assertOk()
            ->assertJsonPath('status', 'ended');
        $this->assertDatabaseHas('messages', [
            'sender_id' => $callee->id,
            'receiver_id' => $caller->id,
            'call_event' => 'ended',
            'call_media_type' => 'video',
        ]);

        $this->actingAs($caller)
            ->postJson(route('messages.calls.poll', $callId), ['after_signal_id' => 0])
            ->assertNotFound();
    }

    public function test_call_event_messages_are_rendered_and_do_not_trigger_message_notifications(): void
    {
        Bus::fake();
        $caller = User::factory()->create();
        $callee = User::factory()->create();

        $created = $this->actingAs($caller)
            ->postJson(route('messages.calls.store', $callee), [
                'media_type' => 'audio',
                'offer_sdp' => 'v=0',
            ])
            ->assertCreated();

        $callId = $created->json('call.id');
        $startLog = Message::query()->where('call_event', 'started')->firstOrFail();
        $this->assertNotNull($startLog->read_at);
        Bus::assertNotDispatched(
            SendWebPushJob::class,
            fn (SendWebPushJob $job): bool => $job->messageId === (string) $startLog->id,
        );

        $this->actingAs($callee)
            ->patchJson(route('messages.calls.update', $callId), ['status' => 'ended'])
            ->assertOk();

        $this->actingAs($callee)
            ->getJson(route('messages.conversation', $caller))
            ->assertOk()
            ->assertJsonPath('messages.0.call_event', 'started')
            ->assertJsonPath('messages.0.call_media_type', 'audio')
            ->assertJsonPath('messages.1.call_event', 'ended')
            ->assertJsonPath('messages.1.call_media_type', 'audio');

        $this->actingAs($caller)
            ->patchJson(route('messages.update', $startLog), ['message' => 'Changed'])
            ->assertNotFound();
        $this->actingAs($caller)
            ->postJson(route('messages.translate', $startLog))
            ->assertNotFound();
    }

    public function test_a_failed_call_attempt_is_saved_as_a_read_call_event(): void
    {
        $caller = User::factory()->create();
        $callee = User::factory()->create();

        $this->actingAs($caller)
            ->postJson(route('messages.calls.failure', $callee), ['media_type' => 'video'])
            ->assertCreated()
            ->assertJsonPath('logged', true);

        $this->assertDatabaseHas('messages', [
            'sender_id' => $caller->id,
            'receiver_id' => $callee->id,
            'call_event' => 'failed',
            'call_media_type' => 'video',
        ]);
        $failedLog = Message::query()->where('call_event', 'failed')->firstOrFail();
        $this->assertNotNull($failedLog->read_at);
        $this->assertNotSame('', $failedLog->message);
    }

    public function test_starting_a_call_schedules_a_localized_background_call_notification(): void
    {
        Bus::fake();
        $caller = User::factory()->create([
            'username' => 'caller',
            'preferred_language' => 'en',
        ]);
        $callee = User::factory()->create(['preferred_language' => 'ja']);

        $created = $this->actingAs($caller)
            ->postJson(route('messages.calls.store', $callee), [
                'media_type' => 'audio',
                'offer_sdp' => 'v=0',
            ])
            ->assertCreated();

        $callId = $created->json('call.id');

        Bus::assertDispatchedAfterResponse(
            SendWebPushJob::class,
            fn (SendWebPushJob $job): bool => $job->userId === $callee->id
                && $job->messageCallId === $callId
                && $job->title === '着信中'
                && $job->body === 'callerさんから音声通話の着信です。'
                && $job->actions === [
                    ['action' => 'answer', 'title' => '応答'],
                    ['action' => 'decline', 'title' => '拒否'],
                ],
        );
    }

    public function test_users_cannot_call_when_blocked_or_not_allowed_to_direct_message(): void
    {
        $caller = User::factory()->create();
        $callee = User::factory()->create();
        $student = User::factory()->create(['role' => 'student']);
        $teacher = User::factory()->create(['role' => 'teacher']);
        $offerSdp = "v=0\r\no=caller 1 1 IN IP4 127.0.0.1\r\n";

        UserBlock::block((int) $callee->id, (int) $caller->id);

        $this->actingAs($caller)
            ->postJson(route('messages.calls.store', $callee), [
                'media_type' => 'audio',
                'offer_sdp' => $offerSdp,
            ])
            ->assertForbidden();

        $this->actingAs($student)
            ->postJson(route('messages.calls.store', $teacher), [
                'media_type' => 'audio',
                'offer_sdp' => $offerSdp,
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('message_calls', 0);
    }

    public function test_only_the_callee_can_answer_and_active_users_cannot_start_another_call(): void
    {
        $caller = User::factory()->create();
        $callee = User::factory()->create();
        $anotherUser = User::factory()->create();

        $created = $this->actingAs($caller)
            ->postJson(route('messages.calls.store', $callee), [
                'media_type' => 'audio',
                'offer_sdp' => 'v=0',
            ])
            ->assertCreated();

        $callId = $created->json('call.id');

        $this->postJson(route('messages.calls.answer', $callId), [
            'answer_sdp' => 'v=0',
        ])->assertForbidden();

        $this->postJson(route('messages.calls.store', $anotherUser), [
            'media_type' => 'audio',
            'offer_sdp' => 'v=0',
        ])->assertConflict();

        $this->assertSame(1, MessageCall::query()->count());
    }

    public function test_incoming_call_expires_after_the_ringing_window(): void
    {
        $caller = User::factory()->create();
        $callee = User::factory()->create();

        $created = $this->actingAs($caller)
            ->postJson(route('messages.calls.store', $callee), [
                'media_type' => 'audio',
                'offer_sdp' => 'v=0',
            ])
            ->assertCreated();
        $callId = $created->json('call.id');

        $this->travel(46)->seconds();

        $this->actingAs($caller)
            ->postJson(route('messages.calls.poll', $callId), ['after_signal_id' => 0])
            ->assertOk()
            ->assertJsonPath('call.status', 'missed');

        $this->assertDatabaseMissing('message_calls', ['id' => $callId]);
        $this->assertDatabaseHas('messages', [
            'sender_id' => $caller->id,
            'receiver_id' => $callee->id,
            'call_event' => 'failed',
            'call_media_type' => 'audio',
        ]);

        $this->actingAs($callee)
            ->getJson(route('messages.calls.incoming'))
            ->assertOk()
            ->assertJsonPath('call', null);
    }

    public function test_incoming_poll_cleanup_logs_an_expired_call(): void
    {
        $caller = User::factory()->create();
        $callee = User::factory()->create();

        $this->actingAs($caller)
            ->postJson(route('messages.calls.store', $callee), [
                'media_type' => 'audio',
                'offer_sdp' => 'v=0',
            ])
            ->assertCreated();

        $this->travel(46)->seconds();

        $this->actingAs($callee)
            ->getJson(route('messages.calls.incoming'))
            ->assertOk()
            ->assertJsonPath('call', null);

        $this->assertDatabaseHas('messages', [
            'sender_id' => $caller->id,
            'receiver_id' => $callee->id,
            'call_event' => 'failed',
            'call_media_type' => 'audio',
        ]);
        $this->assertDatabaseCount('message_calls', 0);
    }
}
