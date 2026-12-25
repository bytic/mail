<?php

declare(strict_types=1);

namespace Nip\Mail\Utility;

use Symfony\Component\Mime\Address as SymfonyAddress;

/**
 *
 */
class Address
{
    public static function fromArray(array $addresses): array
    {
        $return = [];
        foreach ($addresses as $key => $value) {
            if (is_int($key)) {
                $return[] = static::fromString($value);
                continue;
            }
            $return[] = static::create($key, $value);
        }

        return $return;
    }

    public static function fromString(string $string): SymfonyAddress
    {
        return SymfonyAddress::create($string);
    }

    /**
     * @param $email
     * @param $name
     */
    public static function create($email, $name = null): SymfonyAddress
    {
        return new SymfonyAddress($email, (string) $name);
    }
}
