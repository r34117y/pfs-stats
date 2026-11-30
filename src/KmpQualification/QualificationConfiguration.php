<?php

declare(strict_types=1);
namespace App\KmpQualification;
use Symfony\Component\HttpKernel\Exception\{BadRequestHttpException,UnprocessableEntityHttpException};
final readonly class QualificationConfiguration
{
    public static function validate(array $input):array
    {
        $allowed=['name','gpFrom','gpTo','pfsFrom','pfsTo','clubGamesFrom','clubGamesTo','minClubGames','teamSizes','expectedRevision'];
        if(array_diff(array_keys($input),$allowed)){throw new BadRequestHttpException('Unexpected configuration fields; ranking overrides are not accepted.');}
        if(!is_string($input['name']??null)){throw new BadRequestHttpException('name is required.');}$input['name']=trim($input['name']);if($input['name']===''||str_contains($input['name'],"\0")||mb_strlen($input['name'])>120){throw new UnprocessableEntityHttpException('name must contain 1–120 characters.');}
        foreach(['gp','pfs','clubGames'] as $period){foreach(['From','To'] as $suffix){$k=$period.$suffix;$v=$input[$k]??null;$d=is_string($v)&&preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D',$v)&&!str_starts_with($v,'0000-')?\DateTimeImmutable::createFromFormat('!Y-m-d',$v):false;if(!$d||$d->format('Y-m-d')!==$v){throw new BadRequestHttpException('Invalid date: '.$k);}}if($input[$period.'From']>$input[$period.'To']){throw new UnprocessableEntityHttpException('Date range reversed: '.$period);}}
        if(!is_int($input['minClubGames']??null)||$input['minClubGames']<0||$input['minClubGames']>2147483647){throw new UnprocessableEntityHttpException('minClubGames must be a nonnegative integer.');}
        if(!is_array($input['teamSizes']??null)||!array_is_list($input['teamSizes'])||!$input['teamSizes']){throw new UnprocessableEntityHttpException('teamSizes must be a nonempty list.');}
        foreach($input['teamSizes'] as $v){if(!is_int($v)||$v<1||$v>2147483647){throw new UnprocessableEntityHttpException('Every team size must be a positive integer.');}}
        unset($input['expectedRevision']);return $input;
    }
}
