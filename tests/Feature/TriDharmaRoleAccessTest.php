<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureTridharmaAccess;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class TriDharmaRoleAccessTest extends TestCase
{
    public function test_admin_can_access_write_routes(): void
    {
        $response = $this->dispatchAccess('admin', 'POST', '/evidence');

        $this->assertSame(200, $response->getStatusCode());
    }

    public function test_assessor_can_read_tridharma_but_cannot_write(): void
    {
        $read = $this->dispatchAccess('assesor', 'GET', '/penelitian');
        $write = $this->dispatchAccess('assesor', 'POST', '/evidence');
        $editForm = $this->dispatchAccess('assesor', 'GET', '/kerja-sama/5/edit');
        $lecturerTask = $this->dispatchAccess('assesor', 'GET', '/dosen/my-assignments');

        $this->assertSame(200, $read->getStatusCode());
        $this->assertSame(403, $write->getStatusCode());
        $this->assertSame(403, $editForm->getStatusCode());
        $this->assertSame(403, $lecturerTask->getStatusCode());
    }

    public function test_dosen_can_read_personal_data_routes_but_cannot_access_other_write_routes(): void
    {
        $read = $this->dispatchAccess('dosen', 'GET', '/pkm');
        $write = $this->dispatchAccess('dosen', 'POST', '/penelitian');
        $ownCertification = $this->dispatchAccess('dosen', 'POST', '/sertifikasi');
        $otherModule = $this->dispatchAccess('dosen', 'GET', '/mahasiswa');

        $this->assertSame(200, $read->getStatusCode());
        $this->assertSame(403, $write->getStatusCode());
        $this->assertSame(200, $ownCertification->getStatusCode());
        $this->assertSame(403, $otherModule->getStatusCode());
    }

    public function test_roles_outside_this_policy_keep_the_existing_route_behavior(): void
    {
        $response = $this->dispatchAccess('kaprodi', 'POST', '/evidence');

        $this->assertSame(200, $response->getStatusCode());
    }

    private function dispatchAccess(string $role, string $method, string $uri): Response
    {
        $session = new Store('permission-test', new ArraySessionHandler(120));
        $session->start();
        $session->put('user', ['role' => $role, 'id_dosen' => 42]);

        $request = Request::create($uri, $method);
        $request->setLaravelSession($session);

        try {
            return app(EnsureTridharmaAccess::class)->handle($request, static fn () => response('allowed'));
        } catch (HttpExceptionInterface $exception) {
            return response($exception->getMessage(), $exception->getStatusCode());
        }
    }
}
