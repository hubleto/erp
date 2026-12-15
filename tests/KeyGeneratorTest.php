<?php declare(strict_types=1);

use Hubleto\App\Community\Api\Services\KeyGenerator;
use PHPUnit\Framework\TestCase;

/**
 * Tests of the generation of API keys.
 */
final class KeyGeneratorTest extends TestCase
{
  public function testGeneratedKeyFormat(): void
  {
    $generated = (new KeyGenerator())->generate();

    $this->assertMatchesRegularExpression('/^hbl_[A-Za-z0-9\-_]{43}$/', $generated['key']);
    $this->assertSame(hash('sha256', $generated['key']), $generated['hash']);
    $this->assertSame(substr($generated['key'], 0, KeyGenerator::DISPLAYED_PREFIX_LENGTH), $generated['prefix']);
    $this->assertLessThanOrEqual(12, strlen($generated['prefix']), 'The prefix must fit into api_keys.key_prefix varchar(12).');
  }

  public function testGeneratedKeysAreUnique(): void
  {
    $keyGenerator = new KeyGenerator();
    $keys = [];
    for ($i = 0; $i < 100; $i++) {
      $keys[] = $keyGenerator->generate()['key'];
    }
    $this->assertCount(100, array_unique($keys));
  }

  public function testHashMatchesMysqlSha2(): void
  {
    // existing keys are hashed in the migration Key_0005 with MySQL sha2(key, 256), which returns lowercase hex
    $this->assertSame('2cf24dba5fb0a30e26e83b2ac5b9e29e1b161e5c1fa7425e73043362938b9824', (new KeyGenerator())->hash('hello'));
  }
}
