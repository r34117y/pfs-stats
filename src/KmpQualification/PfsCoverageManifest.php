<?php

declare(strict_types=1);
namespace App\KmpQualification;
/** Saved source catalogue and candidate proof. Only an independent verifier can certify it. */
final class PfsCoverageManifest
{
    public const int FORMAT_VERSION=1;
    public const int VERIFIER_VERSION=1;
    public static function decode(string $json):array
    {
        $data=json_decode($json,true,flags:JSON_THROW_ON_ERROR);
        if(!is_array($data)||($data['formatVersion']??null)!==self::FORMAT_VERSION||!is_array($data['catalogSources']??null)||!is_array($data['expectedEvents']??null)){
            throw new \InvalidArgumentException('Unsupported or malformed PFS coverage manifest.');
        }
        return $data;
    }
    public static function hash(array $manifest):string
    {
        unset($manifest['generatedAt']);
        $normalize=static function(mixed $value)use(&$normalize):mixed {if(!is_array($value)){return $value;}if(!array_is_list($value)){ksort($value);}return array_map($normalize,$value);};
        return hash('sha256',json_encode($normalize($manifest),JSON_THROW_ON_ERROR));
    }
}
