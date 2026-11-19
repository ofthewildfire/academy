<?php

namespace NiaInteractive\Academy\Classes;

class NodeType
{
    public const SECTION = 'section';
    public const LESSON = 'lesson';

    public static  function all(): array
    {
        return [self::SECTION, self::LESSON];
    }
}
