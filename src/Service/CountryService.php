<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Country;
use App\Repository\CountryRepository;
use Psr\Log\LoggerInterface;
use Symfony\Component\Uid\Uuid;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class CountryService
{
    private const REST_COUNTRIES_URL = 'https://restcountries.com/v3.1/all?fields=name,cca3,region,subregion,population,independent,flags,currencies,demonyms';
    
    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly CountryRepository $countryRepository,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Fetches countries from REST Countries API and syncs with database
     * 
     * @return array{synced: int, updated: int, removed: int}
     */
    public function syncCountries(): array
    {
        try {
            $apiCountries = $this->fetchCountriesFromApi();
            return $this->syncWithDatabase($apiCountries);
        } catch (\Exception $e) {
            $this->logger->error('Failed to sync countries', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    }

    /**
     * Fetches country data from REST Countries API
     */
    private function fetchCountriesFromApi(): array
    {
        $response = $this->httpClient->request('GET', self::REST_COUNTRIES_URL, [
            'timeout' => 30,
            'headers' => [
                'Accept' => 'application/json',
                'User-Agent' => 'Symfony Country Sync/1.0',
            ],
            'verify_peer' => false,
            'verify_host' => false,
        ]);

        if ($response->getStatusCode() !== 200) {
            throw new \RuntimeException(sprintf(
                'Failed to fetch countries from API. Status: %d, Content: %s',
                $response->getStatusCode(),
                $response->getContent(false)
            ));
        }

        $data = $response->toArray();
        
        if (empty($data)) {
            throw new \RuntimeException('No country data received from API');
        }
        
        return $data;
    }

    /**
     * Syncs API data with database
     */
    private function syncWithDatabase(array $apiCountries): array
    {
        $stats = ['synced' => 0, 'updated' => 0, 'removed' => 0];
        
        // Get existing countries from database
        $existingCountries = $this->countryRepository->findAll();
        $existingUuids = array_map(fn(Country $c) => $c->getUuid(), $existingCountries);
        
        $apiUuids = [];
        
        foreach ($apiCountries as $apiCountry) {
            $uuid = $this->generateCountryUuid($apiCountry);
            $apiUuids[] = $uuid;
            
            $existingCountry = $this->countryRepository->findByUuid($uuid);
            
            if ($existingCountry) {
                // Update existing country if data has changed
                if ($this->updateCountryFromApiData($existingCountry, $apiCountry)) {
                    $this->countryRepository->save($existingCountry);
                    $stats['updated']++;
                }
            } else {
                // Create new country
                $newCountry = $this->createCountryFromApiData($apiCountry);
                $this->countryRepository->save($newCountry);
                $stats['synced']++;
            }
        }
        
        // Remove countries that no longer exist in API
        $uuidsToRemove = array_diff($existingUuids, $apiUuids);
        foreach ($uuidsToRemove as $uuid) {
            $country = $this->countryRepository->findByUuid($uuid);
            if ($country) {
                $this->countryRepository->remove($country);
                $stats['removed']++;
            }
        }
        
        return $stats;
    }

    /**
     * Creates a Country entity from API data
     */
    private function createCountryFromApiData(array $apiCountry): Country
    {
        $country = new Country();
        $this->mapApiDataToCountry($country, $apiCountry);
        return $country;
    }

    /**
     * Updates a Country entity from API data
     * Returns true if any changes were made
     */
    private function updateCountryFromApiData(Country $country, array $apiCountry): bool
    {
        $originalData = $this->getCountryData($country);
        $this->mapApiDataToCountry($country, $apiCountry);
        $newData = $this->getCountryData($country);
        
        return $originalData !== $newData;
    }

    /**
     * Maps API data to Country entity
     */
    private function mapApiDataToCountry(Country $country, array $apiCountry): void
    {
        $uuid = $this->generateCountryUuid($apiCountry);
        $country->setUuid($uuid);
        
        $country->setName($apiCountry['name']['common'] ?? 'Unknown');
        $country->setRegion($apiCountry['region'] ?? 'Unknown');
        $country->setSubRegion($apiCountry['subregion'] ?? null);
        $country->setDemonym($apiCountry['demonyms']['eng']['m'] ?? null);
        $country->setPopulation($apiCountry['population'] ?? 0);
        $country->setIndependent($apiCountry['independent'] ?? false);
        $country->setFlag($apiCountry['flags']['svg'] ?? $apiCountry['flags']['png'] ?? null);
        
        // Handle currency data
        $currencies = $apiCountry['currencies'] ?? [];
        if (!empty($currencies)) {
            $firstCurrency = reset($currencies);
            $country->setCurrencyName($firstCurrency['name'] ?? null);
            $country->setCurrencySymbol($firstCurrency['symbol'] ?? null);
        } else {
            $country->setCurrencyName(null);
            $country->setCurrencySymbol(null);
        }
    }

    /**
     * Generates a consistent UUID for a country based on its common name and cca3 code
     */
    private function generateCountryUuid(array $apiCountry): string
    {
        $identifier = ($apiCountry['cca3'] ?? '') . '_' . ($apiCountry['name']['common'] ?? '');
        return Uuid::v5(Uuid::fromString(Uuid::NAMESPACE_DNS), $identifier)->toRfc4122();
    }

    /**
     * Gets country data for comparison
     */
    private function getCountryData(Country $country): array
    {
        return [
            'name' => $country->getName(),
            'region' => $country->getRegion(),
            'subRegion' => $country->getSubRegion(),
            'demonym' => $country->getDemonym(),
            'population' => $country->getPopulation(),
            'independent' => $country->isIndependent(),
            'flag' => $country->getFlag(),
            'currencyName' => $country->getCurrencyName(),
            'currencySymbol' => $country->getCurrencySymbol(),
        ];
    }
}
