<?php
declare(strict_types=1);
namespace GigHub\Services;

final class DemoBankCatalogue
{
    public function __construct(private readonly array $banks) {}

    public function name(string $code): string
    {
        $name = $this->banks[$code] ?? null;
        if (!preg_match('/\A[a-z_]{1,32}\z/D', $code) || !is_string($name)
            || trim($name) === '' || mb_strlen($name) > 100) {
            throw new BankingException('Choose an available demo bank.', 422);
        }
        return $name;
    }

    public function choices(): array { return $this->banks; }
}
