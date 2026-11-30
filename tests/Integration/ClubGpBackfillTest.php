<?php

declare(strict_types=1);
namespace App\Tests\Integration;
use App\Tests\Support\ClubGpDatabaseTestCase;
use App\Service\ClubGp\GpHistoryBackfillService;
final class ClubGpBackfillTest extends ClubGpDatabaseTestCase
{
    public function testVerifiedDryRunAtomicClassificationAndNoOp():void
    {
        $this->seedGp(false);$file=__DIR__.'/../Fixtures/club_gp/selection-2026-27.json';$s=new GpHistoryBackfillService($this->db);
        $games=$this->db->fetchOne('SELECT COUNT(*) FROM tournament_game');self::assertFalse($s->apply(21,$file,true)['changed']);self::assertSame(0,(int)$this->db->fetchOne('SELECT COUNT(*) FROM club_gp_season'));
        self::assertTrue($s->apply(21,$file)['changed']);self::assertFalse($s->apply(21,$file)['changed']);self::assertSame(2,(int)$this->db->fetchOne('SELECT COUNT(*) FROM tournament WHERE gp_season_id IS NOT NULL'));self::assertSame($games,$this->db->fetchOne('SELECT COUNT(*) FROM tournament_game'));self::assertSame(2,(int)$this->db->fetchOne('SELECT COUNT(*) FROM text_resource WHERE resource_type=9010'));
    }
    public function testSelectiveBackfillAcrossTwoSeasonsAndHashMismatchRollsBackEverything():void
    {
        $this->seedGp(false);$this->importer()->import($this->parsedClub('12052026_Blubry538_GP9_Bylekąd'),21);
        $file=__DIR__.'/../Fixtures/club_gp/selection-two-seasons.json';$s=new GpHistoryBackfillService($this->db);
        self::assertTrue($s->apply(21,$file)['changed']);self::assertSame(2,(int)$this->db->fetchOne('SELECT COUNT(*) FROM club_gp_season'));self::assertSame(2,(int)$this->db->fetchOne('SELECT COUNT(*) FROM tournament WHERE gp_season_id IS NULL'));
        $data=json_decode(file_get_contents($file),true,flags:JSON_THROW_ON_ERROR);foreach($data['tournaments'] as &$t){foreach(['hhFile','standingsFile'] as $key){$t[$key]=dirname($file).'/'.$t[$key];}}unset($t);$data['tournaments'][1]['hhSha256']=str_repeat('0',64);$bad=tempnam(sys_get_temp_dir(),'gp-selection');file_put_contents($bad,json_encode($data));
        $before=$this->db->fetchOne('SELECT COUNT(*) FROM text_resource');try{$s->apply(21,$bad);self::fail();}catch(\RuntimeException $e){self::assertStringContainsString('hash mismatch',$e->getMessage());}finally{unlink($bad);}self::assertSame($before,$this->db->fetchOne('SELECT COUNT(*) FROM text_resource'));
    }
}
