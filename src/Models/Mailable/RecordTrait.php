<?php

declare(strict_types=1);

namespace Nip\Mail\Models\Mailable;

use Nip\Mail\Message;
use Nip\Mail\Models\MergeTags\MergeTag;
use Nip\Mail\Traits\MailableTrait;
use Nip\Mail\Utility\Address;

/**
 * Class RecordTrait.
 */
trait RecordTrait
{
    use MailableTrait;

    /**
     * @param Message $message
     */
    public function buildMailMessageFrom(&$message)
    {
        $message->setFrom($this->getFrom());
    }

    /**
     * @return string
     */
    abstract public function getFrom();

    /**
     * @param Message $message
     */
    public function buildMailMessageRecipients(&$message)
    {
        foreach (['to', 'cc', 'bcc', 'replyTo'] as $type) {
            $method = 'get'.ucfirst($type).'s';
            $recipients = method_exists($this, $method) ? $this->{$method}() : $this->{$type};
            if (is_array($recipients)) {
                $message->{'add'.ucfirst($type)}(...Address::fromArray($recipients));
            }
        }
    }

    /**
     * @param Message $message
     */
    public function buildMailMessageSubject(&$message)
    {
        $message->subject((string) $this->getSubject());
    }

    /**
     * @return ?string
     */
    abstract public function getSubject(): ?string;

    /**
     * @param Message $message
     */
    public function buildMailMessageBody(&$message)
    {
        $message->html($this->getBody());
    }

    /**
     * @return string
     */
    abstract public function getBody();

    /**
     * @param Message $message
     */
    public function buildMailMessageAttachments(&$message)
    {
    }

    /**
     * @param Message $message
     */
    public function buildMailMessageMergeTags(&$message)
    {
        $mergeTags = $this->getMergeTags();
        $content = $this->getSubject() . $this->getBody();
        foreach ($mergeTags as $tag => $value) {
            $encapsulated = MergeTag::encapsulate($tag);
            if (false !== strpos($content, $encapsulated)) {
                $message->addMergeTag($tag, $value);
            }
        }
    }

    /**
     * @return array
     */
    abstract public function getMergeTags();

    /**
     * @param Message $message
     */
    public function buildMailMessageCustomArgs(&$message)
    {
        $message->setCustomArgs($this->getCustomArgs());
    }

    /**
     * @return array
     */
    abstract protected function getCustomArgs();

    /**
     * @return string
     */
    abstract public function getTos();
}
