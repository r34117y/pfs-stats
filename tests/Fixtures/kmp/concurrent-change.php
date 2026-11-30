<?php
require dirname(__DIR__,3).'/vendor/autoload.php';error_reporting(E_ALL&~E_DEPRECATED);
$url=getenv('PFS_IMPORT_TEST_DATABASE_URL');if(!str_ends_with((string)parse_url($url,PHP_URL_PATH),'_test'))exit(2);
$db=Doctrine\DBAL\DriverManager::getConnection(['url'=>$url]);$db->executeStatement("SET lock_timeout='3s'");$repo=new App\Repository\KmpQualificationRepository($db);$s=new App\Service\Kmp\KmpConfigurationService($db,$repo);$id=(int)getenv('QUALIFICATION_ID');
try{if(getenv('CHANGE_MODE')==='availability'){$s->availability(21,$id,50,true,1,null);}else{$q=$repo->get(21,$id);$q=array_intersect_key($q,array_flip(['name','gpFrom','gpTo','pfsFrom','pfsTo','clubGamesFrom','clubGamesTo','minClubGames','teamSizes']));$q['minClubGames']=25;$q['expectedRevision']=1;$s->save(21,$id,$q,null);}echo 'success';}catch(Symfony\Component\HttpKernel\Exception\ConflictHttpException){echo 'conflict';}
