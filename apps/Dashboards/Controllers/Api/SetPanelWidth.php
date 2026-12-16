<?php

namespace Hubleto\App\Community\Dashboards\Controllers\Api;

use Hubleto\App\Community\Dashboards\Models\Panel;

class SetPanelWidth extends \Hubleto\Erp\Controllers\ApiController
{
  public array $parameters = [
    'idDashboard' => ['type' => 'integer', 'required' => true, 'description' => 'ID of the dashboard.'],
    'idPanel' => ['type' => 'integer', 'required' => true, 'description' => 'ID of the panel.'],
    'width' => ['type' => 'integer', 'required' => true, 'description' => 'New width of the panel.'],
  ];

  public function renderJson(): array
  {
    $idDashboard = $this->router()->urlParamAsInteger("idDashboard");
    $idPanel = $this->router()->urlParamAsInteger("idPanel");
    $width = $this->router()->urlParamAsInteger("width");

    $mPanel = $this->getModel(Panel::class);

    $mPanel->record->where('id_dashboard', $idDashboard)->where('id', $idPanel)
      ->update(['width' => $width])
    ;

    return [];
  }
}
