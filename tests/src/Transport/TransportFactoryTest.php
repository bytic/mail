<?php

declare(strict_types=1);

namespace Nip\Mail\Tests\Transport;

use InvalidArgumentException;
use Nip\Mail\Tests\AbstractTest;
use Nip\Mail\Transport\TransportFactory;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;

class TransportFactoryTest extends AbstractTest
{
    public function testSmtpAcceptsPortFromEnvironment()
    {
        $transport = (new TransportFactory())->fromConfig([
            'transport' => 'smtp',
            'host' => 'localhost',
            'port' => '2525',
        ]);

        self::assertInstanceOf(EsmtpTransport::class, $transport);
        self::assertSame(2525, $transport->getStream()->getPort());
    }

    public function testSmtpOptions()
    {
        $transport = (new TransportFactory())->fromConfig([
            'transport' => 'smtp',
            'host' => 'localhost',
            'port' => 25,
            'username' => 'user',
            'password' => null,
            'stream' => ['ssl' => ['verify_peer' => false]],
            'source_ip' => '127.0.0.1',
            'local_domain' => 'example.com',
            'timeout' => '5',
            'auth_mode' => 'login',
        ]);

        self::assertSame(['ssl' => ['verify_peer' => false]], $transport->getStream()->getStreamOptions());
        self::assertSame('127.0.0.1', $transport->getStream()->getSourceIp());
        self::assertSame(5.0, $transport->getStream()->getTimeout());
        self::assertSame('example.com', $transport->getLocalDomain());
        self::assertSame('', $transport->getPassword());
    }

    public function testSmtpUnknownAuthMode()
    {
        $this->expectException(InvalidArgumentException::class);

        (new TransportFactory())->fromConfig([
            'transport' => 'smtp',
            'host' => 'localhost',
            'port' => 25,
            'auth_mode' => 'other',
        ]);
    }

    public function testSes()
    {
        $transport = (new TransportFactory())->fromConfig([
            'transport' => 'ses',
            'key' => 'key',
            'secret' => 'secret',
            'region' => 'eu-central-1',
        ]);

        self::assertStringContainsString('eu-central-1', (string) $transport);
    }
}
