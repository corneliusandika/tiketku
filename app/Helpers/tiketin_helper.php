<?php

use App\Models\UserModel;

if (! function_exists('current_user')) {
    function current_user(): ?array
    {
        // Cache per request, dikunci ke user_id di sesi supaya ikut berubah saat login/logout.
        static $user = null;
        static $cachedId = false;

        $id = session('user_id');

        if (! $id) {
            $cachedId = false;
            $user     = null;

            return null;
        }

        if ($cachedId === $id) {
            return $user;
        }

        $cachedId = $id;

        $model = new UserModel();
        $user  = $model->select('users.*, roles.role_name')
            ->join('roles', 'roles.id = users.role_id')
            ->where('users.id', $id)
            ->where('users.status', 'active')
            ->first();

        if ($user === null) {
            session()->remove(['user_id', 'role']);
        }

        return $user;
    }
}

if (! function_exists('is_logged_in')) {
    function is_logged_in(): bool
    {
        return current_user() !== null;
    }
}

if (! function_exists('has_role')) {
    function has_role(string ...$roles): bool
    {
        $user = current_user();

        return $user !== null && in_array($user['role_name'], $roles, true);
    }
}

if (! function_exists('is_strong_password')) {
    /**
     * Kebijakan password: minimal 8 karakter, memuat huruf besar, huruf kecil, angka, dan simbol.
     */
    function is_strong_password(string $password): bool
    {
        return (bool) preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).{8,}$/', $password);
    }
}

if (! function_exists('rupiah')) {
    function rupiah($number, bool $withPrefix = true): string
    {
        $formatted = number_format((float) $number, 0, ',', '.');

        return $withPrefix ? 'Rp ' . $formatted : $formatted;
    }
}

if (! function_exists('tanggal_id')) {
    function tanggal_id(?string $date, bool $withDay = true): string
    {
        if (empty($date)) {
            return '-';
        }

        $days   = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        $months = [
            1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
        ];

        $time = strtotime($date);

        if ($time === false) {
            return '-';
        }

        $text = (int) date('j', $time) . ' ' . $months[(int) date('n', $time)] . ' ' . date('Y', $time);

        return $withDay ? $days[(int) date('w', $time)] . ', ' . $text : $text;
    }
}

if (! function_exists('bulan_singkat')) {
    function bulan_singkat(?string $date): string
    {
        if (empty($date)) {
            return '-';
        }

        $months = [
            1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
            'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des',
        ];

        return $months[(int) date('n', strtotime($date))] ?? '-';
    }
}

if (! function_exists('waktu_id')) {
    function waktu_id(?string $time): string
    {
        if (empty($time)) {
            return '-';
        }

        return substr($time, 0, 5);
    }
}

if (! function_exists('tanggal_waktu_id')) {
    function tanggal_waktu_id(?string $datetime): string
    {
        if (empty($datetime)) {
            return '-';
        }

        return tanggal_id(substr($datetime, 0, 10)) . ' ' . waktu_id(substr($datetime, 11));
    }
}

if (! function_exists('status_badge')) {
    function status_badge(string $status, string $context = 'booking'): string
    {
        $map = [
            'pending'   => ['warning', 'Menunggu'],
            'paid'      => ['success', 'Lunas'],
            'expired'   => ['secondary', 'Kedaluwarsa'],
            'cancelled' => ['danger', 'Dibatalkan'],
            'refunded'  => ['info', 'Refund'],
            'failed'    => ['danger', 'Gagal'],
            'valid'     => ['success', 'Valid'],
            'used'      => ['secondary', 'Terpakai'],
            'active'    => ['success', 'Aktif'],
            'inactive'  => ['secondary', 'Nonaktif'],
            'draft'     => ['secondary', 'Draf'],
            'published' => ['success', 'Terbit'],
            'archived'  => ['dark', 'Arsip'],
            'success'   => ['success', 'Berhasil'],
            'rejected'  => ['danger', 'Ditolak'],
        ];

        [$color, $label] = $map[$status] ?? ['secondary', ucfirst($status)];

        return '<span class="badge rounded-pill text-bg-' . $color . '">' . esc($label) . '</span>';
    }
}

if (! function_exists('role_label')) {
    function role_label(string $role): string
    {
        return [
            'admin'     => 'Super Admin',
            'organizer' => 'Event Organizer',
            'officer'   => 'Ticket Officer',
            'customer'  => 'Customer',
        ][$role] ?? ucfirst($role);
    }
}

