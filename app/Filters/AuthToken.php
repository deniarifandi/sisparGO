<?php
namespace App\Filters;

use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Filters\FilterInterface;

class AuthToken implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $token = $request->getHeaderLine('Authorization');
        if (!preg_match('/^Bearer\s+(.+)$/i', trim($token), $matches)) {
            return service('response')->setJSON([
                'status' => false,
                'message' => 'Unauthorized'
            ])->setStatusCode(401);
        }
        $token = trim($matches[1]);

        // Tolak token yang bentuknya tidak valid sebelum menyentuh database.
        // Token per-user disimpan di tabel `api_tokens`.
        if (!preg_match('/^[A-Za-z0-9._~+\/=-]{16,255}$/', $token)) {
            return service('response')->setJSON([
                'status' => false,
                'message' => 'Unauthorized'
            ])->setStatusCode(401);
        }

        $db = \Config\Database::connect();
        $user = $db->table('api_tokens')->where('token', $token)->get()->getRow();

        if (!$user) {
            return service('response')->setJSON([
                'status' => false,
                'message' => 'Unauthorized'
            ])->setStatusCode(401);
        }

        session()->set('user_id', $user->user_id);
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null) {}
}
