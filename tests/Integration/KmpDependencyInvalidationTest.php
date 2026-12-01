<?php

declare(strict_types=1);
namespace App\Tests\Integration;
use App\Tests\Support\ClubGpDatabaseTestCase;
use App\Repository\{KmpQualificationRepository,KmpCandidateReadRepository};
use App\Service\Kmp\{KmpConfigurationService,KmpQualificationReadService,ClubPublishedRankingReader,KmpPfsManifestBuilder,PfsCoverageVerifier,PfsPeriodPerformanceReader,KmpQualificationCalculator};
use App\Service\{DatasetCache,DatasetVersionService,PfsTournamentWebsiteClient,PfsTournamentCalendarParser,PfsTournamentArchive,ClubTournamentResultsFileDecoder,ClubTournamentResultsParser};
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Console\Tester\CommandTester;
final class KmpDependencyInvalidationTest extends ClubGpDatabaseTestCase
{
    public function testOrdinaryCliImportAndHistoricalGpBackfillRefreshPrimedQualification():void
    {
        foreach(['22092026_Blubry557_GP1_Dolente','20102026_Blubry561_GP2_Flogopit'] as $dir){$this->importer()->import($this->parsedClub($dir),21);}
        $repo=new KmpQualificationRepository($this->db);$service=new KmpConfigurationService($this->db,$repo);$q=$service->save(21,null,['name'=>'Dependency','gpFrom'=>'2026-09-01','gpTo'=>'2026-11-30','pfsFrom'=>'2025-01-01','pfsTo'=>'2025-12-31','clubGamesFrom'=>'2026-09-01','clubGamesTo'=>'2026-11-30','minClubGames'=>0,'teamSizes'=>[5]],null);
        $client=new PfsTournamentWebsiteClient(static fn($url)=>throw new \LogicException('Public reads must never fetch network sources.'));$builder=new KmpPfsManifestBuilder($this->db,$client,new PfsTournamentCalendarParser(),new PfsTournamentArchive(sys_get_temp_dir().'/gp-dependency',$client));
        $reader=new KmpQualificationReadService($this->db,$repo,new KmpCandidateReadRepository($this->db),new ClubPublishedRankingReader($this->db),new PfsPeriodPerformanceReader($this->db,new PfsCoverageVerifier($this->db,$builder)),new KmpQualificationCalculator());
        $pool=new ArrayAdapter();$version=new DatasetVersionService($pool);$cache=new DatasetCache($pool,$version);$get=fn()=>$cache->get('qualification',fn()=>$reader->read(21,$q['qualificationId']));
        $before=$get();self::assertSame(0,array_sum(array_column($before['rows'],'gpPoints')));$games=array_sum(array_column($before['rows'],'clubGames'));
        $dir='24112026_Blubry566_GP3_Halacha';$cmd=new CommandTester(new \App\Command\ImportClubTournamentResultsCommand(new ClubTournamentResultsFileDecoder(),new ClubTournamentResultsParser(),$this->importer(),$version));self::assertSame(0,$cmd->execute(['path'=>__DIR__.'/../Fixtures/club_gp/'.$dir.'/'.$dir.'HH.txt','organization-id'=>21]));
        $after=$get();self::assertGreaterThan($games,array_sum(array_column($after['rows'],'clubGames')));self::assertSame(0,array_sum(array_column($after['rows'],'gpPoints')));
        $cmd=new CommandTester(new \App\Command\BackfillClubGpCommand(new \App\Service\ClubGp\GpHistoryBackfillService($this->db),$version,dirname(__DIR__,2)));self::assertSame(0,$cmd->execute(['organization-id'=>21]));$gp=$get();self::assertSame(130,array_sum(array_column($gp['rows'],'gpPoints')));self::assertSame('incomplete',$gp['completeness']['status']);
        $last=$version->getVersion();self::assertSame(0,$cmd->execute(['organization-id'=>21]));self::assertSame($last,$version->getVersion());
    }
    public function testCalculatedRankingBackfillRefreshesCachedClubComponent():void
    {
        $this->db->update('organization',['code'=>'BLUBRY'],['id'=>21]);$this->db->insert('player',['id'=>10,'name_show'=>'Main Player','name_alph'=>'Player Main']);$this->db->insert('player_organization',['player_id'=>10,'organization_id'=>21]);$this->db->insert('tournament',['id'=>100,'organization_id'=>21,'dt'=>20260102,'fullname'=>'Published source']);
        $pool=new ArrayAdapter();$version=new DatasetVersionService($pool);$cache=new DatasetCache($pool,$version);$reader=new ClubPublishedRankingReader($this->db);$get=fn()=>$cache->get('club-component',fn()=>$reader->read(21,'2026-01-02'));self::assertNull($get()['snapshot']);
        $this->db->insert('player',['id'=>11,'name_show'=>'Opponent','name_alph'=>'Opponent']);
        $this->db->insert('tournament_result',['organization_id'=>21,'tournament_id'=>100,'player_id'=>10,'place'=>1,'trank'=>120,'games'=>10]);
        for($i=1;$i<=10;$i++){$this->db->insert('tournament_game',['organization_id'=>21,'tournament_id'=>100,'player1_id'=>10,'player2_id'=>11,'round_no'=>$i,'result1'=>350,'result2'=>300,'ranko'=>70]);}
        $calculator=new \App\Service\ClubTournamentRankingCalculator($this->db);$command=new CommandTester(new \App\Command\ImportClubRankingsCommand($this->db,$calculator,$version));self::assertSame(0,$command->execute(['organization-id'=>21,'--from'=>'2026-01-02','--to'=>'2026-01-02']),$command->getDisplay());self::assertEquals('120',$get()['values'][10]);$last=$version->getVersion();self::assertSame(0,$command->execute(['organization-id'=>21,'--from'=>'2026-01-02','--to'=>'2026-01-02']));self::assertSame($last,$version->getVersion());
    }
    public function testPfsHttpCallbackInvalidatesCachedCoverageImmediatelyAfterCommit():void
    {
        $this->seedRankingHistory();$this->importFixture();$dir=sys_get_temp_dir().'/gp-pfs-callback-'.bin2hex(random_bytes(5));mkdir($dir);$q=['id'=>1,'pfsFrom'=>'2026-01-01','pfsTo'=>'2026-01-02'];
        $calendar='<html><title>Kalendarz</title><script>turnieje[123] = \'<i>Test Tournament</i><b>1 stycznia, Warszawa</b>\';</script><tr><td><a href="turniej.php?id=123">rankingowy</a></td></tr></html>';
        $client=new PfsTournamentWebsiteClient(static fn($url)=>str_contains($url,'turniej.php')?file_get_contents(__DIR__.'/../Fixtures/pfs_tournament_html/minimal.html'):(str_contains($url,'rok=2026')?$calendar:'<html><title>Kalendarz</title></html>'));$builder=new KmpPfsManifestBuilder($this->db,$client,new PfsTournamentCalendarParser(),new PfsTournamentArchive($dir.'/archive',$client));$verifier=new PfsCoverageVerifier($this->db,$builder);$verifier->store($builder->build($q,$dir.'/proof.json'),$q);
        $pool=new ArrayAdapter();$version=new DatasetVersionService($pool);$cache=new DatasetCache($pool,$version);$reader=new PfsPeriodPerformanceReader($this->db,$verifier);$get=fn()=>$cache->get('pfs-component',fn()=>$reader->read($q));self::assertTrue($get()['complete']);
        $event=new \App\PfsTournamentImport\CalendarTournament(124,'Test Tournament','Warszawa',new \DateTimeImmutable('2026-01-02'),new \DateTimeImmutable('2026-01-02'));$parsed=(new \App\Service\PfsTournamentResultsParser())->parse(file_get_contents(__DIR__.'/../Fixtures/pfs_tournament_html/minimal.html'));$payload=(new \App\Service\PfsTournamentPayloadFactory())->create($event,$parsed);$json=get_object_vars($payload);$json['token']='fixture-token';$stack=new \Symfony\Component\HttpFoundation\RequestStack();$stack->push(\Symfony\Component\HttpFoundation\Request::create('/api/tournament','POST',content:json_encode($json)));
        $n=new \App\Service\PfsNameNormalizer();$import=new \App\Service\TournamentRoundImportService($this->db,$n,new \App\Service\PlayerCatalogService($this->db,$n),new \App\Service\OldMethodCurrentRanking\OldMethodCurrentRankingServicePostgres($this->db));$logger=new \Psr\Log\NullLogger();$processor=new \App\State\Processor\TournamentRoundProcessor(new \App\Service\TournamentRoundTokenAuthorizer(['fixture-token']),$import,new \App\Service\RefreshCacheAfterImportLauncher($dir,$logger),$stack,$logger,$dir.'/payload.log',$version);$response=$processor->process(null,new \ApiPlatform\Metadata\Post());self::assertStringContainsString('Imported tournament',$response->message);self::assertFalse($get()['complete']);self::assertSame(2,(int)$this->db->fetchOne('SELECT COUNT(*) FROM tournament WHERE urlid IN(123,124)'));
    }
}
