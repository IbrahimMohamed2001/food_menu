<?php

use Modules\Ordering\Models\FoodOrderingSetting;
use Modules\Ordering\Support\OrderPricing;

it('charges nothing besides the items until charges are set', function () {
    $totals = (new OrderPricing(new FoodOrderingSetting))->totals(25100);

    expect($totals)
        ->serviceCharge->toBe(0)
        ->deliveryFee->toBe(0)
        ->taxAmount->toBe(0)
        ->total->toBe(25100);
});

it('adds the charges to the total when prices are without tax', function (array $settings, int $serviceCharge, int $taxAmount, int $total) {
    $pricing = new OrderPricing(new FoodOrderingSetting(['service_charge_rate' => 1200, 'tax_rate' => 1400, 'prices_include_tax' => false, ...$settings]));

    $totals = $pricing->totals(25100);

    expect($totals)
        ->serviceCharge->toBe($serviceCharge)
        ->taxAmount->toBe($taxAmount)
        ->total->toBe($total);
})->with([
    'tax on the items only' => [[], 3012, 3514, 31626],
    'tax on the service charge too' => [['is_service_charge_taxed' => true], 3012, 3936, 32048],
    'an untaxed delivery fee' => [['delivery_fee' => 2000], 3012, 3514, 33626],
    'a taxed delivery fee' => [['delivery_fee' => 2000, 'is_service_charge_taxed' => true, 'is_delivery_fee_taxed' => true], 3012, 4216, 34328],
]);

it('takes the tax out of the total, instead of adding it, when prices include tax', function (array $settings, int $subtotal, int $taxAmount, int $total) {
    $pricing = new OrderPricing(new FoodOrderingSetting(['prices_include_tax' => true, ...$settings]));

    $totals = $pricing->totals($subtotal);

    expect($totals)
        ->taxAmount->toBe($taxAmount)
        ->total->toBe($total);
})->with([
    '20% of 120.00 is 20.00' => [['tax_rate' => 2000], 12000, 2000, 12000],
    'rounded once' => [['tax_rate' => 1400], 25100, 3082, 25100],
    'with a taxed service charge and delivery fee' => [[
        'tax_rate' => 2000,
        'service_charge_rate' => 1000,
        'delivery_fee' => 600,
        'is_service_charge_taxed' => true,
        'is_delivery_fee_taxed' => true,
    ], 12000, 2300, 13800],
]);

it('rounds each charge half up to the minor unit', function (array $settings, int $subtotal, int $serviceCharge, int $taxAmount) {
    $totals = (new OrderPricing(new FoodOrderingSetting($settings)))->totals($subtotal);

    expect($totals)
        ->serviceCharge->toBe($serviceCharge)
        ->taxAmount->toBe($taxAmount);
})->with([
    'service charge of 12.5' => [['service_charge_rate' => 1000], 125, 13, 0],
    'service charge of 12.4' => [['service_charge_rate' => 1000], 124, 12, 0],
    'added tax of 0.5' => [['tax_rate' => 1000, 'prices_include_tax' => false], 5, 0, 1],
    'added tax of 0.4' => [['tax_rate' => 1000, 'prices_include_tax' => false], 4, 0, 0],
    'included tax of 0.5' => [['tax_rate' => 2000, 'prices_include_tax' => true], 3, 0, 1],
    'included tax of 0.33' => [['tax_rate' => 2000, 'prices_include_tax' => true], 2, 0, 0],
]);
