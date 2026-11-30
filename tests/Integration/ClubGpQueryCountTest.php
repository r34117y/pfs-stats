<?php

declare(strict_types=1);
namespace App\Tests\Integration;
use App\Repository\ClubGpReadRepository;
use App\Service\ClubGp\GpStandingsCalculator;
final class ClubGpQueryCountTest extends PfsImportDatabaseTestCase
{
    public function testOneHundredPlayersAndNineGpUseFixedQueryCount():void
    {
        $this->db->executeStatement('INSERT INTO club_gp_season(organization_id,start_year) VALUES(21,2026)');$sid=$this->db->fetchOne('SELECT id FROM club_gp_season');
        for($i=1;$i<=100;$i++){$this->db->insert('player',['id'=>$i,'name_show'=>'Person '.$i,'name_alph'=>'Person '.$i]);}
        for($i=1;$i<=9;$i++){$this->db->insert('tournament',['id'=>$i,'organization_id'=>21,'dt'=>20260900+$i,'fullname'=>'GP'.$i,'gp_season_id'=>$sid]);for($p=1;$p<=100;$p++){$this->db->insert('tournament_result',['organization_id'=>21,'tournament_id'=>$i,'player_id'=>$p,'place'=>$p,'games'=>0]);}}
        $log=new class extends \Psr\Log\AbstractLogger {public int $queries=0;public function log($level,string|\Stringable $message,array $context=[]):void {if(str_starts_with((string)$message,'Executing')){$this->queries++;}}};
        $config=new \Doctrine\DBAL\Configuration();$config->setMiddlewares([new \Doctrine\DBAL\Logging\Middleware($log)]);
        $read=\Doctrine\DBAL\DriverManager::getConnection($this->db->getParams(),$config);
        $r=(new ClubGpReadRepository($read,new GpStandingsCalculator()))->standings(21,'2026-2027');
        self::assertCount(100,$r['rows']);self::assertCount(9,$r['tournaments']);self::assertLessThanOrEqual(8,$log->queries);$read->close();
    }
}
