<?php

declare(strict_types=1);
namespace App\Service\Kmp;
use App\ClubGp\ExactValue;
use Brick\Math\BigRational;
final readonly class KmpQualificationCalculator
{
    public function calculate(array $config,array $candidates):array
    {
        $rows=[];$issues=[];$unknownEligible=false;
        foreach($candidates as $c){$missing=[];$excluded=[];$club=$c['clubRank']!==null?ExactValue::decimal($c['clubRank']):null;$pfs=null;
            if($club===null){$missing[]='missing_club_ranking';}
            if(!$c['pfsComplete']){$missing[]='incomplete_pfs_history';}elseif($c['pfsGames']===0){$pfs=ExactValue::decimal('100');}elseif($c['pfsScalps']!==null && $c['pfsGames']>0){$pfs=ExactValue::fraction($c['pfsScalps'],$c['pfsGames']);}else{$missing[]='missing_pfs_scalps';}
            $total=$club&&$pfs?ExactValue::of($club->number()->plus($pfs->number())->plus(2*$c['gpPoints'])):null;
            if($c['clubGames']<$config['minClubGames']){$excluded[]='below_minimum';}if($c['unavailable']){$excluded[]='unavailable';}
            if($missing){$issues[]=['playerId'=>$c['playerId'],'codes'=>$missing];if(!$excluded){$unknownEligible=true;}}
            $rows[]=array_merge($c,['clubRank'=>$club?->jsonSerialize(),'pfsRank'=>$pfs?->jsonSerialize(),'total'=>$total?->jsonSerialize(),'place'=>null,'eligible'=>!$excluded&&!$missing,'exclusionCodes'=>$excluded,'incompleteCodes'=>$missing]);
        }
        usort($rows,static function($a,$b){if($a['total']===null||$b['total']===null){return ($a['total']===null)<=>($b['total']===null) ?: [$a['name'],$a['playerId']]<=>[$b['name'],$b['playerId']];}return BigRational::of($b['total']['numerator'].'/'.$b['total']['denominator'])->compareTo($a['total']['numerator'].'/'.$a['total']['denominator']) ?: [$a['name'],$a['playerId']]<=>[$b['name'],$b['playerId']];});
        $previous=null;$place=0;foreach($rows as $i=>&$row){if($row['total']!==null){$key=$row['total']['numerator'].'/'.$row['total']['denominator'];if($key!==$previous){$place=$i+1;}$row['place']=$place;$previous=$key;}}unset($row);
        $allocation=(new KmpTeamAllocator())->allocate($unknownEligible?[]:$rows,$config['teamSizes']);
        return (new \App\KmpQualification\QualificationResult($rows,$allocation,['status'=>$issues?'incomplete':'complete','rosterComplete'=>!$unknownEligible&&!$allocation['hasUnresolvedSlots']&&array_sum(array_column($allocation['teams'],'vacantSlots'))===0,'issues'=>$issues]))->jsonSerialize();
    }
}
