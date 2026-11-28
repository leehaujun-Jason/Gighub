<?php
declare(strict_types=1);
namespace GigHub\Services;

/** Bounded reauthentication attempts, independent of replaceable browser sessions. */
final class BankingPasswordThrottle
{
    public function __construct(private readonly string $directory) {}

    public function consume(int $owner, ?int $now = null): void
    {
        $now ??= time();
        $directory = $this->directory === '' ? false : realpath($this->directory);
        $project = realpath(dirname(__DIR__,2));
        if ($owner < 1 || $directory === false || !is_dir($directory) || is_link($this->directory)
            || ($project !== false && str_starts_with(strtolower(str_replace('\\','/',$directory)).'/',strtolower(str_replace('\\','/',$project)).'/'))) {
            throw new BankingException('Password confirmation is temporarily unavailable.',503);
        }
        $session = $_SESSION['banking_password_attempts'][$owner] ?? [];
        $session = is_array($session) ? array_values(array_filter($session,static fn($at) => is_int($at) && $at>$now-300 && $at<=$now)) : [];
        if (count($session)>=5) throw new BankingException('Too many password attempts. Wait five minutes before trying again.',429);
        $file = $directory.DIRECTORY_SEPARATOR.'banking-password-'.hash('sha256',(string)$owner).'.json';
        if (is_link($file)) throw new BankingException('Password confirmation is temporarily unavailable.',503);
        $handle = @fopen($file,'c+b');
        if ($handle === false) throw new BankingException('Password confirmation is temporarily unavailable.',503);
        try {
            if (!flock($handle,LOCK_EX)) throw new BankingException('Password confirmation is temporarily unavailable.',503);
            $contents = stream_get_contents($handle,4097);
            if ($contents === false || strlen($contents)>4096) throw new BankingException('Password confirmation is temporarily unavailable.',503);
            $attempts = $contents === '' ? [] : json_decode($contents,true);
            if (!is_array($attempts)) throw new BankingException('Password confirmation is temporarily unavailable.',503);
            $attempts = array_values(array_filter($attempts,static fn($at) => is_int($at) && $at>$now-300 && $at<=$now));
            if (count($attempts)>=5) throw new BankingException('Too many password attempts. Wait five minutes before trying again.',429);
            $attempts[]=$now;
            $encoded = json_encode($attempts,JSON_THROW_ON_ERROR);
            if (!rewind($handle) || !ftruncate($handle,0) || fwrite($handle,$encoded)!==strlen($encoded) || !fflush($handle)) {
                throw new BankingException('Password confirmation is temporarily unavailable.',503);
            }
            $session[]=$now;
            $_SESSION['banking_password_attempts'][$owner]=$session;
        } finally { flock($handle,LOCK_UN); fclose($handle); }
    }
}
