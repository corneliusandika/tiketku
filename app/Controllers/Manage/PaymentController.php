<?php

namespace App\Controllers\Manage;

use App\Controllers\BaseController;
use App\Models\ActivityLogModel;
use App\Models\BookingModel;
use App\Models\EventModel;
use App\Models\PaymentModel;
use App\Services\PaymentService;

class PaymentController extends BaseController
{
    public function index()
    {
        $user   = current_user();
        $status = (string) $this->request->getGet('status');

        $builder = (new PaymentModel())->baseQuery()->orderBy('payments.created_at', 'DESC');

        if ($user['role_name'] === 'organizer') {
            $rows = (new EventModel())->select('id')->where('organizer_id', $user['id'])->findAll();
            $ids  = array_map(static fn ($row) => (int) $row['id'], $rows);
            $builder->whereIn('bookings.event_id', $ids === [] ? [-1] : $ids);
        }

        if (in_array($status, ['pending', 'paid', 'failed', 'expired', 'refunded'], true)) {
            $builder->where('payments.payment_status', $status);
        }

        return $this->render('manage/payments/index', [
            'title'    => 'Data Pembayaran',
            'payments' => $builder->get()->getResultArray(),
            'status'   => $status,
        ]);
    }

    /**
     * Verifikasi manual oleh admin/organizer (mis. transfer bank).
     */
    public function verify(int $id)
    {
        $user    = current_user();
        $payment = (new PaymentModel())->find($id);

        if ($payment === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Pembayaran tidak ditemukan.');
        }

        $booking = (new BookingModel())->find($payment['booking_id']);

        if ($booking === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Booking tidak ditemukan.');
        }

        if ($user['role_name'] === 'organizer' && ! (new EventModel())->ownedBy((int) $booking['event_id'], (int) $user['id'])) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Pembayaran tidak ditemukan.');
        }

        if ($booking['status'] !== 'pending' || $payment['payment_status'] !== 'pending') {
            return redirect()->back()->with('error', 'Hanya tagihan yang masih menunggu pada booking pending yang bisa diverifikasi.');
        }

        $result = (new PaymentService())->markPaid($payment, $booking);

        if ($result !== PaymentService::RESULT_PAID) {
            return redirect()->back()->with('error', 'Booking sudah tidak aktif, pembayaran tidak dapat diverifikasi.');
        }

        (new ActivityLogModel())->record('payment.verify', 'Verifikasi manual ' . $payment['payment_reference'] . ' (booking ' . $booking['booking_code'] . ')');

        return redirect()->back()->with('success', 'Pembayaran diverifikasi. E-ticket telah diterbitkan.');
    }
}
