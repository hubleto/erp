<?php

namespace Hubleto\App\Community\PriceLists\Controllers\Api;

use Hubleto\App\Community\PriceLists\Services\PriceCalculator;

class ConvertVat extends \Hubleto\Erp\Controllers\ApiController
{
  public bool $restAccessEnabled = true;

  public array $parameters = [
    'price' => ['type' => 'number', 'required' => true, 'description' => 'Price to convert.'],
    'vat' => ['type' => 'number', 'required' => true, 'description' => 'VAT rate in percent.'],
    'fromInclVat' => ['type' => 'boolean', 'description' => 'TRUE if price includes VAT.'],
    'toInclVat' => ['type' => 'boolean', 'description' => 'TRUE to return the price including VAT.'],
  ];

  public function renderJson(): array
  {
    /** @var PriceCalculator $calc */
    $calc = $this->getService(PriceCalculator::class);
    $router = $this->router();

    return [
      'status' => 'success',
      'price' => $calc->convertVatMode(
        $router->urlParamAsFloat('price'),
        $router->urlParamAsFloat('vat'),
        $router->urlParamAsBool('fromInclVat'),
        $router->urlParamAsBool('toInclVat')
      ),
    ];
  }
}
