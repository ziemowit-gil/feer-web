<?php

declare(strict_types=1);

namespace Modules\Ready4IT_Meetupy\Models;

use Illuminate\Database\Eloquent\Model;

/** Punkt programu: prelekcja, warsztat, panel, networking albo przerwa. */
class MeetupTalk extends Model
{
    protected $table = 'r4_meetup_talks';

    public const KINDS = ['talk' => 'Prelekcja', 'workshop' => 'Warsztat', 'panel' => 'Panel', 'networking' => 'Networking', 'break' => 'Przerwa'];

    protected $fillable = ['meetup_id', 'kind', 'title', 'description', 'speaker', 'speaker_role', 'speaker_url', 'starts_at', 'room', 'order'];
}
