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

        if (($denied = $this->enforceOwnership($request, (int) $user->user_id)) !== null) {
            return $denied;
        }

        session()->set('user_id', $user->user_id);
    }

    /**
     * Endpoint mobile per-ID hanya boleh diakses pemilik data.
     * Mengembalikan response 403 bila melanggar, atau null bila lolos.
     */
    private function enforceOwnership(RequestInterface $request, int $userId)
    {
        $path = trim($request->getUri()->getPath(), '/');

        $memberPath = '~(?:^|/)api/(?:listTransaksiApp|listTagihanApp|detailVaApp|detailAnggotaApp|detailTitparApp|targetSetoranApp|kekuranganTagihanApp|profilApp|ktaProfilApp)/(\d+)(?:/|$)~';
        $ktaPath    = '~(?:^|/)api/kta/perpanjangan/(\d+)(?:/|$)~';

        if (preg_match($memberPath, $path, $m) || preg_match($ktaPath, $path, $m)) {
            return (int) $m[1] === $userId ? null : $this->forbidden();
        }

        if (preg_match('~(?:^|/)api/transaksi/va/(\d+)/potensi-realisasi~', $path, $m)) {
            $owns = \Config\Database::connect()->table('va_owner')
                ->where('va_owner_va', $m[1])
                ->where('va_owner_anggotaid', (string) $userId)
                ->countAllResults() > 0;

            return $owns ? null : $this->forbidden();
        }

        if (preg_match('~(?:^|/)api/ktaAnggotaApp/(\d+)~', $path, $m)) {
            $member = \Config\Database::connect()->table('dishub_titpargrup')
                ->where('titpargrup_titparid', (int) $m[1])
                ->where('titpargrup_anggotaid', $userId)
                ->countAllResults() > 0;

            return $member ? null : $this->forbidden();
        }

        return null;
    }

    private function forbidden()
    {
        return service('response')->setJSON([
            'status' => false,
            'message' => 'Akses ditolak.'
        ])->setStatusCode(403);
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null) {}
}
