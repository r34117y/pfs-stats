<?php

declare(strict_types=1);
namespace App\Command;
use App\Service\ClubGp\{GpHistoryBackfillService,MutationPublicationService};
use App\Service\DatasetVersionService;
use Symfony\Component\Console\{Attribute\AsCommand,Command\Command,Input\InputArgument,Input\InputOption,Input\InputInterface,Output\OutputInterface};
use Symfony\Component\DependencyInjection\Attribute\Autowire;
#[AsCommand(name:'app:clubs:gp:backfill',description:'Verify and classify existing club GP tournaments without reimporting results.')]
final class BackfillClubGpCommand extends Command
{
    public function __construct(private readonly GpHistoryBackfillService $service,private readonly DatasetVersionService $version,#[Autowire('%kernel.project_dir%')] private readonly string $projectDir){parent::__construct();}
    protected function configure():void{$this->addArgument('organization-id',InputArgument::REQUIRED)->addOption('selection',null,InputOption::VALUE_REQUIRED)->addOption('dry-run',null,InputOption::VALUE_NONE);}
    protected function execute(InputInterface $input,OutputInterface $output):int
    {
        $temp=null;try{$org=(int)$input->getArgument('organization-id');if($org<=0){throw new \InvalidArgumentException('Positive club id required.');}$file=$input->getOption('selection');
            if(!$file){$source=$this->projectDir.'/tests/Fixtures/club_gp/selection-2026-27.json';$p=json_decode(file_get_contents($source),true,flags:JSON_THROW_ON_ERROR);$p['organizationId']=$org;foreach($p['tournaments'] as &$e){foreach(['hhFile','standingsFile'] as $k){$e[$k]=dirname($source).'/'.$e[$k];}}unset($e);$temp=tempnam(sys_get_temp_dir(),'gp-selection-');file_put_contents($temp,json_encode($p,JSON_THROW_ON_ERROR));$file=$temp;}
            $r=$this->service->apply($org,$file,(bool)$input->getOption('dry-run'));$r+=MutationPublicationService::publish($this->version,$r['changed']);$r['persisted']=!$r['dryRun'];$output->writeln(json_encode($r,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE));return self::SUCCESS;
        }catch(\Throwable $e){$output->writeln('<error>'.$e->getMessage().'</error>');return self::FAILURE;}finally{if($temp){unlink($temp);}}
    }
}
