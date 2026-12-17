<?php

namespace Tests\Feature;

use App\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WalletTest extends TestCase
{
    use RefreshDatabase;

    const PAY = ['id' => 'T1', 'day' => 5, 'action' => 'pay', 'price' => 210, 'coupon' => 30, 'points' => 100];

    public function test_expiry_matrix(): void
    {
        for ($p = 0; $p <= 180; $p++) {
            $s = Wallet::apply(Wallet::INITIAL, ['points' => $p] + self::PAY);
            $this->assertSame(min(60, $p), $s['orders']['T1']['used']['A'] ?? 0);
            $this->assertSame(180 - $p, $s['orders']['T1']['cash']);
            for ($d = 5; $d <= 40; $d++) {
                $next = Wallet::apply($s, ['action' => 'refund', 'id' => 'T1', 'day' => $d]);
                $this->assertSame($d >= 30 ? 0 : ($d >= 10 ? max(0, $p - 60) : $p), $next['orders']['T1']['refund']['restored']);
            }
        }
    }

    public function test_http_transactions(): void
    {
        $this->getJson('/api/wallet')->assertUnauthorized();
        $token = $this->postJson('/api/session')->json('token');
        $this->withToken($token);
        $this->postJson('/api/orders', [])->assertUnprocessable();
        $this->postJson('/api/orders', self::PAY)->assertOk()->assertJsonPath('orders.T1.cash', 80);
        $this->postJson('/api/orders', self::PAY)->assertOk()->assertJsonPath('lots.1.qty', 80);
        $this->postJson('/api/orders', ['points' => 20] + self::PAY)->assertConflict();
        $this->postJson('/api/orders', ['id' => 'T2'] + self::PAY)->assertConflict();
        $refund = ['action' => 'refund', 'day' => 10, 'id' => 'T1'];
        foreach ([1, 2] as $i) {
            $this->postJson('/api/orders', $refund)->assertOk()->assertJsonPath('lots.1.qty', 120);
        }
        $this->postJson('/api/orders', ['id' => 'T3'] + self::PAY)->assertConflict();
    }
}
