<?php declare(strict_types=1);

use Hubleto\App\Community\Api\Services\IpFilter;
use PHPUnit\Framework\TestCase;

/**
 * Tests of the IP lists of the Api app.
 */
final class IpFilterTest extends TestCase
{
  private IpFilter $ipFilter;

  /**
   * @return void
   */
  protected function setUp(): void
  {
    $this->ipFilter = new IpFilter();
  }

  public function testParseListAcceptsSeparatorsAndComments(): void
  {
    $this->assertSame(
      ['203.0.113.7', '10.0.0.0/8', '2001:db8::/32', '192.0.2.1'],
      $this->ipFilter->parseList("203.0.113.7, 10.0.0.0/8 # office\n\n2001:db8::/32;192.0.2.1\r\n# 198.51.100.1")
    );
    $this->assertSame([], $this->ipFilter->parseList(''));
  }

  public function testInvalidEntries(): void
  {
    $this->assertSame([], $this->ipFilter->getInvalidEntries('203.0.113.7, 10.0.0.0/8, 2001:db8::/32, ::1'));
    $this->assertSame(
      ['office', '10.0.0.0/33', '2001:db8::/129', '1.2.3', '10.0.0.0/8/1', '10.0.0.0/x'],
      $this->ipFilter->getInvalidEntries('office, 10.0.0.0/33, 2001:db8::/129, 1.2.3, 10.0.0.0/8/1, 10.0.0.0/x')
    );
  }

  public function testIsInCidrIpv4(): void
  {
    $this->assertTrue($this->ipFilter->isInCidr('10.1.2.3', '10.0.0.0/8'));
    $this->assertFalse($this->ipFilter->isInCidr('11.1.2.3', '10.0.0.0/8'));
    $this->assertTrue($this->ipFilter->isInCidr('192.168.1.130', '192.168.1.128/25'));
    $this->assertFalse($this->ipFilter->isInCidr('192.168.1.127', '192.168.1.128/25'));
    $this->assertTrue($this->ipFilter->isInCidr('203.0.113.7', '203.0.113.7'));
    $this->assertFalse($this->ipFilter->isInCidr('203.0.113.8', '203.0.113.7'));
    $this->assertTrue($this->ipFilter->isInCidr('8.8.8.8', '0.0.0.0/0'));
  }

  public function testIsInCidrIpv6(): void
  {
    $this->assertTrue($this->ipFilter->isInCidr('2001:db8::1', '2001:db8::/32'));
    $this->assertFalse($this->ipFilter->isInCidr('2001:db9::1', '2001:db8::/32'));
    $this->assertTrue($this->ipFilter->isInCidr('::1', '::1'));
  }

  public function testIpv4MappedIpv6AddressMatchesIpv4Entries(): void
  {
    $this->assertTrue($this->ipFilter->isInCidr('::ffff:10.1.2.3', '10.0.0.0/8'));
    $this->assertFalse($this->ipFilter->isInCidr('::ffff:11.1.2.3', '10.0.0.0/8'));
  }

  public function testDifferentAddressFamiliesDoNotMatch(): void
  {
    $this->assertFalse($this->ipFilter->isInCidr('10.1.2.3', '::/0'));
    $this->assertFalse($this->ipFilter->isInCidr('2001:db8::1', '0.0.0.0/0'));
  }

  public function testInvalidAddressesDoNotMatch(): void
  {
    $this->assertFalse($this->ipFilter->isInCidr('', '0.0.0.0/0'));
    $this->assertFalse($this->ipFilter->isInCidr('not-an-ip', '0.0.0.0/0'));
    $this->assertFalse($this->ipFilter->isInCidr('10.1.2.3', 'office'));
  }

  public function testIsAllowed(): void
  {
    // empty lists allow all
    $this->assertTrue($this->ipFilter->isAllowed('203.0.113.7', '', ''));

    // whitelist
    $this->assertTrue($this->ipFilter->isAllowed('10.1.2.3', '10.0.0.0/8', ''));
    $this->assertFalse($this->ipFilter->isAllowed('203.0.113.7', '10.0.0.0/8', ''));

    // blacklist
    $this->assertFalse($this->ipFilter->isAllowed('203.0.113.7', '', '203.0.113.0/24'));
    $this->assertTrue($this->ipFilter->isAllowed('198.51.100.1', '', '203.0.113.0/24'));

    // blacklist wins over whitelist
    $this->assertFalse($this->ipFilter->isAllowed('10.6.6.6', '10.0.0.0/8', '10.6.6.6'));

    // a whitelist with only invalid entries allows nothing (fail closed)
    $this->assertFalse($this->ipFilter->isAllowed('10.1.2.3', 'office', ''));

    // unknown caller address is refused when a whitelist is set
    $this->assertFalse($this->ipFilter->isAllowed('', '10.0.0.0/8', ''));
  }
}
