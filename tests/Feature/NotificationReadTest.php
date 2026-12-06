<?php

namespace Tests\Feature;

use App\Exceptions\AccountException;
use App\Services\BlockMemberships;
use App\Services\FirebaseAccounts;
use App\Services\NotificationReads;
use App\Services\StudentNotifications;
use Kreait\Firebase\Contract\Database;
use Kreait\Firebase\Database\Reference;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class NotificationReadTest extends TestCase
{
    private array $identity;

    private array $receipts = [];

    private array $studentItems;

    private array $studentKeys;

    protected function setUp(): void
    {
        parent::setUp();
        $this->identity = ['uid' => 'reader', 'name' => 'Reader', 'email' => 'reader@example.com', 'role' => 'student', 'email_verified' => true, 'must_change_password' => false, 'credential_version' => 'v1'];
        $accounts = Mockery::mock(FirebaseAccounts::class);
        $accounts->shouldReceive('identity')->with('reader')->andReturnUsing(fn () => $this->identity);
        $this->app->instance(FirebaseAccounts::class, $accounts);
        $database = Mockery::mock(Database::class);
        $database->shouldReceive('getReference')->with('notification_reads/reader')->andReturnUsing(function () {
            $reference = Mockery::mock(Reference::class);
            $reference->shouldReceive('getValue')->andReturnUsing(fn () => $this->receipts);
            $reference->shouldReceive('update')->andReturnUsing(function ($updates) use ($reference) {
                $this->receipts = array_replace($this->receipts, $updates);

                return $reference;
            });

            return $reference;
        });
        $this->app->instance(Database::class, $database);
        $this->app->instance(NotificationReads::class, new NotificationReads($database));
        $this->studentItems = array_map(fn ($id) => ['id' => $id, 'title' => 'Level 1 completed!', 'message' => 'You scored 27 points on this run.', 'icon' => 'trophy', 'url' => route('student.scoreboard')], ['attempt-first', 'attempt-repeat']);
        $this->studentKeys = ['attempt-first', 'attempt-repeat', 'attempt-older'];
        $students = Mockery::mock(StudentNotifications::class);
        $students->shouldReceive('forStudent')->with('reader')->andReturnUsing(fn () => ['count' => count($this->studentKeys), 'items' => $this->studentItems, 'keys' => $this->studentKeys, 'unavailable' => []]);
        $this->app->instance(StudentNotifications::class, $students);
        $blocks = Mockery::mock(BlockMemberships::class);
        $blocks->shouldReceive('pendingNotificationsForTeacher')->with('reader')->andReturn(['count' => 3,
            'items' => [['id' => 'first', 'name' => 'Ada', 'block' => 'Block A'], ['id' => 'repeat', 'name' => 'Ben', 'block' => 'Block A']],
            'keys' => ['application-first', 'application-repeat', 'application-older']]);
        $this->app->instance(BlockMemberships::class, $blocks);
    }

    private function signIn(string $role = 'student'): static
    {
        $this->identity['role'] = $role;

        return $this->withSession(['firebase_user' => $this->identity + ['authenticated_at' => now()->timestamp]]);
    }

    public static function roles(): array
    {
        return [['student', 'attempt-first'], ['teacher', 'application-first']];
    }

    #[DataProvider('roles')]
    public function test_read_state_persists_and_mark_all_includes_items_outside_the_preview(string $role, string $key): void
    {
        $this->signIn($role)->getJson('/notifications')->assertOk()->assertJsonPath('unread_count', 3);
        $this->assertSame([], $this->receipts);
        $response = $this->postJson('/notifications/read', ['all' => false, 'key' => $key, 'uid' => 'someone-else'])
            ->assertOk()->assertJsonPath('unread_count', 2)->assertJsonPath('count', 3);
        $this->assertStringContainsString('class="is-read" data-notification-key="'.$key.'"', $response->json('html'));
        $this->assertStringNotContainsString('data-notification-mark-read', $response->json('html'));
        $this->assertStringNotContainsString('data-notification-mark-all', $response->json('html'));
        $this->assertSame([hash('sha256', $key) => true], $this->receipts);
        $this->getJson('/notifications')->assertOk()->assertJsonPath('unread_count', 2);
        $response = $this->postJson('/notifications/read', ['all' => true])->assertOk()->assertJsonPath('unread_count', 0)->assertJsonPath('count', 3);
        $this->assertCount(3, $this->receipts);
        $this->assertStringNotContainsString('class="is-unread"', $response->json('html'));
        $this->assertStringNotContainsString('class="workspace-notification-count"', $response->json('html'));
        $this->getJson('/notifications')->assertOk()->assertJsonPath('unread_count', 0);
    }

    public function test_a_new_run_is_unread_even_with_the_same_score_and_title(): void
    {
        $this->signIn()->postJson('/notifications/read', ['all' => true])->assertOk();
        $this->studentItems[] = array_replace($this->studentItems[0], ['id' => 'attempt-new-run']);
        $this->studentKeys[] = 'attempt-new-run';
        $response = $this->getJson('/notifications')->assertOk()->assertJsonPath('unread_count', 1);
        $this->assertStringContainsString('class="is-unread" data-notification-key="attempt-new-run"', $response->json('html'));
        $this->assertStringContainsString('class="is-read" data-notification-key="attempt-first"', $response->json('html'));
    }

    public function test_unknown_notifications_cannot_be_marked_and_requests_are_validated(): void
    {
        $this->signIn()->postJson('/notifications/read', ['all' => false, 'key' => 'other-user-note'])->assertNotFound();
        $this->postJson('/notifications/read', ['all' => false])->assertUnprocessable();
        $this->postJson('/notifications/read', ['all' => true, 'key' => []])->assertUnprocessable();
        $this->assertSame([], $this->receipts);
    }

    public function test_read_actions_require_a_verified_student_or_teacher(): void
    {
        $this->postJson('/notifications/read', ['all' => true])->assertRedirect('/login');
        $this->signIn('admin')->postJson('/notifications/read', ['all' => true])->assertForbidden();
        $this->identity['email_verified'] = false;
        $this->signIn()->postJson('/notifications/read', ['all' => true])->assertRedirect('/verify-email');
        $this->assertSame([], $this->receipts);
    }

    public function test_read_status_outages_are_visible_and_do_not_claim_success(): void
    {
        $reads = Mockery::mock(NotificationReads::class);
        $reads->shouldReceive('forKeys')->andThrow(new AccountException('Private details', status: 503));
        $reads->shouldReceive('mark')->andThrow(new AccountException('Private details', status: 503));
        $this->app->instance(NotificationReads::class, $reads);
        $response = $this->signIn()->getJson('/notifications')->assertOk()->assertJsonPath('unread_count', null);
        $this->assertStringContainsString('Read status unavailable', $response->json('html'));
        $this->assertStringNotContainsString('data-notification-mark-read=', $response->json('html'));
        $this->assertStringNotContainsString('Private details', $response->json('html'));
        $this->postJson('/notifications/read', ['all' => true])->assertStatus(503)->assertDontSee('Private details');
        $this->assertSame([], $this->receipts);
    }
}
