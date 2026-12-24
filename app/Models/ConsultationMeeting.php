<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'id_konsultasi',
    'id_admin',
    'tanggal_pertemuan',
    'tempat_atau_link',
    'hasil_diskusi',
])]
class ConsultationMeeting extends Model
{
    protected $table = 'pertemuan_konsultasi';

    protected $primaryKey = 'id_pertemuan';

    protected function casts(): array
    {
        return [
            'tanggal_pertemuan' => 'date',
        ];
    }

    public function consultation(): BelongsTo
    {
        return $this->belongsTo(Consultation::class, 'id_konsultasi', 'id_konsultasi');
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_admin');
    }
}
