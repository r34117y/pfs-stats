<?php

declare(strict_types=1);
namespace App\Service\ClubGp;
use Doctrine\DBAL\Connection;
use App\Repository\ClubGpSeasonRepository;
use App\Service\{ClubTournamentResultsParser,ClubTournamentResultsFileDecoder,ClubTournamentMetadataResolver,ClubTournamentStandingsBuilder,PfsNameNormalizer};
final readonly class GpHistoryBackfillService
{
    public function __construct(private Connection $connection) {}
    public function apply(int $org,string $selection,bool $dryRun=false): array
    {
        $payload=json_decode((string)file_get_contents($selection),true,flags:JSON_THROW_ON_ERROR);
        if(($payload['formatVersion']??null)!==1 || ($payload['organizationId']??null)!==$org || empty($payload['tournaments'])){throw new \InvalidArgumentException('Invalid GP selection version, club or empty list.');}
        return $this->connection->transactional(function()use($org,$selection,$payload,$dryRun){
            $repo=new ClubGpSeasonRepository($this->connection);$repo->lock($org);$validated=[];$seen=[];$perYear=[];
            foreach($payload['tournaments'] as $e){
                $texts=[];foreach(['hh','standings'] as $kind){$file=$e[$kind.'File']??'';$file=str_starts_with($file,'/')?$file:dirname($selection).'/'.$file;if(!is_file($file)||!hash_equals((string)($e[$kind.'Sha256']??''),hash_file('sha256',$file))){throw new \RuntimeException('Source hash mismatch: '.$file);}$texts[$kind]=(new ClubTournamentResultsFileDecoder())->decode((string)file_get_contents($file));}
                $parsed=(new ClubTournamentMetadataResolver())->apply((new ClubTournamentResultsParser())->parse($texts['hh'],$texts['standings']),$e['sourceDirectory']??null,true);
                if($parsed->date->format('Y-m-d')!==($e['date']??null)||$parsed->name!==($e['name']??null)){throw new \RuntimeException('Selection does not match canonical source metadata.');}
                $matches=$this->connection->fetchAllAssociative('SELECT id,gp_season_id FROM tournament WHERE organization_id=? AND dt=? AND fullname=?',[$org,$parsed->getDateCode(),mb_substr($parsed->name,0,80)]);
                if(count($matches)!==1){throw new \RuntimeException('Missing or ambiguous existing tournament: '.$parsed->name);}$t=$matches[0];$tid=(int)$t['id'];if(isset($seen[$tid])){throw new \RuntimeException('Duplicate selection.');}$seen[$tid]=true;
                $existing=$this->connection->fetchAllAssociative('SELECT r.*,p.name_show FROM tournament_result r JOIN player p ON p.id=r.player_id WHERE r.organization_id=? AND r.tournament_id=?',[$org,$tid]);
                $players=[];$normalizer=new PfsNameNormalizer();
                foreach($parsed->players as $player){$canon=static fn(string $n)=>str_replace('bartekbartczak','bartoszbartczak',$normalizer->normalizeForMatch($n));$found=array_values(array_filter($existing,fn($r)=>$canon($r['name_show'])===$canon($player->name)));if(count($found)!==1){throw new \RuntimeException('Missing or ambiguous participant '.$player->name);}$players[$player->position]=['source'=>$player,'playerId'=>(int)$found[0]['player_id'],'nameShow'=>$found[0]['name_show'],'nameAlph'=>''];}
                if(count($existing)!==count($players)){throw new \RuntimeException('Participant count differs.');}
                $stored=array_column($existing,null,'player_id');foreach((new ClubTournamentStandingsBuilder())->buildStandings($players) as $index=>$standing){$v=$stored[$standing['playerId']];$fields=['place'=>$index+1,'gwin'=>$standing['wins'],'glost'=>$standing['losses'],'gdraw'=>$standing['draws'],'games'=>$standing['games'],'trank'=>round($standing['achievedRank'],3),'brank'=>$standing['initialRank'],'points'=>$standing['games']?round($standing['pointsFor']/$standing['games'],3):null,'pointo'=>$standing['games']?round($standing['pointsAgainst']/$standing['games'],3):null];foreach($fields as $key=>$value){if($value===null ? $v[$key]!==null : $v[$key]===null || abs((float)$v[$key]-(float)$value)>0.00001){throw new \RuntimeException('Standing mismatch: '.$key);}}}
                $expected=[];foreach($players as $pl){foreach($pl['source']->games as $g){if($g->round===null){continue;}$other=$g->opponentPosition===null?null:($players[$g->opponentPosition]['playerId']??null);$expected[]=[$pl['playerId'],$other,$g->round,$g->table,$g->isBye?350:$g->pointsFor,$g->isBye?0:$g->pointsAgainst];}}
                $actual=$this->connection->fetchAllNumeric('SELECT player1_id,player2_id,round_no,table_no,result1,result2 FROM tournament_game WHERE organization_id=? AND tournament_id=?',[$org,$tid]);sort($expected);sort($actual);if($expected!==$actual){throw new \RuntimeException('Game rows differ from verified sources.');}
                $season=(new GpSeasonResolver())->resolve($parsed->getDateCode());$year=(int)substr($season,0,4);$current=$t['gp_season_id'];if($current!==null){$currentYear=$this->connection->fetchOne('SELECT start_year FROM club_gp_season WHERE id=? AND organization_id=?',[$current,$org]);if((int)$currentYear!==$year){throw new \RuntimeException('Existing GP classification conflicts.');}}
                $validated[]=['tournamentId'=>$tid,'season'=>$season,'beforeGpSeasonId'=>$current,'changed'=>$current===null,'date'=>$parsed->getDateCode(),'source'=>$e];if($current===null){$perYear[$year]=($perYear[$year]??0)+1;}
            }
            foreach($perYear as $year=>$adding){$count=$this->connection->fetchOne('SELECT COUNT(*) FROM tournament t JOIN club_gp_season s ON s.id=t.gp_season_id WHERE s.organization_id=? AND s.start_year=?',[$org,$year]);if((int)$count+$adding>9){throw new \RuntimeException('Selection exceeds nine GP tournaments in a season.');}}
            if(!$dryRun){foreach($validated as $v){if(!$v['changed']){continue;}$sid=$repo->assignableSeason($org,$v['date']);$this->connection->update('tournament',['gp_season_id'=>$sid],['id'=>$v['tournamentId']]);$this->connection->insert('text_resource',['organization_id'=>$org,'resource_type'=>9010,'data'=>json_encode($v+['afterGpSeasonId'=>$sid,'classifiedAt'=>gmdate(DATE_ATOM)],JSON_THROW_ON_ERROR)]);}}
            return ['changed'=>!$dryRun && count(array_filter($validated,fn($v)=>$v['changed']))>0,'dryRun'=>$dryRun,'tournaments'=>$validated];
        });
    }
}
