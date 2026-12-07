<?php

namespace App\Controllers;

use App\Services\BookingService;
use CodeIgniter\Controller;
use CodeIgniter\HTTP\CLIRequest;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

abstract class BaseController extends Controller
{
    protected $helpers = ['url', 'form', 'tiketin'];

    protected array $viewData = [];

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        // Cadangan bila cron "php spark bookings:expire" belum dipasang: booking yang lewat
        // batas waktu diproses saat ada request, paling sering sekali per menit.
        if (! is_cli()) {
            (new BookingService())->sweepIfDue();
        }

        $this->viewData['currentUser'] = current_user();
    }

    protected function render(string $view, array $data = [])
    {
        return view($view, array_merge($this->viewData, $data));
    }

    protected function jsonSuccess(array $data = [], string $message = 'Berhasil.'): ResponseInterface
    {
        return $this->response->setJSON(array_merge(['success' => true, 'message' => $message], $data));
    }

    protected function jsonError(string $message, int $status = 422, array $data = []): ResponseInterface
    {
        return $this->response->setStatusCode($status)->setJSON(array_merge(['success' => false, 'message' => $message], $data));
    }
}
