<?php

namespace Hubleto\App\Community\Automat\Interfaces;

interface AutomatActionInterface
{
  /**
   * Executes the action.
   *
   * The action fails by throwing an exception with a message explaining why (e.g. a required app is not enabled).
   * Failed actions are logged as warnings and the remaining actions of the automat are skipped.
   * Successfully executed actions are logged as info.
   *
   * @param array $arguments Arguments configured in the automat, merged with arguments added by the trigger.
   */
  public function execute(array $arguments): void;
}
