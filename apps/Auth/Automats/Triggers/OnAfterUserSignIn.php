<?php declare(strict_types=1);

namespace Hubleto\App\Community\Auth\Automats\Triggers;

use Hubleto\App\Community\Auth\Models\User;
use Hubleto\App\Community\Automat\Services\Runner;

/**
 * Trigger `onAfterUserSignIn`: a user signed in. The event is fired by AuthProvider::signIn().
 *
 * Conditions and actions get:
 *   - `user`: profile of the signed-in user, normalized by the auth provider (no password or tokens).
 *     The same profile is passed as `updatedRecord` (with `updatedModel` = User), so that
 *     "Field of the saved record" conditions can be used to check fields of the signed-in user.
 *   - `signIn`: date and time, IP address and browser of the sign-in.
 *
 * Registered in Integrations/Automat.php of the app (Automat Services\Integrations::addTrigger()). Used only when the Automat app is enabled.
 */
class OnAfterUserSignIn extends \Hubleto\Framework\EventListener implements \Hubleto\Framework\Interfaces\EventListenerInterface
{
  const TRIGGER = 'onAfterUserSignIn';

  public function onAfterUserSignIn(array $user): void
  {
    if ((int) ($user['id'] ?? 0) <= 0) return;

    $userProfile = $this->authProvider()->normalizeUserProfile($user);

    $this->getService(Runner::class)->run(self::TRIGGER, '', [
      'updatedModel' => User::class,
      'updatedRecord' => $userProfile,
      'user' => $userProfile,
      'signIn' => [
        'datetime' => date('Y-m-d H:i:s'),
        'ip' => (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
        'userAgent' => (string) ($_SERVER['HTTP_USER_AGENT'] ?? ''),
      ],
    ]);
  }

}
