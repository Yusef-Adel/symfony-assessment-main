<?php

declare(strict_types=1);

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

class CountryCreateRequest
{
    #[Assert\NotBlank]
    #[Assert\Uuid]
    public string $uuid;

    #[Assert\NotBlank]
    #[Assert\Length(min: 1, max: 255)]
    public string $name;

    #[Assert\NotBlank]
    #[Assert\Length(min: 1, max: 100)]
    public string $region;

    #[Assert\Length(max: 100)]
    public ?string $subRegion = null;

    #[Assert\Length(max: 100)]
    public ?string $demonym = null;

    #[Assert\NotNull]
    #[Assert\PositiveOrZero]
    public int $population;

    #[Assert\NotNull]
    public bool $independent;

    public ?string $flag = null;

    public ?array $currency = null;
}
