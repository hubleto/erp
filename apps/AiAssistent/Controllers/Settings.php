<?php

namespace Hubleto\App\Community\AiAssistent\Controllers;

class Settings extends \Hubleto\Erp\Controller
{

  public function getBreadcrumbs(): array
  {
    return array_merge(parent::getBreadcrumbs(), [
      [ 'url' => 'ai-assistant', 'content' => $this->translate('AIAssistant') ],
      [ 'url' => 'settings', 'content' => $this->translate('Settings') ],
    ]);
  }

  public function prepareView(): void
  {
    // the settings contain the API key and decide which data are sent to the AI provider
    if (!$this->permissionsManager()->isActiveUserAdministrator()) {
      throw new \Hubleto\Framework\Exceptions\NotEnoughPermissionsException(
        $this->translate("You don't have permissions to access this module.")
      );
    }

    parent::prepareView();

    $settingsChanged = $this->router()->urlParamAsBool('settingsChanged');
    $aiApp = $this->appManager()->getApp(\Hubleto\App\Community\AiAssistent\Loader::class);

    if ($settingsChanged) {
      $apiKey = $this->router()->urlParamAsString('apiKey');
      $sensitivityLevel = $this->router()->urlParamAsInteger('sensitivityLevel');
      $model = $this->router()->urlParamAsString('model');

      if (!empty($apiKey)) {
        $aiApp->setConfigAsString('apiKey', $apiKey);
        $aiApp->saveConfig('apiKey', $apiKey);
      }
      
      $aiApp->setConfigAsInteger('sensitivityLevel', $sensitivityLevel);
      $aiApp->saveConfig('sensitivityLevel', $sensitivityLevel);

      $aiApp->setConfigAsString('model', $model);
      $aiApp->saveConfig('model', $model);

      $this->viewParams['settingsSaved'] = true;
    }
    $this->viewParams['app'] = $aiApp;

    $this->setView('@Hubleto:App:Community:AiAssistent/Settings.twig');
  }

}
