<?php

declare(strict_types=1);
namespace App\Tests\Integration;
use App\Tests\Api\ApiEndpointTestCase;
use Symfony\Component\HttpFoundation\{Request,File\UploadedFile};
use Symfony\Component\Security\Http\Authenticator\Token\PostAuthenticationToken;
final class ClubGpHttpImportTest extends ApiEndpointTestCase
{
    public function testMultipartPreviewFlagTypesNoPersistenceAndImportRejectsInvalidFlag():void
    {
        $kernel=self::createApiClient();$db=self::getContainer()->get('doctrine.dbal.default_connection');self::assertStringEndsWith('_test',$db->getDatabase());$admin=self::devData()->findOrganizationAdminUser();self::assertNotNull($admin);$user=self::findUser($admin['id']);$org=$admin['organizationId'];
        $session=self::getContainer()->get('session.factory')->createSession();$session->set('_security_main',serialize(new PostAuthenticationToken($user,'main',$user->getRoles())));$session->save();$cookies=[$session->getName()=>$session->getId()];
        $dir='24112026_Blubry566_GP3_Halacha';$root=dirname(__DIR__).'/Fixtures/club_gp/'.$dir.'/'.$dir;$before=$db->fetchOne('SELECT COUNT(*) FROM tournament');
        $send=static function(string $endpoint,array $extra)use($kernel,$root,$org,$cookies){return $kernel->handle(Request::create('/api/user/tournament-results/'.$endpoint,'POST',$extra+['organizationId'=>$org,'sourceDirectory'=>'24112026_Blubry999_Preview'],cookies:$cookies,files:['results'=>new UploadedFile($root.'HH.txt','resultsHH.txt',test:true),'standings'=>new UploadedFile($root.'.txt','results.txt',test:true)],server:['HTTP_ACCEPT'=>'application/ld+json','CONTENT_TYPE'=>'multipart/form-data']));};
        foreach([[[],false],[['isGp'=>'false'],false],[['isGp'=>'0'],false],[['isGp'=>'1'],true],[['isGp'=>'true'],true]] as [$flag,$want]){$r=$send('preprocess-club-results',$flag);self::assertSame(200,$r->getStatusCode(),$r->getContent());self::assertStringContainsString('data-gp-preview="'.($want?'true':'false').'"',$r->getContent());self::assertPrivateNoStoreApiCacheHeaders($r);}
        foreach(['preprocess-club-results','import-club-results'] as $endpoint){$r=$send($endpoint,['isGp'=>'yes']);self::assertSame(400,$r->getStatusCode());self::assertPrivateNoStoreApiCacheHeaders($r);}
        self::assertSame($before,$db->fetchOne('SELECT COUNT(*) FROM tournament'));
    }
}
