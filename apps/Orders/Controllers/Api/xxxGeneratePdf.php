<?php declare(strict_types=1);

namespace Hubleto\App\Community\Orders\Controllers\Api;

use Hubleto\App\Community\Orders\Models\Order;

class GeneratePdf extends \Hubleto\Erp\Controllers\ApiController
{
  public array $parameters = [
    'idOrder' => ['type' => 'integer', 'required' => true, 'description' => 'ID of the order.'],
  ];

  public function renderJson(): array
  {

    $idOrder = $this->router()->urlParamAsInteger('idOrder');

    /** @var Order */
    $mOrder = $this->getModel(Order::class);

    $pdfFile = $mOrder->generatePdf($idOrder);

    return [
      'pdfFile' => $pdfFile
    ];
  }
}
