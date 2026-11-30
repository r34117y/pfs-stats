<?php

declare(strict_types=1);
namespace App\Command;
use Symfony\Component\Console\{Attribute\AsCommand,Command\Command,Input\InputArgument,Input\InputOption,Input\InputInterface,Output\OutputInterface};
#[AsCommand(name:'app:clubs:kmp:build-pfs-manifest',description:'Build a candidate PFS coverage manifest from preserved official calendars and results.')]
final class BuildKmpPfsManifestCommand extends Command
{
    public function __construct(private readonly \App\Repository\KmpQualificationRepository $repository,private readonly \App\Service\Kmp\KmpPfsManifestBuilder $builder,private readonly \Doctrine\DBAL\Connection $connection){parent::__construct();}
    protected function configure():void{$this->addArgument('qualification-id',InputArgument::REQUIRED)->addOption('output',null,InputOption::VALUE_REQUIRED)->addOption('offline',null,InputOption::VALUE_NONE)->addOption('catalog-dir',null,InputOption::VALUE_REQUIRED);}
    protected function execute(InputInterface $i,OutputInterface $o):int
    {
        try{$id=(int)$i->getArgument('qualification-id');$org=(int)$this->connection->fetchOne('SELECT organization_id FROM kmp_qualification WHERE id=?',[$id]);$q=$this->repository->get($org,$id);$output=$i->getOption('output');if(!is_string($output)||$output===''){throw new \InvalidArgumentException('--output is required.');}$m=$this->builder->build($q,$output,(bool)$i->getOption('offline'),$i->getOption('catalog-dir'));$o->writeln(json_encode(['status'=>$m['status'],'issues'=>$m['issues'],'output'=>$output],JSON_THROW_ON_ERROR));return $m['status']==='complete'?0:1;}catch(\Throwable $e){$o->writeln('<error>'.$e->getMessage().'</error>');return 1;}
    }
}
