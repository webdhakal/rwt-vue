<?php

namespace Modules\General\Entities;

use App\Base\BaseModel as Model;
use Modules\Admin\Entities\Game;

class Tournament extends Model
{
    protected static $hasRelations = ['games'];
    protected $with = ['games'];

    protected $fillable = [
        'name',
        'description',
        'start_at',
        'end_at',
        'status',
        'custom_fields',
    ];

    public function games()
    {
        return $this->belongsToMany(Game::class, 'tournament_game', 'tournament_id', 'game_id');
    }
}
