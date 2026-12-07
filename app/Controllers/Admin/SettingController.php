<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\ActivityLogModel;
use App\Models\SettingModel;
use App\Services\NotificationService;

class SettingController extends BaseController
{
    public function index()
    {
        $config = tiketin_config();

        return $this->render('admin/settings/index', [
            'title'   => 'Pengaturan',
            'config'  => $config,
            'system'  => [
                'environment'     => ENVIRONMENT,
                'webhookUrl'      => base_url('webhooks/payment'),
                'defaultSecret'   => $config->webhookSecret === 'tiketin-webhook-secret',
                'emailConfigured' => (new NotificationService())->isConfigured(),
                'https'           => config('App')->forceGlobalSecureRequests,
            ],
        ]);
    }

    public function update()
    {
        $methods = array_keys(tiketin_config()->paymentMethods);
        $rules   = [
            'admin_fee'               => 'required|numeric|greater_than_equal_to[0]|less_than_equal_to[1000000]',
            'booking_expiry_minutes'  => 'required|is_natural_no_zero|greater_than_equal_to[5]|less_than_equal_to[1440]',
            'support_email'           => 'required|valid_email|max_length[150]',
            'enabled_payment_methods' => 'required',
        ];

        $messages = [
            'enabled_payment_methods' => ['required' => 'Aktifkan minimal satu metode pembayaran.'],
        ];

        if (! $this->validate($rules, $messages)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $enabled = array_values(array_intersect($methods, (array) $this->request->getPost('enabled_payment_methods')));

        if ($enabled === []) {
            return redirect()->back()->withInput()->with('error', 'Aktifkan minimal satu metode pembayaran.');
        }

        $userId = (int) current_user()['id'];
        $model  = new SettingModel();

        $model->put('admin_fee', (string) (float) $this->request->getPost('admin_fee'), $userId);
        $model->put('booking_expiry_minutes', (string) (int) $this->request->getPost('booking_expiry_minutes'), $userId);
        $model->put('support_email', (string) $this->request->getPost('support_email'), $userId);
        $model->put('enabled_payment_methods', $enabled, $userId);

        (new ActivityLogModel())->record('settings.update', 'Biaya admin ' . rupiah($this->request->getPost('admin_fee')) . ', batas bayar ' . (int) $this->request->getPost('booking_expiry_minutes') . ' menit');

        return redirect()->to('/admin/settings')->with('success', 'Pengaturan berhasil disimpan.');
    }
}
