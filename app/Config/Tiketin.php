<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Konfigurasi bisnis TIKETIN.
 *
 * Nilai default ada di sini. Semua properti bisa ditimpa lewat .env dengan
 * awalan "tiketin." (contoh: tiketin.webhookSecret = ...). Biaya admin, batas
 * waktu pembayaran, email kontak, dan metode pembayaran aktif juga bisa diubah
 * Super Admin dari halaman Settings (tersimpan di tabel settings).
 */
class Tiketin extends BaseConfig
{
    public string $appName = 'TIKETIN';

    public float $adminFee = 5000.00;

    public int $bookingExpiryMinutes = 15;

    public string $supportEmail = 'halo@tiketin.id';

    /**
     * Secret HMAC-SHA256 untuk verifikasi webhook payment gateway.
     * WAJIB diganti lewat .env (tiketin.webhookSecret) di lingkungan produksi.
     */
    public string $webhookSecret = 'tiketin-webhook-secret';

    public string $uploadPath = 'uploads/posters';

    /**
     * Ukuran maksimal poster dalam KB.
     */
    public int $maxPosterSize = 2048;

    /**
     * Path mysqldump untuk perintah "php spark db:backup".
     */
    public string $mysqldumpPath = 'mysqldump';

    /**
     * Semua metode pembayaran yang didukung.
     */
    public array $paymentMethods = [
        'virtual_account' => 'Virtual Account',
        'qris'            => 'QRIS',
        'ewallet'         => 'E-Wallet',
        'bank_transfer'   => 'Transfer Bank',
    ];

    /**
     * Metode yang sedang ditawarkan ke customer (subset dari $paymentMethods).
     */
    public array $enabledPaymentMethods = ['virtual_account', 'qris', 'ewallet', 'bank_transfer'];

    /**
     * Metode yang aktif beserta labelnya.
     *
     * @return array<string, string>
     */
    public function activePaymentMethods(): array
    {
        return array_intersect_key($this->paymentMethods, array_flip($this->enabledPaymentMethods));
    }
}
