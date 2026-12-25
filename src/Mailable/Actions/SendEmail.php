<?php
declare(strict_types=1);

namespace Nip\Mail\Mailable\Actions;

use Bytic\Actions\Action;
use Nip\Mail\Message;
use Nip\Mail\Models\MergeTags\MergeTag;
use Symfony\Component\Mailer\MailerInterface;

/**
 *
 */
class SendEmail extends Action
{
    protected MailerInterface $mailer;

    protected Message $originalMessage;

    public function handle(MailerInterface $mailer, Message $originalMessage)
    {
        $this->mailer = $mailer;
        $this->originalMessage = $originalMessage;
        $this->execute();
    }

    protected function execute()
    {
        $messages = $this->expandMessages($this->originalMessage);
        foreach ($messages as $message) {
            $this->send($message);
        }
    }

    protected function send(Message $message)
    {
        $this->mailer->send($message);
    }

    /**
     * Each "To" recipient gets their own copy, with their own merge tag values.
     *
     * @return Message[]
     */
    protected function expandMessages(Message $message): array
    {
        $recipients = $message->getTo();
        if ([] === $recipients && ($message->getCc() || $message->getBcc())) {
            $recipients = [null];
        }

        $messages = [];
        foreach (array_values($recipients) as $index => $recipient) {
            $newMessage = $this->newMessage($message);
            if (null !== $recipient) {
                $newMessage->to($recipient);
            }
            $this->replaceSubstitutions($newMessage, $message->getMergeTags(), $index);
            $messages[$index] = $newMessage;
        }

        return $messages;
    }

    /**
     * A copy of the message without its "To" recipients and merge tags.
     */
    protected function newMessage(Message $originalMessage): Message
    {
        if (empty($originalMessage->getHtmlBody()) && empty($originalMessage->getTextBody())) {
            throw new \InvalidArgumentException('Message must have at least a text or html body');
        }

        $message = clone $originalMessage;
        $message->getHeaders()->remove('To');
        $message->setMergeTags([]);

        return $message;
    }

    protected function replaceSubstitutions(Message $newMessage, array $mergeTags, int $index)
    {
        $substitutions = $this->makeSubstitutions($mergeTags, $index);
        $newMessage->subject(
            strtr((string) $newMessage->getSubject(), $substitutions)
        );

        $html = $newMessage->getHtmlBody();
        if (is_string($html)) {
            $html = strtr($html, $substitutions);
        }
        $newMessage->html($html, $newMessage->getHtmlCharset() ?? 'utf-8');

        $text = $newMessage->getTextBody();
        if (is_string($text)) {
            $text = strtr($text, $substitutions);
        }
        $newMessage->text($text, $newMessage->getTextCharset() ?? 'utf-8');
    }

    /**
     * @param array $mergeTags
     * @param int $index
     * @return array
     */
    protected function makeSubstitutions(array $mergeTags, int $index)
    {
        $substitutions = [];
        foreach ($mergeTags as $varKey => $value) {
            if (is_array($value)) {
                $value = $value[$index];
            }
            $value = (string)$value;
            $substitutions[MergeTag::encapsulate($varKey)] = $value;
        }
        return $substitutions;
    }
}
