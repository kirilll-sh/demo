<?php
declare(strict_types=1);

namespace App\Repository;

use App\Service\PricingCalculator;
use PDO;

final class PricingRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * @param array<string, mixed> $defaultPricing
     * @return array{
     *   pricing: array<string, mixed>,
     *   options: array<string, list<array<string, mixed>>>,
     *   activeKeys: array<string, list<string>>
     * }
     */
    public function load(array $defaultPricing = []): array
    {
        $pricing = array_replace_recursive([
            'basePerMeter'    => PricingCalculator::DEFAULT_PRICING['basePerMeter'],
            'islandPerMeter'  => PricingCalculator::DEFAULT_PRICING['islandPerMeter'],
            'cornerModuleFee' => PricingCalculator::DEFAULT_PRICING['cornerModuleFee'],
            'spread'          => PricingCalculator::DEFAULT_PRICING['spread'],
            'heightCoeff'     => [],
            'facadeCoeff'     => [],
            'countertopCoeff' => [],
            'hardwareCoeff'   => [],
            'extras'          => [],
        ], $defaultPricing);

        $baseStmt = $this->pdo->query('SELECT param_key, value FROM pricing_base');
        if ($baseStmt !== false) {
            foreach ($baseStmt->fetchAll() as $row) {
                $pricing[(string) $row['param_key']] = (float) $row['value'];
            }
        }

        $catMap = [
            'height'     => 'heightCoeff',
            'facade'     => 'facadeCoeff',
            'countertop' => 'countertopCoeff',
            'hardware'   => 'hardwareCoeff',
            'extras'     => 'extras',
        ];

        $hasRows = [];
        /** @var array<string, list<string>> $activeKeys */
        $activeKeys = [];
        /** @var array<string, list<array<string, mixed>>> $options */
        $options = [];

        $optStmt = $this->pdo->query(
            'SELECT category, option_key, title, note, badge, image_path, price_type, price_value, is_active FROM quiz_options ORDER BY sort_order ASC'
        );
        if ($optStmt !== false) {
            foreach ($optStmt->fetchAll() as $row) {
                $cat = (string) $row['category'];
                $hasRows[$cat] = true;
                $activeKeys[$cat] ??= [];
                $options[$cat] ??= [];
                if ((int) $row['is_active'] !== 1) {
                    continue;
                }

                $optKey = (string) $row['option_key'];
                $activeKeys[$cat][] = $optKey;
                $options[$cat][] = [
                    'category'    => $cat,
                    'option_key'  => $optKey,
                    'title'       => $row['title'],
                    'note'        => $row['note'],
                    'badge'       => $row['badge'],
                    'image_path'  => $row['image_path'],
                    'price_type'  => $row['price_type'],
                    'price_value' => $row['price_value'],
                ];

                if (isset($catMap[$cat]) && $row['price_type'] !== 'none') {
                    $mapKey = $catMap[$cat];
                    if (!is_array($pricing[$mapKey] ?? null)) {
                        $pricing[$mapKey] = [];
                    }
                    $pricing[$mapKey][$optKey] = (float) $row['price_value'];
                }
            }
        }

        foreach (PricingCalculator::DEFAULT_ACTIVE_KEYS as $cat => $fallbackKeys) {
            if (empty($hasRows[$cat])) {
                $activeKeys[$cat] = $fallbackKeys;
                if (isset($catMap[$cat])) {
                    $mapKey = $catMap[$cat];
                    $pricing[$mapKey] = PricingCalculator::DEFAULT_PRICING[$mapKey];
                }
            }
        }

        return [
            'pricing'    => $pricing,
            'options'    => $options,
            'activeKeys' => $activeKeys,
        ];
    }
}
