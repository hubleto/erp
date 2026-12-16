<?php

namespace Hubleto\App\Community\Orders\Controllers\Api;

use Exception;
use Hubleto\App\Community\Orders\Models\Order;
use Hubleto\App\Community\Orders\Models\OrderDeal;
use Hubleto\App\Community\Deals\Models\Deal;

class SetParentDeal extends \Hubleto\Erp\Controllers\ApiController
{
  public array $parameters = [
    'idOrder' => ['type' => 'integer', 'required' => true, 'description' => 'ID of the order.'],
    'idDeal' => ['type' => 'integer', 'required' => true, 'description' => 'ID of the parent deal.'],
  ];

  public function renderJson(): array
  {
    $idOrder = $this->router()->urlParamAsInteger("idOrder");
    $idDeal = $this->router()->urlParamAsInteger("idDeal");

    if ($idOrder <= 0) {
      return [
        "status" => "failed",
        "error" => $this->translate("The order is not set.")
      ];
    }

    /** @var OrderDeal */
    $mOrderDeal = $this->getModel(OrderDeal::class);

    try {
      $mOrderDeal->record->where('id_order', $idOrder)->delete();
      if ($idDeal > 0) {
        $mOrderDeal->record->create([
          'id_order' => $idOrder,
          'id_deal' => $idDeal,
        ]);
      }
    } catch (Exception $e) {
      return [
        "status" => "failed",
        "error" => $e
      ];
    }

    return [
      "status" => "success",
      "idOrder" => $idOrder,
    ];
  }

}
