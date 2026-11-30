<?php

declare(strict_types=1);
namespace App\Repository;
use Doctrine\DBAL\Connection;
use App\Service\ClubGp\{GpSeasonResolver,GpStandingsCalculator};
use Symfony\Component\HttpKernel\Exception\{NotFoundHttpException,BadRequestHttpException};
final readonly class ClubGpReadRepository
{
    public function __construct(private Connection $connection,private GpStandingsCalculator $calculator) {}
    public function seasons(int $org): array
    {
        if(!$this->connection->fetchOne('SELECT 1 FROM organization WHERE id=?',[$org])){throw new NotFoundHttpException('Club not found.');}
        $rows=$this->connection->fetchAllAssociative('SELECT s.start_year,COUNT(t.id) AS count FROM club_gp_season s JOIN tournament t ON t.gp_season_id=s.id WHERE s.organization_id=? GROUP BY s.start_year ORDER BY s.start_year DESC',[$org]);
        $seasons=array_map(fn($r)=>['season'=>$r['start_year'].'-'.($r['start_year']+1),'startDate'=>$r['start_year'].'-09-01','endDate'=>($r['start_year']+1).'-08-31','tournamentCount'=>(int)$r['count']],$rows);
        return ['organizationId'=>$org,'defaultSeason'=>$seasons[0]['season']??null,'seasons'=>$seasons];
    }
    public function standings(int $org,?string $season): array
    {
        $this->connection->beginTransaction();
        try{
            $this->connection->executeStatement('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ READ ONLY');
            $list=$this->seasons($org);$season??=$list['defaultSeason'];
            if($season!==null){try{(new GpSeasonResolver())->validate($season);}catch(\InvalidArgumentException $e){throw new BadRequestHttpException($e->getMessage());}}
            $events=$season===null?[]:$this->connection->fetchAllAssociative('SELECT t.id,t.fullname AS name,t.dt FROM tournament t JOIN club_gp_season s ON s.id=t.gp_season_id WHERE t.organization_id=? AND s.start_year=? ORDER BY t.dt,t.id',[$org,(int)substr($season,0,4)]);
            foreach($events as $i=>&$e){$d=\DateTimeImmutable::createFromFormat('!Ymd',(string)$e['dt']);$e['date']=$d->format('Y-m-d');$e['label']='GP'.($i+1);$e['url']='/tournaments/'.$e['id'];unset($e['dt']);}unset($e);
            $ids=array_column($events,'id');$results=[];$games=[];
            if($ids){$results=$this->connection->fetchAllAssociative('SELECT r.player_id AS "playerId",p.name_show AS name,p.slug,r.tournament_id AS "tournamentId",r.place FROM tournament_result r JOIN player p ON p.id=r.player_id WHERE r.organization_id=? AND r.tournament_id IN (?)',[$org,$ids],[\Doctrine\DBAL\ParameterType::INTEGER,\Doctrine\DBAL\ArrayParameterType::INTEGER]);
                $games=$this->connection->fetchAllAssociative('SELECT tournament_id,player1_id,player2_id,result1,result2 FROM tournament_game WHERE organization_id=? AND tournament_id IN (?)',[$org,$ids],[\Doctrine\DBAL\ParameterType::INTEGER,\Doctrine\DBAL\ArrayParameterType::INTEGER]);}
            $out=['organizationId'=>$org,'season'=>$season,'ruleVersion'=>'club-gp-v1','empty'=>$events===[],'tournaments'=>$events,'rows'=>$this->calculator->calculate($events,$results,$games),'completeness'=>['status'=>'complete','issues'=>[]]];
            $this->connection->commit();return $out;
        }catch(\Throwable $e){$this->connection->rollBack();throw $e;}
    }
}
