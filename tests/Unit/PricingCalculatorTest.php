<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Service\PricingCalculator;
use PHPUnit\Framework\TestCase;

final class PricingCalculatorTest extends TestCase
{
    private PricingCalculator $calculator;

    protected function setUp(): void
    {
        $this->calculator = new PricingCalculator();
    }

    public function testStraightKitchenCalculation(): void
    {
        $result = $this->calculator->calculate('straight', 'soon', [
            'wallA'      => 3.0,
            'wallB'      => 2.0,
            'wallC'      => 2.0,
            'islandLen'  => 1.8,
            'height'     => 'standard',
            'facade'     => 'mdf',
            'countertop' => 'hpl',
            'hardware'   => 'standard',
            'extras'     => ['led'],
        ]);

        // 3.0 * 44000 = 132000 + 14000 (led) = 146000; +-7.5% rounded to 5000
        self::assertSame('straight', $result['layout']);
        self::assertSame('3.0 м', $result['sizeSummary']);
        self::assertSame(135000, $result['priceMin']);
        self::assertSame(155000, $result['priceMax']);
    }

    public function testCornerMechanismIsStrippedForStraightAndIslandLayouts(): void
    {
        $straight = $this->calculator->calculate('straight', 'soon', [
            'wallA'      => 3.0,
            'wallB'      => 2.0,
            'wallC'      => 2.0,
            'islandLen'  => 1.8,
            'height'     => 'standard',
            'facade'     => 'mdf',
            'countertop' => 'hpl',
            'hardware'   => 'standard',
            'extras'     => ['cornerMech', 'led'],
        ]);

        self::assertSame(['led'], $straight['specs']['extras']);

        $corner = $this->calculator->calculate('corner', 'soon', [
            'wallA'      => 3.0,
            'wallB'      => 2.0,
            'wallC'      => 2.0,
            'islandLen'  => 1.8,
            'height'     => 'standard',
            'facade'     => 'mdf',
            'countertop' => 'hpl',
            'hardware'   => 'standard',
            'extras'     => ['cornerMech', 'led'],
        ]);

        self::assertSame(['cornerMech', 'led'], $corner['specs']['extras']);
        self::assertSame('3.0 × 2.0 м', $corner['sizeSummary']);
    }

    public function testDimensionsAreClampedToSafeBounds(): void
    {
        $result = $this->calculator->calculate('island', 'estimate', [
            'wallA'      => 999.0,
            'wallB'      => -5.0,
            'wallC'      => 0.0,
            'islandLen'  => 50.0,
            'height'     => 'ceiling',
            'facade'     => 'unknown_facade',
            'countertop' => 'quartz',
            'hardware'   => 'gola',
            'extras'     => ['nonexistent'],
        ]);

        self::assertSame(10.0, $result['specs']['wallA']);
        self::assertSame(1.0, $result['specs']['wallB']);
        self::assertSame(5.0, $result['specs']['islandLen']);
        self::assertSame('mdf', $result['specs']['facade']);
        self::assertSame([], $result['specs']['extras']);
        self::assertSame('10.0 м + остров 5.0 м', $result['sizeSummary']);
        self::assertGreaterThan($result['priceMin'], $result['priceMax']);
    }

    public function testULayoutSubtractsTwoCornersAndFormatsSummary(): void
    {
        $result = $this->calculator->calculate('u', 'rough', [
            'wallA'      => 3.0,
            'wallB'      => 2.5,
            'wallC'      => 2.0,
            'islandLen'  => 1.8,
            'height'     => 'standard',
            'facade'     => 'mdf',
            'countertop' => 'hpl',
            'hardware'   => 'standard',
            'extras'     => [],
        ]);

        self::assertSame('3.0 × 2.5 × 2.0 м', $result['sizeSummary']);
        // (3.0 + 2.5 + 2.0 - 1.2) * 44000 + 2 * 12000 = 6.3 * 44000 + 24000 = 301200
        self::assertSame(280000, $result['priceMin']);
        self::assertSame(325000, $result['priceMax']);
    }
}
