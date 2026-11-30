<?php

declare(strict_types=1);
namespace App\Service\Kmp;
use Brick\Math\BigRational;
final readonly class KmpTeamAllocator
{
    public function allocate(array $rows,array $sizes):array
    {
        $teams=[];foreach($sizes as $i=>$size){$teams[]=['number'=>$i+1,'capacity'=>$size,'playerIds'=>[],'vacantSlots'=>$size,'unresolvedSlots'=>0];}
        $eligible=array_values(array_filter($rows,fn($r)=>$r['eligible']));$groups=[];
        foreach($eligible as $r){$key=$r['total']['numerator'].'/'.$r['total']['denominator'];$groups[$key][]=$r;}
        $position=0;$reserves=[];$unresolved=[];$capacity=array_sum($sizes);
        foreach($groups as $group){$slots=[];$teamIds=[];foreach(range($position,$position+count($group)-1) as $index){$offset=0;$team=null;foreach($sizes as $i=>$size){if($index<$offset+$size){$team=$i;$slots[]=['teamNumber'=>$i+1,'slot'=>$index-$offset+1];break;}$offset+=$size;}$teamIds[$team===null?'reserve':(string)$team]=true;}
            if(count($teamIds)===1){$key=array_key_first($teamIds);if($key==='reserve'){foreach($group as $r){$reserves[]=['playerId'=>$r['playerId'],'place'=>$position+1];}}else{$i=(int)$key;foreach($group as $r){$teams[$i]['playerIds'][]=$r['playerId'];$teams[$i]['vacantSlots']--;}}}
            else{$unresolved[]=['id'=>'kmp-'.($position+1),'playerIds'=>array_column($group,'playerId'),'affectedSlots'=>$slots,'crossesReserveBoundary'=>isset($teamIds['reserve'])];foreach($slots as $slot){$i=$slot['teamNumber']-1;$teams[$i]['unresolvedSlots']++;$teams[$i]['vacantSlots']--;}}
            $position+=count($group);
        }
        return ['teams'=>$teams,'reserves'=>$reserves,'unresolvedGroups'=>$unresolved,'hasUnresolvedSlots'=>$unresolved!==[]];
    }
}
