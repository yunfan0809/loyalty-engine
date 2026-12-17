<?php

namespace App;

use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

final class Wallet
{
    public const INITIAL = ['day' => 5, 'lots' => [
        ['id' => 'B', 'start' => 1, 'end' => 30, 'qty' => 120],
        ['id' => 'C', 'start' => 15, 'end' => 40, 'qty' => 50],
        ['id' => 'A', 'start' => 1, 'end' => 10, 'qty' => 60],
    ], 'orders' => []];

    public static function apply(array $s, array $cmd): array
    {
        $id = $cmd['id'];
        $day = $cmd['day'];
        $order = $s['orders'][$id] ?? null;
        if ($cmd['action'] === 'pay' && $order) {
            if ($order['request'] != $cmd) {
                throw new ConflictHttpException('訂單編號已使用');
            }

            return $s;
        }
        if ($cmd['action'] === 'refund' && isset($order['refund'])) {
            return $s;
        }
        if ($day < $s['day']) {
            throw new ConflictHttpException('交易日期不可倒退');
        }
        $s['day'] = $day;
        if ($cmd['action'] === 'refund') {
            if (! $order) {
                throw new ConflictHttpException('無此訂單');
            }
            $restored = $expired = 0;
            foreach ($s['lots'] as &$lot) {
                $qty = $order['used'][$lot['id']] ?? 0;
                if ($day >= $lot['end']) {
                    $expired += $qty;
                } else {
                    $lot['qty'] += $qty;
                    $restored += $qty;
                }
            }
            $s['orders'][$id]['refund'] = compact('restored', 'expired', 'day');

            return $s;
        }
        $left = $cmd['points'];
        $cash = $cmd['price'] - $cmd['coupon'] - $left;
        if ($cash < 0) {
            throw new ConflictHttpException('折抵超過商品金額');
        }
        usort($s['lots'], fn ($a, $b) => $a['end'] <=> $b['end']);
        $used = [];
        foreach ($s['lots'] as &$lot) {
            if ($day < $lot['start'] || $day >= $lot['end'] || ! $left || ! $lot['qty']) {
                continue;
            }
            $take = min($left, $lot['qty']);
            $lot['qty'] -= $take;
            $left -= $take;
            $used[$lot['id']] = $take;
        }
        if ($left) {
            throw new ConflictHttpException('可用點數不足');
        }
        $s['orders'][$id] = ['request' => $cmd, 'cash' => $cash, 'used' => $used];

        return $s;
    }
}
