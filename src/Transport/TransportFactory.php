<?php

declare(strict_types=1);

namespace Nip\Mail\Transport;

use Symfony\Component\Mailer\Bridge\Amazon\Transport\SesTransportFactory;
use Symfony\Component\Mailer\Transport;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mailer\Transport\Dsn;
use Symfony\Component\Mailer\Transport\NullTransport;
use Symfony\Component\Mailer\Transport\Smtp\Auth\AuthenticatorInterface;
use Symfony\Component\Mailer\Transport\Smtp\Auth\CramMd5Authenticator;
use Symfony\Component\Mailer\Transport\Smtp\Auth\LoginAuthenticator;
use Symfony\Component\Mailer\Transport\Smtp\Auth\PlainAuthenticator;
use Symfony\Component\Mailer\Transport\Smtp\Auth\XOAuth2Authenticator;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport as SmtpTransport;
use Symfony\Component\Mailer\Transport\TransportInterface;

/**
 * Class TransportManager.
 */
class TransportFactory
{
    /**
     * @return AbstractTransport
     */
    public function fromConfig($config)
    {
        $name = $config['transport'];

        if ('' === trim($name) || !method_exists($this, $method = 'create'.ucfirst($name).'Transport')) {
            throw new \InvalidArgumentException("Unsupported mail transport [{$name}].");
        }

        return $this->{$method}($config);
    }

    /**
     * Create an instance of the Mailgun Swift Transport driver.
     */
    protected function createSendgridTransport(array $config): SendgridRestTransport
    {
        $transport = new SendgridRestTransport();
        $transport->setApiKey($config['api_key']);

        return $transport;
    }

    /**
     * Create an instance of the Ses Transport driver.
     */
    protected function createSesTransport(array $config): TransportInterface
    {
        $dsn = new Dsn(
            $config['scheme'] ?? 'ses',
            'default',
            $config['key'] ?? null,
            $config['secret'] ?? null,
            null,
            [
                'region' => $config['region'] ?? null,
            ]
        );

        return (new SesTransportFactory())->create($dsn);
    }

    protected function createDsnTransport(array $config): TransportInterface
    {
        if (empty($config['dsn'])) {
            throw new \InvalidArgumentException('The mailer with the transport "dsn" has no DSN. Set MAILER_DSN.');
        }

        return Transport::fromDsn($config['dsn']);
    }

    /**
     * Accepts all messages and sends nothing, for tests and local work.
     */
    protected function createNullTransport(array $config): NullTransport
    {
        return new NullTransport();
    }

    /**
     * Create an instance of the SMTP Swift Transport driver.
     *
     * @return SmtpTransport
     */
    protected function createSmtpTransport(array $config)
    {// The Swift SMTP transport instance will allow us to use any SMTP backend
        // for delivering mail such as Sendgrid, Amazon SES, or a custom server
        // a developer has available. We will just pass this configured host.
        $transport = new SmtpTransport(
            $config['host'],
            (int) ($config['port'] ?? 0),
            $this->usesImplicitTls($config) ? true : null
        );

        // Once we have the transport we will check for the presence of a username
        // and password. If we have it we will set the credentials on the Swift
        // transporter instance so that we'll properly authenticate delivery.
        if (isset($config['username'])) {
            $transport->setUsername($config['username']);

            $transport->setPassword((string) ($config['password'] ?? ''));
        }

        return $this->configureSmtpTransport($transport, $config);
    }

    /**
     * "ssl" encrypts from the first byte. For any other value Symfony switches to TLS
     * as soon as the server offers it (STARTTLS), and always encrypts port 465.
     */
    private function usesImplicitTls(array $config): bool
    {
        // These ports only know STARTTLS, so "ssl" there would never connect
        return in_array(strtolower((string) ($config['encryption'] ?? '')), ['ssl', 'smtps'], true)
            && !in_array((int) ($config['port'] ?? 0), [25, 587], true);
    }

    /**
     * Configure the additional SMTP driver options.
     *
     * @param SmtpTransport $transport
     *
     * @return SmtpTransport
     */
    protected function configureSmtpTransport($transport, array $config)
    {
        if (isset($config['stream'])) {
            $transport->getStream()->setStreamOptions($config['stream']);
        }

        if (isset($config['source_ip'])) {
            $transport->getStream()->setSourceIp($config['source_ip']);
        }

        if (isset($config['local_domain'])) {
            $transport->setLocalDomain($config['local_domain']);
        }

        if (isset($config['timeout'])) {
            $transport->getStream()->setTimeout((float) $config['timeout']);
        }

        if (isset($config['auth_mode'])) {
            $transport->setAuthenticators([$this->createSmtpAuthenticator($config['auth_mode'])]);
        }

        return $transport;
    }

    protected function createSmtpAuthenticator(string $mode): AuthenticatorInterface
    {
        switch (strtolower($mode)) {
            case 'cram-md5':
                return new CramMd5Authenticator();
            case 'login':
                return new LoginAuthenticator();
            case 'plain':
                return new PlainAuthenticator();
            case 'xoauth2':
                return new XOAuth2Authenticator();
        }

        throw new \InvalidArgumentException("Unsupported SMTP auth mode [{$mode}].");
    }
}
