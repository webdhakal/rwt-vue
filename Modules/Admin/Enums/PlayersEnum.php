<?php

namespace Modules\Admin\Enums;

enum PlayersEnum: string
{
    case GOALKEEPER = 'goalkeeper';
    case DEFENDER   = 'defender';
    case MIDFIELDER = 'midfielder';
    case FORWARD    = 'forward';
}
