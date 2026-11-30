<?php

declare(strict_types=1);
namespace App\Tests\Integration;
use App\Service\Kmp\ClubPublishedRankingReader;
final class KmpSourceReadersTest extends PfsImportDatabaseTestCase
{
    public function testWholeLatestSnapshotWithoutTenGameFilterOrIndividualBacktracking():void
    {
        $this->seedRankingHistory();
        $this->db->insert('tournament',['id'=>800,'organization_id'=>21,'dt'=>20260101,'fullname'=>'Later']);
        $this->db->insert('ranking',['organization_id'=>21,'tournament_id'=>800,'player_id'=>10,'rtype'=>'f','position'=>1,'rank'=>'123.456','games'=>1]);
        $r=(new ClubPublishedRankingReader($this->db))->read(21,'2026-01-02');
        self::assertSame(800,$r['snapshot']['tournamentId']);self::assertEquals('123.456',$r['values'][10]);self::assertArrayNotHasKey(11,$r['values']);
        $this->db->delete('ranking',['tournament_id'=>800]);
        $this->db->insert('text_resource',['organization_id'=>21,'resource_type'=>9006,'data'=>json_encode(['tournamentDbId'=>800,'rankingRows'=>[['player_id'=>11,'rank'=>'120.001','games'=>0]]])]);
        $r=(new ClubPublishedRankingReader($this->db))->read(21,'2026-01-02');self::assertSame('9006',$r['snapshot']['sourceType']);self::assertSame('120.001',$r['values'][11]);self::assertArrayNotHasKey(10,$r['values']);
        self::assertNull((new ClubPublishedRankingReader($this->db))->read(21,'2000-01-01')['snapshot']);
    }
    public function testOfficialScalpsAreNotReconstructedFromRoundedHh():void
    {
        $this->seedRankingHistory();$html=file_get_contents(__DIR__.'/../Fixtures/pfs_tournament_html/minimal.html');$html=str_replace('350      150       50','350      151       50',$html);
        $parsed=(new \App\Service\PfsTournamentSourceValidator())->validate($html);self::assertSame(151,$parsed->standings[0]->scalps);self::assertSame(150,$parsed->players[0]->games[0]->scalp);
        $event=new \App\PfsTournamentImport\CalendarTournament(123,'Test Tournament','Warszawa',new \DateTimeImmutable('2026-01-01'),new \DateTimeImmutable('2026-01-01'));$n=new \App\Service\PfsNameNormalizer();$s=new \App\Service\TournamentRoundImportService($this->db,$n,new \App\Service\PlayerCatalogService($this->db,$n),new \App\Service\OldMethodCurrentRanking\OldMethodCurrentRankingServicePostgres($this->db));$result=$s->import((new \App\Service\PfsTournamentPayloadFactory())->create($event,$parsed));
        $client=new \App\Service\PfsTournamentWebsiteClient(static fn($url)=>$html);$builder=new \App\Service\Kmp\KmpPfsManifestBuilder($this->db,$client,new \App\Service\PfsTournamentCalendarParser(),new \App\Service\PfsTournamentArchive(sys_get_temp_dir().'/gp-exact-source',$client));
        $source=new \App\PfsTournamentImport\PfsTournamentSource($event,'unused',hash('sha256',$html),$parsed);$values=array_column($builder->performance(21,$result->tournamentId,$source),null,'playerId');self::assertSame('151',$values[10]['scalps']);self::assertSame(1,$values[10]['games']);
    }
    public function testQualificationUsesSevenBestAcrossTwoSeasonsAndIndependentInclusiveGamePeriod():void
    {
        $this->seedRankingHistory();$seasons=[];foreach([2024,2025,2026] as $year){$seasons[$year]=(int)$this->db->fetchOne('INSERT INTO club_gp_season(organization_id,start_year) VALUES(21,?) RETURNING id',[$year]);}
        foreach([2025,2026] as $year){for($i=1;$i<=9;$i++){$tid=$year*100+$i;$this->db->insert('tournament',['id'=>$tid,'organization_id'=>21,'dt'=>$year*10000+900+$i,'fullname'=>'GP '.$tid,'gp_season_id'=>$seasons[$year]]);$this->db->insert('tournament_result',['organization_id'=>21,'tournament_id'=>$tid,'player_id'=>10,'place'=>1,'games'=>0]);if(($year===2025&&$i===1)||($year===2026&&in_array($i,[8,9],true))){$this->db->insert('tournament_result',['organization_id'=>21,'tournament_id'=>$tid,'player_id'=>11,'place'=>1,'games'=>0]);}}}
        $this->db->insert('tournament',['id'=>1000,'organization_id'=>21,'dt'=>20250831,'fullname'=>'Before','gp_season_id'=>$seasons[2024]]);$this->db->insert('tournament_result',['organization_id'=>21,'tournament_id'=>1000,'player_id'=>11,'place'=>1,'games'=>0]);
        foreach([20261123,20261124,20261125] as $date){$this->db->insert('tournament',['id'=>$date,'organization_id'=>21,'dt'=>$date,'fullname'=>'Club '.$date]);foreach([[10,11,400,300],[11,10,300,400]] as [$a,$b,$x,$y]){$this->db->insert('tournament_game',['organization_id'=>21,'tournament_id'=>$date,'player1_id'=>$a,'player2_id'=>$b,'round_no'=>1,'result1'=>$x,'result2'=>$y]);}}
        $this->db->insert('tournament_game',['organization_id'=>21,'tournament_id'=>20261124,'player1_id'=>10,'player2_id'=>11,'round_no'=>2,'result1'=>400,'result2'=>0]);$this->db->insert('tournament_game',['organization_id'=>21,'tournament_id'=>20261124,'player1_id'=>10,'player2_id'=>null,'round_no'=>3,'result1'=>350,'result2'=>0]);
        $q=['id'=>1,'organizationId'=>21,'gpFrom'=>'2025-09-01','gpTo'=>'2026-09-08','clubGamesFrom'=>'2026-11-24','clubGamesTo'=>'2026-11-24'];$rows=array_column((new \App\Repository\KmpCandidateReadRepository($this->db))->read($q),null,'playerId');self::assertSame(112,$rows[10]['gpPoints']);self::assertSame(32,$rows[11]['gpPoints']);self::assertSame(1,$rows[10]['clubGames']);self::assertSame(1,$rows[11]['clubGames']);self::assertSame(9,(int)$this->db->fetchOne('SELECT COUNT(*) FROM tournament WHERE gp_season_id=?',[$seasons[2025]]));
    }
}
