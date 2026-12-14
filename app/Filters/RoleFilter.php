<?php
namespace App\Filters;

use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Filters\FilterInterface;

/**
 * Restrict a route to specific numeric roles.
 *
 * Usage in Routes.php: ['filter' => 'role:0,1,2,3']
 * CodeIgniter passes filter arguments as a list (['0','1','2','3']); the string
 * form is still accepted defensively. Must run after authGuard so a session
 * user is available; the filter still denies unauthenticated requests.
 */
class RoleFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (!session('isLoggedIn')) {
            return $this->deny($request, 'Sesi login tidak ditemukan.', 401);
        }

        $allowed = $this->normalizeRoles($arguments);
        $current = (int) session('role');

        if (!in_array($current, $allowed, true)) {
            log_message('warning', '[ROLE-FILTER] denied role=' . $current . ' uri=' . $request->getUri()->getPath());
            return $this->deny($request, 'Akses ditolak untuk role Anda.', 403);
        }

        return null;
    }

    /**
     * @param list<string>|string|null $arguments
     * @return list<int>
     */
    private function normalizeRoles($arguments): array
    {
        if ($arguments === null || $arguments === '') {
            return [];
        }

        $roles = is_array($arguments) ? $arguments : explode(',', (string) $arguments);

        return array_values(array_filter(
            array_map('intval', $roles),
            static fn (int $role): bool => $role >= 0
        ));
    }

    private function deny(RequestInterface $request, string $message, int $status)
    {
        $method = strtoupper((string) $request->getMethod());
        $wantsJson = $request->isAJAX()
            || str_contains(strtolower((string) $request->getHeaderLine('Accept')), 'application/json')
            || str_contains(strtolower((string) $request->getHeaderLine('X-Requested-With')), 'xmlhttprequest');

        if ($method === 'GET' && ! $wantsJson) {
            return redirect()->to(base_url('/'))->with('error', $message);
        }

        // Form POST biasa (bukan AJAX) tidak perlu JSON mentah.
        $isApi = str_starts_with(ltrim($request->getUri()->getPath(), '/'), 'api/');
        if (! $wantsJson && ! $isApi) {
            return redirect()->to(base_url('/'))->with('error', $message);
        }

        return service('response')
            ->setStatusCode($status)
            ->setJSON(['status' => 'error', 'message' => $message]);
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Do nothing
    }
}
