<?php

declare(strict_types=1);
namespace App\Tests\Service;
use PHPUnit\Framework\TestCase;
use App\Service\Kmp\KmpPfsManifestBuilder;
use App\Service\{PfsTournamentWebsiteClient,PfsTournamentArchive,PfsTournamentCalendarParser};
use Doctrine\DBAL\Connection;
final class KmpPfsManifestBuilderTest extends TestCase
{
    public function testCrossYearCataloguePreservesExplicitNonRankingAndCancelledExclusions():void
    {
        $db=$this->createStub(Connection::class);$client=new PfsTournamentWebsiteClient(static fn($url)=>'');$dir=sys_get_temp_dir().'/gp-catalogue-'.bin2hex(random_bytes(5));mkdir($dir);
        $builder=new KmpPfsManifestBuilder($db,$client,new PfsTournamentCalendarParser(),new PfsTournamentArchive($dir.'/archive',$client));
        $html='<html><title>Kalendarz</title><script>turnieje[1] = \'<i>Across year</i><b>31 - 1 stycznia, Warszawa</b>\';turnieje[2] = \'<i>Other</i><b>1 stycznia, Warszawa</b>\';turnieje[3] = \'<i>Cancelled</i><b>1 stycznia, Warszawa</b>\';</script><tr><td><a href="turniej.php?id=1">rankingowy</a></td></tr><tr><td><a href="turniej.php?id=2">nierankingowy</a></td></tr><tr><td><a href="turniej.php?id=3">rankingowy odwołany</a></td></tr></html>';
        file_put_contents($dir.'/calendar.html',$html);$q=['pfsFrom'=>'2025-12-31','pfsTo'=>'2026-01-01'];self::assertSame([2024,2025,2026],$builder->years($q));$entries=$builder->catalogue($q,[['year'=>2026,'path'=>$dir.'/calendar.html']]);$byId=[];foreach($entries as $e){$byId[$e['event']->urlId]=$e;}self::assertCount(3,$entries);self::assertSame('2025-12-31',$byId[1]['event']->startDate->format('Y-m-d'));self::assertNull($byId[1]['excludedReason']);self::assertSame('non_ranking',$byId[2]['excludedReason']);self::assertSame('cancelled',$byId[3]['excludedReason']);
    }
    public function testMissingCalendarsProduceRepeatableIncompleteReportWithoutDatabaseWrites():void
    {
        $db=$this->createStub(Connection::class);$db->method('fetchOne')->willReturn(21);$client=new PfsTournamentWebsiteClient(static fn($url)=>throw new \RuntimeException('Calendar unavailable'));$dir=sys_get_temp_dir().'/gp-missing-'.bin2hex(random_bytes(5));mkdir($dir);$builder=new KmpPfsManifestBuilder($db,$client,new PfsTournamentCalendarParser(),new PfsTournamentArchive($dir.'/archive',$client));
        $m=$builder->build(['id'=>1,'pfsFrom'=>'2024-01-01','pfsTo'=>'2024-12-31'],$dir.'/missing.json');self::assertSame('incomplete',$m['status']);self::assertCount(2,$m['issues']);self::assertSame('missing_calendar',$m['issues'][0]['code']);self::assertFileExists($dir.'/missing.json');
    }
}
