<?php

declare(strict_types=1);
namespace App\Tests\Integration;
use App\Entity\{User,Player};
use App\Service\{UserOrganizationAdminChecker,Kmp\KmpAdminRequestGuard};
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\{Request,RequestStack};
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
final class KmpAdminSecurityTest extends PfsImportDatabaseTestCase
{
    public function testAnonymousMemberForeignClubAndCsrfMatrix():void
    {
        $this->db->insert('organization',['id'=>22,'code'=>'OTHER','name'=>'Other']);$this->db->insert('player',['id'=>50,'name_show'=>'Admin']);$this->db->insert('player_organization',['player_id'=>50,'organization_id'=>21,'is_admin'=>true]);
        $p=new Player();(new \ReflectionProperty(Player::class,'id'))->setValue($p,50);$u=(new User())->setPlayer($p);
        foreach([[null,21,false,401],[$u,22,true,403],[$u,21,false,403],[$u,21,true,200]] as [$user,$org,$valid,$status]){
            $security=$this->createStub(Security::class);$security->method('getUser')->willReturn($user);$csrf=$this->createStub(CsrfTokenManagerInterface::class);$csrf->method('isTokenValid')->willReturn($valid);$requests=new RequestStack();$requests->push(Request::create('/api/user/clubs/'.$org.'/kmp','POST',server:['HTTP_X_CSRF_TOKEN'=>$valid?'valid':'invalid']));
            $guard=new KmpAdminRequestGuard($security,new UserOrganizationAdminChecker($this->db),$requests,$csrf);
            try{self::assertSame($u,$guard->user($org,true));self::assertSame(200,$status);}catch(HttpExceptionInterface $e){self::assertSame($status,$e->getStatusCode());}
        }
        $this->db->executeStatement('UPDATE player_organization SET is_admin=false WHERE player_id=50 AND organization_id=21');
        $this->expectException(\Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException::class);(new UserOrganizationAdminChecker($this->db))->assertOrganizationAdmin($u,21);
    }
}
