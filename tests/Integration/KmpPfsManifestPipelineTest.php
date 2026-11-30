<?php

declare(strict_types=1);
namespace App\Tests\Integration;
use App\Service\Kmp\{KmpPfsManifestBuilder,PfsCoverageVerifier,PfsPeriodPerformanceReader};
use App\Service\{PfsTournamentWebsiteClient,PfsTournamentArchive,PfsTournamentCalendarParser};
final class KmpPfsManifestPipelineTest extends PfsImportDatabaseTestCase
{
    public function testOnlineOfflineProofAndOmittedEventAreCheckedAgainstOriginalCalendar():void
    {
        $this->seedRankingHistory();$this->importFixture();
        $q=['id'=>1,'pfsFrom'=>'2026-01-01','pfsTo'=>'2026-01-02'];$dir=sys_get_temp_dir().'/gp-proof-'.bin2hex(random_bytes(5));mkdir($dir);
        $calendar='<html><title>Kalendarz</title><script>turnieje[123] = \'<i>Test Tournament</i><b>1 stycznia, Warszawa</b>\';</script><tr><td><a href="turniej.php?id=123">rankingowy</a></td></tr></html>';
        $client=new PfsTournamentWebsiteClient(static fn($url)=>str_contains($url,'turniej.php')?file_get_contents(__DIR__.'/../Fixtures/pfs_tournament_html/minimal.html'):(str_contains($url,'rok=2026')?$calendar:'<html><title>Kalendarz</title></html>'));
        $archive=new PfsTournamentArchive($dir.'/archive',$client);$builder=new KmpPfsManifestBuilder($this->db,$client,new PfsTournamentCalendarParser(),$archive);$verifier=new PfsCoverageVerifier($this->db,$builder);
        $m=$builder->build($q,$dir.'/proof.json');self::assertSame('complete',$m['status'],json_encode($m['issues']));self::assertCount(1,$m['expectedEvents']);
        $offline=$builder->build($q,$dir.'/offline.json',true,$dir.'/proof.sources');self::assertSame($m['expectedEvents'][0]['performance'],$offline['expectedEvents'][0]['performance']);
        self::assertFalse($verifier->store($m,$q,true)['changed']);self::assertSame(0,(int)$this->db->fetchOne('SELECT COUNT(*) FROM pfs_source_coverage'));
        self::assertTrue($verifier->store($m,$q)['changed']);self::assertFalse($verifier->store($m,$q)['changed']);$r=(new PfsPeriodPerformanceReader($this->db,$verifier))->read($q);self::assertTrue($r['complete']);self::assertSame(['scalps'=>'150','games'=>1],$r['values'][10]);
        $wrong=$m;$wrong['expectedEvents'][0]['performance'][0]['playerId']=999;try{$verifier->store($wrong,$q);self::fail();}catch(\RuntimeException $e){self::assertStringContainsString('identity',$e->getMessage());}
        $m['expectedEvents']=[];$m['fingerprint']=[];try{$verifier->store($m,$q);self::fail();}catch(\RuntimeException $e){self::assertStringContainsString('omits',$e->getMessage());}
        $this->db->executeStatement('UPDATE tournament_game SET result1=result1+1 WHERE tournament_id=(SELECT id FROM tournament WHERE urlid=123)');self::assertFalse((new PfsPeriodPerformanceReader($this->db,$verifier))->read($q)['complete']);
    }
    public function testVerifiedEmptyPeriodAndFuturePeriodCannotBeCertified():void
    {
        $q=['id'=>1,'pfsFrom'=>'2024-01-01','pfsTo'=>'2024-12-31'];$dir=sys_get_temp_dir().'/gp-empty-'.bin2hex(random_bytes(5));mkdir($dir);
        $client=new PfsTournamentWebsiteClient(static fn($url)=>'<html><title>Kalendarz</title></html>');$builder=new KmpPfsManifestBuilder($this->db,$client,new PfsTournamentCalendarParser(),new PfsTournamentArchive($dir.'/archive',$client));$verifier=new PfsCoverageVerifier($this->db,$builder);
        $m=$builder->build($q,$dir.'/empty.json');self::assertSame('complete',$m['status']);self::assertTrue($verifier->store($m,$q)['changed']);$r=(new PfsPeriodPerformanceReader($this->db,$verifier))->read($q);self::assertTrue($r['complete']);self::assertSame([],$r['values']);
        file_put_contents($m['catalogSources'][0]['path'],'changed');self::assertFalse((new PfsPeriodPerformanceReader($this->db,$verifier))->read($q)['complete']);
        $q=['id'=>1,'pfsFrom'=>'2099-01-01','pfsTo'=>'2099-12-31'];$m=$builder->build($q,$dir.'/future.json');self::assertSame('incomplete',$m['status']);$this->expectException(\RuntimeException::class);$verifier->store($m,$q);
    }
}
