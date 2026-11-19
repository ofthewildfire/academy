<?php

namespace NiaInteractive\Academy\Classes;

class Visibility
{
    public const PUBLIC = 'public';
    public const LISTED = 'listed';
    public const PRIVATE  = 'private';


    public static  function all(): array
    {
        return [self::PUBLIC, self::LISTED, self::PRIVATE];
    }
}
