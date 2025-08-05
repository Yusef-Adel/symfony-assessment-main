<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: 'App\Repository\CountryRepository')]
#[ORM\Table(name: 'countries')]
#[ORM\Index(name: 'idx_uuid', columns: ['uuid'])]
class Country
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: Types::INTEGER)]
    #[Groups(['country:read'])]
    private ?int $id = null;

    #[ORM\Column(type: Types::STRING, length: 36, unique: true)]
    #[Assert\NotBlank]
    #[Assert\Uuid]
    #[Groups(['country:read', 'country:write'])]
    private string $uuid;

    #[ORM\Column(type: Types::STRING, length: 255)]
    #[Assert\NotBlank]
    #[Assert\Length(min: 1, max: 255)]
    #[Groups(['country:read', 'country:write'])]
    private string $name;

    #[ORM\Column(type: Types::STRING, length: 100)]
    #[Assert\NotBlank]
    #[Assert\Length(min: 1, max: 100)]
    #[Groups(['country:read', 'country:write'])]
    private string $region;

    #[ORM\Column(type: Types::STRING, length: 100, nullable: true)]
    #[Assert\Length(max: 100)]
    #[Groups(['country:read', 'country:write'])]
    private ?string $subRegion = null;

    #[ORM\Column(type: Types::STRING, length: 100, nullable: true)]
    #[Assert\Length(max: 100)]
    #[Groups(['country:read', 'country:write'])]
    private ?string $demonym = null;

    #[ORM\Column(type: Types::BIGINT)]
    #[Assert\NotNull]
    #[Assert\PositiveOrZero]
    #[Groups(['country:read', 'country:write'])]
    private int $population;

    #[ORM\Column(type: Types::BOOLEAN)]
    #[Assert\NotNull]
    #[Groups(['country:read', 'country:write'])]
    private bool $independent;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Groups(['country:read', 'country:write'])]
    private ?string $flag = null;

    #[ORM\Column(type: Types::STRING, length: 100, nullable: true)]
    #[Assert\Length(max: 100)]
    #[Groups(['country:read', 'country:write'])]
    private ?string $currencyName = null;

    #[ORM\Column(type: Types::STRING, length: 10, nullable: true)]
    #[Assert\Length(max: 10)]
    #[Groups(['country:read', 'country:write'])]
    private ?string $currencySymbol = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    #[Groups(['country:read'])]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    #[Groups(['country:read'])]
    private \DateTimeImmutable $updatedAt;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUuid(): string
    {
        return $this->uuid;
    }

    public function setUuid(string $uuid): self
    {
        $this->uuid = $uuid;
        $this->updateTimestamp();
        return $this;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): self
    {
        $this->name = $name;
        $this->updateTimestamp();
        return $this;
    }

    public function getRegion(): string
    {
        return $this->region;
    }

    public function setRegion(string $region): self
    {
        $this->region = $region;
        $this->updateTimestamp();
        return $this;
    }

    public function getSubRegion(): ?string
    {
        return $this->subRegion;
    }

    public function setSubRegion(?string $subRegion): self
    {
        $this->subRegion = $subRegion;
        $this->updateTimestamp();
        return $this;
    }

    public function getDemonym(): ?string
    {
        return $this->demonym;
    }

    public function setDemonym(?string $demonym): self
    {
        $this->demonym = $demonym;
        $this->updateTimestamp();
        return $this;
    }

    public function getPopulation(): int
    {
        return $this->population;
    }

    public function setPopulation(int $population): self
    {
        $this->population = $population;
        $this->updateTimestamp();
        return $this;
    }

    public function isIndependent(): bool
    {
        return $this->independent;
    }

    public function setIndependent(bool $independent): self
    {
        $this->independent = $independent;
        $this->updateTimestamp();
        return $this;
    }

    public function getFlag(): ?string
    {
        return $this->flag;
    }

    public function setFlag(?string $flag): self
    {
        $this->flag = $flag;
        $this->updateTimestamp();
        return $this;
    }

    public function getCurrencyName(): ?string
    {
        return $this->currencyName;
    }

    public function setCurrencyName(?string $currencyName): self
    {
        $this->currencyName = $currencyName;
        $this->updateTimestamp();
        return $this;
    }

    public function getCurrencySymbol(): ?string
    {
        return $this->currencySymbol;
    }

    public function setCurrencySymbol(?string $currencySymbol): self
    {
        $this->currencySymbol = $currencySymbol;
        $this->updateTimestamp();
        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    /**
     * Returns currency information as an array for JSON serialization
     */
    #[Groups(['country:read', 'country:write'])]
    public function getCurrency(): ?array
    {
        if ($this->currencyName === null && $this->currencySymbol === null) {
            return null;
        }

        return [
            'name' => $this->currencyName,
            'symbol' => $this->currencySymbol,
        ];
    }

    /**
     * Sets currency information from array (for JSON deserialization)
     */
    public function setCurrency(?array $currency): self
    {
        if ($currency === null) {
            $this->currencyName = null;
            $this->currencySymbol = null;
        } else {
            $this->currencyName = $currency['name'] ?? null;
            $this->currencySymbol = $currency['symbol'] ?? null;
        }
        $this->updateTimestamp();
        return $this;
    }

    private function updateTimestamp(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }
}