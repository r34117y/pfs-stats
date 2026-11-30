<?php

declare(strict_types=1);
namespace App\Tests\Integration;
use App\Tests\Support\ClubGpDatabaseTestCase;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
final class ClubGpImportTransactionTest extends ClubGpDatabaseTestCase
{
    public function testDefaultFalseAndExplicitGpArePersistedAndDuplicateIsAtomic(): void
    {
        $a=$this->importer()->import($this->parsedClub('22092026_Blubry557_GP1_Dolente'),21);
        self::assertFalse($a->isGp);
        self::assertNull($this->db->fetchOne('SELECT gp_season_id FROM tournament WHERE id=?',[$a->tournamentId]));
        $b=$this->importer()->import($this->parsedClub('20102026_Blubry561_GP2_Flogopit'),21,true);
        self::assertTrue($b->isGp);self::assertSame('2026-2027',$b->gpSeason);
        $before=$this->db->fetchOne('SELECT COUNT(*) FROM tournament_game');
        try {$this->importer()->import($this->parsedClub('20102026_Blubry561_GP2_Flogopit'),21,true);self::fail();}catch(ConflictHttpException){}
        self::assertSame($before,$this->db->fetchOne('SELECT COUNT(*) FROM tournament_game'));
        self::assertSame(1,(int)$this->db->fetchOne('SELECT COUNT(*) FROM club_gp_season'));
    }
    public function testLimitRollbackLeavesNoNewPeopleOrTournament(): void
    {
        $this->db->executeStatement('INSERT INTO club_gp_season(organization_id,start_year) VALUES(21,2026)');
        $id=$this->db->fetchOne('SELECT id FROM club_gp_season');
        for($i=1;$i<=9;$i++){$this->db->insert('tournament',['organization_id'=>21,'dt'=>20260900+$i,'fullname'=>'Seed'.$i,'gp_season_id'=>$id]);}
        try{$this->importer()->import($this->parsedClub('24112026_Blubry566_GP3_Halacha'),21,true);self::fail();}catch(ConflictHttpException){}
        self::assertSame(9,(int)$this->db->fetchOne('SELECT COUNT(*) FROM tournament'));
        self::assertSame(0,(int)$this->db->fetchOne('SELECT COUNT(*) FROM player'));
    }
    public function testTwoConnectionsProduceOneSuccessAndOneConflict():void
    {
        $processes=[];
        for($i=0;$i<2;$i++){
            $pipes=[];$p=proc_open([PHP_BINARY,__DIR__.'/../Fixtures/club_gp/concurrent-import.php'],[1=>['pipe','w'],2=>['pipe','w']],$pipes,null,['PFS_IMPORT_TEST_DATABASE_URL'=>getenv('PFS_IMPORT_TEST_DATABASE_URL'),'XDEBUG_MODE'=>'off']);self::assertIsResource($p);$processes[]=[$p,$pipes];
        }
        $results=[];foreach($processes as [$p,$pipes]){$results[]=trim(stream_get_contents($pipes[1]));$error=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);self::assertSame(0,proc_close($p),$error);}sort($results);self::assertSame(['conflict','success'],$results);
        self::assertSame(1,(int)$this->db->fetchOne('SELECT COUNT(*) FROM tournament'));self::assertSame(1,(int)$this->db->fetchOne('SELECT COUNT(*) FROM club_gp_season'));
    }
    public function testTwoDifferentGpCompetingForNinthSlot():void
    {
        $this->db->executeStatement('INSERT INTO club_gp_season(organization_id,start_year) VALUES(21,2026)');$id=$this->db->fetchOne('SELECT id FROM club_gp_season');for($i=1;$i<=8;$i++){$this->db->insert('tournament',['organization_id'=>21,'dt'=>20260900+$i,'fullname'=>'Seed'.$i,'gp_season_id'=>$id]);}$processes=[];
        foreach(['20102026_Blubry561_GP2_Flogopit','24112026_Blubry566_GP3_Halacha'] as $source){$pipes=[];$p=proc_open([PHP_BINARY,__DIR__.'/../Fixtures/club_gp/concurrent-import.php'],[1=>['pipe','w'],2=>['pipe','w']],$pipes,null,['PFS_IMPORT_TEST_DATABASE_URL'=>getenv('PFS_IMPORT_TEST_DATABASE_URL'),'GP_SOURCE'=>$source,'XDEBUG_MODE'=>'off']);self::assertIsResource($p);$processes[]=[$p,$pipes];}
        $results=[];foreach($processes as [$p,$pipes]){$results[]=trim(stream_get_contents($pipes[1]));$error=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);self::assertSame(0,proc_close($p),$error);}sort($results);self::assertSame(['conflict','success'],$results);self::assertSame(9,(int)$this->db->fetchOne('SELECT COUNT(*) FROM tournament'));self::assertSame(1,(int)$this->db->fetchOne('SELECT COUNT(*) FROM club_gp_season'));
    }
}
