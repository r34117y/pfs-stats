<?php

declare(strict_types=1);
namespace App\Tests\Service;
use App\Service\ClubGp\GpStandingsCalculator;
use PHPUnit\Framework\TestCase;
final class ClubGpStandingsCalculatorTest extends TestCase
{
    public function testScaleAndSevenBestResults(): void
    {
        $c=new GpStandingsCalculator();
        self::assertSame([16,12,9,7,6,5,4,3,2,1,0],array_map($c->points(...),range(1,11)));
        $events=[];$results=[];
        for($i=1;$i<=9;$i++){$events[]=['id'=>$i,'date'=>'2026-'.str_pad((string)$i,2,'0',STR_PAD_LEFT).'-01','name'=>'GP'.$i];$results[]=['playerId'=>1,'name'=>'A','slug'=>'a','tournamentId'=>$i,'place'=>$i];}
        $r=$c->calculate($events,$results,[]);
        self::assertSame(59,$r[0]['totalPoints']);
        self::assertCount(2,array_filter($r[0]['results'],fn($a)=>$a['discarded']));
        self::assertNull($r[0]['statistics']['winRatio']);
        self::assertSame($r,$c->calculate(array_reverse($events),array_reverse($results),[]));
        $eight=$c->calculate(array_slice($events,0,8),array_slice($results,0,8),[]);self::assertSame(59,$eight[0]['totalPoints']);self::assertCount(1,array_filter($eight[0]['results'],fn($v)=>$v['discarded']));
        $games=[['tournament_id'=>8,'player1_id'=>1,'player2_id'=>2,'result1'=>450,'result2'=>300],['tournament_id'=>9,'player1_id'=>1,'player2_id'=>2,'result1'=>300,'result2'=>450]];$all=$c->calculate($events,$results,$games);self::assertSame(2,$all[0]['statistics']['playedGames']);self::assertSame(['numerator'=>'1','denominator'=>'2','display'=>'0.50'],$all[0]['statistics']['winRatio']);
    }
    public function testUnresolvedSportingTieUsesSharedPlacesAndSkipsOccupiedPositions():void
    {
        $events=[['id'=>1,'date'=>'2026-09-01'],['id'=>2,'date'=>'2026-10-01']];$standings=[];foreach([[1,1,1],[1,2,3],[1,3,6],[1,4,10],[2,2,10],[2,3,6]] as [$t,$p,$place]){$standings[]=['playerId'=>$p,'name'=>'P'.$p,'tournamentId'=>$t,'place'=>$place];}
        $rows=(new GpStandingsCalculator())->calculate($events,$standings,[]);self::assertSame([1,2,2,4],array_column($rows,'place'));self::assertSame('unresolved',$rows[1]['tieBreakCriterion']);self::assertSame($rows[1]['tieGroupId'],$rows[2]['tieGroupId']);
    }
}
