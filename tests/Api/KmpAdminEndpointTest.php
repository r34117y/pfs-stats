<?php

declare(strict_types=1);
namespace App\Tests\Api;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Http\Authenticator\Token\PostAuthenticationToken;
final class KmpAdminEndpointTest extends ApiEndpointTestCase
{
    public function testConfigurationContractCsrfValidationOwnershipAndRevision():void
    {
        $kernel=self::createApiClient();$db=self::getContainer()->get('doctrine.dbal.default_connection');self::assertStringEndsWith('_test',$db->getDatabase());$admin=self::devData()->findOrganizationAdminUser();self::assertNotNull($admin);$org=$admin['organizationId'];$user=self::findUser($admin['id']);
        $session=self::getContainer()->get('session.factory')->createSession();$session->set('_security_main',serialize(new PostAuthenticationToken($user,'main',$user->getRoles())));$session->save();$cookies=[$session->getName()=>$session->getId()];
        $send=static function(string $method,string $url,?array $body=null,?string $csrf=null)use($kernel,$cookies){return $kernel->handle(Request::create($url,$method,cookies:$cookies,server:['HTTP_ACCEPT'=>'application/json','CONTENT_TYPE'=>'application/json','HTTP_X_CSRF_TOKEN'=>$csrf??''],content:$body===null?null:json_encode($body)));};
        $r=$send('GET',"/api/user/clubs/$org/kmp/configuration");self::assertSame(200,$r->getStatusCode(),$r->getContent());self::assertPrivateNoStoreApiCacheHeaders($r);$csrf=json_decode($r->getContent(),true)['csrfToken'];
        $body=['name'=>'Endpoint '.bin2hex(random_bytes(5)),'gpFrom'=>'2025-09-01','gpTo'=>'2026-08-31','pfsFrom'=>'2025-01-01','pfsTo'=>'2025-12-31','clubGamesFrom'=>'2026-01-01','clubGamesTo'=>'2026-08-31','minClubGames'=>24,'teamSizes'=>[5,5]];
        self::assertSame(403,$send('POST',"/api/user/clubs/$org/kmp",$body)->getStatusCode());self::assertSame(403,$send('POST',"/api/user/clubs/$org/kmp",$body,'wrong-token')->getStatusCode());
        $r=$send('POST',"/api/user/clubs/$org/kmp",$body,$csrf);self::assertSame(201,$r->getStatusCode(),$r->getContent());$saved=json_decode($r->getContent(),true);$id=$saved['qualificationId'];
        try{
            self::assertSame($admin['id'],(int)$db->fetchOne('SELECT actor_user_id FROM kmp_qualification_audit WHERE qualification_id=?',[$id]));
            foreach(['application/json','application/ld+json'] as $accept){$public=$kernel->handle(Request::create("/api/clubs/$org/kmp/$id",server:['HTTP_ACCEPT'=>$accept]));self::assertSame(200,$public->getStatusCode());$result=json_decode($public->getContent(),true);self::assertSame($id,$result['qualification']['id']);self::assertIsArray($result['rows']);self::assertStringNotContainsString('csrfToken',$public->getContent());self::assertStringNotContainsString('actor_user_id',$public->getContent());}
            $r=$send('PATCH',"/api/user/clubs/$org/kmp/$id",$body+['expectedRevision'=>0],$csrf);self::assertSame(409,$r->getStatusCode());self::assertPrivateNoStoreApiCacheHeaders($r);
            self::assertSame(422,$send('PATCH',"/api/user/clubs/$org/kmp/$id/availability/2147483647",['unavailable'=>true,'expectedRevision'=>1],$csrf)->getStatusCode());
            self::assertSame(400,$send('PATCH',"/api/user/clubs/$org/kmp/$id/availability/1",['unavailable'=>'false','expectedRevision'=>1],$csrf)->getStatusCode());
            self::assertSame(400,$send('PATCH',"/api/user/clubs/$org/kmp/$id",$body+['expectedRevision'=>1,'manualRanking'=>100],$csrf)->getStatusCode());
            $other=$org===4?21:4;self::assertSame(404,$send('PATCH',"/api/user/clubs/$other/kmp/$id",$body+['expectedRevision'=>1],$csrf)->getStatusCode());
        }finally{$db->delete('kmp_qualification',['id'=>$id]);}
    }
}
