<?php

namespace App\Controllers\Manage;

use App\Controllers\BaseController;
use App\Models\EventModel;
use App\Services\ExportService;
use App\Services\ReportService;

class ReportController extends BaseController
{
    protected array $types = [
        'events'     => 'Daftar Acara',
        'sales'      => 'Penjualan Tiket',
        'payments'   => 'Transaksi Pembayaran',
        'revenue'    => 'Pendapatan per Acara',
        'categories' => 'Penjualan per Kategori Tiket',
        'attendees'  => 'Daftar Peserta',
        'attendance' => 'Kehadiran Peserta',
    ];

    /**
     * Kolom tiap laporan: kunci data => [judul kolom, format].
     * Format: text, date, datetime, money, number, status, method.
     */
    protected array $columns = [
        'events' => [
            'event_name'     => ['Nama Acara', 'text'],
            'event_date'     => ['Tanggal', 'date'],
            'venue'          => ['Lokasi', 'text'],
            'category_name'  => ['Kategori', 'text'],
            'organizer_name' => ['Penyelenggara', 'text'],
            'total_quota'    => ['Kuota', 'number'],
            'total_sold'     => ['Terjual', 'number'],
            'status'         => ['Status', 'status'],
        ],
        'sales' => [
            'booking_code'   => ['Kode Booking', 'text'],
            'booking_date'   => ['Tanggal Booking', 'datetime'],
            'customer_name'  => ['Pemesan', 'text'],
            'event_name'     => ['Acara', 'text'],
            'total_tickets'  => ['Jumlah Tiket', 'number'],
            'ticket_revenue' => ['Subtotal Tiket', 'money'],
            'total_amount'   => ['Total Bayar', 'money'],
            'status'         => ['Status', 'status'],
        ],
        'payments' => [
            'payment_reference' => ['Referensi', 'text'],
            'booking_code'      => ['Kode Booking', 'text'],
            'event_name'        => ['Acara', 'text'],
            'payment_method'    => ['Metode', 'method'],
            'amount'            => ['Nominal', 'money'],
            'payment_status'    => ['Status', 'status'],
            'created_at'        => ['Dibuat', 'datetime'],
            'paid_at'           => ['Dibayar', 'datetime'],
        ],
        'revenue' => [
            'event_name'         => ['Acara', 'text'],
            'total_transactions' => ['Transaksi Lunas', 'number'],
            'total_tickets'      => ['Tiket Terjual', 'number'],
            'revenue'            => ['Pendapatan Tiket', 'money'],
        ],
        'categories' => [
            'event_name'  => ['Acara', 'text'],
            'ticket_name' => ['Kategori Tiket', 'text'],
            'total_qty'   => ['Terjual', 'number'],
            'revenue'     => ['Pendapatan', 'money'],
        ],
        'attendees' => [
            'event_name'     => ['Acara', 'text'],
            'ticket_code'    => ['Kode Tiket', 'text'],
            'attendee_name'  => ['Peserta', 'text'],
            'attendee_email' => ['Email', 'text'],
            'ticket_name'    => ['Kategori', 'text'],
            'booking_code'   => ['Kode Booking', 'text'],
            'status'         => ['Status Tiket', 'status'],
        ],
        'attendance' => [
            'event_name'    => ['Acara', 'text'],
            'attendee_name' => ['Peserta', 'text'],
            'ticket_code'   => ['Kode Tiket', 'text'],
            'ticket_name'   => ['Kategori', 'text'],
            'officer_name'  => ['Petugas', 'text'],
            'checkin_time'  => ['Waktu Check-in', 'datetime'],
        ],
    ];

    public function index()
    {
        return $this->show('sales');
    }

    public function show(string $type)
    {
        if (! array_key_exists($type, $this->types)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Jenis laporan tidak ditemukan.');
        }

        $user    = current_user();
        $filters = $this->filters();
        $raw     = $this->rawData($user, $type, $filters);

        return $this->render('manage/reports/index', [
            'title'   => 'Laporan ' . $this->types[$type],
            'types'   => $this->types,
            'type'    => $type,
            'headers' => $this->headers($type),
            'aligns'  => $this->aligns($type),
            'reports' => $this->formatRows($type, $raw, false),
            'summary' => $this->formatSummary((new ReportService())->summary($type, $raw)),
            'events'  => $this->eventOptions($user),
            'filters' => $filters,
        ]);
    }

