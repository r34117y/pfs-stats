<?php

declare(strict_types=1);
namespace App\Repository;
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
final readonly class KmpQualificationRepository
{
    public function __construct(private Connection $connection){}
    public function get(int $org,int $id,bool $lock=false):array
    {
        $r=$this->connection->fetchAssociative('SELECT * FROM kmp_qualification WHERE organization_id=? AND id=?'.($lock?' FOR UPDATE':''),[$org,$id]);if(!$r){throw new NotFoundHttpException('Qualification not found.');}return $this->normalize($r);
    }
    public function list(int $org):array
    {
        if(!$this->connection->fetchOne('SELECT 1 FROM organization WHERE id=?',[$org])){throw new NotFoundHttpException('Club not found.');}
        return array_map($this->normalize(...),$this->connection->fetchAllAssociative('SELECT * FROM kmp_qualification WHERE organization_id=? ORDER BY gp_to DESC,id DESC',[$org]));
    }
    public function normalize(array $r):array
    {
        return ['id'=>(int)$r['id'],'organizationId'=>(int)$r['organization_id'],'name'=>$r['name'],'gpFrom'=>$r['gp_from'],'gpTo'=>$r['gp_to'],'pfsFrom'=>$r['pfs_from'],'pfsTo'=>$r['pfs_to'],'clubGamesFrom'=>$r['club_games_from'],'clubGamesTo'=>$r['club_games_to'],'minClubGames'=>(int)$r['min_club_games'],'teamSizes'=>json_decode($r['team_sizes'],true,flags:JSON_THROW_ON_ERROR),'revision'=>(int)$r['revision']];
    }
}
