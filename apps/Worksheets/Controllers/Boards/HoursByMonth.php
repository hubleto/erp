<?php

namespace Hubleto\App\Community\Worksheets\Controllers\Boards;

use Hubleto\App\Community\Auth\Models\User;
use Hubleto\App\Community\Worksheets\Models\Activity;
use Illuminate\Database\Capsule\Manager as DB;

class HoursByMonth extends \Hubleto\Erp\Controller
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
      [ 'variable' => 'year', 'type' => 'number', 'default' => 'This year', 'description' => 'For which year to show the data.' ],
      [ 'variable' => 'range', 'type' => 'number', 'default' => '30', 'description' => 'Number of days to show.' ],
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

    $userEmail = $this->router()->urlParamAsString("userEmail") != "" ? $this->router()->urlParamAsString("userEmail") : null;
    $year = $this->router()->urlParamAsInteger("year") > 0 ? $this->router()->urlParamAsString("year") : date("Y");

    $sortedMonths = [
      1 => ["title" => "January", "value" => null],
      2 => ["title" => "February", "value" => null],
      3 => ["title" => "March", "value" => null],
      4 => ["title" => "April", "value" => null],
      5 => ["title" => "May", "value" => null],
      6 => ["title" => "June", "value" => null],
      7 => ["title" => "July", "value" => null],
      8 => ["title" => "August", "value" => null],
      9 => ["title" => "September", "value" => null],
      10 => ["title" => "October", "value" => null],
      11 => ["title" => "November", "value" => null],
      12 => ["title" => "December", "value" => null]
    ];

    $usersWorktimes = $mTasks->record->prepareReadQuery()
      ->select(DB::raw("MONTH(date_worked) as month"), DB::raw("SUM(worked_hours) as worked_hours"))
      ->where(DB::raw("YEAR(date_worked)"), $year)
      ->groupBy(DB::raw("MONTH(date_worked)"))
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
        $usersWorktimes->where("id_worker", $user["id"]);
        $this->viewParams["user"] = $user["first_name"] . " " . $user["last_name"];
      } else {
        $this->viewParams["user"] = "N/A";
        $usersWorktimes->where("id_worker", $authProvider->getUserId());
      }
    } else {
      $usersWorktimes->where("id_worker", $authProvider->getUserId());
    }

    $usersWorktimes = $usersWorktimes->get()->toArray();

    foreach ($usersWorktimes as $workSummary) {
      $sortedMonths[$workSummary["month"]]["value"] = $workSummary["worked_hours"];
    }

    $this->viewParams["sortedMonths"] = $sortedMonths;
    $this->viewParams["year"] = $year;
    $this->setView('@Hubleto:App:Community:Worksheets/Boards/HoursByMonth.twig');
  }

}
