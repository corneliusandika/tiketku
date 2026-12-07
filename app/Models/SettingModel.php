<?php

namespace App\Models;

use CodeIgniter\Model;
use Config\Tiketin;

class SettingModel extends Model
{
    protected $table         = 'settings';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['setting_key', 'setting_value', 'updated_by'];
    protected $useTimestamps = true;

    /**
     * Kunci yang boleh diubah dari halaman Settings => properti Config\Tiketin.
     */
    public const KEYS = [
        'admin_fee'               => 'adminFee',
        'booking_expiry_minutes'  => 'bookingExpiryMinutes',
        'support_email'           => 'supportEmail',
        'enabled_payment_methods' => 'enabledPaymentMethods',
    ];

    /**
     * @return array<string, string|null>
     */
    public function allValues(): array
    {
        if (! $this->db->tableExists('settings')) {
            return [];
        }

        $rows = $this->findAll();

        return array_column($rows, 'setting_value', 'setting_key');
    }

    /**
     * Menimpa nilai default Config\Tiketin dengan nilai yang tersimpan di database.
     */
    public function applyTo(Tiketin $config): void
    {
        foreach ($this->allValues() as $key => $value) {
            $property = self::KEYS[$key] ?? null;

            if ($property === null || $value === null) {
                continue;
            }

            $config->{$property} = match ($property) {
                'adminFee'              => (float) $value,
                'bookingExpiryMinutes'  => max(1, (int) $value),
                'enabledPaymentMethods' => array_values(array_filter(
                    (array) json_decode($value, true),
                    static fn ($method) => array_key_exists($method, $config->paymentMethods)
                )),
                default                 => (string) $value,
            };
        }
    }

    public function put(string $key, $value, ?int $userId = null): void
    {
        $stored = is_array($value) ? json_encode(array_values($value)) : (string) $value;
        $row    = $this->where('setting_key', $key)->first();

        if ($row === null) {
            $this->insert(['setting_key' => $key, 'setting_value' => $stored, 'updated_by' => $userId]);
        } else {
            $this->update($row['id'], ['setting_value' => $stored, 'updated_by' => $userId]);
        }
    }
}
