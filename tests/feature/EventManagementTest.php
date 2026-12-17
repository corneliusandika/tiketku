<?php

use App\Services\BookingService;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\Test\FeatureTestTrait;
use Tests\Support\TiketinTestCase;

/**
 * Pengelolaan acara oleh organizer: tambah, edit, terbit, arsip, dan hapus.
 *
 * @internal
 */
final class EventManagementTest extends TiketinTestCase
{
    use FeatureTestTrait;

    private array $organizer;
    private int $categoryId;

    protected function setUp(): void
    {
        parent::setUp();

        $filters = config('Filters');
        unset($filters->globals['before']['csrf']);

        $this->organizer = $this->makeUser('organizer');

        $this->db->table('event_categories')->insert([
            'category_name' => 'Seminar',
            'created_at'    => date('Y-m-d H:i:s'),
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);
        $this->categoryId = (int) $this->db->insertID();
    }

    private function asOrganizer(): self
    {
        return $this->withSession(['user_id' => $this->organizer['id'], 'role' => 'organizer']);
    }

    private function form(array $overrides = []): array
    {
        return array_merge([
            'event_name'  => 'Seminar Keamanan Web',
            'category_id' => $this->categoryId,
            'description' => 'Membahas OWASP Top 10.',
            'event_date'  => date('Y-m-d', strtotime('+14 days')),
            'start_time'  => '09:00',
            'end_time'    => '12:00',
            'venue'       => 'Aula Kampus',
            'address'     => 'Jl. Kampus No. 1',
            'status'      => 'draft',
        ], $overrides);
    }

    /**
     * Kirim PUT/DELETE dengan data form. FeatureTestTrait hanya mengisi $_POST untuk
     * request POST dan mengunci verb route, jadi _method spoofing tidak bisa dipakai di sini.
     */
    private function sendAs(string $method, string $path, array $data = [])
    {
        // Controller membaca getPost(), validasi PUT membaca body mentah: isi keduanya.
        service('superglobals')->setGlobalArray('post', $data);

        return $this->asOrganizer()
            ->withHeaders(['Content-Type' => 'application/x-www-form-urlencoded'])
            ->withBody(http_build_query($data))
            ->call($method, $path, $data);
    }

    private function latestEvent(): ?array
    {
        return $this->db->table('events')->orderBy('id', 'DESC')->get()->getRowArray();
    }

    public function testCreateEventIsStoredAsDraftForItsOrganizer(): void
    {
        $result = $this->asOrganizer()->post('admin/events', $this->form(['status' => 'published']));

        $event = $this->latestEvent();
        $result->assertRedirectTo('/admin/events/' . $event['id'] . '/edit');

        $this->assertSame('Seminar Keamanan Web', $event['event_name']);
        $this->assertSame('seminar-keamanan-web', $event['slug']);
        $this->assertSame((string) $this->organizer['id'], (string) $event['organizer_id']);
        // Belum ada kategori tiket, jadi permintaan terbit tetap disimpan sebagai draft.
        $this->assertSame('draft', $event['status']);
        $this->seeInDatabase('activity_logs', ['activity' => 'event.create', 'user_id' => $this->organizer['id']]);
    }

    public function testDuplicateNameGetsUniqueSlug(): void
    {
        $this->asOrganizer()->post('admin/events', $this->form());
        $this->asOrganizer()->post('admin/events', $this->form());

        $slugs = array_column($this->db->table('events')->select('slug')->orderBy('id')->get()->getResultArray(), 'slug');
        $this->assertSame(['seminar-keamanan-web', 'seminar-keamanan-web-2'], $slugs);
    }

    public function testInvalidEventIsRejected(): void
    {
        $this->asOrganizer()->post('admin/events', $this->form(['end_time' => '08:00']))->assertRedirect();
        $this->asOrganizer()->post('admin/events', $this->form(['event_name' => '']))->assertRedirect();
        $this->asOrganizer()->post('admin/events', $this->form(['event_date' => '31-12-2026']))->assertRedirect();

        $this->assertSame(0, $this->db->table('events')->countAllResults());
    }

    public function testEditUpdatesFieldsAndSlug(): void
    {
        $event = $this->makeEvent((int) $this->organizer['id'], ['event_name' => 'Nama Lama', 'slug' => 'nama-lama', 'status' => 'draft']);

        $this->sendAs('put', 'admin/events/' . $event['id'], $this->form([
            'event_name' => 'Nama Baru',
            'venue'      => 'Gedung Baru',
        ]))->assertRedirectTo('/admin/events/' . $event['id'] . '/edit');

        $this->seeInDatabase('events', ['id' => $event['id'], 'event_name' => 'Nama Baru', 'slug' => 'nama-baru', 'venue' => 'Gedung Baru']);
    }

    public function testPublishNeedsATicketCategory(): void
    {
        $event = $this->makeEvent((int) $this->organizer['id'], ['status' => 'draft']);

        $this->asOrganizer()->post('admin/events/' . $event['id'] . '/status', ['status' => 'published']);
        $this->seeInDatabase('events', ['id' => $event['id'], 'status' => 'draft']);

        $this->makeTicket((int) $event['id']);

        $this->asOrganizer()->post('admin/events/' . $event['id'] . '/status', ['status' => 'published']);
        $this->seeInDatabase('events', ['id' => $event['id'], 'status' => 'published']);
    }

    public function testArchivedEventDisappearsFromPublicPages(): void
    {
        $event = $this->makeEvent((int) $this->organizer['id'], ['event_name' => 'Acara Diarsip', 'slug' => 'acara-diarsip']);
        $this->makeTicket((int) $event['id']);

        $this->get('events/acara-diarsip')->assertOK();
        $this->get('events')->assertSee('Acara Diarsip');

        $this->asOrganizer()->post('admin/events/' . $event['id'] . '/status', ['status' => 'archived']);
        $this->seeInDatabase('events', ['id' => $event['id'], 'status' => 'archived']);

        $this->withSession([])->get('events')->assertDontSee('Acara Diarsip');

        $this->expectException(PageNotFoundException::class);
        $this->get('events/acara-diarsip');
    }

    public function testInvalidStatusIsRejected(): void
    {
        $event = $this->makeEvent((int) $this->organizer['id'], ['status' => 'draft']);

        $this->asOrganizer()->post('admin/events/' . $event['id'] . '/status', ['status' => 'hapus']);

        $this->seeInDatabase('events', ['id' => $event['id'], 'status' => 'draft']);
    }

    public function testDeleteIsBlockedWhileBookingsAreActive(): void
    {
        $event    = $this->makeEvent((int) $this->organizer['id']);
        $ticket   = $this->makeTicket((int) $event['id']);
        $customer = $this->makeUser('customer');
        (new BookingService())->create((int) $customer['id'], (int) $event['id'], [$ticket['id'] => 1]);

        $this->sendAs('delete', 'admin/events/' . $event['id']);
        $this->seeInDatabase('events', ['id' => $event['id'], 'deleted_at' => null]);

        $empty = $this->makeEvent((int) $this->organizer['id']);
        $this->sendAs('delete', 'admin/events/' . $empty['id'])->assertRedirectTo('/admin/events');
        $this->dontSeeInDatabase('events', ['id' => $empty['id'], 'deleted_at' => null]);
    }

    public function testEventNameIsEscapedOnPublicPage(): void
    {
        $event = $this->makeEvent((int) $this->organizer['id'], [
            'event_name'  => '<script>alert(1)</script> Festival',
            'slug'        => 'festival-xss',
            'description' => '<img src=x onerror=alert(1)>',
        ]);
        $this->makeTicket((int) $event['id']);

        $body = $this->get('events/festival-xss')->response()->getBody();

        $this->assertStringNotContainsString('<script>alert(1)</script>', $body);
        $this->assertStringNotContainsString('<img src=x onerror', $body);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt; Festival', $body);
    }

    public function testPublicListShowsTotalAndClearPager(): void
    {
        for ($i = 1; $i <= 11; $i++) {
            $event = $this->makeEvent((int) $this->organizer['id'], ['event_name' => 'Acara Halaman ' . $i]);
            $this->makeTicket((int) $event['id']);
        }

        // Jumlah di atas daftar harus total hasil, bukan isi satu halaman.
        $first = $this->get('events')->getBody();
        $this->assertStringContainsString('11 acara ditemukan', $first);
        $this->assertStringContainsString('class="tk-pager"', $first);
        $this->assertStringContainsString('<strong>1&ndash;9</strong>', $first);
        $this->assertStringContainsString('rel="next"', $first);
        $this->assertStringContainsString('events?page=2', $first);

        // Di aplikasi tiap request punya pager sendiri; di tes service bersama perlu direset.
        \Config\Services::resetSingle('pager');
        $second = $this->get('events?page=2')->getBody();
        $this->assertStringContainsString('11 acara ditemukan', $second);
        $this->assertStringContainsString('<strong>10&ndash;11</strong>', $second);
        $this->assertStringContainsString('rel="prev"', $second);
        $this->assertStringNotContainsString('rel="next"', $second);
    }

    public function testPagerIsHiddenWhenEverythingFitsOnePage(): void
    {
        $event = $this->makeEvent((int) $this->organizer['id']);
        $this->makeTicket((int) $event['id']);

        $body = $this->get('events')->getBody();
        $this->assertStringContainsString('1 acara ditemukan', $body);
        $this->assertStringNotContainsString('tk-pager', $body);
    }

    public function testOwnAssetsCarryAVersionSoBrowsersRefetchChanges(): void
    {
        $version = filemtime(FCPATH . 'assets/css/app.css');

        $this->assertStringContainsString('assets/css/app.css?v=' . $version, $this->get('events')->getBody());
        $this->assertStringContainsString('assets/css/app.css?v=' . $version, $this->get('login')->getBody());
        $this->assertStringContainsString('assets/js/home.js?v=', $this->get('/')->getBody());
        $this->assertSame(base_url('tidak-ada.css'), asset_url('tidak-ada.css'));
    }
}
