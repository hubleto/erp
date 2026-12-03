<?php

namespace Hubleto\App\Community\Worksheets\Controllers\Boards;

use Hubleto\App\Community\Auth\Models\User;
use Hubleto\App\Community\Worksheets\Models\Activity;

class ThisMonthSummary extends \Hubleto\App\Community\Dashboards\Controller
{
  public bool $hideDefaultDesktop = true;

  public function prepareView(): void
  {
    parent::prepareView();

    $mActivity = $this->getModel(Activity::class);

    $summary = $mActivity->record
      ->selectRaw("
        `id_worker`,
        sum(`worked_hours`) as `worked_hours_total`
      ")
      ->with('WORKER')
      ->whereYear("date_worked", date("Y"))
      ->whereMonth("date_worked", date("m"))
      ->groupByRaw("id_worker")
      ->orderByRaw("worked_hours_total")
      ->get()
    ;

    $this->viewParams["summary"] = $summary;

    $this->setView('@Hubleto:App:Community:Worksheets/Boards/ThisMonthSummary.twig');
  }

}
