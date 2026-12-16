<?php

namespace Hubleto\App\Community\PriceLists\Controllers\Api;

use Hubleto\App\Community\PriceLists\Services\PriceCalculator;

class CalculateItem extends \Hubleto\Erp\Controllers\ApiController
{
  public bool $restAccessEnabled = true;

  public array $parameters = [
    'unit_price' => ['type' => 'number', 'description' => 'Unit price.'],
    'amount' => ['type' => 'number', 'description' => 'Quantity.', 'default' => 1],
    'discount' => ['type' => 'number', 'description' => 'Discount.'],
    'vat' => ['type' => 'number', 'description' => 'VAT rate in percent.'],
    'price_includes_vat' => ['type' => 'boolean', 'description' => 'TRUE if unit_price includes VAT.'],
    'vat_basis' => ['type' => 'string', 'description' => 'item = VAT computed on the net price of the item, unit = VAT computed per unit and multiplied. Default: from the settings of the app.', 'enum' => ['item', 'unit']],
    'rounding' => ['type' => 'string', 'description' => 'Rounding of prices. Default: from the settings of the app.', 'enum' => ['none', 'unit', 'item']],
  ];

  public function renderJson(): array
  {
    /** @var PriceCalculator $calc */
    $calc = $this->getService(PriceCalculator::class);
    $router = $this->router();

    $item = [
      'unit_price' => $router->urlParamAsFloat('unit_price'),
      'amount' => $router->urlParamAsFloat('amount', 1),
      'discount' => $router->urlParamAsFloat('discount'),
      'vat' => $router->urlParamAsFloat('vat'),
      'price_includes_vat' => $router->urlParamAsBool('price_includes_vat'),
    ];

    $options = [];
    if ($router->urlParamNotEmpty('vat_basis')) $options['vat_basis'] = $router->urlParamAsString('vat_basis');
    if ($router->urlParamNotEmpty('rounding')) $options['rounding'] = $router->urlParamAsString('rounding');

    return ['status' => 'success', 'item' => $calc->calculateItem($item, $options)];
  }
}
