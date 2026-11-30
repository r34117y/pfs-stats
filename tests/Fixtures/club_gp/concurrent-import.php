<?php
require dirname(__DIR__,3).'/vendor/autoload.php';
$url=getenv('PFS_IMPORT_TEST_DATABASE_URL');if(!str_ends_with((string)parse_url($url,PHP_URL_PATH),'_test')){exit(2);}
error_reporting(E_ALL & ~E_DEPRECATED);
$db=Doctrine\DBAL\DriverManager::getConnection(['url'=>$url]);$db->executeStatement("SET lock_timeout='3s'");
$n=new App\Service\PfsNameNormalizer();$d=new App\Service\ClubTournamentResultsFileDecoder();$name=getenv('GP_SOURCE')?:'24112026_Blubry566_GP3_Halacha';$p=__DIR__.'/'.$name.'/'.$name;
$r=(new App\Service\ClubTournamentResultsParser())->parse($d->decode(file_get_contents($p.'HH.txt')),$d->decode(file_get_contents($p.'.txt')));$r=(new App\Service\ClubTournamentMetadataResolver())->apply($r,$name);
$s=new App\Service\ClubTournamentResultsImportService($db,$n,new App\Service\ClubTournamentStandingsBuilder(),new App\Service\ClubTournamentExistingTournamentFinder($db),new App\Service\PlayerCatalogService($db,$n));
try{$s->import($r,21,true);echo 'success';}catch(Symfony\Component\HttpKernel\Exception\ConflictHttpException){echo 'conflict';}
