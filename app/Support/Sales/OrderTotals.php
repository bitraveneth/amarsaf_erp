<?php

namespace App\Support\Sales;

class OrderTotals
{
    /**
     * @param  array<int, array{gross: float, rate: float}>  $lines
     * @return array{subtotal: float, discount: float, vat: float, shipping: float, total: float, nets: array<int, float>}
     */
    public static function calculate(array $lines, float $discount, float $shipping): array
    {
        $subtotal = round(array_reduce($lines, fn (float $sum, array $line) => $sum + (float) $line['gross'], 0.0), 2);
        $discount = round(min(max(0, $discount), $subtotal), 2);
        $shipping = round(max(0, $shipping), 2);
        $nets = [];
        $allocated = 0.0;
        $last = count($lines) - 1;
        $vat = 0.0;

        foreach ($lines as $index => $line) {
            if ($last < 0) {
                break;
            }
            if ($index === $last) {
                $net = round(($subtotal - $discount) - $allocated, 2);
            } else {
                $share = $subtotal > 0 ? ((float) $line['gross'] / $subtotal) : 0;
                $net = round((float) $line['gross'] - ($discount * $share), 2);
                $allocated += $net;
            }
            $nets[] = $net;
            $rate = max(0, (float) ($line['rate'] ?? 0));
            $vat += round($net * ($rate / 100), 2);
        }

        $vat = round($vat, 2);

        return [
            'subtotal' => $subtotal,
            'discount' => $discount,
            'vat' => $vat,
            'shipping' => $shipping,
            'total' => round($subtotal - $discount + $vat + $shipping, 2),
            'nets' => $nets,
        ];
    }
};
