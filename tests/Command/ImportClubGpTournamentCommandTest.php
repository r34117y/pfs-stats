<?php

declare(strict_types=1);
namespace App\Tests\Command;
use App\Tests\Support\ClubGpDatabaseTestCase;
use App\Command\ImportClubTournamentResultsCommand;
use App\Service\{ClubTournamentResultsFileDecoder,ClubTournamentResultsParser};
use Symfony\Component\Console\Tester\CommandTester;
final class ImportClubGpTournamentCommandTest extends ClubGpDatabaseTestCase
{
    public function testExplicitOptionDefaultFalseAndDuplicateExit():void
    {
        $command=new CommandTester(new ImportClubTournamentResultsCommand(new ClubTournamentResultsFileDecoder(),new ClubTournamentResultsParser(),$this->importer()));
        $root=__DIR__.'/../Fixtures/club_gp/';$a='22092026_Blubry557_GP1_Dolente';$b='20102026_Blubry561_GP2_Flogopit';
        self::assertSame(0,$command->execute(['path'=>$root.$a.'/'.$a.'HH.txt','organization-id'=>21]));self::assertStringContainsString('GP: false',$command->getDisplay());
        self::assertSame(0,$command->execute(['path'=>$root.$b.'/'.$b.'HH.txt','organization-id'=>21,'--gp'=>true,'--standings'=>$root.$b.'/'.$b.'.txt']));self::assertStringContainsString('GP: 2026-2027',$command->getDisplay());
        self::assertSame(1,$command->execute(['path'=>$root.$b.'/'.$b.'HH.txt','organization-id'=>21,'--gp'=>true]));self::assertSame(2,(int)$this->db->fetchOne('SELECT COUNT(*) FROM tournament'));
        self::assertSame(2,$command->execute(['path'=>'/not-here','organization-id'=>21]));
    }
    public function testCacheFailureAfterCommitStillReturnsSuccessWithRepairInstruction():void
    {
        $pool=$this->createStub(\Psr\Cache\CacheItemPoolInterface::class);$pool->method('getItem')->willThrowException(new \RuntimeException('Redis down'));$version=new \App\Service\DatasetVersionService($pool);
        $command=new CommandTester(new ImportClubTournamentResultsCommand(new ClubTournamentResultsFileDecoder(),new ClubTournamentResultsParser(),$this->importer(),$version));$dir='24112026_Blubry566_GP3_Halacha';self::assertSame(0,$command->execute(['path'=>__DIR__.'/../Fixtures/club_gp/'.$dir.'/'.$dir.'HH.txt','organization-id'=>21,'--gp'=>true]));self::assertStringContainsString('cachePublicationPending=true',$command->getDisplay());self::assertStringContainsString('app:cache:refresh-after-import',$command->getDisplay());self::assertSame(1,(int)$this->db->fetchOne('SELECT COUNT(*) FROM tournament'));
    }
}
