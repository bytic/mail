# Dispatcher
ByTIC Mail component

[![Latest Version on Packagist](https://img.shields.io/packagist/v/bytic/mail.svg?style=flat-square)](https://packagist.org/packages/bytic/mail)
[![Latest Stable Version](https://poser.pugx.org/bytic/mail/v/stable)](https://packagist.org/packages/bytic/mail)
[![Latest Unstable Version](https://poser.pugx.org/bytic/mail/v/unstable)](https://packagist.org/packages/bytic/mail)
[![Software License](https://img.shields.io/badge/license-MIT-brightgreen.svg?style=flat-square)](LICENSE)
[![Total Downloads](https://img.shields.io/packagist/dt/bytic/mail.svg?style=flat-square)](https://packagist.org/packages/bytic/mail)

[![Build Status](https://img.shields.io/travis/bytic/mail/master.svg?style=flat-square)](https://travis-ci.org/bytic/framework)
[![SensioLabsInsight](https://insight.sensiolabs.com/projects/92329f47-7940-4b14-91e9-45330b887bdd/mini.png)](https://insight.sensiolabs.com/projects/92329f47-7940-4b14-91e9-45330b887bdd)
[![Quality Score](https://img.shields.io/scrutinizer/g/bytic/mail.svg?style=flat-square)](https://scrutinizer-ci.com/g/bytic/mail)
[![StyleCI](https://styleci.io/repos/137460496/shield?branch=master)](https://styleci.io/repos/137460496)

## Symfony's MAILER_DSN

Set `MAILER_DSN` in the environment, as in a Symfony application:

```
MAILER_DSN=smtp://user:pass@smtp.example.com:587
```

It is used when `MAIL_MAILER=dsn`, or when neither `MAIL_MAILER` nor `MAIL_HOST` is set. An application with its own
`config/mail.php` adds the mailer to it:

```php
'mailers' => [
    'dsn' => ['transport' => 'dsn', 'dsn' => env('MAILER_DSN')],
],
```

All transports of Symfony Mailer work, also `failover(...)` and those of installed packages such as
`symfony/mailgun-mailer`.
