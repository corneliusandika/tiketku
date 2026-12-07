<?php

use CodeIgniter\Test\FeatureTestTrait;
use Tests\Support\TiketinTestCase;

/**
 * Login, logout, dan pembatasan akses berdasarkan role (RBAC).
 *
 * @internal
 */
final class AuthAndAccessTest extends TiketinTestCase
{
    use FeatureTestTrait;

    private array $users = [];

    protected function setUp(): void
    {
        parent::setUp();

        // CSRF dimatikan untuk request buatan test; penegakannya diuji terpisah di testPostWithoutCsrfTokenIsRejected.
        $filters = config('Filters');
        unset($filters->globals['before']['csrf']);

        foreach (['admin', 'organizer', 'officer', 'customer'] as $role) {
            $this->users[$role] = $this->makeUser($role, ['email' => $role . '@test.local']);
        }
    }

    private function as(string $role): self
    {
        return $this->withSession(['user_id' => $this->users[$role]['id'], 'role' => $role]);
    }

    public function testLoginWithValidCredentialsRedirectsToDashboard(): void
    {
        $result = $this->post('auth/login', ['email' => 'customer@test.local', 'password' => 'Password123!']);

        $result->assertRedirect();
        $this->assertStringEndsWith('/dashboard', $result->getRedirectUrl());
        $result->assertSessionHas('user_id', $this->users['customer']['id']);
        $this->seeInDatabase('activity_logs', ['activity' => 'auth.login', 'user_id' => $this->users['customer']['id']]);
    }

    public function testLoginWithWrongPasswordIsRejected(): void
    {
        $result = $this->post('auth/login', ['email' => 'customer@test.local', 'password' => 'SalahSekali1!']);

        $result->assertRedirect();
        $result->assertSessionMissing('user_id');
        $result->assertSessionHas('error', 'Email atau password salah.');
    }

    public function testInactiveAccountCannotLogin(): void
    {
        $this->db->table('users')->where('id', $this->users['customer']['id'])->update(['status' => 'inactive']);

        $result = $this->post('auth/login', ['email' => 'customer@test.local', 'password' => 'Password123!']);

        $result->assertSessionMissing('user_id');
        $this->assertStringContainsString('dinonaktifkan', (string) session('error'));
    }

    public function testLoginHonoursSafeNextAndIgnoresExternalUrl(): void
    {
        $ok = $this->post('auth/login', ['email' => 'customer@test.local', 'password' => 'Password123!', 'next' => 'events/konser']);
        $this->assertStringEndsWith('/events/konser', $ok->getRedirectUrl());

        session()->destroy();

        $evil = $this->post('auth/login', ['email' => 'customer@test.local', 'password' => 'Password123!', 'next' => 'https://evil.example']);
        $this->assertStringEndsWith('/dashboard', $evil->getRedirectUrl());
    }

    public function testGuestIsSentToLogin(): void
    {
        foreach (['customer/dashboard', 'admin/dashboard', 'officer/scan', 'profile'] as $path) {
            $result = $this->get($path);
            $result->assertRedirect();
            $this->assertStringEndsWith('/login', $result->getRedirectUrl(), $path);
        }
    }

    public function testDashboardRedirectDependsOnRole(): void
    {
        $expected = [
            'admin'     => '/admin/dashboard',
            'organizer' => '/admin/dashboard',
            'officer'   => '/officer/scan',
            'customer'  => '/customer/dashboard',
        ];

        foreach ($expected as $role => $target) {
            $result = $this->as($role)->get('dashboard');
            $this->assertStringEndsWith($target, $result->getRedirectUrl(), $role);
        }
    }

    public function testEachRoleOpensItsOwnArea(): void
    {
        $this->as('admin')->get('admin/users')->assertOK();
        $this->as('admin')->get('admin/settings')->assertOK();
        $this->as('organizer')->get('admin/events')->assertOK();
        $this->as('organizer')->get('admin/reports')->assertOK();
        $this->as('officer')->get('officer/scan')->assertOK();
        $this->as('customer')->get('customer/dashboard')->assertOK();
        $this->as('customer')->get('profile')->assertOK();
    }

    public function testRolesCannotOpenOtherAreas(): void
    {
        $forbidden = [
            'customer'  => ['admin/dashboard', 'admin/events', 'officer/scan', 'admin/users'],
            'officer'   => ['admin/dashboard', 'customer/bookings', 'admin/users'],
            'organizer' => ['admin/users', 'admin/categories', 'admin/settings', 'admin/activity', 'customer/tickets'],
            'admin'     => ['customer/bookings'],
        ];

        foreach ($forbidden as $role => $paths) {
            foreach ($paths as $path) {
                $result = $this->as($role)->get($path);
                $result->assertRedirect();
                $this->assertStringEndsWith('/dashboard', $result->getRedirectUrl(), $role . ' -> ' . $path);
            }
        }
    }

    public function testOrganizerCannotEditAnotherOrganizersEvent(): void
    {
        $otherOrganizer = $this->makeUser('organizer');
        $event          = $this->makeEvent((int) $otherOrganizer['id']);

        $this->expectException(\CodeIgniter\Exceptions\PageNotFoundException::class);

        $this->as('organizer')->get('admin/events/' . $event['id'] . '/edit');
    }

    public function testValidateEndpointReturnsJson403ForCustomer(): void
    {
        $result = $this->as('customer')
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->post('officer/validate', ['token' => str_repeat('a', 48)]);

        $result->assertStatus(403);
        $this->assertFalse(json_decode($result->getJSON(), true)['success']);
    }

    public function testPostWithoutCsrfTokenIsRejected(): void
    {
        $filters = config('Filters');
        $filters->globals['before']['csrf'] = ['except' => ['webhooks/*']];

        $this->expectException(\CodeIgniter\Security\Exceptions\SecurityException::class);

        $this->post('auth/login', ['email' => 'customer@test.local', 'password' => 'Password123!']);
    }

    public function testLogoutClearsSession(): void
    {
        $result = $this->as('customer')->post('logout');

        $result->assertRedirect();
        $result->assertSessionMissing('user_id');
    }
}
