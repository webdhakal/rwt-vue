<?php

namespace Modules\General\Entities;

use App\Base\BaseModel as Model;
use Modules\Admin\Entities\User;
use Illuminate\Support\Str;

class Invitation extends Model
{
    protected static $hasRelations = [];
    protected static $handleBelongsToRelation = [];

    protected $fillable = [
        'mode',
        'token',
        'accepted_at',
        'sender_id',
        'receivers',
        'invitable_type',
        'invitable_id',
        'status'
    ];

    protected $casts = [
        'accepted_at' => 'datetime',
        'receivers'   => 'array',
    ];

    protected static array $filterableColumns = [];
    protected static array $columnMappings    = [];
    protected static array $searchableColumns = [];

    protected $with = ['sender', 'invitable'];

    protected static function booted()
    {
        parent::booted();

        static::creating(function ($invitation) {
            $invitation->token = Str::random(60);

            $modeModel = getModelClass($invitation->mode);
            $modeModelId = $modeModel::whereUuid(request()->mode_id)->value('id');

            $invitation->invitable_type = $modeModel;
            $invitation->invitable_id   = $modeModelId;
        });
    }

    public function scopeValidToken($query, $token)
    {
        return $query->where('token', $token)
            ->where('created_at', '>=', now()->addMinutes(5))
            ->where('status', 'pending');
    }

    public function invitable()
    {
        return $this->morphTo();
    }

    public function sender()
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function getInvitationReceiversAttribute()
    {
        if (!$this->receivers) {
            return null;
        }

        $receivers = User::query()
            ->whereIn('id', $this->receivers)
            ->get();

        return $receivers;
    }
}
