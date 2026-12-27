<?php

namespace Hubleto\App\Community\Notifications\Controllers\Boards;

use Hubleto\App\Community\Notifications\Services\Digest;
use Hubleto\App\Community\Auth\Models\User;

class DailyDigest extends \Hubleto\Erp\Controller
{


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
      [ 'variable' => 'date', 'type' => 'date', 'default' => 'Today', 'description' => 'For which date to display daily digest' ],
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
    $userEmail = $this->router()->urlParamAsString("userEmail") != "" ? $this->router()->urlParamAsString("userEmail") : null;
    $date = $this->router()->urlParamAsString("date") != "" ? $this->router()->urlParamAsString("date") : date("Y-m-d");

    if (empty($userEmail)) {
      $user = $this->authProvider()->getUser();
    } else {
      $mUser = $this->getModel(User::class);
      $user = $mUser->record->where('email', $userEmail)->first()?->toArray();
    }

    $digest = [];
    $error = '';

    if ($user) {
      /** @var Digest */
      $digestService = $this->getService(\Hubleto\App\Community\Notifications\Services\Digest::class);
      $digest = $digestService->getDailyDigestForUser($user, $date);
    } else {
      $error = 'Unable to load digest for the user.';
    }

    $this->viewParams['digest'] = $digest;
    $this->viewParams['error'] = $error;
    $this->viewParams['user'] = $user;

    $this->setView('@Hubleto:App:Community:Notifications/Boards/DailyDigest.twig');
  }

}
