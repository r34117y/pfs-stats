<?php

declare(strict_types=1);
namespace App\Service\ClubGp;
use Brick\Math\BigRational;
final readonly class GpTieBreaker
{
    /** Split whole tied groups, never use a non-transitive pairwise head-to-head comparator. */
    public function groups(array $rows,array $games,int $level=0): array
    {
        if(count($rows)<2){return [$rows];}
        $criteria=['win_ratio','head_to_head','tournament_wins','small_points_average'];
        if($level>=count($criteria)){foreach($rows as &$r){$r['tieBreakCriterion']='unresolved';}return [$rows];}
        $values=[];$ids=array_fill_keys(array_column($rows,'playerId'),true);
        foreach($rows as $i=>&$r){
            $s=$r['statistics'];
            $v=match($level){0=>$s['playedGames'] ? BigRational::of($s['wins'])->dividedBy($s['playedGames']):null,2=>BigRational::of($s['tournamentWins']),3=>$s['playedGames'] ? BigRational::of($s['smallPointsSum'])->dividedBy($s['playedGames']):null,default=>BigRational::of(0)};
            if($level===1){$balance=0;foreach($games as $g){if((int)$g['player1_id']===$r['playerId'] && isset($ids[(int)$g['player2_id']])){$balance+=((int)$g['result1']<=>(int)$g['result2']);}}$r['statistics']['directBalance']=$balance;$v=BigRational::of($balance);}
            if($v===null){unset($r);return $this->groups($rows,$games,$level+1);}
            $values[$i]=$v;
        }unset($r);
        $keys=array_keys($rows);usort($keys,fn(int $a,int $b)=>$values[$b]->compareTo($values[$a]));
        $buckets=[];$previous=null;
        foreach($keys as $i){$v=$values[$i];if($previous===null || !$v->isEqualTo($previous)){$buckets[]=[];}$buckets[array_key_last($buckets)][]=$rows[$i];$previous=$v;}
        $out=[];foreach($buckets as $bucket){if(count($bucket)===1){$bucket[0]['tieBreakCriterion']=$criteria[$level];$out[]=$bucket;}else{array_push($out,...$this->groups($bucket,$games,$level+1));}}return $out;
    }
}