if (! function_exists('status_label')) {
    function status_label(string $status): string
    {
        return [
            'pending'   => 'Menunggu',
            'paid'      => 'Lunas',
            'expired'   => 'Kedaluwarsa',
            'cancelled' => 'Dibatalkan',
            'refunded'  => 'Refund',
            'failed'    => 'Gagal',
            'valid'     => 'Valid',
            'used'      => 'Terpakai',
            'active'    => 'Aktif',
            'inactive'  => 'Nonaktif',
            'draft'     => 'Draf',
            'published' => 'Terbit',
            'archived'  => 'Arsip',
            'success'   => 'Berhasil',
            'rejected'  => 'Ditolak',
        ][$status] ?? ucfirst($status);
    }
}

if (! function_exists('activity_label')) {
    function activity_label(string $activity): string
    {
        return [
            'auth.login'        => 'Masuk',
            'auth.logout'       => 'Keluar',
            'auth.register'     => 'Registrasi akun',
            'auth.reset'        => 'Reset password',
            'profile.update'    => 'Ubah profil',
            'profile.password'  => 'Ubah password',
            'booking.create'    => 'Buat booking',
            'booking.cancel'    => 'Batalkan booking',
            'booking.expire'    => 'Booking kedaluwarsa',
            'booking.refund'    => 'Refund booking',
            'payment.create'    => 'Buat tagihan',
            'payment.paid'      => 'Pembayaran lunas',
            'payment.verify'    => 'Verifikasi pembayaran manual',
            'payment.late'      => 'Pembayaran terlambat',
            'ticket.email'      => 'Kirim e-ticket ke email',
            'checkin.success'   => 'Check-in berhasil',
            'checkin.rejected'  => 'Check-in ditolak',
            'event.create'      => 'Tambah acara',
            'event.update'      => 'Ubah acara',
            'event.status'      => 'Ubah status acara',
            'event.delete'      => 'Hapus acara',
            'event.officer'     => 'Atur petugas acara',
            'ticket.create'     => 'Tambah kategori tiket',
            'ticket.update'     => 'Ubah kategori tiket',
            'ticket.delete'     => 'Hapus kategori tiket',
            'category.create'   => 'Tambah kategori acara',
            'category.update'   => 'Ubah kategori acara',
            'category.delete'   => 'Hapus kategori acara',
            'user.create'       => 'Tambah pengguna',
            'user.update'       => 'Ubah pengguna',
            'user.toggle'       => 'Ubah status pengguna',
            'user.delete'       => 'Hapus pengguna',
            'settings.update'   => 'Ubah pengaturan',
        ][$activity] ?? $activity;
    }
}

if (! function_exists('payment_method_label')) {
    function payment_method_label(?string $method): string
    {
        $methods = config('Tiketin')->paymentMethods;

        return $methods[$method] ?? ucfirst((string) $method);
    }
}

if (! function_exists('tiketin_config')) {
    /**
     * Config\Tiketin yang sudah ditimpa nilai dari halaman Settings.
     * Nilai database hanya dibaca sekali per instance config.
     */
    function tiketin_config(): \Config\Tiketin
    {
        static $applied = [];

        $config = config('Tiketin');
        $id     = spl_object_id($config);

        if (! isset($applied[$id])) {
            $applied[$id] = true;

            try {
                (new \App\Models\SettingModel())->applyTo($config);
            } catch (\Throwable $e) {
                log_message('error', 'Gagal memuat pengaturan: ' . $e->getMessage());
            }
        }

        return $config;
    }
}

if (! function_exists('available_stock')) {
    function available_stock(array $ticket): int
    {
        return max(0, (int) $ticket['quota'] - (int) $ticket['reserved_qty'] - (int) $ticket['sold_qty']);
    }
}

if (! function_exists('poster_is_acceptable')) {
    /**
     * Poster hanya boleh JPG/PNG/WEBP dan tidak melebihi batas ukuran.
     * $mime diambil dari isi file (finfo), bukan dari ekstensi atau header browser.
     */
    function poster_is_acceptable(int $bytes, string $mime): bool
    {
        return $bytes > 0
            && $bytes <= tiketin_config()->maxPosterSize * 1024
            && in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true);
    }
}

if (! function_exists('asset_url')) {
    /**
     * URL aset milik aplikasi (CSS/JS) dengan penanda versi dari waktu file terakhir diubah,
     * supaya browser langsung mengambil file baru setelah ada perubahan.
     */
    function asset_url(string $path): string
    {
        $path = ltrim($path, '/');
        $file = FCPATH . $path;

        return base_url($path) . (is_file($file) ? '?v=' . filemtime($file) : '');
    }
}

if (! function_exists('poster_url')) {
    function poster_url(?string $poster): string
    {
        if (! empty($poster) && is_file(FCPATH . 'uploads/posters/' . $poster)) {
            return base_url('uploads/posters/' . $poster);
        }

        if (! empty($poster) && is_file(FCPATH . 'assets/img/photos/' . $poster)) {
            return base_url('assets/img/photos/' . $poster);
        }

        return base_url('assets/img/poster-placeholder.svg');
    }
}
