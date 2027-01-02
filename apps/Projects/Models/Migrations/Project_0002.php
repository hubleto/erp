<?php

namespace Hubleto\App\Community\Projects\Models\Migrations;

use Hubleto\Framework\Migration;

/**
 * Projects get an owner and a manager. With them (and the existing column `shared_with`), users read only the projects
 * permitted by their user type, see \Hubleto\Erp\RecordManager::prepareReadQuery().
 */
class Project_0002 extends Migration
{

  /**
   * Adds `id_owner` and `id_manager`. Existing projects are owned by their account manager and managed by their project manager.
   * If one is not set, another person of the project is used, so that projects do not disappear for everybody except administrators.
   *
   * @return void
   */
  public function upgradeSchema(): void
  {
    $this->addColumn('projects', 'id_owner', 'int(8) NULL default NULL', index: true, after: 'id_account_manager');
    $this->addColumn('projects', 'id_manager', 'int(8) NULL default NULL', index: true, after: 'id_owner');

    $this->db->execute("
      update `projects` set
        `id_owner` = coalesce(`id_account_manager`, `id_project_manager`, `id_main_developer`),
        `id_manager` = coalesce(`id_project_manager`, `id_account_manager`, `id_main_developer`)
    ");

    // an empty string is not a valid JSON for the filter of shared projects
    $this->db->execute("update `projects` set `shared_with` = null where `shared_with` = ''");
  }

  /**
   * @return void
   */
  public function downgradeSchema(): void
  {
    $this->dropColumn('projects', 'id_manager');
    $this->dropColumn('projects', 'id_owner');
  }

  /**
   * @return void
   */
  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('projects', 'id_owner', 'users');
    $this->addForeignKey('projects', 'id_manager', 'users');
  }

  /**
   * @return void
   */
  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('projects', 'id_owner');
    $this->dropForeignKey('projects', 'id_manager');
  }

}
