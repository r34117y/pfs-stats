<?php

declare(strict_types=1);
namespace App\ApiResource\UserAdmin\Kmp;
use ApiPlatform\Metadata\{ApiResource,Get,Post,Patch};
use App\State\Provider\KmpConfigurationProvider;
use App\State\Processor\{KmpConfigurationProcessor,KmpAvailabilityProcessor};
#[ApiResource(formats:['json'=>['application/json'],'jsonld'=>['application/ld+json']],operations:[
 new Get(uriTemplate:'/user/clubs/{organizationId}/kmp/configuration',provider:KmpConfigurationProvider::class,output:false),
 new Post(uriTemplate:'/user/clubs/{organizationId}/kmp',processor:KmpConfigurationProcessor::class,read:false,deserialize:false,output:false),
 new Patch(uriTemplate:'/user/clubs/{organizationId}/kmp/{qualificationId}',processor:KmpConfigurationProcessor::class,read:false,deserialize:false,output:false),
 new Patch(uriTemplate:'/user/clubs/{organizationId}/kmp/{qualificationId}/availability/{playerId}',processor:KmpAvailabilityProcessor::class,read:false,deserialize:false,output:false),
])]
final readonly class KmpConfiguration {}
