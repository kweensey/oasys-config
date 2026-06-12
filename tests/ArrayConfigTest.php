<?php declare(strict_types=1);

namespace Oasys\Config\Tests;

use Oasys\Config\ArrayConfig;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class ArrayConfigTest extends TestCase
{
  private string $directory;

  protected function setUp(): void
  {
    $this->directory = sys_get_temp_dir() . '/oasys-config-' . bin2hex(random_bytes(8));

    mkdir($this->directory);
  }

  protected function tearDown(): void
  {
    foreach (glob($this->directory . '/*') ?: [] as $file) {
      unlink($file);
    }

    rmdir($this->directory);
  }

  public function testItLoadsConfigFilesUnderFilenameKeys(): void
  {
    $app = $this->writeConfig('app', [
      'appName' => 'myApp',
      'appHost' => 'http://localhost/',
    ]);

    $db = $this->writeConfig('db', [
      'driver' => 'mysql',
      'host' => 'localhost',
    ]);

    $config = new ArrayConfig($app, $db);

    self::assertSame([
      'app' => [
        'appName' => 'myApp',
        'appHost' => 'http://localhost/',
      ],
      'db' => [
        'driver' => 'mysql',
        'host' => 'localhost',
      ],
    ], $config->all());
  }

  public function testItGetsValuesUsingDotNotation(): void
  {
    $app = $this->writeConfig('app', [
      'appName' => 'myApp',
    ]);

    $mail = $this->writeConfig('mail', [
      'host' => 'host.com',
      'port' => 587,
    ]);

    $config = new ArrayConfig($app, $mail);

    self::assertSame('myApp', $config->get('app.appName'));
    self::assertSame('host.com', $config->get('mail.host'));
    self::assertSame(587, $config->get('mail.port'));
  }

  public function testItReturnsTheDefaultValueWhenAKeyDoesNotExist(): void
  {
    $mail = $this->writeConfig('mail', [
      'host' => 'host.com',
    ]);

    $config = new ArrayConfig($mail);

    self::assertSame('tls', $config->get('mail.encryption', 'tls'));
    self::assertNull($config->get('mail.encryption'));
  }

  public function testItReturnsTheDefaultWhenTryingToAccessThroughANonArrayValue(): void
  {
    $app = $this->writeConfig('app', [
      'name' => 'myApp',
    ]);

    $config = new ArrayConfig($app);

    self::assertSame('fallback', $config->get('app.name.value', 'fallback'));
    self::assertFalse($config->has('app.name.value'));
  }

  public function testItChecksWhetherKeysExist(): void
  {
    $app = $this->writeConfig('app', [
      'debug' => false,
      'secret' => null,
    ]);

    $config = new ArrayConfig($app);

    self::assertTrue($config->has('app.debug'));
    self::assertTrue($config->has('app.secret'));
    self::assertFalse($config->has('app.missing'));
  }

  public function testItReturnsTheFullConfigForAnEmptyKey(): void
  {
    $app = $this->writeConfig('app', [
      'appName' => 'myApp',
    ]);

    $config = new ArrayConfig($app);

    self::assertSame($config->all(), $config->get(''));
  }

  public function testItThrowsWhenAConfigFileDoesNotExist(): void
  {
    $this->expectException(RuntimeException::class);
    $this->expectExceptionMessage('Config file does not exist or is not readable:');

    new ArrayConfig($this->directory . '/missing.php');
  }

  public function testItThrowsWhenAConfigFileDoesNotReturnAnArray(): void
  {
    $file = $this->writeConfig('invalid', 'nope');

    $this->expectException(RuntimeException::class);
    $this->expectExceptionMessage('Config file must return an array:');

    new ArrayConfig($file);
  }

  private function writeConfig(string $name, mixed $value): string
  {
    $file = $this->directory . '/' . $name . '.php';

    file_put_contents(
      $file,
      sprintf(
        "<?php declare(strict_types=1);\n\nreturn %s;\n",
        var_export($value, true)
      )
    );

    return $file;
  }
}
