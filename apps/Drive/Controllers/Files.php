<?php

namespace Hubleto\App\Community\Drive\Controllers;

class Files extends \Hubleto\Erp\Controller
{
  public function getBreadcrumbs(): array
  {
    return array_merge(parent::getBreadcrumbs(), [
      [ 'url' => 'drive/files', 'content' => $this->translate('Files') ],
    ]);
  }

  public function prepareView(): void
  {
    parent::prepareView();
    $this->setView('@Hubleto:App:Community:Drive/Files.twig');
  }

}
