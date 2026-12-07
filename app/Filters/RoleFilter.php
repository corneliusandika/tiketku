<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class RoleFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (! is_logged_in()) {
            if ($request->isAJAX()) {
                return service('response')
                    ->setStatusCode(401)
                    ->setJSON(['success' => false, 'message' => 'Sesi berakhir, silakan login kembali.']);
            }

            if ($request->getMethod() === 'GET') {
                session()->set('intended_url', uri_string());
            }

            return redirect()->to('/login')->with('error', 'Silakan login terlebih dahulu.');
        }

        $user   = current_user();
        $roles  = is_array($arguments) ? $arguments : [];
        $roles  = array_map('strtolower', $roles);

        if ($roles !== [] && ! in_array(strtolower($user['role_name']), $roles, true)) {
            if ($request->isAJAX()) {
                return service('response')
                    ->setStatusCode(403)
                    ->setJSON(['success' => false, 'message' => 'Anda tidak memiliki akses.']);
            }

            return redirect()->to('/dashboard')->with('error', 'Anda tidak memiliki akses ke halaman tersebut.');
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
