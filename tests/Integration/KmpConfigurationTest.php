<?php

declare(strict_types=1);
namespace App\Tests\Integration;
use App\Repository\KmpQualificationRepository;
use App\Service\Kmp\KmpConfigurationService;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
final class KmpConfigurationTest extends PfsImportDatabaseTestCase
{
    public function testRevisionAuditNoOpAndAvailabilityAreAtomic():void
    {
        $s=new KmpConfigurationService($this->db,new KmpQualificationRepository($this->db));
        $v=['name'=>'KMP test','gpFrom'=>'2025-01-01','gpTo'=>'2026-11-30','pfsFrom'=>'2025-01-01','pfsTo'=>'2025-12-31','clubGamesFrom'=>'2026-01-01','clubGamesTo'=>'2026-11-30','minClubGames'=>24,'teamSizes'=>[5,5]];
        $a=$s->save(21,null,$v,null);self::assertSame(1,$a['revision']);self::assertSame(1,(int)$this->db->fetchOne('SELECT COUNT(*) FROM kmp_qualification_audit'));
        $v['expectedRevision']=1;self::assertFalse($s->save(21,$a['qualificationId'],$v,null)['changed']);
        $this->db->insert('player',['id'=>50,'name_show'=>'Candidate']);$this->db->insert('player_organization',['player_id'=>50,'organization_id'=>21]);
        $b=$s->availability(21,$a['qualificationId'],50,true,1,null);self::assertSame(2,$b['revision']);self::assertFalse($s->availability(21,$a['qualificationId'],50,true,2,null)['changed']);
        try{$s->save(21,$a['qualificationId'],$v,null);self::fail();}catch(ConflictHttpException){}
        self::assertSame(2,(int)$this->db->fetchOne('SELECT COUNT(*) FROM kmp_qualification_audit'));
    }
    public function testConcurrentConfigurationAndAvailabilityShareOneRevisionLock():void
    {
        $s=new KmpConfigurationService($this->db,new KmpQualificationRepository($this->db));$v=['name'=>'Concurrent','gpFrom'=>'2025-01-01','gpTo'=>'2026-11-30','pfsFrom'=>'2025-01-01','pfsTo'=>'2025-12-31','clubGamesFrom'=>'2026-01-01','clubGamesTo'=>'2026-11-30','minClubGames'=>24,'teamSizes'=>[5,5]];$q=$s->save(21,null,$v,null);
        $this->db->insert('player',['id'=>50,'name_show'=>'Candidate']);$this->db->insert('player_organization',['player_id'=>50,'organization_id'=>21]);$processes=[];
        foreach(['configuration','availability'] as $mode){$pipes=[];$p=proc_open([PHP_BINARY,__DIR__.'/../Fixtures/kmp/concurrent-change.php'],[1=>['pipe','w'],2=>['pipe','w']],$pipes,null,['PFS_IMPORT_TEST_DATABASE_URL'=>getenv('PFS_IMPORT_TEST_DATABASE_URL'),'QUALIFICATION_ID'=>(string)$q['qualificationId'],'CHANGE_MODE'=>$mode,'XDEBUG_MODE'=>'off']);self::assertIsResource($p);$processes[]=[$p,$pipes];}
        $results=[];foreach($processes as [$p,$pipes]){$results[]=trim(stream_get_contents($pipes[1]));$error=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);self::assertSame(0,proc_close($p),$error);}sort($results);self::assertSame(['conflict','success'],$results);self::assertSame(2,(int)$this->db->fetchOne('SELECT revision FROM kmp_qualification'));self::assertSame(2,(int)$this->db->fetchOne('SELECT COUNT(*) FROM kmp_qualification_audit'));
    }
    public function testAuditFailureRollsBackConfigurationInsteadOfLeavingAnUnauditedEdition():void
    {
        $this->db->setNestTransactionsWithSavepoints(true);$this->db->beginTransaction();try{
            $this->db->executeStatement("CREATE FUNCTION pg_temp.gp_fail_audit() RETURNS trigger LANGUAGE plpgsql AS 'BEGIN RAISE EXCEPTION ''forced audit failure''; END'");$this->db->executeStatement('CREATE TRIGGER gp_force_audit_failure BEFORE INSERT ON kmp_qualification_audit FOR EACH ROW EXECUTE FUNCTION pg_temp.gp_fail_audit()');
            $before=$this->db->fetchOne('SELECT COUNT(*) FROM kmp_qualification');$s=new KmpConfigurationService($this->db,new KmpQualificationRepository($this->db));
            try{$s->save(21,null,['name'=>'Audit rollback proof','gpFrom'=>'2025-01-01','gpTo'=>'2026-01-01','pfsFrom'=>'2025-01-01','pfsTo'=>'2025-12-31','clubGamesFrom'=>'2025-01-01','clubGamesTo'=>'2026-01-01','minClubGames'=>24,'teamSizes'=>[5,5]],null);self::fail('Audit failure should abort the transaction');}catch(\Doctrine\DBAL\Exception $e){self::assertStringContainsString('forced audit failure',$e->getMessage());}
            self::assertSame($before,$this->db->fetchOne('SELECT COUNT(*) FROM kmp_qualification'));self::assertSame(0,(int)$this->db->fetchOne('SELECT COUNT(*) FROM kmp_qualification_audit'));
        }finally{$this->db->rollBack();}
    }
}
