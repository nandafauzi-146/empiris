<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['id_penawaran', 'jenis', 'id_user', 'tautan_id', 'ip_hash', 'created_at'])]
class PenawaranAkses extends Model
{
    protected $table = 'penawaran_akses';

    protected $primaryKey = 'id_akses';

    public $timestamps = false;

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function offer(): BelongsTo
    {
        return $this->belongsTo(Penawaran::class, 'id_penawaran', 'id_penawaran');
    }

    public function link(): BelongsTo
    {
        return $this->belongsTo(PenawaranTautan::class, 'tautan_id', 'id_tautan');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user');
    }
}
