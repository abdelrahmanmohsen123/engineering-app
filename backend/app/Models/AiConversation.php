<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AiConversation extends Model
{
    use BelongsToCompany;

    protected $guarded = ['id'];

    public function messages(): HasMany
    {
        return $this->hasMany(AiMessage::class);
    }
}
