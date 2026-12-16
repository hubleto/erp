<?php

namespace Hubleto\App\Community\PriceLists\Controllers\Api;

use Hubleto\App\Community\PriceLists\Services\PriceCalculator;
use Hubleto\App\Community\PriceLists\Services\Settings;

class CalculateItems extends \Hubleto\Erp\Controllers\ApiController
{
  public bool $restAccessEnabled = true;

  public array $parameters = [
    'items' => ['type' => 'array', 'required' => true, 'description' => 'Items to calculate, each with the parameters of CalculateItem (unit_price, amount, discount, vat, price_includes_vat).', 'items' => ['type' => 'object']],
    'vat_mode' => ['type' => 'string', 'description' => 'per_item = sum of VAT of the items, per_rate_group = VAT computed on the sum of bases of each rate. Default: from the settings of the app.', 'enum' => ['per_item', 'per_rate_group']],
    'rounding' => ['type' => 'string', 'description' => 'Rounding of prices. Default: from the settings of the app.', 'enum' => ['none', 'unit', 'item']],
  ];

  public function renderJson(): array
  {
    /** @var PriceCalculator $calc */
    $calc = $this->getService(PriceCalculator::class);
    /** @var Settings $settings */
    $settings = $this->getService(Settings::class);
    $router = $this->router();

    $items = $router->urlParamAsArray('items');
    $max = $settings->getInt('maxBatchItems');
    if ($max > 0 && count($items) > $max) {
      return ['status' => 'error', 'message' => $this->translate('Too many items in one request.')];
    }

    $options = [];
    if ($router->urlParamNotEmpty('vat_mode')) $options['vat_mode'] = $router->urlParamAsString('vat_mode');
    if ($router->urlParamNotEmpty('rounding')) $options['rounding'] = $router->urlParamAsString('rounding');

    $result = $calc->calculateItems($items, $options);

    return ['status' => 'success', 'items' => $result['items'], 'totals' => $result['totals']];
  }
}
