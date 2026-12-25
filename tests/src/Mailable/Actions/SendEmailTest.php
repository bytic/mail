<?php
declare(strict_types=1);

namespace Nip\Mail\Tests\Mailable\Actions;

use Nip\Mail\Mailable\Actions\SendEmail;
use Nip\Mail\Message;
use Nip\Mail\Tests\AbstractTest;
use Symfony\Component\Mailer\MailerInterface;

/**
 *
 */
class SendEmailTest extends AbstractTest
{

    public function testHandle()
    {
        $transport = \Mockery::mock(\Symfony\Component\Mailer\Transport\TransportInterface::class)->makePartial();
        $transport->shouldReceive('send')
            ->with(\Mockery::capture($sentMessage), \Mockery::capture($sentEnvelope))
            ->twice();

        $mailer = new \Symfony\Component\Mailer\Mailer($transport);

        $message = new \Nip\Mail\Message();
        $message->addTo('test1@gmail.com');
        $message->addTo('test2@gmail.com');
        $message->subject('test subject {{tag1}}{{tag2}}');
        $message->html('test html {{tag1}}{{tag2}}');
        $message->text('test text {{tag1}}{{tag2}}');
        $message->setMergeTags(['tag1' => 'value1', 'tag2' => ['value21', 'value22']]);

        $action = new SendEmail();
        $action->handle($mailer, $message);

        self::assertSame('test subject value1value22', $sentMessage->getSubject());
        self::assertSame('test html value1value22', $sentMessage->getHtmlBody());
        self::assertSame('test text value1value22', $sentMessage->getTextBody());
    }

    public function testCopiesKeepTheWholeMessage()
    {
        $message = new Message();
        $message->from('from@example.com')
            ->to('to1@example.com', 'to2@example.com')
            ->cc('cc@example.com')
            ->bcc('bcc@example.com')
            ->replyTo('reply@example.com')
            ->priority(1)
            ->subject('subject')
            ->text('text')
            ->attach('content', 'file.txt');
        $message->getHeaders()->addTextHeader('X-Custom', 'value');
        $message->setCustomArgs(['id' => 5]);

        $messages = $this->sendAll($message);

        self::assertCount(2, $messages);
        foreach ($messages as $index => $sent) {
            self::assertCount(1, $sent->getTo());
            self::assertSame('to' . ($index + 1) . '@example.com', $sent->getTo()[0]->getAddress());
            self::assertSame('from@example.com', $sent->getFrom()[0]->getAddress());
            self::assertSame('cc@example.com', $sent->getCc()[0]->getAddress());
            self::assertSame('bcc@example.com', $sent->getBcc()[0]->getAddress());
            self::assertSame('reply@example.com', $sent->getReplyTo()[0]->getAddress());
            self::assertSame(1, $sent->getPriority());
            self::assertSame('value', $sent->getHeaders()->get('X-Custom')->getBody());
            self::assertCount(1, $sent->getAttachments());
            self::assertSame(['id' => 5], $sent->getCustomArgs());
        }
        self::assertCount(2, $message->getTo());
    }

    public function testBccOnly()
    {
        $message = new Message();
        $message->from('from@example.com')->bcc('bcc@example.com')->text('text');

        self::assertCount(1, $this->sendAll($message));
    }

    public function testEmptyBody()
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->sendAll((new Message())->to('to@example.com'));
    }

    /**
     * @return Message[]
     */
    private function sendAll(Message $message): array
    {
        $messages = [];
        $mailer = \Mockery::mock(MailerInterface::class);
        $mailer->shouldReceive('send')->andReturnUsing(static function ($sent) use (&$messages) {
            $messages[] = $sent;
        });
        (new SendEmail())->handle($mailer, $message);

        return $messages;
    }
}
