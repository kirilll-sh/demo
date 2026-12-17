<?php
declare(strict_types=1);

namespace App\Service;

final class PricingCalculator
{
    /** @var array<string, mixed> */
    public const DEFAULT_PRICING = [
        'basePerMeter'    => 44000.0,
        'islandPerMeter'  => 54000.0,
        'cornerModuleFee' => 12000.0,
        'spread'          => 0.075,
        'heightCoeff'     => ['standard' => 1.0, 'ceiling' => 1.18],
        'facadeCoeff'     => ['mdf' => 1.0, 'fenix' => 1.14, 'veneer' => 1.28, 'consult' => 1.07],
        'countertopCoeff' => ['hpl' => 1.0, 'compact' => 1.16, 'acrylic' => 1.26, 'quartz' => 1.42],
        'hardwareCoeff'   => ['standard' => 1.0, 'blum' => 1.15, 'gola' => 1.22],
        'extras'          => ['led' => 14000.0, 'tall' => 28000.0, 'cornerMech' => 24000.0, 'appliances' => 12000.0],
    ];

    /** @var array<string, list<string>> */
    public const DEFAULT_ACTIVE_KEYS = [
        'layout'     => ['straight', 'corner', 'u', 'island'],
        'timeline'   => ['soon', 'rough', 'estimate'],
        'height'     => ['standard', 'ceiling'],
        'facade'     => ['mdf', 'fenix', 'veneer', 'consult'],
        'countertop' => ['hpl', 'compact', 'acrylic', 'quartz'],
        'hardware'   => ['standard', 'blum', 'gola'],
        'extras'     => ['led', 'tall', 'cornerMech', 'appliances'],
    ];

