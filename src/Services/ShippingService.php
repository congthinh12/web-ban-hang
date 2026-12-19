<?php

declare(strict_types=1);

namespace App\Services;

final class ShippingService
{
    /**
     * @return array<string, array{code: string, label: string, eta: string, base_fee: float, free_threshold: float}>
     */
    public function getRegions(): array
    {
        return [
            'inner_city' => [
                'code' => 'inner_city',
                'label' => 'Nội thành TP.HCM & Hà Nội',
                'eta' => '1–2 ngày làm việc',
                'base_fee' => 25000.0,
                'free_threshold' => 2000000.0,
            ],
            'suburban' => [
                'code' => 'suburban',
                'label' => 'Ngoại thành & Khu vực lân cận',
                'eta' => '2–3 ngày làm việc',
                'base_fee' => 35000.0,
                'free_threshold' => 3000000.0,
            ],
            'province' => [
                'code' => 'province',
                'label' => 'Liên tỉnh toàn quốc',
                'eta' => '3–5 ngày làm việc',
                'base_fee' => 50000.0,
                'free_threshold' => 5000000.0,
            ],
        ];
    }

    public function normalizeRegion(string $region): string
    {
        $regions = $this->getRegions();
        return isset($regions[$region]) ? $region : 'inner_city';
    }

    /**
     * @return array{region: string, label: string, eta: string, fee: float, is_free: bool, free_threshold: float}
     */
    public function calculate(string $region, float $subtotal): array
    {
        $regions = $this->getRegions();
        $code = $this->normalizeRegion($region);
        $config = $regions[$code];

        $isFree = $subtotal >= $config['free_threshold'] || $subtotal <= 0.0;
        $fee = $isFree ? 0.0 : $config['base_fee'];

        return [
            'region' => $code,
            'label' => $config['label'],
            'eta' => $config['eta'],
            'fee' => $fee,
            'is_free' => $isFree,
            'free_threshold' => $config['free_threshold'],
        ];
    }
}
