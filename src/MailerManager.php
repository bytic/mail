<?php

namespace Nip\Mail;

use Nip\Config\Utils\PackageHasConfigTrait;
use Nip\Container\Utility\Container;
use Nip\Mail\Transport\TransportFactory;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\Mailer;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Mime\RawMessage;

class MailerManager implements MailerInterface
{
    use PackageHasConfigTrait;

    protected $transportManager;

    /**
     * The array of resolved mailers.
     *
     * @var array
     */
    protected $mailers = [];

    public function send(RawMessage $message, ?Envelope $envelope = null): void
    {
        $this->mailer()->send($message, $envelope);
    }

    /**
     * Get a mailer instance by name.
     *
     * @param string|null $name
     */
    public function mailer($name = null): Mailer
    {
        $name = $name ?: $this->getDefaultDriver();

        return $this->mailers[$name] = $this->get($name);
    }

    /**
     * Attempt to get the mailer from the local cache.
     *
     * @param string $name
     *
     * @return Mailer
     */
    protected function get($name)
    {
        return $this->mailers[$name] ?? $this->resolve($name);
    }

    /**
     * Resolve the given mailer.
     *
     * @param string $name
     *
     * @return Mailer
     *
     * @throws \InvalidArgumentException
     */
    protected function resolve($name)
    {
        return new Mailer($this->transport($name));
    }

    /**
     * Create the transport configured for the given mailer.
     *
     * @param string|null $name
     *
     * @throws \InvalidArgumentException
     */
    public function transport($name = null): TransportInterface
    {
        $name = $name ?: $this->getDefaultDriver();
        $config = static::getPackageConfig('mailers.'.$name);

        if (is_null($config)) {
            throw new \InvalidArgumentException("Mailer [{$name}] is not defined.");
        }

        return $this->transportManager()->fromConfig($config->toArray());
    }

    /**
     * Get the default mail driver name.
     */
    public function getDefaultDriver(): ?string
    {
        // Here we will check if the "driver" key exists and if it does we will use
        // that as the default driver in order to provide support for old styles
        // of the Laravel mail configuration file for backwards compatibility.
        return static::getPackageConfig('default');
    }

    public function transportManager()
    {
        if (null === $this->transportManager) {
            $this->transportManager = Container::container()->get(TransportFactory::class);
        }

        return $this->transportManager;
    }

    public function setTransportManager($transportManager): void
    {
        $this->transportManager = $transportManager;
    }

    /**
     * Dynamically call the default driver instance.
     *
     * @param string $method
     * @param array  $parameters
     */
    public function __call($method, $parameters)
    {
        return $this->mailer()->$method(...$parameters);
    }

    protected static function getPackageConfigName(): string
    {
        return MailServiceProvider::NAME;
    }
}
