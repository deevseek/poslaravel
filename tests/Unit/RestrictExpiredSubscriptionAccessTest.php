<?php

namespace Tests\Unit;

use App\Tenancy\Middleware\RestrictExpiredSubscriptionAccess;
use App\Tenancy\Support\TenantManager;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use Mockery;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class RestrictExpiredSubscriptionAccessTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();

        parent::tearDown();
    }

    public function test_redirects_to_settings_when_subscription_is_expired_and_route_is_not_allowed(): void
    {
        $tenantManager = Mockery::mock(TenantManager::class);
        $tenantManager->shouldReceive('current')->once()->andReturn((object) ['id' => 1]);
        $tenantManager->shouldReceive('isSubscriptionActive')->once()->andReturnFalse();

        $middleware = new RestrictExpiredSubscriptionAccess($tenantManager);

        $request = $this->requestWithRouteName('/products', 'products.index');

        $response = $middleware->handle($request, fn () => new Response('ok'));

        $this->assertEquals(302, $response->getStatusCode());
        $this->assertEquals(route('settings.index'), $response->headers->get('Location'));
        $this->assertSame(
            'Langganan Subdomain Kadaluarsa',
            $request->session()->get('subscription_expired_dialog.title')
        );
    }

    public function test_allows_settings_route_and_sets_dialog_for_current_request(): void
    {
        $tenantManager = Mockery::mock(TenantManager::class);
        $tenantManager->shouldReceive('current')->once()->andReturn((object) ['id' => 1]);
        $tenantManager->shouldReceive('isSubscriptionActive')->once()->andReturnFalse();

        $middleware = new RestrictExpiredSubscriptionAccess($tenantManager);

        $request = $this->requestWithRouteName('/settings', 'settings.index');

        $response = $middleware->handle($request, fn () => new Response('ok'));

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertSame(
            'Langganan Subdomain Kadaluarsa',
            $request->session()->get('subscription_expired_dialog.title')
        );
    }

    private function requestWithRouteName(string $uri, string $routeName): Request
    {
        $request = Request::create($uri, 'GET');
        $session = new Store('testing', new ArraySessionHandler(120));
        $session->start();
        $request->setLaravelSession($session);

        $route = new Route('GET', $uri, ['as' => $routeName, function (): Response {
            return new Response('ok');
        }]);

        $request->setRouteResolver(fn () => $route);

        return $request;
    }
}
