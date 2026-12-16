<?php

use CodeIgniter\Test\StreamFilterTrait;
use Tests\Support\TiketinTestCase;

/**
 * Perintah spark untuk pemasangan server: isi data awal dan buat admin.
 *
 * @internal
 */
final class SetupCommandsTest extends TiketinTestCase
{
    use StreamFilterTrait;

    protected function tearDown(): void
    {
        putenv('ADMIN_PASSWORD');
        parent::tearDown();
    }

    public function testSeedAwalIsiKategoriSekaliSaja(): void
    {
        command('tiketin:seed-awal');
        $first = $this->db->table('event_categories')->countAllResults();

        command('tiketin:seed-awal');

        $this->assertGreaterThan(0, $first);
        $this->assertSame($first, $this->db->table('event_categories')->countAllResults());
        $this->assertSame(4, $this->db->table('roles')->countAllResults());
    }

    public function testBuatAdminBaru(): void
    {
        putenv('ADMIN_PASSWORD=Rahasia#2026');
        command('tiketin:admin --name "Admin Server" --email Admin@Contoh.test');

        $user = $this->db->table('users')->select('users.*, roles.role_name')
            ->join('roles', 'roles.id = users.role_id')
            ->where('email', 'admin@contoh.test')->get()->getRowArray();

        $this->assertNotNull($user);
        $this->assertSame('admin', $user['role_name']);
        $this->assertSame('active', $user['status']);
        $this->assertTrue(password_verify('Rahasia#2026', $user['password']));
    }

    public function testEmailTerdaftarDijadikanAdminDanPasswordDiganti(): void
    {
        $customer = $this->makeUser('customer', ['email' => 'lupa@contoh.test']);

        putenv('ADMIN_PASSWORD=BaruLagi#99');
        command('tiketin:admin --name "Admin Lupa" --email lupa@contoh.test');

        $user = $this->db->table('users')->where('id', $customer['id'])->get()->getRowArray();
        $role = $this->db->table('roles')->where('id', $user['role_id'])->get()->getRow('role_name');

        $this->assertSame('admin', $role);
        $this->assertTrue(password_verify('BaruLagi#99', $user['password']));
        $this->assertSame(1, $this->db->table('users')->where('email', 'lupa@contoh.test')->countAllResults());
    }

    public function testPasswordLemahDitolak(): void
    {
        putenv('ADMIN_PASSWORD=lemah');
        command('tiketin:admin --name "Admin Lemah" --email lemah@contoh.test');

        $this->assertStringContainsString('belum memenuhi syarat', $this->getStreamFilterBuffer());
        $this->assertSame(0, $this->db->table('users')->where('email', 'lemah@contoh.test')->countAllResults());
    }
}
