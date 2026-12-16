<?php

namespace Hubleto\App\Community\Api\Models\Migrations;

use Hubleto\Framework\Migration;

/**
 * API keys: adds the required company on behalf of which the API calls run (`id_on_behalf_of_company`).
 * Existing keys get the current active company of their on-behalf-of user, so their calls keep running
 * in the same company as before. Keys whose user has no active company stay empty and are rejected
 * by Services\OnBehalfOfUser until an administrator sets the company.
 */
class Key_0007 extends Migration
{

  /**
   * Adds the column `id_on_behalf_of_company` and fills it for existing keys.
   *
   * @return void
   */
  public function upgradeSchema(): void
  {
    $this->addColumn('api_keys', 'id_on_behalf_of_company', 'int(8) NULL default NULL', index: true, after: 'id_on_behalf_of_user');

    $this->db->execute('
      update `api_keys`
      join `users` on `users`.`id` = `api_keys`.`id_on_behalf_of_user`
      join `companies` on `companies`.`id` = `users`.`id_active_company`
      set `api_keys`.`id_on_behalf_of_company` = `companies`.`id`
    ');
  }

  /**
   * Drops the column `id_on_behalf_of_company`.
   *
   * @return void
   */
  public function downgradeSchema(): void
  {
    $this->dropColumn('api_keys', 'id_on_behalf_of_company');
  }

  /**
   * Adds the foreign key to `companies`.
   *
   * @return void
   */
  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('api_keys', 'id_on_behalf_of_company', 'companies');
  }

  /**
   * Drops the foreign key to `companies`.
   *
   * @return void
   */
  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('api_keys', 'id_on_behalf_of_company');
  }
}
