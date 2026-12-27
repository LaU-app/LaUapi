<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Mesa de estudio compartida. */
class Mesa extends Model
{
    protected $table = 'mesas';

    protected $guarded = ['id'];

    protected $casts = [
        'visible' => 'boolean', 'enfoque_min' => 'integer', 'corto_min' => 'integer', 'largo_min' => 'integer', 'ciclos' => 'integer',
        'empezo_en' => 'immutable_datetime', 'cerrada_en' => 'immutable_datetime',
    ];

    public function getRouteKeyName(): string
    {
        return 'codigo';
    }

    /** Quienes tienen lugar ahora, en el orden en que llegaron. */
    public function sentados()
    {
        return $this->hasMany(MesaMiembro::class)->whereNull('se_fue_en')->orderBy('sentado_en')->orderBy('id');
    }

    public function sesiones()
    {
        return $this->hasMany(StudySession::class);
    }

    public function esDe(User $user): bool
    {
        return $this->anfitrion_id === $user->id;
    }
}
