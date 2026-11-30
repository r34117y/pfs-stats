<?php

declare(strict_types=1);
namespace App\Service\ClubGp;
use App\ClubGp\ExactValue;
use App\Service\PfsTournamentSourceValidator;
final readonly class GpStandingsCalculator
{
    public function points(int $place): int { return [1=>16,12,9,7,6,5,4,3,2,1][$place]??0; }
    public function calculate(array $tournaments,array $standings,array $games): array
    {
        usort($tournaments,static fn($a,$b)=>[$a['date'],$a['id']]<=>[$b['date'],$b['id']]);
        $events=array_column($tournaments,null,'id');$rows=[];
        foreach($standings as $s){$id=(int)$s['playerId'];$tid=(int)$s['tournamentId'];if(!isset($events[$tid])){continue;}
            $rows[$id]??=['playerId'=>$id,'name'=>$s['name'],'slug'=>$s['slug']??null,'totalPoints'=>0,'results'=>[],'statistics'=>['wins'=>0,'losses'=>0,'draws'=>0,'playedGames'=>0,'smallPointsSum'=>0,'tournamentWins'=>0,'directBalance'=>null],'tieBreakCriterion'=>null,'tieGroupId'=>null];
            $rows[$id]['results'][$tid]=['tournamentId'=>$tid,'place'=>(int)$s['place'],'points'=>$this->points((int)$s['place']),'status'=>'played','counted'=>false,'discarded'=>false];
            $rows[$id]['statistics']['tournamentWins']+=(int)$s['place']===1 ? 1:0;
        }
        $played=[];
        foreach($games as $g){$id=(int)$g['player1_id'];if(!isset($rows[$id]) || !isset($events[(int)$g['tournament_id']]) || !$g['player2_id'] || $g['result1']===null || $g['result2']===null || PfsTournamentSourceValidator::isForfeit((int)$g['result1'],(int)$g['result2'])){continue;}
            $played[]=$g;$stat=&$rows[$id]['statistics'];$stat['playedGames']++;$stat['smallPointsSum']+=(int)$g['result1'];$stat[(int)$g['result1']>(int)$g['result2']?'wins':((int)$g['result1']<(int)$g['result2']?'losses':'draws')]++;unset($stat);
        }
        foreach($rows as &$row){$best=array_values($row['results']);usort($best,fn($a,$b)=>($b['points']<=>$a['points']) ?: ([$events[$a['tournamentId']]['date'],$a['tournamentId']]<=>[$events[$b['tournamentId']]['date'],$b['tournamentId']]));
            $selected=array_fill_keys(array_column(array_slice($best,0,7),'tournamentId'),true);
            foreach($tournaments as $event){$tid=$event['id'];$row['results'][$tid]??=['tournamentId'=>$tid,'place'=>null,'points'=>0,'status'=>'absent','counted'=>false,'discarded'=>false];$v=&$row['results'][$tid];$v['counted']=isset($selected[$tid]);$v['discarded']=$v['status']==='played'&&!$v['counted'];if($v['counted']){$row['totalPoints']+=$v['points'];}unset($v);}
            $row['results']=array_map(fn($e)=>$row['results'][$e['id']],$tournaments);$stat=&$row['statistics'];$stat['winRatio']=$stat['playedGames']?ExactValue::fraction((string)$stat['wins'],$stat['playedGames'])->jsonSerialize():null;$stat['smallPointsAverage']=$stat['playedGames']?ExactValue::fraction((string)$stat['smallPointsSum'],$stat['playedGames'])->jsonSerialize():null;unset($stat);
        }unset($row);
        $buckets=[];foreach($rows as $r){$buckets[$r['totalPoints']][]=$r;}krsort($buckets,SORT_NUMERIC);$out=[];$position=1;
        foreach($buckets as $bucket){foreach((new GpTieBreaker())->groups($bucket,$played) as $group){usort($group,fn($a,$b)=>[$a['name'],$a['playerId']]<=>[$b['name'],$b['playerId']]);foreach($group as $row){$row['place']=$position;$row['tieGroupId']=count($group)>1?'gp-'.$position:null;$out[]=$row;}$position+=count($group);}}
        return $out;
    }
}
