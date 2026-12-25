<?php
namespace SportMatrix\Shop;
use Bitrix\Main\Type\DateTime;
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();
final class FeedbackService
{
    private const RATE_KEY='SM24_FEEDBACK_TIMES';

    public static function validate(array $input): array
    {
        $name=self::text($input['name']??null,1,80,false);
        $email=self::text($input['email']??null,3,254,false);
        $message=self::text($input['message']??null,10,2000,true);
        if (strlen($email)>254 || !filter_var($email,FILTER_VALIDATE_EMAIL))
            throw new \DomainException('Укажите корректный тестовый email.');
        if (($input['consent']??null)!=='Y') throw new \DomainException('Необходимо подтвердить условия учебной формы.');
        if (($input['website']??null)!=='') throw new \DomainException('Не удалось отправить форму.');
        return ['NAME'=>$name,'EMAIL'=>$email,'MESSAGE'=>$message];
    }

    private static function text($value,int $min,int $max,bool $multiline): string
    {
        if (!is_string($value) || strlen($value)>$max*4 || !mb_check_encoding($value,'UTF-8'))
            throw new \DomainException('Проверьте длину и формат полей.');
        $value=str_replace(["\r\n","\r"],"\n",$value);
        if (preg_match($multiline?'/[\x00-\x08\x0B-\x1F\x7F]/':'/[\x00-\x1F\x7F]/',$value))
            throw new \DomainException('Проверьте длину и формат полей.');
        $value=trim($value);
        if (mb_strlen($value,'UTF-8')<$min||mb_strlen($value,'UTF-8')>$max)
            throw new \DomainException('Проверьте длину и формат полей.');
        return $value;
    }

    /** Store only; no external messages, network calls or mailing. */
    public static function submit(array $input,int $userId,$session): int
    {
        $fields=self::validate($input);
        $now=time();
        $old=$session->get(self::RATE_KEY);
        $times=is_array($old)?array_values(array_filter($old,static fn($t)=>is_int($t)&&$t>$now-3600&&$t<=$now)):[];
        if (count($times)>=3 || ($times&&max($times)>$now-60))
            throw new \DomainException('Слишком частые обращения. Попробуйте позже.');
        $result=FeedbackTable::add($fields+['USER_ID'=>max(0,$userId),'CREATED_AT'=>new DateTime()]);
        if (!$result->isSuccess()) throw new \RuntimeException('Feedback storage failed');
        $times[]=$now;$session->set(self::RATE_KEY,$times);
        return (int)$result->getId();
    }
}
