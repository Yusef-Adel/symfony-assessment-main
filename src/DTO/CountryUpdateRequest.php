<?php

declare(strict_types=1);

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

class CountryUpdateRequest
{
    #[Assert\Length(min: 1, max: 255)]
    public ?string $name = null;

    #[Assert\Length(min: 1, max: 100)]
    public ?string $region = null;

    #[Assert\Length(max: 100)]
    public ?string $subRegion = null;

    #[Assert\Length(max: 100)]
    public ?string $demonym = null;

    #[Assert\PositiveOrZero]
    public ?int $population = null;

    public ?bool $independent = null;

    public ?string $flag = null;

    public ?array $currency = null;
}