    /**
     * @param array{
     *   wallA: float,
     *   wallB: float,
     *   wallC: float,
     *   islandLen: float,
     *   height: string,
     *   facade: string,
     *   countertop: string,
     *   hardware: string,
     *   extras: list<string>
     * } $specs
     * @param array<string, mixed> $pricingConfig
     * @param array<string, list<string>> $activeKeys
     * @return array{
     *   layout: string,
     *   timeline: string,
     *   specs: array{
     *     wallA: float,
     *     wallB: float,
     *     wallC: float,
     *     islandLen: float,
     *     height: string,
     *     facade: string,
     *     countertop: string,
     *     hardware: string,
     *     extras: list<string>
     *   },
     *   sizeSummary: string,
     *   priceMin: int,
     *   priceMax: int
     * }
     */
    public function calculate(
        string $layout,
        string $timeline,
        array $specs,
        array $pricingConfig = [],
        array $activeKeys = []
    ): array {
        $pricing = array_replace_recursive(self::DEFAULT_PRICING, $pricingConfig);
        $allowedKeys = array_replace(self::DEFAULT_ACTIVE_KEYS, $activeKeys);

        $pickValid = static function (string $value, array $allowed, string $fallback): string {
            if (in_array($value, $allowed, true)) {
                return $value;
            }
            return $allowed[0] ?? $fallback;
        };

        $layout = $pickValid($layout, $allowedKeys['layout'], 'straight');
        $timeline = $pickValid($timeline, $allowedKeys['timeline'], 'soon');

        $specs['wallA'] = max(1.0, min(10.0, (float) $specs['wallA']));
        $specs['wallB'] = max(1.0, min(10.0, (float) $specs['wallB']));
        $specs['wallC'] = max(1.0, min(10.0, (float) $specs['wallC']));
        $specs['islandLen'] = max(1.0, min(5.0, (float) $specs['islandLen']));

        $specs['height'] = $pickValid($specs['height'], $allowedKeys['height'], 'standard');
        $specs['facade'] = $pickValid($specs['facade'], $allowedKeys['facade'], 'mdf');
        $specs['countertop'] = $pickValid($specs['countertop'], $allowedKeys['countertop'], 'hpl');
        $specs['hardware'] = $pickValid($specs['hardware'], $allowedKeys['hardware'], 'standard');

        $allowedExtras = $allowedKeys['extras'];
        $specs['extras'] = array_values(array_filter(
            $specs['extras'],
            static function (string $extraKey) use ($allowedExtras, $layout): bool {
                if (!in_array($extraKey, $allowedExtras, true)) {
                    return false;
                }
                if ($extraKey === 'cornerMech' && $layout !== 'corner' && $layout !== 'u') {
                    return false;
                }
                return true;
            }
        ));

        $wallA = $specs['wallA'];
        $wallB = $specs['wallB'];
        $wallC = $specs['wallC'];
        $islandLen = $specs['islandLen'];

        $linearMeters = $wallA;
        $cornersCount = 0;
        $sizeSummary = number_format($wallA, 1, '.', '') . ' м';

        if ($layout === 'corner') {
            $linearMeters = max(2.4, $wallA + $wallB - 0.6);
            $cornersCount = 1;
            $sizeSummary = number_format($wallA, 1, '.', '') . ' × ' . number_format($wallB, 1, '.', '') . ' м';
        } elseif ($layout === 'u') {
            $linearMeters = max(3.6, $wallA + $wallB + $wallC - 1.2);
            $cornersCount = 2;
            $sizeSummary = number_format($wallA, 1, '.', '')
                . ' × ' . number_format($wallB, 1, '.', '')
                . ' × ' . number_format($wallC, 1, '.', '') . ' м';
        } elseif ($layout === 'island') {
            $linearMeters = $wallA;
            $sizeSummary = number_format($wallA, 1, '.', '') . ' м + остров ' . number_format($islandLen, 1, '.', '') . ' м';
        }

        $basePerMeter = (float) ($pricing['basePerMeter'] ?? 44000.0);
        $islandPerMeter = (float) ($pricing['islandPerMeter'] ?? 54000.0);
        $cornerModuleFee = (float) ($pricing['cornerModuleFee'] ?? 12000.0);

        $baseCost = $linearMeters * $basePerMeter;
        if ($layout === 'island') {
            $baseCost += $islandLen * $islandPerMeter;
        }
        $baseCost += $cornersCount * $cornerModuleFee;

        /** @var array<string, float> $heightCoeff */
        $heightCoeff = is_array($pricing['heightCoeff'] ?? null) ? $pricing['heightCoeff'] : [];
        /** @var array<string, float> $facadeCoeff */
        $facadeCoeff = is_array($pricing['facadeCoeff'] ?? null) ? $pricing['facadeCoeff'] : [];
        /** @var array<string, float> $countertopCoeff */
        $countertopCoeff = is_array($pricing['countertopCoeff'] ?? null) ? $pricing['countertopCoeff'] : [];
        /** @var array<string, float> $hardwareCoeff */
        $hardwareCoeff = is_array($pricing['hardwareCoeff'] ?? null) ? $pricing['hardwareCoeff'] : [];
        /** @var array<string, float> $extrasPrices */
        $extrasPrices = is_array($pricing['extras'] ?? null) ? $pricing['extras'] : [];

        $multiplier =
            (float) ($heightCoeff[$specs['height']] ?? 1.0) *
            (float) ($facadeCoeff[$specs['facade']] ?? 1.0) *
            (float) ($countertopCoeff[$specs['countertop']] ?? 1.0) *
            (float) ($hardwareCoeff[$specs['hardware']] ?? 1.0);

        $extrasCost = 0.0;
        foreach ($specs['extras'] as $extraKey) {
            $extrasCost += (float) ($extrasPrices[$extraKey] ?? 0.0);
        }

        $midPrice = $baseCost * $multiplier + $extrasCost;
        $spread = max(0.0, min(0.5, (float) ($pricing['spread'] ?? 0.075)));

        $priceMin = max(0, (int) (round(($midPrice * (1.0 - $spread)) / 5000.0) * 5000));
        $priceMax = max($priceMin, (int) (round(($midPrice * (1.0 + $spread)) / 5000.0) * 5000));

        return [
            'layout'      => $layout,
            'timeline'    => $timeline,
            'specs'       => $specs,
            'sizeSummary' => $sizeSummary,
            'priceMin'    => $priceMin,
            'priceMax'    => $priceMax,
        ];
    }
}
