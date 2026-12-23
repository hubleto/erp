<?php

namespace Hubleto\App\Community\Mail\Models\Migrations;

use Hubleto\Framework\Migration;

/**
 * Number of failed attempts to send an e-mail. The cron SendMails stops sending an e-mail
 * after the maximum number of attempts, so that permanently failing e-mails do not block
 * the others (F-074). Such e-mails stay in Mail > Failed to send and can be sent again by hand.
 */
class Mail_0004 extends Migration
{

  protected function columnExists(string $table, string $column): bool
  {
    $rows = $this->db->fetchAll("
      select 1 from information_schema.columns
      where table_schema = database() and table_name = :table and column_name = :column
    ", ['table' => $table, 'column' => $column]);
    return !empty($rows);
  }

  public function upgradeSchema(): void
  {
    if (!$this->columnExists('mails', 'send_attempts')) {
      $this->db->execute("alter table `mails` add `send_attempts` int(8) NOT NULL default 0");
      // e-mails which already failed count as one attempt
      $this->db->execute("update `mails` set `send_attempts` = 1 where `datetime_send_failed` is not null and `datetime_sent` is null");
    }
  }

  public function downgradeSchema(): void
  {
    if ($this->columnExists('mails', 'send_attempts')) {
      $this->db->execute("alter table `mails` drop `send_attempts`");
    }
  }

  public function upgradeForeignKeys(): void
  {
  }

  public function downgradeForeignKeys(): void
  {
  }
}
