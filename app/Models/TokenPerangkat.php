<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['users_id', 'token', 'platform', 'nama_perangkat', 'terakhir_dipakai'])]
class TokenPerangkat extends Model
{
    protected $table = 'token_perangkat';

    protected function casts(): array
    {
        return ['terakhir_dipakai' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'users_id');
    }
}