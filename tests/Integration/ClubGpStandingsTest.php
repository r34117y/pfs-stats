<?php

declare(strict_types=1);
namespace App\Tests\Integration;
use App\Tests\Support\ClubGpDatabaseTestCase;
use App\Service\ClubGp\GpStandingsCalculator;
final class ClubGpStandingsTest extends ClubGpDatabaseTestCase
{
    public function testEveryPlayerMatchesWorkbookAndIndependentCorrectedPlaces(): void
    {
        $this->seedGp();
        $t=$this->db->fetchAllAssociative('SELECT id,dt::text AS date,fullname AS name FROM tournament ORDER BY dt,id');
        $r=$this->db->fetchAllAssociative('SELECT r.player_id AS "playerId",p.name_show AS name,p.slug,r.tournament_id AS "tournamentId",r.place FROM tournament_result r JOIN player p ON p.id=r.player_id');
        $g=$this->db->fetchAllAssociative('SELECT * FROM tournament_game');
        $rows=(new GpStandingsCalculator())->calculate($t,$r,$g);$byName=array_column($rows,null,'name');
        $expected=json_decode(file_get_contents(__DIR__.'/../Fixtures/club_gp/expected-2627.json'),true,flags:JSON_THROW_ON_ERROR);
        self::assertCount(23,$rows);
        foreach($expected as $e){$a=$byName[$e['name']];self::assertSame($e['total'],$a['totalPoints'],$e['name']);self::assertSame($e['points'],array_column($a['results'],'points'));self::assertSame($e['place'],$a['place'],$e['name']);foreach(['wins','losses','draws'] as $k){self::assertSame($e[$k],$a['statistics'][$k],$e['name'].$k);}self::assertEqualsWithDelta((float)$e['average'],(float)$a['statistics']['smallPointsAverage']['display'],0.006);}
        self::assertSame(200,array_sum(array_column(array_column($rows,'statistics'),'playedGames')));
    }
}
