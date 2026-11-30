<?php

declare(strict_types=1);
namespace App\Tests\Support;
use App\Service\{ClubTournamentResultsParser,ClubTournamentResultsFileDecoder,ClubTournamentMetadataResolver,ClubTournamentResultsImportService,ClubTournamentStandingsBuilder,ClubTournamentExistingTournamentFinder,PfsNameNormalizer,PlayerCatalogService};
abstract class ClubGpDatabaseTestCase extends \App\Tests\Integration\PfsImportDatabaseTestCase
{
    protected function importer(): ClubTournamentResultsImportService
    {
        $n=new PfsNameNormalizer();
        return new ClubTournamentResultsImportService($this->db,$n,new ClubTournamentStandingsBuilder(),new ClubTournamentExistingTournamentFinder($this->db),new PlayerCatalogService($this->db,$n));
    }
    protected function parsedClub(string $directory): \App\ClubTournamentImport\ParsedClubTournamentResults
    {
        $path=dirname(__DIR__).'/Fixtures/club_gp/'.$directory.'/'.$directory;
        $d=new ClubTournamentResultsFileDecoder();
        $r=(new ClubTournamentResultsParser())->parse($d->decode(file_get_contents($path.'HH.txt')),$d->decode(file_get_contents($path.'.txt')));
        return (new ClubTournamentMetadataResolver())->apply($r,$directory);
    }
    protected function seedGp(bool $gp=true): void
    {
        $this->db->update('organization',['code'=>'BLUBRY','name'=>'Blubry'],['id'=>21]);
        $this->db->insert('player',['id'=>400,'name_show'=>'Bartosz Bartczak','name_alph'=>'Bartczak Bartosz','slug'=>'bartosz-bartczak']);
        $this->db->insert('player_organization',['player_id'=>400,'organization_id'=>21]);
        foreach (['22092026_Blubry557_GP1_Dolente','20102026_Blubry561_GP2_Flogopit','24112026_Blubry566_GP3_Halacha'] as $dir) {$this->importer()->import($this->parsedClub($dir),21,$gp);}
    }
}
