<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['id_penawaran', 'id_klien', 'ke_email', 'token_hash', 'kedaluwarsa_at', 'dicabut_at'])]
class PenawaranTautan extends Model
{
    protected $table = 'penawaran_tautan';

    protected $primaryKey = 'id_tautan';

    protected function casts(): array
    {
        return [
            'kedaluwarsa_at' => 'datetime',
            'dicabut_at' => 'datetime',
        ];
    }

    public function offer(): BelongsTo
    {
        return $this->belongsTo(Penawaran::class, 'id_penawaran', 'id_penawaran');
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_klien');
    }

    public function accesses(): HasMany
    {
        return $this->hasMany(PenawaranAkses::class, 'tautan_id', 'id_tautan');
    }

    public function isActive(): bool
    {
        return $this->dicabut_at === null && $this->kedaluwarsa_at->isFuture();
    }
}
