<?php

namespace Hubleto\App\Community\Drive\Models\Migrations;

use Hubleto\Framework\Migration;

class Folder_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->db->execute("
      set foreign_key_checks = 0;
      drop table if exists `drive_folders`;
      create table `drive_folders` (
        `id` int(8) primary key auto_increment,
        `uid` varchar(255) ,
        `id_parent_folder` int(8) NULL default NULL,
        `name` varchar(255) ,
        index `id` (`id`),
        index `id_parent_folder` (`id_parent_folder`)
      ) ENGINE = InnoDB;
      SET foreign_key_checks = 1;

      alter table `drive_folders`
      add constraint `uid` unique (`uid` asc)
    ");
  }

  public function downgradeSchema(): void
  {
    $this->db->execute("
      set foreign_key_checks = 0;
      drop table if exists `drive_folders`;
      set foreign_key_checks = 1;
    ");
  }

  public function upgradeForeignKeys(): void
  {
    $this->db->execute("
      ALTER TABLE `drive_folders`
      ADD CONSTRAINT `fk__drive_folders__id_parent_folder`
      FOREIGN KEY (`id_parent_folder`)
      REFERENCES `drive_folders` (`id`)
      ON DELETE RESTRICT
      ON UPDATE RESTRICT
    ");
  }

  public function downgradeForeignKeys(): void
  {
    $this->db->execute("
      ALTER TABLE `drive_folders`
      DROP FOREIGN KEY `fk__drive_folders__id_parent_folder`
    ");
  }
}