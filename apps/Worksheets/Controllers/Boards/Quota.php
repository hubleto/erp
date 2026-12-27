<?php

namespace Hubleto\App\Community\Worksheets\Controllers\Boards;

use Hubleto\App\Community\Auth\Models\User;
use Hubleto\App\Community\Worksheets\Models\Activity;

class Quota extends \Hubleto\Erp\Controller
{
  public bool $hideDefaultDesktop = true;

  /**
   * [Description for getConfigurationOptionsDescription]
   *
   * @return array
   * 
   */
  public function getConfigurationOptionsDescription(): array
  {
    return [
      [ 'variable' => 'userEmail', 'type' => 'email', 'default' => 'Current user', 'description' => 'Email of the user for which to daily digest.' ],
      [ 'variable' => 'quota', 'type' => 'number', 'default' => '8', 'description' => 'Number of working hours per day.' ],
    ];
  }
  
  /**
   * [Description for prepareView]
   *
   * @return void
   * 
   */
  public function prepareView(): void
  {
    parent::prepareView();

    $authProvider = $this->authProvider();

    $mTasks = $this->getModel(Activity::class);
    $mUser = $this->getModel(User::class);

    $quota = $this->router()->urlParamAsFloat("quota") > 0 ? $this->router()->urlParamAsFloat("quota") : 8;
    $userEmail = $this->router()->urlParamAsString("userEmail") != "" ? $this->router()->urlParamAsString("userEmail") : null;

    $workedHours = 0.00;

    $usersWorktimes = $mTasks->record->prepareReadQuery()
      ->select("worked_hours")
      ->where("date_worked", "=", date("Y-m-d"))
    ;

    if (!empty($userEmail) && (
      $authProvider->userHasRole(User::TYPE_ADMINISTRATOR) ||
      $authProvider->userHasRole(User::TYPE_CHIEF_OFFICER) ||
      $authProvider->userHasRole(User::TYPE_MANAGER)
    )) {
      $user = $mUser->record->prepareReadQuery()
        ->select($mUser->getFullTableSqlName().".id", "first_name", "last_name")
        ->where("email", $userEmail)
        ->first()
        ?->toArray()
      ;

      if ($user) {
        $usersWorktimes->where("id_worker",$user["id"]);
        $this->viewParams["user"] = $user["first_name"] . " " . $user["last_name"];
      } else {
        $this->viewParams["user"] = "N/A";
        $usersWorktimes->where("id_worker", $authProvider->getUserId());
      }

    } else {
      $usersWorktimes->where("id_worker",$authProvider->getUserId());
    }

    $usersWorktimes = $usersWorktimes->get()->toArray();

    foreach ($usersWorktimes as $worktime) {
      $workedHours += (float) $worktime["worked_hours"];
    }

    $this->viewParams["quota"] = $quota;
    $this->viewParams["workedHours"] = $workedHours;

    $this->setView('@Hubleto:App:Community:Worksheets/Boards/Quota.twig');
  }

}
