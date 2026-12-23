<?php

namespace Hubleto\App\Community\Auth\Models;

use Hubleto\Erp\Model;
use Hubleto\Framework\Db\Column\DateTime;
use Hubleto\Framework\Db\Column\Integer;
use Hubleto\Framework\Db\Column\Varchar;

/**
 * Model for storing various validation tokens. Stored in 'tokens' SQL table.
 *
 * @package DefaultModels
 */
class Token extends \Hubleto\Framework\Models\Token {

  public const int TOKEN_TYPE_USER_FORGOT_PASSWORD = 551155;
  public const int TOKEN_TYPE_USER_REMEMBER_ME = 661166;

  public string $table = "tokens";
  public ?string $lookupSqlValue = "{%TABLE%}.token";
  public bool $lookupRequiresModelPermission = true;
  public $tokenTypes = [];
  public string $recordManagerClass = RecordManagers\Token::class;

  public bool $disableAuditLog = true;

  public function describeColumns(): array
  {
    return array_merge(parent::describeColumns(), [
      "type" => new Varchar($this, $this->translate('Token type')),
      "valid_to" => new DateTime($this, $this->translate('Expiration date')),
      "token" => new Varchar($this, $this->translate('Token'))
    ]);
  }

  public function indexes(array $indexes = []): array
  {
    return parent::indexes([
      "uid" => [
        "type" => "index",
        "columns" => [
          "token" => [
            "order" => "asc",
          ],
        ],
      ],
    ]);
  }

  public function isTokenTypeRegistered($type) {
    return in_array($type, $this->tokenTypes);
  }

  public function registerTokenType($type) {
    if (!in_array($type, $this->tokenTypes)) {
      $this->tokenTypes[] = $type;
    } else {
      throw new \Hubleto\Framework\Exceptions\GeneralException("Duplicate token type: {$type}");
    }
  }

  public function generateToken($tokenSalt, $tokenType, $validTo = NULL) {
    $token = uniqid()."-".md5($tokenSalt);

    if (!in_array($tokenType, $this->tokenTypes)) {
      throw new \Hubleto\Framework\Exceptions\GeneralException("Unknown token type: {$tokenType}");
    }

    if ($validTo === NULL) {
      $validTo = date("Y-m-d H:i:s", strtotime("+ 3 day", time()));
    }

    if (strtotime($validTo) < time()) {
      throw new \Hubleto\Framework\Exceptions\GeneralException("Token validity can not be in the past.");
    }

    $tokenId = $this->record->recordCreate([
      "type" => $tokenType,
      "valid_to" => $validTo,
      "token" => $token,
    ]);

    return $tokenId;
  }

  public function validateToken($token, int $token_type = 0): int|bool {
    $tokenQuery = $this->record
      ->where("token", $token)
      ->where("type", $token_type)
      ->where("valid_to", ">", date("Y-m-d H:i:s"))
    ;

    $tokenData = $tokenQuery->get()->toArray();

    if (!is_array($tokenData)) {
      throw new \Hubleto\Framework\Exceptions\InvalidToken($token);
    }

    return $tokenData[0]['id'] ?? false;
  }

  public function deleteToken($tokenId) {
    $this->record->where('id', $tokenId)->delete();
  }
}
