<?php

declare(strict_types=1);
namespace App\Service\Kmp;
use Doctrine\DBAL\Connection;
use App\Service\{PfsTournamentSourceValidator,PfsTournamentCalendarParser};
use App\PfsTournamentImport\{CalendarTournament,PfsTournamentSource};
use App\Service\PfsImportVerification\HistoryManifestVerifier;
final readonly class PfsCoverageVerifier
{
    public function __construct(private Connection $connection,private KmpPfsManifestBuilder $builder){}
    public function validate(array $m,array $q):void
    {
        $org=(int)$this->connection->fetchOne("SELECT id FROM organization WHERE code='PFS' ORDER BY id LIMIT 1");
        if(($m['formatVersion']??null)!==1||($m['from']??null)!==$q['pfsFrom']||($m['to']??null)!==$q['pfsTo']||($m['organizationId']??null)!==$org||!$org||($m['status']??null)!=='complete'||!empty($m['issues'])||$q['pfsTo']>=gmdate('Y-m-d')||($m['verifiedThroughDate']??'')<$q['pfsTo']){throw new \RuntimeException('PFS coverage is incomplete or does not match the qualification period.');}
        $sources=$m['catalogSources']??[];$years=array_column($sources,'year');sort($years);if($years!==$this->builder->years($q)){throw new \RuntimeException('Missing or duplicate source calendar year.');}
        foreach($sources as $s){if(($s['url']??'')!=='https://www.pfs.org.pl/kalendarz.php?rok='.$s['year']||!is_file($s['path']??'')||!hash_equals($s['sha256']??'',hash_file('sha256',$s['path']))){throw new \RuntimeException('Calendar source provenance/hash mismatch.');}}
        $catalogue=$this->builder->catalogue($q,$sources);$expected=array_map(fn($e)=>$e['event']->urlId,$catalogue);$events=$m['expectedEvents']??[];$provided=array_column($events,'pfsId');sort($expected);sort($provided);if($expected!==$provided){throw new \RuntimeException('Manifest omits or duplicates an official calendar event.');}
        $byId=[];foreach($catalogue as $entry){$byId[$entry['event']->urlId]=$entry;}
        $ids=[];foreach($events as $e){$entry=$byId[$e['pfsId']];$event=$entry['event'];
            if(($e['sourceFrom']??null)!==$event->startDate->format('Y-m-d')||($e['sourceTo']??null)!==$event->endDate->format('Y-m-d')){throw new \RuntimeException('Event dates disagree with official catalogue.');}
            if($entry['excludedReason']!==null){if(($e['excludedReason']??null)!==$entry['excludedReason']){throw new \RuntimeException('Unverified exclusion.');}continue;}
            $t=$this->connection->fetchAllAssociative('SELECT id,dt FROM tournament WHERE organization_id=? AND urlid=?',[$org,$e['pfsId']]);if(count($t)!==1||(int)$t[0]['id']!==($e['tournamentId']??null)){throw new \RuntimeException('PFS import identity mismatch.');}$date=\DateTimeImmutable::createFromFormat('!Ymd',(string)$t[0]['dt'])->format('Y-m-d');
            if($date!==($e['canonicalDate']??null)||$date<$event->startDate->format('Y-m-d')||$date>$event->endDate->format('Y-m-d')){throw new \RuntimeException('Unverified canonical event date.');}
            $out=$date<$q['pfsFrom']||$date>$q['pfsTo'];if($out){if(($e['excludedReason']??null)!=='canonical_date_outside_period'){throw new \RuntimeException('Wrong period exclusion.');}continue;}if(($e['excludedReason']??null)!==null){throw new \RuntimeException('Ranking event may not be arbitrarily excluded.');}
            if(!is_file($e['sourcePath']??'')||!hash_equals($e['sourceSha256']??'',hash_file('sha256',$e['sourcePath']))){throw new \RuntimeException('Result source hash mismatch.');}
            $html=file_get_contents($e['sourcePath']);$source=new PfsTournamentSource($event,$e['sourcePath'],$e['sourceSha256'],(new PfsTournamentSourceValidator())->validate($html));
            if($this->builder->performance($org,(int)$e['tournamentId'],$source)!=($e['performance']??null)){throw new \RuntimeException('Exact performance or identity does not match verified source.');}$ids[]=(int)$e['tournamentId'];
        }
        $actual=$this->connection->fetchFirstColumn('SELECT id FROM tournament WHERE organization_id=? AND dt BETWEEN ? AND ? ORDER BY id',[$org,(int)str_replace('-','',$q['pfsFrom']),(int)str_replace('-','',$q['pfsTo'])]);sort($ids);$actual=array_map('intval',$actual);if($ids!==$actual){throw new \RuntimeException('Imported period contains events not covered by catalogue proof.');}
        $fingerprint=$ids?(new HistoryManifestVerifier($this->connection))->baselineFingerprint($org,99991231,2147483647,$ids):[];if($fingerprint!=($m['fingerprint']??null)){throw new \RuntimeException('Verified PFS history changed.');}
    }
    /** Recheck a certificate already validated at write time, using batched DB fingerprints. */
    public function validateCertificate(array $m,array $q,string $hash):void
    {
        if(!hash_equals($hash,\App\KmpQualification\PfsCoverageManifest::hash($m)) || ($m['formatVersion']??null)!==1 || ($m['status']??null)!=='complete' || $m['from']!==$q['pfsFrom'] || $m['to']!==$q['pfsTo'] || $q['pfsTo']>=gmdate('Y-m-d')){throw new \RuntimeException('Coverage certificate is invalid.');}
        $files=$m['catalogSources'];$ids=[];foreach($m['expectedEvents'] as $event){if($event['excludedReason']===null){$files[]=['path'=>$event['sourcePath'],'sha256'=>$event['sourceSha256']];$ids[]=$event['tournamentId'];}}
        foreach($files as $source){if(!is_file($source['path']) || !hash_equals($source['sha256'],hash_file('sha256',$source['path']))){throw new \RuntimeException('Certified source changed.');}}
        $actual=array_map('intval',$this->connection->fetchFirstColumn('SELECT id FROM tournament WHERE organization_id=? AND dt BETWEEN ? AND ? ORDER BY id',[$m['organizationId'],(int)str_replace('-','',$m['from']),(int)str_replace('-','',$m['to'])]));sort($ids);if($ids!==$actual){throw new \RuntimeException('Certified tournament set changed.');}
        $fingerprint=$ids?(new HistoryManifestVerifier($this->connection))->baselineFingerprint($m['organizationId'],99991231,2147483647,$ids):[];
        if($fingerprint!=$m['fingerprint']){throw new \RuntimeException('Certified database history changed.');}
    }
    public function store(array $m,array $q,bool $dryRun=false):array
    {
        return $this->connection->transactional(function()use($m,$q,$dryRun){$this->connection->executeStatement('SELECT pg_advisory_xact_lock(73673,?)',[$m['organizationId']??0]);$this->validate($m,$q);$hash=\App\KmpQualification\PfsCoverageManifest::hash($m);$old=$this->connection->fetchOne('SELECT manifest_sha256 FROM pfs_source_coverage WHERE organization_id=? AND date_from=? AND date_to=?',[$m['organizationId'],$m['from'],$m['to']]);$changed=!$dryRun&&$old!==$hash;
            if($changed){$this->connection->executeStatement('INSERT INTO pfs_source_coverage(organization_id,date_from,date_to,verified_at,verified_through_date,manifest_sha256,manifest,verifier_version) VALUES(?,?,?,CURRENT_TIMESTAMP,?,?,?::jsonb,1) ON CONFLICT(organization_id,date_from,date_to) DO UPDATE SET verified_at=CURRENT_TIMESTAMP,verified_through_date=EXCLUDED.verified_through_date,manifest_sha256=EXCLUDED.manifest_sha256,manifest=EXCLUDED.manifest',[$m['organizationId'],$m['from'],$m['to'],$m['verifiedThroughDate'],$hash,json_encode($m,JSON_THROW_ON_ERROR)]);}
            return ['changed'=>$changed,'dryRun'=>$dryRun,'status'=>'complete','manifestSha256'=>$hash];});
    }
}
