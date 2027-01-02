<?php

namespace Hubleto\App\Community\Settings\Controllers\Api;

use Hubleto\App\Community\Auth\Models\User;

/**
 * Saves the profile of the signed-in user. Used by the view `settings/about-me`, any user may call it.
 * Only columns in EDITABLE_COLUMNS are saved, and always to the signed-in user: the ID in the request is ignored.
 */
class SaveMyProfile extends \Hubleto\Erp\Controllers\ApiController
{
  // Never add columns controlling access here (type, email, login, password, is_active, apps, permissions, id_active_company).
  public const EDITABLE_COLUMNS = ['first_name', 'last_name', 'nick', 'position', 'phone_1', 'phone_2', 'language', 'timezone'];

  public const PHOTO_EXTENSIONS = [
    IMAGETYPE_JPEG => 'jpg',
    IMAGETYPE_PNG => 'png',
    IMAGETYPE_GIF => 'gif',
    IMAGETYPE_WEBP => 'webp',
    IMAGETYPE_BMP => 'bmp',
  ];

  public bool $permittedForAllUsers = true;

  public array $parameters = [
    'record' => ['type' => 'object', 'required' => true, 'description' => 'Profile of the user. Columns which cannot be edited are ignored.'],
  ];

  /**
   * Saves the profile and refreshes the user in the session.
   *
   * @throws \Exception If the language, the timezone or the photo is not valid.
   *
   * @return array{status: string, savedRecord: array{id: int}}
   */
  public function response(): array
  {
    $idUser = (int) $this->authProvider()->getUserId();
    if ($idUser <= 0) throw new \Exception($this->translate('User is not signed in.'));

    $record = $this->router()->urlParamAsArray('record');

    /** @var User $mUser */
    $mUser = $this->getModel(User::class);

    $profile = [];
    foreach (self::EDITABLE_COLUMNS as $columnName) {
      if (!array_key_exists($columnName, $record) || is_array($record[$columnName])) continue;
      $profile[$columnName] = trim((string) $record[$columnName]);
    }

    if (isset($profile['language']) && !isset(User::ENUM_LANGUAGES[$profile['language']])) {
      throw new \Exception($this->translate('Invalid language.'));
    }

    if (!empty($profile['timezone']) && !in_array($profile['timezone'], $this->locale()->getTimezones())) {
      throw new \Exception($this->translate('Invalid timezone.'));
    }

    // a photo which was not changed is sent as a string
    if (is_array($record['photo'] ?? null) && !empty($record['photo']['changed'])) {
      $profile['photo'] = $this->savePhoto($mUser, $idUser, (string) ($record['photo']['fileData'] ?? ''));
    }

    if (count($profile) > 0) {
      // direct update: recordUpdate() with a partial record would reset other columns (see Model::recordNormalize())
      $mUser->record->where('id', $idUser)->update($profile);
      $mUser->invalidateLookupCache();
      $this->authProvider()->updateUserInSession($this->authProvider()->getUserFromDatabase());
    }

    return [
      'status' => 'success',
      'savedRecord' => ['id' => $idUser],
    ];
  }

  /**
   * Saves the uploaded photo. The name and the extension of the file are not taken from the request,
   * so other uploaded files cannot be overwritten and only images can be uploaded.
   *
   * @param User $mUser
   * @param int $idUser
   * @param string $fileData Data URL of the image. Empty = the photo is removed.
   *
   * @throws \Exception If the file is not a supported image.
   *
   * @return string Value of the column `photo`.
   */
  private function savePhoto(User $mUser, int $idUser, string $fileData): string
  {
    if ($fileData === '') return '';

    $image = (string) base64_decode((string) preg_replace('/^data:.*?,/', '', $fileData));
    $extension = self::PHOTO_EXTENSIONS[@getimagesizefromstring($image)[2] ?? 0] ?? '';
    if ($extension === '') {
      throw new \Exception($this->translate('The photo must be a JPG, PNG, GIF, WEBP or BMP image.'));
    }

    return (string) $mUser->getColumn('photo')->normalize([
      'changed' => true,
      'fileName' => 'user-photo-' . $idUser . '-' . bin2hex(random_bytes(8)) . '.' . $extension,
      'fileData' => $fileData,
    ]);
  }

}
