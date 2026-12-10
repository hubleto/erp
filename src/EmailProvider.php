<?php declare(strict_types=1);

namespace Hubleto\Erp;

use Hubleto\Framework\Exceptions\GeneralException;
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

/**
 * Default implementation of email provider.
 */
class EmailProvider extends Core implements Interfaces\EmailProviderInterface
{

  public string $translationContext = 'Hubleto\\Erp\\Loader';
  public string $translationContextInner = 'EmailProvider';

  private string $defaultEmailTemplate = "@hubleto-main/layouts/Email.twig";

  private string $smtpHost;
  private int $smtpPort;
  private string $smtpEncryption;
  private string $smtpUsername;
  private string $smtpPassword;
  private int $smtpDebug;
  private string $smtpDebugOutput;

  public function __construct()
  {
    $this->smtpHost = $this->config()->getAsString('smtpHost', '');
    $this->smtpPort = $this->config()->getAsInteger('smtpPort', 0);
    $this->smtpEncryption = $this->config()->getAsString('smtpEncryption', '');
    $this->smtpUsername = $this->config()->getAsString('smtpLogin', '');
    $this->smtpPassword = $this->config()->getAsString('smtpPassword', '');
    $this->smtpDebug = $this->config()->getAsInteger('smtpDebug', 0);
    $this->smtpDebugOutput = $this->config()->getAsString('smtpDebugOutput', 'echo');
  }

  public function getFormattedBody(string $title, string $rawBody, string $template = ''): string
  {
    if (empty($template)) {
      $template = $this->defaultEmailTemplate;
    }
    return $this->renderer()->renderView($template, [
      'title' => $title,
      'body' => $rawBody,
      'env' => $this->env(),
    ]);
  }

  /**
   * [Description for send]
   *
   * @param string $to
   * @param string $subject
   * @param string $rawBody
   * @param string $template
   * @param string $fromName
   * 
   * @return bool
   * 
   */
  public function send(string $to, string $subject, string $rawBody, string $template = '', string $fromName = 'Hubleto'): bool
  {
    if (!class_exists(PHPMailer::class)) {
      throw new \Exception('PHPMailer is required to send emails. Run `composer require phpmailer/phpmailer` to install it.');
    }

    if (empty($this->smtpHost) || empty($this->smtpPort)) {
      throw new \Exception('SMTP is not properly configured. Cannot send emails.');
    }

    $mail = new PHPMailer(true);
    try {
      $mail->isSMTP();
      $mail->Host = $this->smtpHost;
      $mail->SMTPAuth = !((empty($this->smtpUsername) || empty($this->smtpPassword)));
      $mail->Username = $this->smtpUsername;
      $mail->Password = $this->smtpPassword;
      $mail->SMTPSecure = $this->smtpEncryption;
      $mail->Port = $this->smtpPort;
      $mail->CharSet = "UTF-8";
      $mail->SMTPDebug = $this->smtpDebug;
      $mail->Debugoutput = $this->smtpDebugOutput;

      $mail->setFrom($this->smtpUsername, $fromName);

      $mail->addAddress($to);

      $mail->isHTML(true);
      $mail->Subject = $subject;
      $mail->Body = $this->getFormattedBody($subject, $rawBody, $template);

      if (!$mail->send()) {
        throw new GeneralException("Mailer Error: " . $mail->ErrorInfo);
      } else {
        return true;
      }
    } catch (Exception $e) {
      throw new GeneralException("Mailer Error: " . $mail->ErrorInfo);
    }
  }

