<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'pas_foto_path', 'ktp_path', 'kk_path'])]
class AdminDocument extends Model
{
    protected $table = 'admin_documents';

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
