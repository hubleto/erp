<?php

namespace Hubleto\App\Community\Crypto;

use Defuse\Crypto\File;
use Defuse\Crypto\Key;

class KeyManager
{

  public static function getKeyFileName(): string
  {
    $hubleto = \Hubleto\Erp\Loader::getGlobalApp();
    $cryptoApp = $hubleto->appManager()->getApp(\Hubleto\App\Community\Crypto\Loader::class);
    $fileName = $cryptoApp->configAsString('keyFileName');

    if (empty($fileName)) {
      $fileName = $hubleto->env()->secureFolder . '/hubleto-key-' . rand(1000, 9999) . rand(1000, 9999);
      $cryptoApp->saveConfig('keyFileName', $fileName);
    }

    return $fileName;
  }

  public static function getKey(): Key
  {
    $keyFileName = self::getKeyFileName();

    if (!is_file($keyFileName)) {
      // A missing folder must not be hidden: without the key nothing can be encrypted or decrypted
      // (e.g. passwords of mail accounts), see F-073.
      $keyFolder = dirname($keyFileName);
      if (!is_dir($keyFolder)) {
        throw new \Exception("The folder for the encryption key ({$keyFolder}) does not exist. Create it (and back it up), then enter the encrypted values, e.g. passwords of mail accounts, again.");
      }
      if (@file_put_contents($keyFileName, Key::createNewRandomKey()->saveToAsciiSafeString()) === false) {
        throw new \Exception("The encryption key could not be written to {$keyFileName}.");
      }
    }

    $keyContent = @file_get_contents($keyFileName);
    if ($keyContent === false || trim($keyContent) === '') {
      throw new \Exception("The encryption key {$keyFileName} could not be read.");
    }

    return Key::loadFromAsciiSafeString($keyContent);
  }

  public static function encryptString(string $original): string
  {
    $key = self::getKey();

    $inputHandle = fopen('data://text/plain;base64,' . base64_encode($original), 'r');
    $outputHandle = fopen('php://temp', 'rw');

    File::encryptResource($inputHandle, $outputHandle, $key);

    rewind($outputHandle);
    $encrypted = stream_get_contents($outputHandle);

    fclose($inputHandle);
    fclose($outputHandle);

    return base64_encode($encrypted);

  }

  public static function decryptString(string $original): string
  {
    $key = self::getKey();

    $inputHandle = fopen('data://text/plain;base64,' . $original, 'r');
    $outputHandle = fopen('php://temp', 'rw');

    try {
      File::decryptResource($inputHandle, $outputHandle, $key);
    } catch (\Defuse\Crypto\Exception\WrongKeyOrModifiedCiphertextException $e) {
      fclose($inputHandle);
      fclose($outputHandle);
      throw new \Exception('The value was encrypted with another encryption key (e.g. the key file was created again). Enter it again, e.g. the password of the mail account.');
    }

    rewind($outputHandle);
    $decrypted = stream_get_contents($outputHandle);

    fclose($inputHandle);
    fclose($outputHandle);

    return $decrypted;

  }

}
