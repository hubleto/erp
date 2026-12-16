<?php

namespace Hubleto\App\Community\Settings\Models\Migrations;

use Hubleto\Framework\Migration;

/**
 * Companies a user can access (`user_has_companies`). Existing users get access to all existing companies,
 * so nobody loses access to a company they could switch to before. Administrators then limit the access in Settings > Users.
 */
class UserHasCompany_0001 extends Migration
{

  /**
   * Creates the table and gives existing users access to all existing companies.
   *
   * @return void
   */
  public function upgradeSchema(): void
  {
    $this->dropTable('user_has_companies');
    $this->createTable('user_has_companies', [
      'id' => 'int(8) primary key auto_increment',
      'id_user' => 'int(8) NULL default NULL',
      'id_company' => 'int(8) NULL default NULL',
    ], ['id', 'id_user', 'id_company']);
    $this->addUnique('user_has_companies', ['id_user', 'id_company'], 'id_user_id_company');

    // on a fresh installation, the tables may not exist yet (and are empty anyway)
    if (count($this->db->fetchAll("show tables like 'users'")) > 0 && count($this->db->fetchAll("show tables like 'companies'")) > 0) {
      $this->db->execute('
        insert into `user_has_companies` (`id_user`, `id_company`)
        select `users`.`id`, `companies`.`id` from `users` cross join `companies`
      ');
    }
  }

  /**
   * Drops the table.
   *
   * @return void
   */
  public function downgradeSchema(): void
  {
    $this->dropTable('user_has_companies');
  }

  /**
   * Adds the foreign keys to `users` and `companies`.
   *
   * @return void
   */
  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('user_has_companies', 'id_user', 'users', onDelete: 'CASCADE');
    $this->addForeignKey('user_has_companies', 'id_company', 'companies', onDelete: 'CASCADE');
  }

  /**
   * Drops the foreign keys.
   *
   * @return void
   */
  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('user_has_companies', 'id_user');
    $this->dropForeignKey('user_has_companies', 'id_company');
  }
}
