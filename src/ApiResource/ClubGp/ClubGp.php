<?php

declare(strict_types=1);
namespace App\ApiResource\ClubGp;
use ApiPlatform\Metadata\{ApiResource,Get};
use App\State\Provider\ClubGpProvider;
#[ApiResource(formats:['json'=>['application/json'],'jsonld'=>['application/ld+json']],operations:[
    new Get(uriTemplate:'/clubs/{organizationId}/gp/seasons',provider:ClubGpProvider::class,output:false),
    new Get(uriTemplate:'/clubs/{organizationId}/gp',provider:ClubGpProvider::class,output:false),
])]
final readonly class ClubGp {}
