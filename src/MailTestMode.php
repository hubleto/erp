<?php declare(strict_types=1);

namespace Hubleto\Erp;

/**
 * Test mode of outgoing e-mails, for testing and development instances.
 *
 * Configuration (ConfigEnv.php):
 *   $config['mailTestMode'] = 'log';          // nothing is sent, the e-mail is only logged
 *   $config['mailTestMode'] = 'redirect';     // every e-mail goes only to mailTestRecipient
 *   $config['mailTestRecipient'] = 'tester@example.com';
 *   $config['mailTestAllowedRecipients'] = 'a@example.com, b@example.com';
 *
 * An e-mail whose recipients (to, cc, bcc) are all in mailTestAllowedRecipients is sent normally,
 * e.g. to the test addresses of the testers; the test mode applies to all other e-mails.
 *
 * Empty value or 'off' = normal sending. Any other value, or 'redirect' without a valid
 * recipient, behaves as 'log': a misconfigured test instance must never send e-mails
 * to real recipients.
 *
 * In the mode 'log' the e-mail is treated as sent (Mail: datetime_sent is set), so the
 * processes that wait for the sending continue. Logged to log/.../mail-test-warning.log.
 */
final class MailTestMode
{
  public const OFF = 'off';
  public const LOG = 'log';
  public const REDIRECT = 'redirect';

  public const LOGGER_NAME = 'mail-test';

  /**
   * @param array<int, string> $allowedRecipients lowercase e-mail addresses
   */
  public function __construct(
    public readonly string $mode,
    public readonly string $recipient = '',
    public readonly array $allowedRecipients = [],
  ) {
  }

  /**
   * @return array<int, string> lowercase e-mail addresses from comma or semicolon separated lists
   */
  public static function parseAddresses(string ...$lists): array
  {
    $addresses = [];
    foreach ($lists as $list) {
      foreach (preg_split('/[,;]/', $list) ?: [] as $address) {
        $address = strtolower(trim($address));
        // "Name <address>"
        if (preg_match('/<([^>]+)>/', $address, $m)) $address = trim($m[1]);
        if ($address !== '') $addresses[] = $address;
      }
    }
    return array_values(array_unique($addresses));
  }

  /**
   * The test mode for one e-mail: off when all its recipients are allowed.
   */
  public function forRecipients(string $to, string $cc = '', string $bcc = ''): self
  {
    if (!$this->isActive() || empty($this->allowedRecipients)) return $this;

    $recipients = self::parseAddresses($to, $cc, $bcc);
    if (empty($recipients)) return $this;

    foreach ($recipients as $recipient) {
      if (!in_array($recipient, $this->allowedRecipients, true)) return $this;
    }

    return new self(self::OFF);
  }

  public static function fromConfig(\Hubleto\Framework\Interfaces\ConfigManagerInterface $config): self
  {
    $mode = strtolower(trim($config->getAsString('mailTestMode', '')));
    $recipient = trim($config->getAsString('mailTestRecipient', ''));
    $allowed = self::parseAddresses($config->getAsString('mailTestAllowedRecipients', ''));

    if ($mode === '' || $mode === self::OFF) return new self(self::OFF);

    if ($mode === self::REDIRECT && filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
      return new self(self::REDIRECT, $recipient, $allowed);
    }

    return new self(self::LOG, '', $allowed);
  }

  public function isActive(): bool
  {
    return $this->mode !== self::OFF;
  }

  public function isLog(): bool
  {
    return $this->mode === self::LOG;
  }

  public function isRedirect(): bool
  {
    return $this->mode === self::REDIRECT;
  }

  public function getSubject(string $subject): string
  {
    return '[TEST] ' . $subject;
  }

  /**
   * Original recipients, shown at the top of a redirected e-mail.
   */
  public function getBanner(string $to, string $cc = '', string $bcc = ''): string
  {
    $lines = ['To: ' . $to];
    if (trim($cc) !== '') $lines[] = 'Cc: ' . $cc;
    if (trim($bcc) !== '') $lines[] = 'Bcc: ' . $bcc;

    return
      '<div style="border: 2px dashed #b45309; background: #fffbeb; color: #78350f; padding: 8px 12px; margin: 0 0 16px 0; font: 12px/1.5 monospace;">'
      . '<b>TEST MODE</b> – the e-mail was redirected, original recipients:<br>'
      . nl2br(htmlspecialchars(implode("\n", $lines), ENT_QUOTES))
      . '</div>'
    ;
  }

  public function describe(string $to, string $subject, string $cc = '', string $bcc = ''): string
  {
    return 'to `' . $to . '`'
      . (trim($cc) !== '' ? ', cc `' . $cc . '`' : '')
      . (trim($bcc) !== '' ? ', bcc `' . $bcc . '`' : '')
      . ', subject `' . $subject . '`'
    ;
  }
}
