<?php

declare(strict_types=1);
namespace App\Service\Kmp;
use Doctrine\DBAL\Connection;
final readonly class ClubPublishedRankingReader
{
    public function __construct(private Connection $connection){}
    public function read(int $org,string $through):array
    {
        $t=$this->connection->fetchAssociative("SELECT t.id,t.dt FROM tournament t WHERE t.organization_id=? AND t.dt<=? AND (EXISTS(SELECT 1 FROM ranking r WHERE r.tournament_id=t.id AND r.organization_id=t.organization_id AND r.rtype='f') OR EXISTS(SELECT 1 FROM text_resource x WHERE x.organization_id=t.organization_id AND x.resource_type=9006 AND x.data::jsonb->>'tournamentDbId'=t.id::text)) ORDER BY t.dt DESC,t.id DESC LIMIT 1",[$org,(int)str_replace('-','',$through)]);
        if(!$t){return ['snapshot'=>null,'values'=>[]];}
        $rows=$this->connection->fetchAllAssociative("SELECT player_id,rank::text AS value FROM ranking WHERE organization_id=? AND tournament_id=? AND rtype='f'",[$org,$t['id']]);$type='ranking';
        if(!$rows){$type='9006';$rows=$this->connection->fetchAllAssociative("SELECT (j->>'player_id')::int AS player_id,j->>'rank' AS value FROM (SELECT data::jsonb AS payload FROM text_resource WHERE organization_id=? AND resource_type=9006 AND data::jsonb->>'tournamentDbId'=? ORDER BY id DESC LIMIT 1) x CROSS JOIN LATERAL jsonb_array_elements(x.payload->'rankingRows') j",[$org,(string)$t['id']]);}
        return ['snapshot'=>['tournamentId'=>(int)$t['id'],'date'=>\DateTimeImmutable::createFromFormat('!Ymd',(string)$t['dt'])->format('Y-m-d'),'sourceType'=>$type,'sourceReference'=>'tournament:'.$t['id']],'values'=>array_column($rows,'value','player_id')];
    }
}
