<?php

namespace Tests\Feature;

use App\Services\FirebaseAccounts;
use Illuminate\Contracts\Redis\Factory;
use Illuminate\Http\Request;
use Illuminate\Redis\Connections\Connection;
use Illuminate\Support\Facades\Route;
use Mockery;
use Tests\TestCase;

class RedisSessionTest extends TestCase
{
    public function test_repeated_sign_ins_keep_cookies_small_and_destroy_previous_server_sessions(): void
    {
        // Exercise Laravel's real Redis session store and encryption with an isolated in-memory transport.
        // This test must never connect to the Redis URL in the local environment.
        $stored = [];
        $connection = Mockery::mock(Connection::class);
        $connection->shouldReceive('get')->andReturnUsing(function ($key) use (&$stored) {
            return $stored[$key] ?? null;
        });
        $connection->shouldReceive('setex')->andReturnUsing(function ($key, $seconds, $value) use (&$stored) {
            $this->assertSame(7200, $seconds);
            $stored[$key] = $value;

            return true;
        });
        $connection->shouldReceive('del')->andReturnUsing(function ($key) use (&$stored) {
            $existed = isset($stored[$key]);
            unset($stored[$key]);

            return (int) $existed;
        });
        $redis = Mockery::mock(Factory::class);
        $redis->shouldReceive('connection')->with('default')->andReturn($connection);
        $this->app->instance('redis', $redis);
        config(['session.driver' => 'redis', 'session.connection' => 'default', 'session.store' => 'redis',
            'session.encrypt' => true, 'session.secure' => true, 'session.http_only' => true,
            'session.cookie' => 'session_regression', 'session.lifetime' => 120, 'cache.default' => 'array']);
        $this->withServerVariables(['HTTPS' => 'on']);

        $identity = ['uid' => 'session-student', 'name' => 'Sample Student', 'email' => 'student@example.com',
            'role' => 'student', 'email_verified' => true, 'must_change_password' => false, 'credential_version' => 'v1'];
        $accounts = Mockery::mock(FirebaseAccounts::class);
        $accounts->shouldReceive('signIn')->times(12)->with('student@example.com', 'Secret123')->andReturn($identity);
        $accounts->shouldReceive('identity')->with('session-student')->andReturn($identity);
        $this->app->instance(FirebaseAccounts::class, $accounts);

        $largeValue = str_repeat('private-session-data-', 500);
        Route::middleware('web')->get('/session-fixture', function (Request $request) use ($largeValue) {
            $request->session()->put('large_value', $largeValue);

            return response()->noContent();
        });
        Route::middleware(['web', 'firebase.session'])->get('/session-fixture/check', fn (Request $request) => response()->json([
            'uid' => $request->user()->getAuthIdentifier(), 'size' => strlen($request->session()->get('large_value', '')),
        ]));

        $cookies = [];
        $captureCookies = function ($response) use (&$cookies) {
            foreach ($response->headers->getCookies() as $cookie) {
                if ($cookie->getExpiresTime() !== 0 && $cookie->getExpiresTime() <= time()) {
                    unset($cookies[$cookie->getName()]);
                } else {
                    $cookies[$cookie->getName()] = $cookie->getValue();
                }
                if ($cookie->getName() === 'session_regression') {
                    $this->assertTrue($cookie->isSecure());
                    $this->assertTrue($cookie->isHttpOnly());
                }
            }
            $header = implode('; ', array_map(fn ($name, $value) => rawurlencode($name).'='.rawurlencode($value), array_keys($cookies), $cookies));
            $this->assertCount(2, $cookies);
            $this->assertLessThan(2048, strlen($header));
        };
        $freshRequest = function () use (&$cookies) {
            // Discard the in-process session instance so each request must recover from Redis and browser cookies.
            $this->app['session']->forgetDrivers();
            $this->app->forgetInstance('session.store');
            $this->unencryptedCookies = $cookies;
        };

        $freshRequest();
        $captureCookies($this->get('/session-fixture')->assertNoContent());
        for ($attempt = 0; $attempt < 12; $attempt++) {
            $this->travel(61)->seconds(); // Respect the application's actual login limits.
            $previous = array_keys($stored);
            $freshRequest();
            $response = $this->post('/login', ['email' => 'student@example.com', 'password' => 'Secret123'])->assertRedirect('/dashboard');
            $captureCookies($response);
            $this->assertCount(1, $stored, 'The previous server session must be destroyed on login.');
            $this->assertNotSame($previous, array_keys($stored));
            $this->assertStringNotContainsString('private-session-data-', reset($stored));
            $freshRequest();
            $captureCookies($this->get('/session-fixture/check')->assertOk()->assertJson(['uid' => 'session-student', 'size' => strlen($largeValue)]));
        }

        $freshRequest();
        $captureCookies($this->post('/logout')->assertRedirect('/login'));
        $freshRequest();
        $this->get('/session-fixture/check')->assertRedirect('/login');
    }
}
