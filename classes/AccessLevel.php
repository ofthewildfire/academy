<?php

namespace NiaInteractive\Academy\Classes;

class AccessLevel
{
    public const HIDDEN = 'hidden';
    public const CARD = 'card';
    public const READ  = 'read';
    public const EDIT = 'edit';


    public static  function all(): array
    {
        return [self::HIDDEN, self::CARD, self::READ, self::EDIT];
    }
}
