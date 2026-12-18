<?php

namespace Hubleto\App\Community\Settings\Controllers\Api;

use Hubleto\App\Community\Auth\Models\User;

/**
 * Saves the access of users to apps in one company. Used by the view `settings/access-to-apps`.
 * Only administrators may call it. Administrators and users without access to the company are skipped.
 * Users whose access changed are signed out (as when their apps are changed in the user form, see User::onAfterUpdate()).
 */
class SetAccessToApps extends GetAccessToApps
{
  public array $parameters = [
    'idCompany' => ['type' => 'integer', 'required' => true, 'description' => 'ID of the company.'],
    'access' => ['type' => 'object', 'required' => true, 'description' => 'Key: ID of the user. Value: namespaces of the apps the user can access in the company. They replace the current ones. Users not listed are not changed.'],
  ];

  /**
   * Saves the access and returns the IDs of the changed users.
   *
   * @throws \Exception If the company does not exist.
   *
   * @return array{status: string, changedUsers: array<int, int>}
   */
  public function response(): array
  {
    $this->permissionsManager()->throwIfNotAdministrator();

    $idCompany = $this->router()->urlParamAsInteger('idCompany');
    $allCompanies = array_column($this->getCompanies(), 'id');
    if (!in_array($idCompany, $allCompanies, true)) {
      throw new \Exception($this->translate('Company not found.'));
    }

    $access = $this->router()->urlParamAsArray('access');
    $configurableApps = array_column($this->getConfigurableApps(), 'namespace');

    /** @var User $mUser */
    $mUser = $this->getModel(User::class);

    $changedUsers = [];
    $mUser->record->getConnection()->transaction(function () use ($mUser, $access, $idCompany, $configurableApps, &$changedUsers) {
      foreach ($this->loadActiveUsers() as $user) {
        $idUser = (int) $user['id'];
        if (!is_array($access[$idUser] ?? null)) continue;
        if ($this->permissionsManager()->isAdministrator((array) ($user['ROLES'] ?? []), (int) ($user['type'] ?? 0))) continue;
        if (!$this->userHasCompany($user, $idCompany)) continue;

        // apps not shown in the view (uninstalled, permitted for all users) are kept
        $currentAppsInCompany = array_unique($this->getAppsInCompany((string) ($user['apps'] ?? ''), $idCompany));
        $appsInCompany = array_unique(array_merge(
          array_intersect($configurableApps, array_filter($access[$idUser], 'is_string')),
          array_diff($currentAppsInCompany, $configurableApps)
        ));
        sort($appsInCompany);
        sort($currentAppsInCompany); // sort() also reindexes
        if ($appsInCompany === $currentAppsInCompany) continue;

        $appsJson = (string) json_encode($this->setAppsInCompany((string) ($user['apps'] ?? ''), $idCompany, $appsInCompany));

        // direct update: recordUpdate() with a partial record would reset other columns (see Model::recordNormalize())
        $mUser->record->where('id', $idUser)->update(['apps' => $appsJson, 'force_signout' => 1]);
        $changedUsers[] = $idUser;
      }
    });

    return [
      'status' => 'success',
      'changedUsers' => $changedUsers,
    ];
  }

  /**
   * Sets the apps of the user in the company. Other companies are kept. Content of `users.apps` in other formats is replaced.
   *
   * @param string $appsJson Content of `users.apps`.
   * @param int $idCompany
   * @param array<int, string> $appsInCompany Namespaces of the apps the user can access in the company.
   *
   * @return array{companies: object} Companies as an object, so that the JSON is an object even if the company IDs are sequential.
   */
  public function setAppsInCompany(string $appsJson, int $idCompany, array $appsInCompany): array
  {
    $companies = $this->decodeAppsByCompany($appsJson);
    $companies[$idCompany] = $appsInCompany;

    return ['companies' => (object) $companies];
  }

}
