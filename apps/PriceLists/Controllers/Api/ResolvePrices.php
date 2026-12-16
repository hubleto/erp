<?php

namespace Hubleto\App\Community\PriceLists\Controllers\Api;

use Hubleto\App\Community\PriceLists\Services\PriceResolver;
use Hubleto\App\Community\PriceLists\Services\Settings;

class ResolvePrices extends \Hubleto\Erp\Controllers\ApiController
{
  public array $parameters = [
    'queries' => ['type' => 'array', 'required' => true, 'description' => 'Price queries, each with idProduct, qty, idUnit, date, type (sales or purchase), idCustomer, idSupplier, idShop, idCashRegister, idDeal, idProject, idActivityType, idCurrency, idPriceListHint, vat.', 'items' => ['type' => 'object']],
  ];

  public function renderJson(): array
  {
    /** @var PriceResolver $resolver */
    $resolver = $this->getService(PriceResolver::class);
    /** @var Settings $settings */
    $settings = $this->getService(Settings::class);

    $queries = $this->router()->urlParamAsArray('queries');
    $max = $settings->getInt('maxBatchItems');

    if ($max > 0 && count($queries) > $max) {
      return ['status' => 'error', 'message' => $this->translate('Too many items in one request.')];
    }

    return [
      'status' => 'success',
      'results' => $resolver->resolveMany($queries),
    ];
  }
}
