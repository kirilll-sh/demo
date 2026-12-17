<?php
declare(strict_types=1);

namespace App\Repository;

use PDO;
use PDOException;

final class LeadRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * @param array{
     *   name: string,
     *   phone: string,
     *   channel: string,
     *   layout: string,
     *   sizeSummary: string,
     *   specs: array<string, mixed>,
     *   priceMin: int,
     *   priceMax: int,
     *   timeline: string,
     *   utm: array<string, string>
     * } $lead
     */
    public function create(array $lead): string
    {
        $stmt = $this->pdo->prepare('
            INSERT INTO leads (
                order_code, name, phone, channel, layout, size_summary,
                specs_json, price_min, price_max, timeline, utm_json
            ) VALUES (
                :order_code, :name, :phone, :channel, :layout, :size_summary,
                :specs_json, :price_min, :price_max, :timeline, :utm_json
            )
        ');

        $orderCode = '';
        $specsJson = json_encode($lead['specs'], JSON_UNESCAPED_UNICODE);
        $utmJson = json_encode($lead['utm'], JSON_UNESCAPED_UNICODE);

        for ($attempt = 0; $attempt < 3; $attempt++) {
            $orderCode = $this->generateUniqueOrderCode();
            try {
                $stmt->execute([
                    ':order_code'   => $orderCode,
                    ':name'         => $lead['name'],
                    ':phone'        => $lead['phone'],
                    ':channel'      => $lead['channel'],
                    ':layout'       => $lead['layout'],
                    ':size_summary' => $lead['sizeSummary'],
                    ':specs_json'   => $specsJson,
                    ':price_min'    => $lead['priceMin'],
                    ':price_max'    => $lead['priceMax'],
                    ':timeline'     => $lead['timeline'],
                    ':utm_json'     => $utmJson,
                ]);
                break;
            } catch (PDOException $e) {
                if ($e->getCode() === '23000' && $attempt < 2) {
                    continue;
                }
                throw $e;
            }
        }

        return $orderCode;
    }

    private function generateUniqueOrderCode(): string
    {
        $checkStmt = $this->pdo->prepare('SELECT 1 FROM leads WHERE order_code = ? LIMIT 1');
        for ($i = 0; $i < 15; $i++) {
            $code = 'МК-' . random_int(1000, 9999);
            $checkStmt->execute([$code]);
            if ($checkStmt->fetchColumn() === false) {
                return $code;
            }
        }

        return 'МК-' . random_int(100000, 999999);
    }
}
