<?php

namespace App\Controllers;

use CodeIgniter\HTTP\ResponseInterface;

class AppVersion extends BaseController
{
    private $db;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
    }

    /**
     * Manifest publik untuk aplikasi Android, dibaca dari tabel app_version.
     */
    public function index(): ResponseInterface
    {
        $manifest = $this->manifest();
        if ($manifest === null) {
            return $this->response->setStatusCode(503)->setJSON([
                'status' => false,
                'message' => 'Manifest versi aplikasi belum tersedia.',
            ]);
        }

        return $this->response->setJSON([
            'status' => true,
            'data' => $manifest,
        ]);
    }

    /**
     * Halaman backoffice untuk mengubah manifest versi aplikasi.
     */
    public function admin()
    {
        helper('form');
        return view('app_version/index', [
            'row' => $this->manifest() ?? [],
        ]);
    }

    public function save()
    {
        $rules = [
            'latest_version' => 'required|regex_match[/^\d+\.\d+\.\d+$/]|max_length[20]',
            'latest_version_code' => 'required|is_natural_no_zero|less_than_equal_to[2147483647]',
            'minimum_version_code' => 'required|is_natural|less_than_equal_to[2147483647]',
            'store_url' => 'permit_empty|valid_url|max_length[255]',
            'message' => 'permit_empty|max_length[500]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors())
                ->with('error', 'Periksa kembali data versi aplikasi.');
        }

        $latestCode = (int) $this->request->getPost('latest_version_code');
        $minimumCode = (int) $this->request->getPost('minimum_version_code');
        if ($minimumCode > $latestCode) {
            return redirect()->back()->withInput()
                ->with('error', 'minimum_version_code tidak boleh lebih besar dari latest_version_code.');
        }

        $now = date('Y-m-d H:i:s');
        $data = [
            'latest_version' => trim((string) $this->request->getPost('latest_version')),
            'latest_version_code' => $latestCode,
            'minimum_version_code' => $minimumCode,
            'store_url' => trim((string) $this->request->getPost('store_url')) ?: null,
            'message' => trim((string) $this->request->getPost('message')) ?: null,
            'updated_by' => session('user_id') ?: null,
            'updated_at' => $now,
        ];

        $exists = $this->db->table('app_version')->where('id', 1)->countAllResults() > 0;
        if ($exists) {
            $this->db->table('app_version')->where('id', 1)->update($data);
        } else {
            $data['id'] = 1;
            $data['created_at'] = $now;
            $this->db->table('app_version')->insert($data);
        }

        return redirect()->to(base_url('app-version'))
            ->with('success', 'Manifest versi aplikasi berhasil diperbarui.');
    }

    private function manifest(): ?array
    {
        try {
            $row = $this->db->table('app_version')->where('id', 1)->get()->getRowArray();
        } catch (\Throwable $e) {
            log_message('error', 'AppVersion manifest unavailable: {message}', ['message' => $e->getMessage()]);
            return null;
        }

        if (!$row) {
            return null;
        }

        return [
            'latest_version' => (string) $row['latest_version'],
            'latest_version_code' => (int) $row['latest_version_code'],
            'minimum_version_code' => (int) $row['minimum_version_code'],
            'store_url' => (string) ($row['store_url'] ?? ''),
            'message' => (string) ($row['message'] ?? ''),
        ];
    }
}
