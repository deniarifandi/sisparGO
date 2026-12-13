<?php

namespace Tests\Unit;

use App\Filters\RoleFilter;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\URI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Test\CIUnitTestCase;
use Config\App;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionMethod;

/**
 * Characterization tests for the RoleFilter introduced with the kendala
 * backoffice hardening (roles 0-3 may manage, role 4 is read-only).
 */
final class RoleFilterTest extends CIUnitTestCase
{
    private RoleFilter $filter;

    protected function setUp(): void
    {
        parent::setUp();
        $this->filter = new RoleFilter();
        $_SESSION = [];
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
        parent::tearDown();
    }

    #[DataProvider('roleArgumentsProvider')]
    public function testRoleArgumentsAreNormalized($input, array $expected): void
    {
        $method = new ReflectionMethod($this->filter, 'normalizeRoles');
        $method->setAccessible(true);

        $this->assertSame($expected, $method->invoke($this->filter, $input));
    }

    public static function roleArgumentsProvider(): array
    {
        return [
            'ci4 list arguments' => [['0', '1', '2', '3'], [0, 1, 2, 3]],
            'string arguments' => ['0,1,2,3', [0, 1, 2, 3]],
            'null' => [null, []],
            'empty string' => ['', []],
            'with spaces' => [[' 1 ', '2'], [1, 2]],
        ];
    }

    public function testAllowedRolePasses(): void
    {
        $_SESSION = ['isLoggedIn' => true, 'role' => 2];

        $this->assertNull($this->filter->before($this->request('POST'), ['0', '1', '2', '3']));
    }

    public function testRoleFourIsDeniedForAjaxMutation(): void
    {
        $_SESSION = ['isLoggedIn' => true, 'role' => 4];

        $response = $this->filter->before($this->request('POST'), ['0', '1', '2', '3']);

        $this->assertNotNull($response);
        $this->assertSame(403, $response->getStatusCode());
        $this->assertStringContainsString('Akses ditolak', $response->getBody());
    }

    public function testUnauthenticatedAjaxRequestIsDenied(): void
    {
        $response = $this->filter->before($this->request('POST'), ['0', '1', '2', '3']);

        $this->assertNotNull($response);
        $this->assertSame(401, $response->getStatusCode());
        $this->assertStringContainsString('Sesi login', $response->getBody());
    }

    public function testDeniedGetRequestRedirectsInsteadOfJson(): void
    {
        $_SESSION = ['isLoggedIn' => true, 'role' => 4];

        $response = $this->filter->before($this->request('GET', false), ['0', '1', '2', '3']);

        $this->assertInstanceOf(RedirectResponse::class, $response);
        $this->assertSame(302, $response->getStatusCode());
    }

    private function request(string $method, bool $ajax = true): IncomingRequest
    {
        $request = new IncomingRequest(new App(), new URI('http://example.com/kendala/approve'), null, new UserAgent());
        $request->setMethod($method);

        if ($ajax) {
            $request->setHeader('X-Requested-With', 'XMLHttpRequest');
            $request->setHeader('Accept', 'application/json');
        }

        return $request;
    }
}
