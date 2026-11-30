<?php

declare(strict_types=1);
namespace App\Tests\Service;
use App\KmpQualification\QualificationConfiguration;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
final class KmpConfigurationValidationTest extends TestCase
{
    #[DataProvider('invalidFields')]
    public function testInvalidInputIsAClientError(string $field,mixed $value,int $status):void
    {
        $body=['name'=>'KMP','gpFrom'=>'2025-01-01','gpTo'=>'2026-01-01','pfsFrom'=>'2025-01-01','pfsTo'=>'2025-12-31','clubGamesFrom'=>'2025-01-01','clubGamesTo'=>'2026-01-01','minClubGames'=>24,'teamSizes'=>[5,5]];$body[$field]=$value;
        try{QualificationConfiguration::validate($body);self::fail('Invalid input accepted');}catch(HttpExceptionInterface $e){self::assertSame($status,$e->getStatusCode());}
    }
    public static function invalidFields():array{return [
        ['gpFrom',"2025-01-01\0",400],['gpFrom','0000-01-01',400],['gpFrom','2025-02-30',400],['gpFrom','2027-01-01',422],['minClubGames',2147483648,422],['minClubGames',-1,422],['minClubGames','24',422],['teamSizes',[],422],['teamSizes',[0],422],['teamSizes',[2147483648],422],['teamSizes',[5.5],422],['name',"K\0MP",422],['manualRanking',100,400]
    ];}
}
