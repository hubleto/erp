<?php

namespace Hubleto\App\Community\Logs;

class Loader extends \Hubleto\Erp\App
{

  /**
   * Inits the app: adds routes and event listeners logging requests and changes of records.
   *
   * @return void
   */
  public function init(): void
  {
    parent::init();

    // routes
    $this->getService(Routes::class)->init($this);

    // requests
    $this->eventManager()->addEventListener(
      'onControllerBeforeInit',
      $this->getService(EventListeners\LogRequest::class)
    );

    // records
    $this->eventManager()->addEventListener(
      'onModelAfterCreate',
      $this->getService(EventListeners\LogCreatedRecord::class)
    );

    $this->eventManager()->addEventListener(
      'onModelAfterUpdate',
      $this->getService(EventListeners\LogUpdatedRecord::class)
    );

    $this->eventManager()->addEventListener(
      'onModelAfterDelete',
      $this->getService(EventListeners\LogDeletedRecord::class)
    );
  }

  /**
   * Installs the app: creates tables of the request and record logs.
   *
   * @param int $round
   *
   * @return void
   */
  public function installApp(int $round): void
  {
    if ($round == 1) {
      $this->getModel(Models\RequestLog::class)->upgradeSchema();
      $this->getModel(Models\RecordLog::class)->upgradeSchema();
    }
  }

}
