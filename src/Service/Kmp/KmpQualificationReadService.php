<?php

declare(strict_types=1);
namespace App\Service\Kmp;
use Doctrine\DBAL\Connection;
use App\Repository\{KmpQualificationRepository,KmpCandidateReadRepository};
final readonly class KmpQualificationReadService
{
    public function __construct(private Connection $connection,private KmpQualificationRepository $repository,private KmpCandidateReadRepository $candidates,private ClubPublishedRankingReader $clubRanking,private PfsPeriodPerformanceReader $pfs,private KmpQualificationCalculator $calculator){}
    public function read(int $org,int $id):array
    {
        $this->connection->beginTransaction();try{$this->connection->executeStatement('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ READ ONLY');$q=$this->repository->get($org,$id);$club=$this->clubRanking->read($org,$q['gpTo']);$pfs=$this->pfs->read($q);$rows=$this->candidates->read($q);
            foreach($rows as &$r){$pid=$r['playerId'];$r['clubRank']=$club['values'][$pid]??null;$r['pfsComplete']=$pfs['complete'];$r['pfsGames']=$pfs['complete']?($pfs['values'][$pid]['games']??0):null;$r['pfsScalps']=$pfs['complete']?($pfs['values'][$pid]['scalps']??'0'):null;}unset($r);
            $result=['qualification'=>$q,'sources'=>['clubRanking'=>$club['snapshot'],'pfsCoverage'=>$pfs['coverage']]]+$this->calculator->calculate($q,$rows);$this->connection->commit();return $result;
        }catch(\Throwable $e){$this->connection->rollBack();throw $e;}
    }
}
