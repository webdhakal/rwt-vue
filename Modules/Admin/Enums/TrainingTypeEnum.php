<?php

namespace Modules\Admin\Enums;

enum TrainingTypeEnum: string
{
    case TECHNICAL = 'technical';
    case TACTICAL  = 'tactical';
    case PHYSICAL  = 'physical';
    case MIXED     = 'mixed';
}
