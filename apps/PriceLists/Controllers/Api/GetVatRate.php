<?php

namespace Hubleto\App\Community\PriceLists\Controllers\Api;

use Hubleto\App\Community\PriceLists\Services\VatCalculator;

class GetVatRate extends \Hubleto\Erp\Controllers\ApiController
{
  public array $parameters = [
    'idProduct' => ['type' => 'integer', 'description' => 'ID of the product.'],
    'idCountry' => ['type' => 'integer', 'description' => 'ID of the country.'],
    'idCustomer' => ['type' => 'integer', 'description' => 'ID of the customer.'],
    'date' => ['type' => 'string', 'description' => 'Date of the rate (Y-m-d). Default: today.'],
    'type' => ['type' => 'integer', 'description' => 'Type of the VAT rate: 1 standard, 2 reduced, 3 super reduced, 4 zero, 5 exempt, 6 reverse charge.', 'enum' => [1, 2, 3, 4, 5, 6]],
    'vat' => ['type' => 'number', 'description' => 'VAT rate in percent. If set, it is returned as it is.'],
  ];

  public function renderJson(): array
  {
    /** @var VatCalculator $vatCalculator */
    $vatCalculator = $this->getService(VatCalculator::class);
    $router = $this->router();

    $query = [
      'idProduct' => $router->urlParamAsInteger('idProduct'),
      'idCountry' => $router->urlParamAsInteger('idCountry'),
      'idCustomer' => $router->urlParamAsInteger('idCustomer'),
      'date' => $router->urlParamAsString('date', date('Y-m-d')),
      'type' => $router->urlParamAsInteger('type'),
    ];
    if ($router->urlParamAsString('vat', '') !== '') $query['vat'] = $router->urlParamAsFloat('vat');

    try {
      return ['status' => 'success', 'rate' => $vatCalculator->resolveRate($query)];
    } catch (\Throwable $e) {
      return ['status' => 'error', 'message' => $e->getMessage()];
    }
  }
}
