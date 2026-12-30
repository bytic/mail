<?php

declare(strict_types=1);

namespace Nip\Mail\Models\MergeTags;

class MergeTag
{
    /**
     * The placeholder of a merge tag, as written in subjects and bodies.
     *
     * @param string|int $key
     */
    public static function encapsulate($key): string
    {
        return '{{'.$key.'}}';
    }
}
