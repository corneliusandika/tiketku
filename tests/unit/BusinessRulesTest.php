<?php

use App\Controllers\AuthController;
use App\Services\BookingService;
use App\Services\PaymentService;
use App\Services\TicketService;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Aturan bisnis yang tidak membutuhkan database.
 *
 * @internal
 */
final class BusinessRulesTest extends CIUnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        helper('tiketin');
    }

    public function testTotalIsPriceTimesQuantityPlusAdminFee(): void
    {
        $totals = BookingService::calculateTotal([
            ['price' => 150000, 'quantity' => 2],
            ['price' => '75000.00', 'quantity' => 1],
        ], 5000);

        $this->assertSame(375000.0, $totals['subtotal']);
        $this->assertSame(5000.0, $totals['admin_fee']);
        $this->assertSame(380000.0, $totals['total']);
    }

    public function testDiscountIsAppliedAndNeverMakesTotalNegative(): void
    {
        $withDiscount = BookingService::calculateTotal([['price' => 100000, 'quantity' => 1]], 5000, 20000);
        $this->assertSame(85000.0, $withDiscount['total']);

        $overDiscount = BookingService::calculateTotal([['price' => 10000, 'quantity' => 1]], 5000, 999999);
        $this->assertSame(0.0, $overDiscount['total']);
    }

    public function testFreeTicketOnlyChargesAdminFee(): void
    {
        $totals = BookingService::calculateTotal([['price' => 0, 'quantity' => 3]], 5000);

        $this->assertSame(0.0, $totals['subtotal']);
        $this->assertSame(5000.0, $totals['total']);
    }

    public function testWebhookSignatureIsHmacOfReferenceStatusAmount(): void
    {
        $payload  = ['reference' => 'PAY-1', 'status' => 'paid', 'amount' => '105000.00'];
        $expected = hash_hmac('sha256', 'PAY-1|paid|105000.00', tiketin_config()->webhookSecret);

        $this->assertSame($expected, PaymentService::sign($payload));
        $this->assertNotSame($expected, PaymentService::sign(['amount' => '1.00'] + $payload));
    }

    public function testQrTokenIsRandomAndHexEncoded(): void
    {
        $tokens = [];

        for ($i = 0; $i < 50; $i++) {
            $tokens[] = TicketService::generateToken();
        }

        $this->assertCount(50, array_unique($tokens));

        foreach ($tokens as $token) {
            $this->assertMatchesRegularExpression('/^[a-f0-9]{48}$/', $token);
        }
    }

    public function testPasswordPolicy(): void
    {
        $this->assertTrue(is_strong_password('Password123!'));
        $this->assertFalse(is_strong_password('password123!'), 'tanpa huruf besar');
        $this->assertFalse(is_strong_password('PASSWORD123!'), 'tanpa huruf kecil');
        $this->assertFalse(is_strong_password('Password!!!'), 'tanpa angka');
        $this->assertFalse(is_strong_password('Password123'), 'tanpa simbol');
        $this->assertFalse(is_strong_password('Pa1!'), 'terlalu pendek');
    }

    public function testRedirectAfterLoginOnlyAcceptsLocalPaths(): void
    {
        $this->assertSame('events/konser-a', AuthController::safeNext('events/konser-a'));
        $this->assertSame('events/konser-a', AuthController::safeNext('/events/konser-a'));
        $this->assertSame('', AuthController::safeNext('https://evil.example/phish'));
        $this->assertSame('', AuthController::safeNext('//evil.example'));
        $this->assertSame('', AuthController::safeNext('events/../../etc'));
        $this->assertSame('', AuthController::safeNext('javascript:alert(1)'));
    }
}
