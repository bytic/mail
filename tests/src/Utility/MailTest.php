<?php

declare(strict_types=1);

namespace Nip\Mail\Tests\Utility;

use Nip\Container\Utility\Container;
use Nip\Mail\MailerManager;
use Nip\Mail\MessageBuilder;
use Nip\Mail\Tests\AbstractTest;
use Nip\Mail\Transport\SendgridRestTransport;
use Nip\Mail\Transport\TransportFactory;
use Nip\Mail\Utility\Mail;
use Symfony\Component\Mailer\MailerInterface;

class MailTest extends AbstractTest
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->loadConfiguration('mail', Container::container());
        Container::container()->set('mailer', new MailerManager(new TransportFactory()));
    }

    public function testMailer()
    {
        $mailer = \Mockery::mock(MailerInterface::class);

        self::assertSame($mailer, Mail::mailer($mailer));
        self::assertInstanceOf(MailerInterface::class, Mail::mailer());
        self::assertSame(Mail::mailer('sendgrid'), Mail::mailer('sendgrid'));
        self::assertNotSame(Mail::mailer('sendgrid'), Mail::mailer());
    }

    public function testTransport()
    {
        self::assertInstanceOf(SendgridRestTransport::class, Mail::transport('sendgrid'));
    }

    public function testMessageBuilderSend()
    {
        $builder = new MessageBuilder();
        $builder->addTo('a@example.com')->addTo('b@example.com', 'B');

        $mailer = \Mockery::mock(MailerInterface::class);
        $mailer->shouldReceive('send')->once()->with(\Mockery::capture($message));
        $builder->send($mailer);

        self::assertCount(2, $message->getTo());
    }
}
