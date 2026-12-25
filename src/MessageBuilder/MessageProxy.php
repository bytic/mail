<?php

namespace Nip\Mail\MessageBuilder;

use Symfony\Component\Mime\Address;

trait MessageProxy
{
    /**
     * Dynamically call the default driver instance.
     *
     * @param array $parameters
     *
     * @return mixed
     */
    public function __call(string $method, $parameters)
    {
        return $this->message->$method(...$parameters);
    }

    /**
     * Set the subject of the message.
     *
     * @param string $subject
     *
     * @return $this
     */
    public function subject($subject)
    {
        $this->message->subject($subject);

        return $this;
    }

    public function addTo(...$addresses)
    {
        return $this->addAddresses($addresses, 'to');
    }

    /**
     * @param $addresses
     * @param $type
     *
     * @return $this
     */
    protected function addAddresses($addresses, $type): self
    {
        $method = 'add'.ucfirst($type);
        $addresses = $this->addressesToArray($addresses);

        $this->message->$method(...$addresses);

        return $this;
    }

    /**
     * @param $addresses
     *
     * @return Address[]
     */
    protected function addressesToArray($addresses): array
    {
        if (1 === count($addresses)) {
            return [Address::create($addresses[0])];
        }

        if (2 === count($addresses)) {
            return [new Address($addresses[0], $addresses[1])];
        }

        $result = [];
        foreach ($addresses as $address) {
            $result[] = Address::create($address);
        }

        return $result;
    }
}
