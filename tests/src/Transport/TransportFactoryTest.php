<?php

declare(strict_types=1);

namespace Nip\Mail\Tests\Transport;

use Nip\Mail\Tests\AbstractTest;
use Nip\Mail\Transport\TransportFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Mailer\Transport\NullTransport;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Symfony\Component\Mime\Email;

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

    /**
     * @dataProvider dataEncryption
     */
    #[DataProvider('dataEncryption')]
    public function testSmtpEncryption($encryption, $port, bool $implicit)
    {
        $transport = (new TransportFactory())->fromConfig([
            'transport' => 'smtp',
            'host' => 'localhost',
            'port' => $port,
            'encryption' => $encryption,
        ]);

        self::assertSame($implicit, $transport->getStream()->isTLS());
    }

    public static function dataEncryption(): array
    {
        return [
            'ssl on another port' => ['ssl', 2465, true],
            'capitals' => ['SSL', '2465', true],
            'ssl on the STARTTLS port' => ['ssl', 587, false],
            'tls' => ['tls', 2525, false],
            'not set' => [null, 2525, false],
            'port 465' => ['tls', 465, true],
        ];
    }

    public function testNullTransportSendsNothing()
    {
        $transport = (new TransportFactory())->fromConfig(['transport' => 'null']);
        $sent = $transport->send((new Email())->from('a@example.com')->to('b@example.com')->text('Hello'));

        self::assertInstanceOf(NullTransport::class, $transport);
        self::assertStringContainsString('Hello', $sent->toString());
    }

    public function testSmtpUnknownAuthMode()
    {
        $this->expectException(\InvalidArgumentException::class);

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

    public function testDsnTransport()
    {
        $transport = (new TransportFactory())->fromConfig([
            'transport' => 'dsn',
            'dsn' => 'smtp://user:pass@smtp.example.com:2525',
        ]);

        self::assertSame('smtp://smtp.example.com:2525', (string) $transport);
    }

    public function testDsnTransportNeedsDsn()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('MAILER_DSN');

        (new TransportFactory())->fromConfig(['transport' => 'dsn', 'dsn' => null]);
    }
}
