<?php

namespace App\Console\Commands;

use App\Models\AnnouncementMedia;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('tegv:nettoyer-medias')]
#[Description('Supprime les photos et vidéos envoyées depuis plus d’un jour sans information')]
class DeleteUnusedAnnouncementMedia extends Command
{
    public function handle(): int
    {
        $unused = AnnouncementMedia::query()->pending()->where('created_at', '<', now()->subDay())->get();
        $unused->each->delete();
        $this->info("Fichiers inutilisés supprimés : {$unused->count()}");

        return self::SUCCESS;
    }
}
