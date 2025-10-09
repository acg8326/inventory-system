<?php
namespace App\Services;
use InvalidArgumentException;

class InvoiceCalcService {
  const MAX_DISCOUNT_PCT = 50.0;

  public function compute(array $lines, array $opts): array {
    $mode = $opts['mode'] ?? 'flex';
    $invDisc = $opts['invoice_discount'] ?? ['type'=>'amount','value'=>0];
    $subtotal = 0.0; $tax = 0.0; $manual = false;

    foreach ($lines as &$l) {
      $cat = (float)$l['catalog_price'];
      $fin = (float)$l['final_price'];
      $qty = (int)$l['qty'];

      if ($mode === 'fixed') {
        if ($fin != $cat || (($l['line_discount_value'] ?? 0) > 0)) {
          throw new InvalidArgumentException('pricing_locked');
        }
        $fin = $cat;
      } else {
        if ($fin != $cat) $manual = true;
      }

      $gross = $fin * $qty;
      $ld = (float)($l['line_discount_value'] ?? 0);

      if (($l['line_discount_type'] ?? 'amount') === 'percent') {
        $ld = min($ld, self::MAX_DISCOUNT_PCT);
        $net = $gross * (1 - $ld/100);
      } else {
        $net = max(0, $gross - $ld);
      }
      if ($ld > 0) $manual = true;

      $subtotal += $net;
      $tax += round($net * ((float)($l['tax_rate'] ?? 0) / 100), 2);
    }

    $pre = $subtotal + $tax;
    $inv = 0.0;

    if (($invDisc['value'] ?? 0) > 0) {
      if (($invDisc['type'] ?? 'amount') === 'percent') {
        $pct = min((float)$invDisc['value'], self::MAX_DISCOUNT_PCT);
        $inv = round($pre * ($pct/100), 2);
      } else {
        // Cap absolute discount to 50% of pre-discount total
        $inv = min((float)$invDisc['value'], $pre * (self::MAX_DISCOUNT_PCT/100));
      }
      if ($inv > 0) $manual = true;
    }

    $grand = round(max(0, $pre - $inv), 2);

    return [
      'subtotal' => round($subtotal, 2),
      'tax_total' => round($tax, 2),
      'discount_total' => round($inv, 2),
      'grand_total' => $grand,
      'has_manual_pricing' => $manual,
    ];
  }
}
