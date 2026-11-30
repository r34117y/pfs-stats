<?php

declare(strict_types=1);
namespace App\Command;
use Symfony\Component\Console\{Attribute\AsCommand,Command\Command,Input\InputArgument,Input\InputOption,Input\InputInterface,Output\OutputInterface};
#[AsCommand(name:'app:clubs:kmp:verify-pfs-coverage',description:'Independently verify a PFS manifest and persist coverage evidence after validation.')]
final class VerifyKmpPfsCoverageCommand extends Command
{
    public function __construct(private readonly \App\Repository\KmpQualificationRepository $repository,private readonly \App\Service\Kmp\PfsCoverageVerifier $verifier,private readonly \Doctrine\DBAL\Connection $connection,private readonly \App\Service\DatasetVersionService $version){parent::__construct();}
    protected function configure():void{$this->addArgument('qualification-id',InputArgument::REQUIRED)->addOption('manifest',null,InputOption::VALUE_REQUIRED)->addOption('dry-run',null,InputOption::VALUE_NONE);}
    protected function execute(InputInterface $i,OutputInterface $o):int
    {
        try{$id=(int)$i->getArgument('qualification-id');$org=(int)$this->connection->fetchOne('SELECT organization_id FROM kmp_qualification WHERE id=?',[$id]);$q=$this->repository->get($org,$id);$path=$i->getOption('manifest');if(!is_string($path)||!is_file($path)){throw new \InvalidArgumentException('--manifest must identify a readable file.');}$m=\App\KmpQualification\PfsCoverageManifest::decode(file_get_contents($path));$r=$this->verifier->store($m,$q,(bool)$i->getOption('dry-run'));$r+=\App\Service\ClubGp\MutationPublicationService::publish($this->version,$r['changed']);$r['persisted']=!$r['dryRun'];$o->writeln(json_encode($r,JSON_THROW_ON_ERROR));return 0;}catch(\Throwable $e){$o->writeln('<error>'.$e->getMessage().'</error>');return 1;}
    }
}
