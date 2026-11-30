<?php

declare(strict_types=1);
namespace App\Tests\Integration;
use App\Tests\Support\ClubGpHttpDatabaseTestCase;
use App\Repository\ClubGpReadRepository;
use App\Service\{DatasetVersionService,ClubTournamentResultsFileDecoder,ClubTournamentResultsParser};
use App\Service\ClubGp\GpStandingsCalculator;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Console\Tester\CommandTester;
final class ClubGpHttpCliParityTest extends ClubGpHttpDatabaseTestCase
{
    public function testAllPlayersResultsStatisticsAndPositionsMatch():void
    {
        $this->db->insert('organization',['id'=>22,'code'=>'COPY','name'=>'Independent CLI copy']);
        foreach([21,22] as $org){foreach(['22092026_Blubry557_GP1_Dolente','20102026_Blubry561_GP2_Flogopit'] as $dir){$this->importer()->import($this->parsedClub($dir),$org,true);}}
        $version=new DatasetVersionService(new ArrayAdapter());$dir='24112026_Blubry566_GP3_Halacha';self::assertSame(200,$this->importHttp($dir,$version)->getStatusCode());$cmd=new CommandTester(new \App\Command\ImportClubTournamentResultsCommand(new ClubTournamentResultsFileDecoder(),new ClubTournamentResultsParser(),$this->importer(),$version));self::assertSame(0,$cmd->execute(['path'=>__DIR__.'/../Fixtures/club_gp/'.$dir.'/'.$dir.'HH.txt','organization-id'=>22,'--gp'=>true]));
        $repo=new ClubGpReadRepository($this->db,new GpStandingsCalculator());$http=$repo->standings(21,'2026-2027');$cli=$repo->standings(22,'2026-2027');$normalize=static function(array $rows):array{foreach($rows as &$row){foreach($row['results'] as &$result){unset($result['tournamentId']);}unset($result);}unset($row);return $rows;};self::assertCount(23,$http['rows']);self::assertSame($normalize($http['rows']),$normalize($cli['rows']));
    }
}
