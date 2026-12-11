<?php

namespace Tests\Feature;

use App\Models\User;
use DOMDocument;
use DOMXPath;
use Illuminate\Routing\RouteCollection;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_landing_page_explains_the_inventory_workflow(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSeeTextInOrder(['Manage Contractors', 'Register Projects', 'Register Hardware', 'Monitor Inventory'])
            ->assertSeeText('Illustrative inventory model')
            ->assertSeeText('Planned capabilities');
    }

    public function test_landing_page_links_to_the_existing_login_page(): void
    {
        $response = $this->get('/')->assertOk();
        $document = new DOMDocument;
        $document->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $links = new DOMXPath($document);

        $this->assertSame(3.0, $links->evaluate('count(//a[(normalize-space(.) = "Sign In" or normalize-space(.) = "Access System") and @href = "'.url('/login').'"])'));

        foreach (['home', 'about', 'features', 'workflow'] as $section) {
            $this->assertSame(1.0, $links->evaluate('count(//*[@id="'.$section.'"])'));
            $this->assertGreaterThan(0, $links->evaluate('count(//nav//a[@href="#'.$section.'"])'));
        }

        $this->withoutVite()->get('/login')->assertOk();
    }

    public function test_signed_in_visitors_can_view_the_public_overview(): void
    {
        $user = User::factory()->make();

        $this->actingAs($user)->get('/')
            ->assertOk()
            ->assertDontSee($user->email);
    }

    public function test_landing_page_explains_when_sign_in_is_unavailable(): void
    {
        $router = $this->app['router'];
        $routes = new RouteCollection;

        foreach ($router->getRoutes() as $route) {
            if ($route->getName() !== 'login') {
                $routes->add($route);
            }
        }

        $router->setRoutes($routes);

        $this->get('/')
            ->assertOk()
            ->assertSeeText('Sign In unavailable')
            ->assertSeeText('Access System unavailable')
            ->assertDontSee('href="'.url('/login').'"', false);
    }

    public function test_public_landing_page_does_not_grant_dashboard_access(): void
    {
        $this->get('/')->assertOk();

        $this->get('/dashboard')->assertRedirect('/login');
    }
}
