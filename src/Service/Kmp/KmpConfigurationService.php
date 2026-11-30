<?php

declare(strict_types=1);
namespace App\Service\Kmp;
use Doctrine\DBAL\Connection;
use App\Repository\KmpQualificationRepository;
use App\KmpQualification\QualificationConfiguration;
use Symfony\Component\HttpKernel\Exception\{ConflictHttpException,UnprocessableEntityHttpException};
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
final readonly class KmpConfigurationService
{
    public function __construct(private Connection $connection,private KmpQualificationRepository $repository){}
    public function save(int $org,?int $id,array $input,?int $actor):array
    {
        $revision=$input['expectedRevision']??null;$config=QualificationConfiguration::validate($input);
        try{return $this->connection->transactional(function()use($org,$id,$actor,$config,$revision){
            $before=$id!==null?$this->repository->get($org,$id,true):[];if($id!==null && (!is_int($revision)||$revision!==$before['revision'])){throw new ConflictHttpException('Configuration changed; reload before saving.');}
            $db=[];foreach(['name'=>'name','gpFrom'=>'gp_from','gpTo'=>'gp_to','pfsFrom'=>'pfs_from','pfsTo'=>'pfs_to','clubGamesFrom'=>'club_games_from','clubGamesTo'=>'club_games_to','minClubGames'=>'min_club_games'] as $from=>$to){$db[$to]=$config[$from];}$db['team_sizes']=json_encode($config['teamSizes'],JSON_THROW_ON_ERROR);
            if($id!==null){$old=array_intersect_key($before,$config);if($old==$config){return ['qualificationId'=>$id,'revision'=>$before['revision'],'changed'=>false];}$next=$before['revision']+1;$db+=['revision'=>$next,'updated_at'=>gmdate('Y-m-d H:i:s'),'updated_by_user_id'=>$actor];$this->connection->update('kmp_qualification',$db,['id'=>$id]);}
            else{$next=1;$db+=['organization_id'=>$org,'created_by_user_id'=>$actor,'updated_by_user_id'=>$actor];$id=(int)$this->connection->fetchOne('INSERT INTO kmp_qualification('.implode(',',array_keys($db)).') VALUES('.implode(',',array_fill(0,count($db),'?')).') RETURNING id',array_values($db));}
            $this->audit($id,$before['revision']??0,$next,$actor,$before,$config,$before?'configuration_changed':'created');return ['qualificationId'=>$id,'revision'=>$next,'changed'=>true];
        });}catch(UniqueConstraintViolationException){throw new ConflictHttpException('Qualification name already exists in this club.');}
    }
    public function availability(int $org,int $id,int $player,bool $unavailable,int $revision,?int $actor):array
    {
        return $this->connection->transactional(function()use($org,$id,$player,$unavailable,$revision,$actor){$q=$this->repository->get($org,$id,true);if($q['revision']!==$revision){throw new ConflictHttpException('Qualification changed; reload before saving.');}
            if(!$this->connection->fetchOne('SELECT 1 FROM player_organization WHERE organization_id=? AND player_id=?',[$org,$player])){throw new UnprocessableEntityHttpException('Player is not in this club.');}
            $prior=(bool)$this->connection->fetchOne('SELECT unavailable FROM kmp_availability WHERE qualification_id=? AND player_id=?',[$id,$player]);if($prior===$unavailable){return ['qualificationId'=>$id,'revision'=>$revision,'changed'=>false];}
            $this->connection->executeStatement('INSERT INTO kmp_availability(qualification_id,player_id,unavailable,updated_by_user_id) VALUES(?,?,?,?) ON CONFLICT(qualification_id,player_id) DO UPDATE SET unavailable=EXCLUDED.unavailable,updated_by_user_id=EXCLUDED.updated_by_user_id,updated_at=CURRENT_TIMESTAMP',[$id,$player,$unavailable,$actor],[\Doctrine\DBAL\ParameterType::INTEGER,\Doctrine\DBAL\ParameterType::INTEGER,\Doctrine\DBAL\ParameterType::BOOLEAN,\Doctrine\DBAL\ParameterType::INTEGER]);
            $this->connection->update('kmp_qualification',['revision'=>$revision+1,'updated_by_user_id'=>$actor,'updated_at'=>gmdate('Y-m-d H:i:s')],['id'=>$id]);$this->audit($id,$revision,$revision+1,$actor,['playerId'=>$player,'unavailable'=>$prior],['playerId'=>$player,'unavailable'=>$unavailable],'availability_changed');return ['qualificationId'=>$id,'revision'=>$revision+1,'changed'=>true];
        });
    }
    private function audit(int $id,int $before,int $after,?int $actor,array $old,array $new,string $action):void
    {
        $this->connection->insert('kmp_qualification_audit',['qualification_id'=>$id,'revision_before'=>$before,'revision_after'=>$after,'actor_user_id'=>$actor,'action'=>$action,'before_data'=>json_encode($old,JSON_THROW_ON_ERROR),'after_data'=>json_encode($new,JSON_THROW_ON_ERROR)]);
    }
}
