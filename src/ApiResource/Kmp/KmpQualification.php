<?php

declare(strict_types=1);
namespace App\ApiResource\Kmp;
use ApiPlatform\Metadata\{ApiResource,Get};
use App\State\Provider\KmpQualificationProvider;
#[ApiResource(formats:['json'=>['application/json'],'jsonld'=>['application/ld+json']],operations:[new Get(uriTemplate:'/clubs/{organizationId}/kmp',provider:KmpQualificationProvider::class,output:false),new Get(uriTemplate:'/clubs/{organizationId}/kmp/{qualificationId}',provider:KmpQualificationProvider::class,output:false)])]
final readonly class KmpQualification {}
