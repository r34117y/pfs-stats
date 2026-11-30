<?php

declare(strict_types=1);
namespace App\Service\Kmp;
use Doctrine\DBAL\Connection;
use App\Service\{PfsTournamentWebsiteClient,PfsTournamentCalendarParser,PfsTournamentArchive,PfsTournamentSourceValidator,PfsNameNormalizer};
use App\Service\PfsImportVerification\HistoryManifestVerifier;
final readonly class KmpPfsManifestBuilder
{
    public function __construct(private Connection $connection,private PfsTournamentWebsiteClient $client,private PfsTournamentCalendarParser $parser,private PfsTournamentArchive $archive){}
    public function years(array $q):array{return range((int)substr($q['pfsFrom'],0,4)-1,(int)substr($q['pfsTo'],0,4));}
    public function build(array $q,string $output,bool $offline=false,?string $catalogDir=null):array
    {
        $dir=dirname($output).'/'.pathinfo($output,PATHINFO_FILENAME).'.sources';if(!is_dir($dir)&&!mkdir($dir,0770,true)&&!is_dir($dir)){throw new \RuntimeException('Cannot create manifest source directory.');}
        $sources=[];$issues=[];
        foreach($this->years($q) as $year){try{$path=$dir.'/calendar-'.$year.'.html';$html=$offline?(string)file_get_contents(($catalogDir??'').'/calendar-'.$year.'.html'):$this->client->fetchCalendarHtml($year);$this->assertCalendar($html);file_put_contents($path,$html);$sources[]=['year'=>$year,'url'=>'https://www.pfs.org.pl/kalendarz.php?rok='.$year,'retrievedAt'=>gmdate(DATE_ATOM),'path'=>realpath($path),'sha256'=>hash('sha256',$html)];}catch(\Throwable $e){$issues[]=['code'=>'missing_calendar','year'=>$year,'message'=>$e->getMessage()];}}
        $org=(int)$this->connection->fetchOne("SELECT id FROM organization WHERE code='PFS' ORDER BY id LIMIT 1");if(!$org){$issues[]=['code'=>'missing_pfs_organization'];}
        $events=[];foreach($this->catalogue($q,$sources) as $entry){$event=$entry['event'];$record=['pfsId'=>$event->urlId,'sourceFrom'=>$event->startDate->format('Y-m-d'),'sourceTo'=>$event->endDate->format('Y-m-d'),'excludedReason'=>$entry['excludedReason'],'tournamentId'=>null,'canonicalDate'=>null,'sourcePath'=>null,'sourceSha256'=>null,'performance'=>[]];
            if($record['excludedReason']!==null){$events[]=$record;continue;}
            try{$matches=$this->connection->fetchAllAssociative('SELECT id,dt FROM tournament WHERE organization_id=? AND urlid=?',[$org,$event->urlId]);if(count($matches)!==1){throw new \RuntimeException('Missing or ambiguous imported PFS tournament.');}$record['tournamentId']=(int)$matches[0]['id'];$record['canonicalDate']=\DateTimeImmutable::createFromFormat('!Ymd',(string)$matches[0]['dt'])->format('Y-m-d');
                $source=$offline?$this->offlineSource($event,$catalogDir):$this->archive->load($event);$copied=$dir.'/'.$this->archive->filename($event);if(realpath($copied)!==realpath($source->path) && !copy($source->path,$copied)){throw new \RuntimeException('Cannot preserve result source.');}$record['sourcePath']=realpath($copied);$record['sourceSha256']=$source->sha256;
                if($record['canonicalDate']<$event->startDate->format('Y-m-d')||$record['canonicalDate']>$event->endDate->format('Y-m-d')){throw new \RuntimeException('Canonical date outside source event dates.');}
                if($record['canonicalDate']<$q['pfsFrom']||$record['canonicalDate']>$q['pfsTo']){$record['excludedReason']='canonical_date_outside_period';}
                else{$record['performance']=$this->performance($org,$record['tournamentId'],$source);}
            }catch(\Throwable $e){$issues[]=['code'=>'incomplete_event','pfsId'=>$event->urlId,'message'=>$e->getMessage()];}$events[]=$record;
        }
        if($q['pfsTo']>=gmdate('Y-m-d')){$issues[]=['code'=>'period_not_finished'];}
        $included=array_values(array_filter($events,fn($e)=>$e['excludedReason']===null));$ids=array_column($included,'tournamentId');$ids=array_values(array_filter($ids));
        $manifest=['formatVersion'=>1,'qualificationId'=>$q['id'],'organizationId'=>$org,'from'=>$q['pfsFrom'],'to'=>$q['pfsTo'],'generatedAt'=>gmdate(DATE_ATOM),'catalogSources'=>$sources,'expectedEvents'=>$events,'verifiedThroughDate'=>min($q['pfsTo'],gmdate('Y-m-d')),'status'=>$issues?'incomplete':'complete','issues'=>$issues,'fingerprint'=>$ids?(new HistoryManifestVerifier($this->connection))->baselineFingerprint($org,99991231,2147483647,$ids):[]];
        $path=dirname($output).'/'.basename($output);file_put_contents($path,json_encode($manifest,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)."\n");return $manifest;
    }
    public function assertCalendar(string $html):void{if(!str_contains(mb_strtolower($html),'kalendarz')||!str_contains($html,'</html>')){throw new \RuntimeException('Unrecognized or truncated official calendar.');}}
    public function catalogue(array $q,array $sources):array
    {
        $entries=[];foreach($sources as $s){$html=(string)file_get_contents($s['path']);$this->assertCalendar($html);foreach($this->parser->parse($html,(int)$s['year']) as $event){if($event->endDate->format('Y-m-d')<$q['pfsFrom']||$event->startDate->format('Y-m-d')>$q['pfsTo']){continue;}$excluded=$this->parser->isRankingEvent($html,$event->urlId)?null:'non_ranking';
                foreach(preg_split('~</tr>~i',$html) as $row){if(preg_match('~turniej.php\\?id='.$event->urlId.'(?:[^0-9]|$)~',$row)&&preg_match('/odwołan|anulowan/iu',strip_tags($row))){$excluded='cancelled';}}
                if(isset($entries[$event->urlId]) && $entries[$event->urlId]['event']!=$event){throw new \RuntimeException('Conflicting calendar event metadata.');}$entries[$event->urlId]=['event'=>$event,'excludedReason'=>$excluded];}}
        ksort($entries,SORT_NUMERIC);return array_values($entries);
    }
    private function offlineSource(\App\PfsTournamentImport\CalendarTournament $event,?string $dir):\App\PfsTournamentImport\PfsTournamentSource
    {
        $path=rtrim($dir??'','/').'/'.$this->archive->filename($event);if(!is_file($path)){throw new \RuntimeException('Offline result source missing: '.$path);}$html=file_get_contents($path);return new \App\PfsTournamentImport\PfsTournamentSource($event,realpath($path),hash('sha256',$html),(new PfsTournamentSourceValidator())->validate($html));
    }
    public function performance(int $org,int $tid,\App\PfsTournamentImport\PfsTournamentSource $source):array
    {
        $rows=$this->connection->fetchAllAssociative('SELECT r.*,p.name_show,p.name_alph FROM tournament_result r JOIN player p ON p.id=r.player_id WHERE r.organization_id=? AND r.tournament_id=?',[$org,$tid]);
        if(count($rows)!==count($source->results->standings)){throw new \RuntimeException('Source participant count differs from imported data.');}
        $result=[];$normalizer=new PfsNameNormalizer();$identityBySource=[];foreach($source->results->standings as $standing){$matches=array_values(array_filter($rows,fn($r)=>(int)$r['place']===$standing->place));if(count($matches)!==1){throw new \RuntimeException('Ambiguous participant identity.');}$identityBySource[$normalizer->normalizeForMatch($standing->playerName)]=(int)$matches[0]['player_id'];}$gamesByName=[];foreach($source->results->players as $p){$gamesByName[$normalizer->normalizeForMatch($p->playerName)]=$p->games;}
        foreach($source->results->standings as $s){$found=array_values(array_filter($rows,fn($r)=>(int)$r['place']===$s->place));if(count($found)!==1){throw new \RuntimeException('Ambiguous source/DB standing identity.');}$row=$found[0];$normalized=$normalizer->normalizeForMatch($s->playerName);
            if($normalizer->normalizeForMatch($row['name_show'])!==$normalized && $normalizer->normalizeForMatch($row['name_alph']??'')!==$normalized){throw new \RuntimeException('Unverified player identity change.');}
            $games=$gamesByName[$normalized]??throw new \RuntimeException('Missing HH participant.');$eligible=array_values(array_filter($games,fn($g)=>!$g->isBye&&$g->scalp!==null&&!PfsTournamentSourceValidator::isForfeit($g->pointsFor,$g->pointsAgainst)));$n=count($eligible);
            if((int)$row['games']!==$n || ($n>0 && abs((float)$row['trank']-round($s->scalps/$n,3))>0.00001)){throw new \RuntimeException('Imported game count or performance differs from official source.');}
            $stored=$this->connection->fetchAllAssociative('SELECT round_no,player2_id,result1,result2 FROM tournament_game WHERE organization_id=? AND tournament_id=? AND player1_id=? AND player2_id IS NOT NULL AND ranko IS NOT NULL AND NOT ((result1=400 AND result2=0) OR(result1=0 AND result2=400))',[$org,$tid,$row['player_id']]);$want=[];foreach($eligible as $g){$opponent=$identityBySource[$normalizer->normalizeForMatch($g->opponentName)]??throw new \RuntimeException('Unknown source opponent.');$want[]=[$g->round,$opponent,$g->pointsFor,$g->pointsAgainst];}$have=array_map(fn($g)=>[(int)$g['round_no'],(int)$g['player2_id'],(int)$g['result1'],(int)$g['result2']],$stored);sort($want);sort($have);if($want!==$have){throw new \RuntimeException('Imported games differ from source.');}
            $result[]=['playerId'=>(int)$row['player_id'],'scalps'=>(string)$s->scalps,'games'=>$n];
        }usort($result,fn($a,$b)=>$a['playerId']<=>$b['playerId']);return $result;
    }
}
