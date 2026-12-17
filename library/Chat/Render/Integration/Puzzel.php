<?php

namespace Municipio\Chat\Render\Integration;

use Municipio\Chat\Render\AssistantKey;
use WpService\WpService;

class Puzzel implements RenderIntegrationInterface {
    public function transform(array $data, array $assistant, WpService $wpService): array
    {
        $attributePrefix = $this->getAttributePrefix($assistant);

        $wpService->addFilter('WpSecurity/Csp', function($domains) {
            if (!is_array($domains)) {
                $domains = [];
            }

            $domains['connect-src'][] = 'https://*.puzzel.com';
            return $domains;
        });

        $data['attributeList'] = $data['attributeList'] ?? [];
        $data['attributeList'] = array_merge($data['attributeList'], [
            $attributePrefix . 'customer-id' => $assistant['customer_id'] ?? '',
            $attributePrefix . 'queue-key' => $assistant['queue_key'] ?? '',
            $attributePrefix . 'visual-queue-id' => $assistant['visual_queue_id'] ?? '',
            $attributePrefix . 'time-id' => $assistant['time_id'] ?? '',
            $attributePrefix . 'client-id' => $assistant['client_id'] ?? '',
            $attributePrefix . 'name' => $assistant['name'] ?? '',
            $attributePrefix . 'avatar' => $assistant['avatar'] ?? '',
        ]);

        return $data;
    }

    private function getAttributePrefix(array $assistant): string
    {
        return AssistantKey::attributePrefix((string) ($assistant['name'] ?? ''));
    }
}