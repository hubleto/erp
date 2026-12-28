<?php

namespace Hubleto\App\Community\Settings\Controllers\Api;

use Exception;
use Hubleto\App\Community\Settings\Models\RolePermission;
use Hubleto\App\Community\Auth\Models\UserRole;

class SavePermissions extends \Hubleto\Erp\Controllers\ApiController
{
  public array $parameters = [
    'roleId' => ['type' => 'integer', 'required' => true, 'description' => 'ID of the user role.'],
    'permissions' => ['type' => 'array', 'description' => 'IDs of the permissions of the role. They replace the current permissions.', 'items' => ['type' => 'integer']],
    'roleTitle' => ['type' => 'string', 'description' => 'Name of the role.'],
    'grantAll' => ['type' => 'boolean', 'description' => 'TRUE to grant all permissions to the role.'],
  ];

  public function renderJson(): array
  {
    // credit goes to: miielp
    $this->permissionsManager()->throwIfNotAdministrator();

    $roleId = $this->router()->urlParamAsInteger("roleId");
    $rolePermissions = $this->router()->urlParamAsArray("permissions");
    $roleTitle = $this->router()->urlParamAsString("roleTitle");
    $grantAll = $this->router()->urlParamAsBool("grantAll");

    if ($roleId > 0) {
      try {
        $mUserRole = $this->getService(UserRole::class);
        $userRole = $mUserRole->record->find($roleId);
        $userRole->update([
          "role" => $roleTitle,
          "grant_all" => $grantAll
        ]);

        $mRolePermission = $this->getService(RolePermission::class);
        $mRolePermission->record->where("id_role", $roleId)->delete();

        foreach ($rolePermissions as $key => $permissionId) {
          $mRolePermission->record->recordCreate([
            "id_role" => $roleId,
            "id_permission" => (int) $permissionId
          ]);
        }
      } catch (Exception $e) {
        return [
          "status" => "failed",
          "error" => $e
        ];
      }
    }

    return [
      "status" => "success",
    ];
  }
}
