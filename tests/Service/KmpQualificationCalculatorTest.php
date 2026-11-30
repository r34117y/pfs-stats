<?php

declare(strict_types=1);
namespace App\Tests\Service;
use App\Service\Kmp\KmpQualificationCalculator;
use PHPUnit\Framework\TestCase;
final class KmpQualificationCalculatorTest extends TestCase
{
    public function testExactScoresEligibilityAndUnresolvedBoundary():void
    {
        $base=['gpPoints'=>0,'clubRank'=>'100','pfsScalps'=>'100','pfsGames'=>1,'pfsComplete'=>true,'clubGames'=>24,'unavailable'=>false];
        $rows=[];for($i=1;$i<=4;$i++){$rows[]=['playerId'=>$i,'name'=>'P'.$i]+$base;}
        $r=(new KmpQualificationCalculator())->calculate(['minClubGames'=>24,'teamSizes'=>[2,1]],$rows);
        self::assertCount(1,$r['unresolvedGroups']);self::assertSame([],$r['teams'][0]['playerIds']);self::assertTrue($r['hasUnresolvedSlots']);
        $rows[0]['clubRank']='100.001';$rows[1]['unavailable']=true;$rows[2]['clubGames']=23;
        $r=(new KmpQualificationCalculator())->calculate(['minClubGames'=>24,'teamSizes'=>[1]],$rows);
        self::assertSame([1],$r['teams'][0]['playerIds']);self::assertSame(4,$r['reserves'][0]['playerId']);self::assertSame('200.00',$r['rows'][0]['total']['display']);
        self::assertContains('unavailable',array_column($r['rows'],null,'playerId')[2]['exclusionCodes']);
    }
    public function testNoPfsGamesRequiresCompleteCoverageAndMissingClubRankNeverBecomes100():void
    {
        $a=['playerId'=>1,'name'=>'A','gpPoints'=>2,'clubRank'=>'150','pfsScalps'=>'0','pfsGames'=>0,'pfsComplete'=>true,'clubGames'=>0,'unavailable'=>false];
        $r=(new KmpQualificationCalculator())->calculate(['minClubGames'=>0,'teamSizes'=>[1]],[$a]);self::assertSame('254.00',$r['rows'][0]['total']['display']);
        $a['pfsComplete']=false;$r=(new KmpQualificationCalculator())->calculate(['minClubGames'=>0,'teamSizes'=>[1]],[$a]);self::assertNull($r['rows'][0]['total']);self::assertFalse($r['completeness']['rosterComplete']);
        $a['pfsComplete']=true;$a['clubRank']=null;$r=(new KmpQualificationCalculator())->calculate(['minClubGames'=>0,'teamSizes'=>[1]],[$a]);self::assertNull($r['rows'][0]['clubRank']);
    }
    public function testIndependentExactOracleAndVariableTeams():void
    {
        $a=['playerId'=>1,'name'=>'A','gpPoints'=>34,'clubRank'=>'159.12','pfsScalps'=>'22505','pfsGames'=>146,'pfsComplete'=>true,'clubGames'=>24,'unavailable'=>false];
        $b=array_replace($a,['playerId'=>2,'name'=>'B','gpPoints'=>25,'clubRank'=>'160.01','pfsScalps'=>'17657','pfsGames'=>115,'clubGames'=>25]);
        $c=array_replace($a,['playerId'=>3,'name'=>'C','gpPoints'=>100,'clubRank'=>'100','clubGames'=>23]);
        $r=(new KmpQualificationCalculator())->calculate(['minClubGames'=>24,'teamSizes'=>[1,1]],[$b,$c,$a]);$rows=array_column($r['rows'],null,'playerId');
        // Independently: 2*34 + 15912/100 + 22505/146 = 1391613/3650.
        self::assertSame('1391613',$rows[1]['total']['numerator']);self::assertSame('3650',$rows[1]['total']['denominator']);self::assertSame([1],$r['teams'][0]['playerIds']);self::assertSame([2],$r['teams'][1]['playerIds']);self::assertFalse($rows[3]['eligible']);
        $a['unavailable']=true;$a['clubRank']=null;$r=(new KmpQualificationCalculator())->calculate(['minClubGames'=>24,'teamSizes'=>[3,4]],[$a,$b]);self::assertSame([2],$r['teams'][0]['playerIds']);self::assertSame(2,$r['teams'][0]['vacantSlots']);self::assertSame(4,$r['teams'][1]['vacantSlots']);
    }
    public function testEqualCandidatesWithinOneTeamAreAssignedTogether():void
    {
        $base=['gpPoints'=>0,'clubRank'=>'100','pfsScalps'=>'100','pfsGames'=>1,'pfsComplete'=>true,'clubGames'=>24,'unavailable'=>false];$rows=[];for($i=1;$i<=4;$i++){$rows[]=['playerId'=>$i,'name'=>'P'.$i]+$base;}
        $r=(new KmpQualificationCalculator())->calculate(['minClubGames'=>24,'teamSizes'=>[5]],$rows);self::assertSame([1,2,3,4],$r['teams'][0]['playerIds']);self::assertSame(1,$r['teams'][0]['vacantSlots']);self::assertFalse($r['completeness']['rosterComplete']);self::assertFalse($r['hasUnresolvedSlots']);self::assertSame([1,1,1,1],array_column($r['rows'],'place'));
        $rows[0]['clubRank']='101';$r=(new KmpQualificationCalculator())->calculate(['minClubGames'=>24,'teamSizes'=>[1]],$rows);self::assertSame([1],$r['teams'][0]['playerIds']);self::assertCount(3,$r['reserves']);self::assertFalse($r['hasUnresolvedSlots']);
    }
}
