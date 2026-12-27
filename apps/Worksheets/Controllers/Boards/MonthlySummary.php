<?php

namespace Hubleto\App\Community\Worksheets\Controllers\Boards;

use Hubleto\App\Community\Auth\Models\User;
use Hubleto\App\Community\Worksheets\Models\Activity;

class MonthlySummary extends \Hubleto\App\Community\Dashboards\Controller
{
  public bool $hideDefaultDesktop = true;

  public function getConfigurationOptionsDescription(): array
  {
    return [
      [ 'variable' => 'userEmail', 'type' => 'email', 'default' => 'Current user', 'description' => 'Email of the user for which to display data.' ],
    ];
  }

  public function prepareView(): void
  {
    parent::prepareView();

    $authProvider = $this->authProvider();

    $mActivity = $this->getModel(Activity::class);
    $mUser = $this->getModel(User::class);

    $userEmail = $this->router()->urlParamAsString("userEmail", $authProvider->getUserEmail());

    $user = $mUser->record->where('email', $userEmail)->first();

    $summary = null;
    
    if ($user) {
      $summary = $mActivity->record
        ->selectRaw("
          sum(`worked_hours`) as `worked_hours_total`,
          month(`date_worked`) as `month`,
          year(`date_worked`) as `year`
        ")
        ->where("date_worked", ">=", date("Y-m-01", strtotime("-1 year")))
        ->where("id_worker", $user["id"])
        ->groupByRaw("year, month")
        ->orderByRaw("year desc, month desc")
        ->get()
      ;
    }

    $this->viewParams["summary"] = $summary;
    $this->viewParams["user"] = $user;
    $this->viewParams["userEmail"] = $userEmail;

    $this->setView('@Hubleto:App:Community:Worksheets/Boards/MonthlySummary.twig');
  }

}
