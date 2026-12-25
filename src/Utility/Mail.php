<?php
declare(strict_types=1);

namespace Nip\Mail\Utility;

use Nip\Container\Utility\Container;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mailer\Transport\TransportInterface;

/**
 *
 */
class Mail
{
    /**
     * @param MailerInterface|string|null $mailer A mailer, or the name of a configured one
     */
    public static function mailer($mailer = null): MailerInterface
    {
        if ($mailer instanceof MailerInterface) {
            return $mailer;
        }

        return Container::container()->get('mailer')->mailer($mailer);
    }

    /**
     * @param string|null $transport The name of a configured mailer
     *
     * @throws \Psr\Container\ContainerExceptionInterface
     * @throws \Psr\Container\NotFoundExceptionInterface
     */
    public static function transport($transport = null): TransportInterface
    {
        return Container::container()->get('mailer')->transport($transport);
    }
}
