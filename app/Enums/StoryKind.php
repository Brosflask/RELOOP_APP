<?php

namespace App\Enums;

/** Developer 1: a story is either words on a coloured card or a photo with a caption. */
enum StoryKind: string
{
    case Text = 'text';
    case Photo = 'photo';
}
