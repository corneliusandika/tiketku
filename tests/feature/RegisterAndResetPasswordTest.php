<?php

use CodeIgniter\Test\FeatureTestTrait;
use Tests\Support\TiketinTestCase;

/**
 * Registrasi customer dan lupa/reset password lewat tautan.
 *
 * @internal
 */
final class RegisterAndResetPasswordTest extends TiketinTestCase
{
    use FeatureTestTrait;

    protected function setUp(): void
    {
        parent::setUp();

        $filters = config('Filters');
        unset($filters->globals['before']['csrf']);

        // Throttle login/registrasi per IP tidak relevan untuk test ini.
        cache()->clean();
    }

    private function registerForm(array $overrides = []): array
    {
        return array_merge([
            'name'     => 'Sinta Pelanggan',
            'email'    => 'sinta@test.local',
            'phone'    => '081234567890',
            'password' => 'Rahasia#2026',
            'confirm'  => 'Rahasia#2026',
        ], $overrides);
    }

    public function testRegistrationCreatesActiveCustomerWithHashedPassword(): void
    {
        $this->post('auth/register', $this->registerForm())->assertRedirectTo('/login');

        $user = $this->db->table('users')
            ->select('users.*, roles.role_name')
            ->join('roles', 'roles.id = users.role_id')
            ->where('email', 'sinta@test.local')
            ->get()->getRowArray();

        $this->assertNotNull($user);
        $this->assertSame('customer', $user['role_name']);
        $this->assertSame('active', $user['status']);
        $this->assertNotSame('Rahasia#2026', $user['password']);
        $this->assertTrue(password_verify('Rahasia#2026', $user['password']));

        $this->post('auth/login', ['email' => 'sinta@test.local', 'password' => 'Rahasia#2026'])
            ->assertRedirectTo('/dashboard');
    }

    public function testRegistrationRejectsDuplicateEmailWeakPasswordAndMismatch(): void
    {
        $this->makeUser('customer', ['email' => 'sudah@test.local']);

        $this->post('auth/register', $this->registerForm(['email' => 'sudah@test.local']))->assertRedirect();
        $this->post('auth/register', $this->registerForm(['password' => 'password123', 'confirm' => 'password123']))->assertRedirect();
        $this->post('auth/register', $this->registerForm(['confirm' => 'Beda#2026x']))->assertRedirect();
        $this->post('auth/register', $this->registerForm(['email' => 'bukan-email']))->assertRedirect();

        $this->assertSame(1, $this->db->table('users')->countAllResults());
    }

    public function testRegistrationCannotChooseAnotherRole(): void
    {
        $this->post('auth/register', $this->registerForm(['role_id' => 1, 'role' => 'admin', 'status' => 'inactive']));

        $role = $this->db->table('users')
            ->select('roles.role_name, users.status')
            ->join('roles', 'roles.id = users.role_id')
            ->where('email', 'sinta@test.local')
            ->get()->getRowArray();

        $this->assertSame('customer', $role['role_name']);
        $this->assertSame('active', $role['status']);
    }

    public function testForgotPasswordGivesSameAnswerForUnknownEmail(): void
    {
        $user = $this->makeUser('customer', ['email' => 'ada@test.local']);

        $known   = $this->post('auth/forgot-password', ['email' => 'ada@test.local']);
        $unknown = $this->post('auth/forgot-password', ['email' => 'tidak-ada@test.local']);

        $known->assertRedirectTo('/forgot-password');
        $unknown->assertRedirectTo('/forgot-password');
        $this->assertSame($known->getRedirectUrl(), $unknown->getRedirectUrl());

        $row = $this->db->table('users')->where('id', $user['id'])->get()->getRowArray();
        $this->assertSame(64, strlen((string) $row['reset_token']), 'Token disimpan sebagai hash SHA-256.');
        $this->assertGreaterThan(time(), strtotime($row['reset_expires']));
    }

    public function testResetPasswordWithValidTokenOnlyWorksOnce(): void
    {
        $user  = $this->makeUser('customer', ['email' => 'lupa@test.local']);
        $token = bin2hex(random_bytes(24));
        $this->db->table('users')->where('id', $user['id'])->update([
            'reset_token'   => hash('sha256', $token),
            'reset_expires' => date('Y-m-d H:i:s', strtotime('+30 minutes')),
        ]);

        $this->get('reset-password/' . $token)->assertOK();

        $this->post('auth/reset-password', [
            'token'    => $token,
            'password' => 'BaruSekali#1',
            'confirm'  => 'BaruSekali#1',
        ])->assertRedirectTo('/login');

        $row = $this->db->table('users')->where('id', $user['id'])->get()->getRowArray();
        $this->assertTrue(password_verify('BaruSekali#1', $row['password']));
        $this->assertNull($row['reset_token']);

        // Tautan yang sama tidak bisa dipakai lagi.
        $this->post('auth/reset-password', [
            'token'    => $token,
            'password' => 'LainLagi#22',
            'confirm'  => 'LainLagi#22',
        ])->assertRedirectTo('/forgot-password');

        $row = $this->db->table('users')->where('id', $user['id'])->get()->getRowArray();
        $this->assertTrue(password_verify('BaruSekali#1', $row['password']));
    }

    public function testExpiredOrUnknownTokenIsRejected(): void
    {
        $user  = $this->makeUser('customer');
        $token = bin2hex(random_bytes(24));
        $this->db->table('users')->where('id', $user['id'])->update([
            'reset_token'   => hash('sha256', $token),
            'reset_expires' => date('Y-m-d H:i:s', strtotime('-1 minute')),
        ]);

        $this->get('reset-password/' . $token)->assertRedirectTo('/forgot-password');
        $this->get('reset-password/' . str_repeat('a', 48))->assertRedirectTo('/forgot-password');

        $this->post('auth/reset-password', [
            'token'    => $token,
            'password' => 'BaruSekali#1',
            'confirm'  => 'BaruSekali#1',
        ])->assertRedirectTo('/forgot-password');

        $row = $this->db->table('users')->where('id', $user['id'])->get()->getRowArray();
        $this->assertTrue(password_verify('Password123!', $row['password']));
    }
}
