<?php

declare(strict_types=1);
namespace App\Service\Kmp;
use Doctrine\DBAL\Connection;
use Brick\Math\BigRational;
final readonly class PfsPeriodPerformanceReader
{
    public function __construct(private Connection $connection,private PfsCoverageVerifier $verifier){}
    public function read(array $q):array
    {
        $proof=$this->connection->fetchAssociative("SELECT c.* FROM pfs_source_coverage c JOIN organization o ON o.id=c.organization_id WHERE o.code='PFS' AND c.date_from=? AND c.date_to=? ORDER BY c.id DESC LIMIT 1",[$q['pfsFrom'],$q['pfsTo']]);
        if(!$proof){return ['complete'=>false,'coverage'=>['status'=>'incomplete','from'=>$q['pfsFrom'],'to'=>$q['pfsTo'],'verifiedThroughDate'=>null,'manifestSha256'=>null],'values'=>[]];}
        $m=json_decode($proof['manifest'],true,flags:JSON_THROW_ON_ERROR);try{$this->verifier->validateCertificate($m,$q,$proof['manifest_sha256']);}catch(\Throwable){return ['complete'=>false,'coverage'=>['status'=>'incomplete','from'=>$q['pfsFrom'],'to'=>$q['pfsTo'],'verifiedThroughDate'=>$proof['verified_through_date'],'manifestSha256'=>$proof['manifest_sha256']],'values'=>[]];}
        $values=[];foreach($m['expectedEvents'] as $e){if($e['excludedReason']!==null){continue;}foreach($e['performance'] as $p){$id=$p['playerId'];$v=$values[$id]??['scalps'=>'0','games'=>0];$v['scalps']=(string)BigRational::of($v['scalps'])->plus($p['scalps']);$v['games']+=$p['games'];$values[$id]=$v;}}
        return ['complete'=>true,'coverage'=>['status'=>'complete','from'=>$q['pfsFrom'],'to'=>$q['pfsTo'],'verifiedThroughDate'=>$proof['verified_through_date'],'manifestSha256'=>$proof['manifest_sha256']],'values'=>$values];
    }
}
