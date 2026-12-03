<?php

declare(strict_types=1);

namespace App;

enum PlayerRole: string
{
    case Goalkeeper = 'goalkeeper';
    case Striker = 'striker';
}
