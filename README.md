# Oasys Config

[![Tests](https://github.com/kweensey/oasys-config/actions/workflows/tests.yml/badge.svg)](https://github.com/kweensey/oasys-config/actions/workflows/tests.yml)
[![Latest Stable Version](https://img.shields.io/packagist/v/oasys/config)](https://packagist.org/packages/oasys/config)
[![PHP Version Require](https://img.shields.io/packagist/php-v/oasys/config)](https://packagist.org/packages/oasys/config)
[![License](https://img.shields.io/packagist/l/oasys/config)](https://packagist.org/packages/oasys/config)

Lightweight PHP array config file loader

- Dot-notation value access
- Multiple config files
- Default fallback values
- Safe key existence checks
- Filename-based config namespaces

---

## Installation

```bash
composer require oasys/config
```

---

## Quick start

`config/app.php`

```php
<?php declare(strict_types=1);

return [
    'name'     => 'myApp',
    'origin'   => 'http://localhost/',
    'dev_mode' => true
];
```

`index.php`

```php
<?php declare(strict_types=1);

use Oasys\Config\ArrayConfig;

$config = new ArrayConfig(
    __DIR__ . '/config/app.php'
);

$value = $config->get('app.name');
```

```php
"myApp"
```

---

## Config files

Each config file must return an array

The filename without extension becomes the top-level config key

You can group values by indenting an array

`config/db.php`

```php
<?php declare(strict_types=1);

return [
    'driver'   => 'mysql',
    'host'     => 'localhost',
    'database' => 'myapp_dev',
    'username' => 'johndoe',
    'password' => 'secret',
    'encoding' => [
        'charset'   => 'utf8mb4',
        'collation' => 'utf8mb4_general_ci'
    ]
];
```

---

## Usage

You can supply multiple config files

```php
<?php declare(strict_types=1);

use Oasys\Config\ArrayConfig;

$config = new ArrayConfig(
    __DIR__ . '/config/app.php',
    __DIR__ . '/config/db.php'
);
```

---

### Dot notation

```php
$config->get('db.driver');
```

```php
"mysql"
```

---

```php
$config->get('db.encoding.charset');
```

```php
"utf8mb4"
```

---

### Default value

```php
$config->get('db.port', 3306);
```

```php
3306
```

---

### Existence check

```php
$config->has('db.password');
```

```php
true
```

---

```php
$config->has('db.port');
```

```php
false
```

---

### Full export

```php
$config->all();
```

```php
[
    'app' => [
        'name'     => 'myApp',
        'origin'   => 'http://localhost/',
        'dev_mode' => true
    ],

    'db' => [
        'driver'   => 'mysql',
        'host'     => 'localhost',
        'database' => 'myapp_dev',
        'username' => 'johndoe',
        'password' => 'secret',
        'encoding' => [
            'charset'   => 'utf8mb4',
            'collation' => 'utf8mb4_general_ci'
        ]
    ]
]
```

---

## Design notes

- Config files are loaded in the provided order
- Same filename overwrites the previous mapping
- Empty `get('')` key returns the full config array
- Missing key without default value returns `null`
- Missing files, unreadable files, and files that do not return arrays throw exceptions
