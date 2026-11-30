<?php

declare(strict_types=1);
namespace App\Tests\Support;
use App\Entity\{User,Player};
use App\State\Processor\ImportClubTournamentResultsProcessor;
use App\Service\{ClubTournamentResultsFileDecoder,ClubTournamentResultsParser,DatasetVersionService,UserOrganizationAdminChecker};
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\{Request,RequestStack,File\UploadedFile};
abstract class ClubGpHttpDatabaseTestCase extends ClubGpDatabaseTestCase
{
    protected function importHttp(string $dir,DatasetVersionService $version):\Symfony\Component\HttpFoundation\Response
    {
        if(!$this->db->fetchOne('SELECT 1 FROM player WHERE id=9000')){$this->db->insert('player',['id'=>9000,'name_show'=>'HTTP Admin']);$this->db->insert('player_organization',['organization_id'=>21,'player_id'=>9000,'is_admin'=>true]);}
        $p=new Player();(new \ReflectionProperty(Player::class,'id'))->setValue($p,9000);$user=(new User())->setPlayer($p);$security=$this->createStub(Security::class);$security->method('getUser')->willReturn($user);
        $path=dirname(__DIR__).'/Fixtures/club_gp/'.$dir.'/'.$dir;$requests=new RequestStack();$requests->push(Request::create('/api/user/tournament-results/import-club-results','POST',['organizationId'=>21,'sourceDirectory'=>$dir,'isGp'=>'true'],files:['results'=>new UploadedFile($path.'HH.txt','resultsHH.txt',test:true),'standings'=>new UploadedFile($path.'.txt','results.txt',test:true)]));
        $processor=new ImportClubTournamentResultsProcessor($security,$requests,new UserOrganizationAdminChecker($this->db),new ClubTournamentResultsFileDecoder(),new ClubTournamentResultsParser(),$this->importer(),$version);
        return $processor->process(null,new \ApiPlatform\Metadata\Post());
    }
}
