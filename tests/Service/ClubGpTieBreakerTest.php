<?php

declare(strict_types=1);
namespace App\Tests\Service;
use App\Service\ClubGp\GpTieBreaker;
use PHPUnit\Framework\TestCase;
final class ClubGpTieBreakerTest extends TestCase
{
    private function row(int $id,int $wins=1,int $played=2,int $tournamentWins=0,int $points=600):array
    {
        return ['playerId'=>$id,'statistics'=>['wins'=>$wins,'playedGames'=>$played,'tournamentWins'=>$tournamentWins,'smallPointsSum'=>$points]];
    }
    private function game(int $a,int $b):array{return ['player1_id'=>$a,'player2_id'=>$b,'result1'=>400,'result2'=>300];}
    public function testAllFourCriteriaAndMissingStatistics():void
    {
        $t=new GpTieBreaker();
        foreach([
            [[$this->row(1,2),$this->row(2)],[],'win_ratio'],
            [[$this->row(1),$this->row(2)],[$this->game(1,2)],'head_to_head'],
            [[$this->row(1,1,2,1),$this->row(2)],[],'tournament_wins'],
            [[$this->row(1,1,2,0,601),$this->row(2)],[],'small_points_average'],
            [[$this->row(1,0,0,1),$this->row(2)],[],'tournament_wins'],
        ] as [$rows,$games,$criterion]){
            $groups=$t->groups(array_reverse($rows),$games);
            self::assertSame(1,$groups[0][0]['playerId']);self::assertSame($criterion,$groups[0][0]['tieBreakCriterion']);
        }
    }
    public function testThreeWayCycleDoesNotCreateNonTransitiveOrderingAndSubgroupsContinue():void
    {
        $rows=[$this->row(1),$this->row(2),$this->row(3)];$games=[$this->game(1,2),$this->game(2,3),$this->game(3,1)];
        $g=(new GpTieBreaker())->groups($rows,$games);self::assertCount(1,$g);self::assertCount(3,$g[0]);self::assertSame('unresolved',$g[0][0]['tieBreakCriterion']);
        $rows[2]=$this->row(3,1,2,1);$g=(new GpTieBreaker())->groups($rows,$games);self::assertSame(3,$g[0][0]['playerId']);self::assertCount(2,$g[1]);
    }
}
