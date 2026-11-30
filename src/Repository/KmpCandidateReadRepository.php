<?php

declare(strict_types=1);
namespace App\Repository;
use Doctrine\DBAL\Connection;
use App\Service\ClubGp\GpStandingsCalculator;
final readonly class KmpCandidateReadRepository
{
    public function __construct(private Connection $connection){}
    public function read(array $q):array
    {
        $org=$q['organizationId'];$rows=$this->connection->fetchAllAssociative('SELECT p.id AS "playerId",p.name_show AS name,p.slug,COALESCE(a.unavailable,false) AS unavailable FROM player_organization po JOIN player p ON p.id=po.player_id LEFT JOIN kmp_availability a ON a.player_id=p.id AND a.qualification_id=? WHERE po.organization_id=? ORDER BY p.id',[$q['id'],$org]);
        $points=$this->connection->fetchAllAssociative('SELECT r.player_id,r.place FROM tournament_result r JOIN tournament t ON t.id=r.tournament_id WHERE r.organization_id=? AND t.gp_season_id IS NOT NULL AND t.dt BETWEEN ? AND ?',[$org,(int)str_replace('-','',$q['gpFrom']),(int)str_replace('-','',$q['gpTo'])]);
        $byPlayer=[];$calc=new GpStandingsCalculator();foreach($points as $v){$byPlayer[$v['player_id']][]=$calc->points((int)$v['place']);}
        $counts=$this->connection->fetchAllKeyValue('SELECT g.player1_id,COUNT(*) FROM tournament_game g JOIN tournament t ON t.id=g.tournament_id WHERE g.organization_id=? AND t.dt BETWEEN ? AND ? AND g.player2_id IS NOT NULL AND g.result1 IS NOT NULL AND g.result2 IS NOT NULL AND NOT ((g.result1=400 AND g.result2=0) OR(g.result1=0 AND g.result2=400)) GROUP BY g.player1_id',[$org,(int)str_replace('-','',$q['clubGamesFrom']),(int)str_replace('-','',$q['clubGamesTo'])]);
        foreach($rows as &$row){$id=(int)$row['playerId'];$row['playerId']=$id;$scores=$byPlayer[$id]??[];rsort($scores,SORT_NUMERIC);$row['gpPoints']=array_sum(array_slice($scores,0,7));$row['gpResults']=$scores;$row['clubGames']=(int)($counts[$id]??0);$row['unavailable']=(bool)$row['unavailable'];}unset($row);return $rows;
    }
}
