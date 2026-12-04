<?php

namespace Hubleto\App\Community\Auth\Models\Migrations;

use Hubleto\Framework\Migration;

class User_0004 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->db->execute('alter table `users` add `id_active_company` int(8)');
    $this->db->execute('alter table `users` add index (`id_active_company`)');
  }

  public function downgradeSchema(): void
  {
    $this->db->execute('alter table `users` drop `id_active_company` int(8)');
  }

  public function upgradeForeignKeys(): void
  {
    $this->db->execute("
      ALTER TABLE `users`
      ADD CONSTRAINT `fk__users__id_active_company`
      FOREIGN KEY (`id_active_company`)
      REFERENCES `companies` (`id`)
      ON DELETE RESTRICT
      ON UPDATE RESTRICT
    ");
  }

  public function downgradeForeignKeys(): void
  {
    $this->db->execute("
      ALTER TABLE `users`
      DROP FOREIGN KEY `fk__users__id_active_company`
    ");
  }
}
