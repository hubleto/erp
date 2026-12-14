<?php

namespace Hubleto\App\Community\Logs\Controllers;

class Records extends \Hubleto\Erp\Controller
{

  /**
   * Returns breadcrumbs of the controller.
   *
   * @return array
   */
  public function getBreadcrumbs(): array
  {
    return array_merge(parent::getBreadcrumbs(), [
      [ 'url' => 'logs', 'content' => $this->translate('Logs') ],
      [ 'url' => 'logs/records', 'content' => $this->translate('Records') ],
    ]);
  }

  /**
   * Prepares the view with the table of logged records. The URL param modelPrefix limits the logs
   * to models of one app (e.g. modelPrefix=Hubleto/App/External/WaiBlue/Accounting).
   *
   * @return void
   */
  public function prepareView(): void
  {
    parent::prepareView();

    $modelPrefix = trim(str_replace('\\', '/', $this->router()->urlParamAsString('modelPrefix')), '/');
    $this->viewParams['modelPrefix'] = $modelPrefix;
    $this->viewParams['filteredAppName'] = '';

    if ($modelPrefix != '') {
      $app = $this->appManager()->getApp(str_replace('/', '\\', $modelPrefix));
      $this->viewParams['filteredAppName'] = $app ? $this->translate($app->manifest['name'] ?? '') : $modelPrefix;
    }

    $this->setView('@Hubleto:App:Community:Logs/Records.twig');
  }
}
