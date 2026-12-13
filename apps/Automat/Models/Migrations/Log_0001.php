<?php

namespace Hubleto\App\Community\Automat\Models\Migrations;

use Hubleto\Framework\Migration;

// Log of automats, written by actions of automats (Services\ActionHelper::log()).
class Log_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->db->execute("
      set foreign_key_checks = 0;
      drop table if exists `automats_logs`;
      create table `automats_logs` (
        `id` int(8) primary key auto_increment,
        `logged_on` datetime,
        `level` varchar(20),
        `id_automat` int(8) NULL default NULL,
        `action` varchar(255),
        `message` text,
        `record_model` varchar(255),
        `record_id` int(8) NULL default NULL,
        `id_user` int(8) NULL default NULL,
        index `id` (`id`),
        index `logged_on` (`logged_on`),
        index `level` (`level`),
        index `id_automat` (`id_automat`),
        index `record` (`record_model`, `record_id`),
        index `id_user` (`id_user`)
      ) ENGINE = InnoDB;
      set foreign_key_checks = 1;
    ");
  }

  public function downgradeSchema(): void
  {
    $this->db->execute("
      set foreign_key_checks = 0;
      drop table if exists `automats_logs`;
      set foreign_key_checks = 1;
    ");
  }

  public function upgradeForeignKeys(): void
  {
    $this->db->execute("
      ALTER TABLE `automats_logs`
        ADD CONSTRAINT `fk_automats_logs_id_automat` FOREIGN KEY (`id_automat`) REFERENCES `automats` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT,
        ADD CONSTRAINT `fk_automats_logs_id_user` FOREIGN KEY (`id_user`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE RESTRICT;
    ");
  }

  public function downgradeForeignKeys(): void
  {
    $this->db->execute("
      ALTER TABLE `automats_logs`
        DROP FOREIGN KEY `fk_automats_logs_id_automat`,
        DROP FOREIGN KEY `fk_automats_logs_id_user`;
    ");
  }
}
