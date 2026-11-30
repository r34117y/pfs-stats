<?php

declare(strict_types=1);
namespace App\Service\ClubGp;
use App\Service\DatasetVersionService;
final readonly class MutationPublicationService
{
    public static function publish(?DatasetVersionService $version,bool $changed=true): array
    {
        try { if($changed){$version?->bumpVersion();} return ['persisted'=>true,'cachePublicationPending'=>false]; }
        catch(\Throwable){return ['persisted'=>true,'cachePublicationPending'=>true];}
    }
}
