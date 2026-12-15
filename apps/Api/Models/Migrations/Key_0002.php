<?php

namespace Hubleto\App\Community\Api\Models\Migrations;

use Hubleto\Framework\Migration;

/**
 * API keys: adds the required user on behalf of whom the API calls run (`id_on_behalf_of_user`).
 * Existing keys stay without the user and are rejected by Controllers\Call until an administrator sets one.
 */
class Key_0002 extends Migration
{

  /**
   * Adds the column `id_on_behalf_of_user`.
   *
   * @return void
   */
  public function upgradeSchema(): void
  {
    $this->addColumn('api_keys', 'id_on_behalf_of_user', 'int(8) NULL default NULL', index: true, after: 'ip_address_whitelist');
  }

  /**
   * Drops the column `id_on_behalf_of_user`.
   *
   * @return void
   */
  public function downgradeSchema(): void
  {
    $this->dropColumn('api_keys', 'id_on_behalf_of_user');
  }

  /**
   * Adds the foreign key to `users`.
   *
   * @return void
   */
  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('api_keys', 'id_on_behalf_of_user', 'users');
  }

  /**
   * Drops the foreign key to `users`.
   *
   * @return void
   */
  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('api_keys', 'id_on_behalf_of_user');
  }
}