    public function export(string $type, string $format)
    {
        if (! array_key_exists($type, $this->types) || ! in_array($format, ['pdf', 'excel'], true)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $user    = current_user();
        $filters = $this->filters();
        $raw     = $this->rawData($user, $type, $filters);
        $name    = 'laporan-' . $type . '-' . date('Ymd-His');
        $title   = 'Laporan ' . $this->types[$type];

        if ($format === 'pdf') {
            $eventName = null;

            if ($filters['event_id'] > 0) {
                $event     = (new EventModel())->find($filters['event_id']);
                $eventName = $event['event_name'] ?? null;
            }

            return (new ExportService())->pdf('manage/reports/pdf', [
                'title'     => $this->types[$type],
                'headers'   => $this->headers($type),
                'aligns'    => $this->aligns($type),
                'rows'      => $this->formatRows($type, $raw, false),
                'summary'   => $this->formatSummary((new ReportService())->summary($type, $raw)),
                'filters'   => $filters,
                'eventName' => $eventName,
                'printedBy' => $user['name'],
                'printed'   => date('d/m/Y H:i'),
            ], $name, count($this->headers($type)) > 6 ? 'landscape' : 'portrait');
        }

        return (new ExportService())->excel($this->headers($type), $this->formatRows($type, $raw, true), $name, $title);
    }

    /**
     * Filter dari query string, sudah divalidasi.
     */
    protected function filters(): array
    {
        $date = static function ($value): string {
            $value = (string) $value;

            return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) && strtotime($value) !== false ? $value : '';
        };

        $filters = [
            'date_from' => $date($this->request->getGet('date_from')),
            'date_to'   => $date($this->request->getGet('date_to')),
            'event_id'  => max(0, (int) $this->request->getGet('event_id')),
        ];

        if ($filters['date_from'] !== '' && $filters['date_to'] !== '' && $filters['date_from'] > $filters['date_to']) {
            [$filters['date_from'], $filters['date_to']] = [$filters['date_to'], $filters['date_from']];
        }

        return $filters;
    }

    protected function rawData(array $user, string $type, array $filters): array
    {
        $service     = new ReportService();
        $organizerId = $user['role_name'] === 'organizer' ? (int) $user['id'] : null;
        $from        = $filters['date_from'] ?: null;
        $to          = $filters['date_to'] ?: null;
        $eventId     = $filters['event_id'] > 0 ? $filters['event_id'] : null;

        return match ($type) {
            'events'     => $service->events($organizerId, $from, $to, $eventId),
            'payments'   => $service->payments($organizerId, $from, $to, $eventId),
            'revenue'    => $service->revenue($organizerId, $from, $to, $eventId),
            'categories' => $service->byTicketCategory($organizerId, $from, $to, $eventId),
            'attendees'  => $service->attendees($organizerId, $from, $to, $eventId),
            'attendance' => $service->attendance($organizerId, $from, $to, $eventId),
            default      => $service->sales($organizerId, $from, $to, $eventId),
        };
    }

    protected function headers(string $type): array
    {
        return array_map(static fn ($column) => $column[0], array_values($this->columns[$type]));
    }

    /**
     * Kolom uang dan angka rata kanan supaya mudah dibandingkan.
     *
     * @return list<string>
     */
    protected function aligns(string $type): array
    {
        return array_map(
            static fn ($column) => in_array($column[1], ['money', 'number'], true) ? 'right' : 'left',
            array_values($this->columns[$type])
        );
    }

    /**
     * @param bool $raw true untuk Excel: angka tetap angka supaya bisa dijumlah.
     */
    protected function formatRows(string $type, array $rows, bool $raw): array
    {
        $result = [];

        foreach ($rows as $row) {
            $line = [];

            foreach ($this->columns[$type] as $key => [, $format]) {
                $value = $row[$key] ?? null;

                $line[] = match ($format) {
                    'money'    => $raw ? (float) $value : rupiah($value),
                    'number'   => $raw ? (int) $value : number_format((int) $value, 0, ',', '.'),
                    'date'     => $value ? date('d/m/Y', strtotime((string) $value)) : '-',
                    'datetime' => $value ? date('d/m/Y H:i', strtotime((string) $value)) : '-',
                    'status'   => $value ? status_label((string) $value) : '-',
                    'method'   => payment_method_label((string) $value),
                    default    => ($value === null || $value === '') ? '-' : (string) $value,
                };
            }

            $result[] = $line;
        }

        return $result;
    }

    protected function formatSummary(array $summary): array
    {
        $result = [];

        foreach ($summary as $label => $value) {
            $result[$label] = in_array($label, ['Pendapatan', 'Nominal lunas', 'Nilai lunas'], true)
                ? rupiah($value)
                : number_format((float) $value, 0, ',', '.');
        }

        return $result;
    }

    protected function eventOptions(array $user): array
    {
        $builder = (new EventModel())->select('id, event_name, event_date');

        if ($user['role_name'] === 'organizer') {
            $builder->where('organizer_id', $user['id']);
        }

        return $builder->orderBy('event_date', 'DESC')->findAll();
    }
}
