<?php

declare(strict_types=1);

namespace Nip\Mail\Tests\Utility;

use Nip\Mail\Tests\AbstractTest;
use Nip\Mail\Utility\Address;

class AddressTest extends AbstractTest
{
    public function testFromArrayKeepsAllRecipients()
    {
        $addresses = Address::fromArray([
            'a@example.com',
            'b@example.com' => 'B',
            1 => 'C <c@example.com>',
            'd@example.com' => null,
        ]);

        self::assertSame(
            ['a@example.com', 'b@example.com', 'c@example.com', 'd@example.com'],
            array_map(static function ($address) {
                return $address->getAddress();
            }, $addresses)
        );
    }

    public function testCreateWithoutName()
    {
        self::assertSame('', Address::create('a@example.com')->getName());
    }
}
