<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Membatasi percobaan form sensitif (login, registrasi, lupa password) per alamat IP
 * untuk mengurangi brute force.
 */
class ThrottleFilter implements FilterInterface
{
    /**
     * [jumlah percobaan, dalam detik]
     */
    protected array $limits = [
        'login'    => [5, MINUTE],
        'register' => [5, MINUTE],
        'forgot'   => [3, MINUTE],
    ];

    public function before(RequestInterface $request, $arguments = null)
    {
        if (ENVIRONMENT === 'testing' || $request->getMethod() !== 'POST') {
            return null;
        }

        $name = is_array($arguments) && isset($arguments[0]) ? $arguments[0] : 'login';

        [$capacity, $seconds] = $this->limits[$name] ?? [10, MINUTE];

        $key = 'throttle_' . $name . '_' . md5($request->getIPAddress());

        if (service('throttler')->check($key, $capacity, $seconds) === false) {
            return redirect()->back()->withInput()
                ->with('error', 'Terlalu banyak percobaan. Coba lagi dalam ' . service('throttler')->getTokenTime() . ' detik.');
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
