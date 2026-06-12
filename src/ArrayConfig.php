<?php declare(strict_types=1);

namespace Oasys\Config;

use RuntimeException;

/**
 * Loads config files into a dot-accessible object
 */
final class ArrayConfig
{
  /**
   * @var array<string, array> Config array
   */
  private array $items = [];

  /**
   * Class constructor
   *
   * @param string ...$paths Paths to config files
   *
   * @throws RuntimeException when config file is missing or unreadable
   * @throws RuntimeException when config file does not return an array
   */
  public function __construct(string ...$paths)
  {
    foreach ($paths as $path) {
      $name = $this->getFilename($path);

      $this->items[$name] = $this->loadFile($path);
    }
  }

  /**
   * Return full config array
   *
   * @return array<string, array> Full config array
   */
  public function all(): array
  {
    return $this->items;
  }

  /**
   * Get a config value using dot notation
   *
   * @param string $key     Dot-notated config key
   * @param mixed  $default Default value
   *
   * @return mixed Config value if exists, default value otherwise
   */
  public function get(string $key, mixed $default = null): mixed
  {
    [$exists, $value] = $this->resolve($key);

    return $exists
      ? $value
      : $default;
  }

  /**
   * Check whether a config key exists
   *
   * @param string $key Dot-notated config key
   *
   * @return bool True if exists, false otherwise
   */
  public function has(string $key): bool
  {
    [$exists] = $this->resolve($key);

    return $exists;
  }

  /**
   * Resolve a dot-notated config key
   *
   * @param string $key Dot-notated config key
   *
   * @return array{0: bool, 1: mixed} Existence flag and resolved value
   */
  private function resolve(string $key): array
  {
    if ($key === '') {
      return [true, $this->items];
    }

    $value = $this->items;

    foreach (explode('.', $key) as $segment) {
      if (! is_array($value) || ! array_key_exists($segment, $value)) {
        return [false, null];
      }

      $value = $value[$segment];
    }

    return [true, $value];
  }

  /**
   * Load a config file
   *
   * @param string $path Path to a config file
   *
   * @return array Config array from the file
   *
   * @throws RuntimeException when config file is missing or unreadable
   * @throws RuntimeException when config file does not return an array
   */
  private function loadFile(string $path): array
  {
    if (! is_file($path) || ! is_readable($path)) {
      throw new RuntimeException(sprintf(
        'Config file does not exist or is not readable: %s',
        $path
      ));
    }

    $items = require $path;

    if (! is_array($items)) {
      throw new RuntimeException(sprintf(
        'Config file must return an array: %s',
        $path
      ));
    }

    return $items;
  }

  /**
   * Get path's filename without extension
   *
   * @param string $path Path to a config file
   *
   * @return string Filename without extension
   */
  private function getFilename(string $path): string
  {
    return pathinfo($path, PATHINFO_FILENAME);
  }
}