  /**
   * [Description for sendEmail]
   *
   * @param string $to
   * @param string $subject
   * @param string $body
   * @param string $fromName
   * 
   * @return bool
   * 
   */
  public function sendEmail(string $to, string $subject, string $body, string $fromName = 'Hubleto'): bool
  {
    if (!class_exists(PHPMailer::class)) {
      throw new \Exception('PHPMailer is required to send emails. Run `composer require phpmailer/phpmailer` to install it.');
    }

    if (empty($this->smtpHost) || empty($this->smtpUsername) || empty($this->smtpPassword) || empty($this->smtpEncryption) || empty($this->smtpPort)) {
      throw new \Exception('SMTP is not properly configured. Cannot send emails.');
    }

    $mail = new PHPMailer(true);
    try {
      $mail->isSMTP();
      $mail->Host = $this->smtpHost;
      $mail->SMTPAuth = true;
      $mail->Username = $this->smtpUsername;
      $mail->Password = $this->smtpPassword;
      $mail->SMTPSecure = $this->smtpEncryption;
      $mail->Port = $this->smtpPort;

      $mail->setFrom($this->smtpUsername, $fromName);

      $mail->addAddress($to);

      $mail->CharSet = "UTF-8";
      $mail->isHTML(true);
      $mail->Subject = $subject;
      $mail->Body = $body;

      $mail->send();
      return true;
    } catch (Exception $e) {
      throw new GeneralException("Mailer Error: " . $mail->ErrorInfo);
    }
  }

  /**
   * [Description for sendResetPasswordEmail]
   *
   * @param String $login
   * @param String $name
   * @param String $language
   * @param String $token
   * 
   * @return void
   * 
   */
  public function sendResetPasswordEmail(String $login, String $name, String $language, String $token): void
  {
    $greetings = $name == ' ' ? $this->translate('Hello from Hubleto!') : $this->translate('Dear {{ name }},', ['name' => $name]);
    $body = $greetings . '<br><br>
    ' . $this->translate('We received a request to reset your password for your account. If you made this request, please click the button below to set a new password:') . '

    <p style="text-align: center;">
      <a href="'. $this->env()->projectUrl .'/reset-password?token='. $token .'" class="btn--theme">' . $this->translate('Reset password') . '</a>
    </p>

    ' . $this->translate('If you did not request a password reset, please ignore this email. Your password will remain unchanged.') . ' <br><br><br>

    ' . $this->translate('For security reasons, this link will expire in 15 minutes.') . ' <br>
    ';

    $this->send($login, $this->translate('Reset your password | Hubleto'), $body);
  }

  /**
   * [Description for sendWelcomeEmail]
   *
   * @param String $login
   * @param String $name
   * @param String $language
   * @param String $token
   * 
   * @return void
   * 
   */
  public function sendWelcomeEmail(String $login, String $name, String $language, String $token): void
  {
    $greetings = $this->translate('Hello from Hubleto!');
    $body = $greetings . '<br><br>
    ' . $this->translate('Thank you for signing up at our website! We\'re excited to have you on board. Please click the button below to confirm your account and get started.') . '
    <br>
    <p style="text-align: center;">
      <a href="'. $this->env()->projectUrl .'/reset-password?token='. $token .'" class="btn--theme">' . $this->translate('Get started') . '</a>
    </p>
    <br>

    ' . $this->translate('If you didn\'t sign up for this account, you can safely ignore this email.') . '<br>
    ';

    $this->sendEmail($login, $this->translate('Your Hubleto account has been created!'), $body);
  }

  /**
   * Sends an email with a 6-digit code which must be entered as the second step of signing in.
   *
   * @param string $login Email address of the user.
   * @param string $name Full name of the user (may be empty).
   * @param string $language Language of the user.
   * @param string $code The code.
   * @param int $validMinutes For how long the code is valid.
   *
   * @return void
   *
   */
  public function sendSignInCodeEmail(string $login, string $name, string $language, string $code, int $validMinutes = 10): void
  {
    $name = trim($name);
    $greetings = $name === ''
      ? $this->translate('Hello from Hubleto!')
      : $this->translate('Dear {{ name }},', ['name' => htmlspecialchars($name, ENT_QUOTES, 'UTF-8')])
    ;

    $body = $greetings . '<br><br>
    ' . $this->translate('Use the code below to finish signing in to your account:') . '

    <p style="text-align: center; font-size: 32px; font-weight: bold; letter-spacing: 8px; margin: 24px 0;">
      ' . htmlspecialchars($code, ENT_QUOTES, 'UTF-8') . '
    </p>

    ' . $this->translate('Code validity: {{ minutes }} min. Do not share this code with anyone.', ['minutes' => $validMinutes]) . '<br><br>

    ' . $this->translate('If you did not try to sign in, someone may know your password. Please change it as soon as possible.') . '
    ';

    $this->send($login, $this->translate('Your sign-in code | Hubleto'), $body);
  }

}
