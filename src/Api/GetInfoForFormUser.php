<?php declare(strict_types=1);

namespace Hubleto\Erp\Api;

use Hubleto\App\Community\Settings\Models\Company;

class GetInfoForFormUser extends \Hubleto\Erp\Controllers\ApiController
{

  public bool $permittedForAllUsers = true;

  public function renderJson(): array
  {
    $appsInfo = [];
    foreach ($this->appManager()->getInstalledApps() as $app) {
      $appsInfo[$app->namespace] = [
        'manifest' => $app->manifest,
        'permittedForAllUsers' => $app->permittedForAllUsers,
      ];
    }

    $mCompany = $this->getModel(Company::class);
    $companies = $mCompany->record->get();

    return [
      "apps" => $appsInfo,
      "companies" => $companies,
    ];
  }

}
