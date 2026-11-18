<?php

namespace NiaInteractive\Academy\Classes;

class MemberRole
{
    public const MEMBER = 'member';
    public const ADMIN = 'admin';

    public static  function all(): array
    {
        return [self::MEMBER, self::ADMIN];
    }
}
