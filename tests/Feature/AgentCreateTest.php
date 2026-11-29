<?php

namespace Tests\Feature;

use App\Http\Middleware\TrustProxies;
use App\Models\User;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use ReflectionProperty;
use Tests\TestCase;

class AgentCreateTest extends TestCase
{
    public function test_trust_proxies_defaults_to_all(): void
    {
        $middleware = new TrustProxies(app());
        $reflection = new ReflectionProperty($middleware, 'proxies');

        $this->assertSame('*', $reflection->getValue($middleware));
    }

    public function test_authenticated_csrf_mismatch_redirects_back_with_error(): void
    {
        $user = new User([
            'name' => 'CSRF Admin',
            'email' => 'csrf-admin@example.com',
            'role' => 'super_admin',
        ]);

        $request = Request::create('/admin/agents', 'POST', [
            'name' => 'Should Not Save',
        ], [], [], [
            'HTTP_REFERER' => 'http://127.0.0.1:8000/admin/agents/create',
        ]);
        $request->setUserResolver(fn () => $user);
        $request->setLaravelSession(app('session.store'));

        $handler = app(ExceptionHandler::class);
        $response = $handler->render($request, new TokenMismatchException('CSRF token mismatch.'));

        $this->assertTrue($response->isRedirect());
        $this->assertSame('http://127.0.0.1:8000/admin/agents/create', $response->headers->get('Location'));
        $this->assertTrue(session()->has('error'));
    }
}
