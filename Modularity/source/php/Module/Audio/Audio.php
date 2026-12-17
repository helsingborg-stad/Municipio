<?php

declare(strict_types=1);

namespace Modularity\Module\Audio;

class Audio extends \Modularity\Module
{
    public $slug = 'audio';
    public $supports = [];

    public function init()
    {
        $this->nameSingular = __('Audio', 'municipio');
        $this->namePlural = __('Audio', 'municipio');
        $this->description = __('Outputs an audio module.', 'modularity');
    }

    public function data(): array
    {
        $data = [];

        $fields = $this->getFields();

        $data['ID'] = $this->ID;
        $data['fileType'] = $fields['mod_audio_filetype'] ?? null;
        $isLocal = $data['fileType'] === 'local';
        $data['url'] = $fields[$isLocal ? 'mod_audio_local_file' : 'mod_audio_external_audio_url'] ?? '';
        if (empty($data['url'])) {
            $data['lang'] = (object) [
                'configurationTitle' => $this->nameSingular,
                'configurationMessage' => __('Choose an audio file or enter an external audio URL to display the player.', 'municipio'),
            ];
        }
        $data['requiresAcceptance'] = !$isLocal && !empty($data['url']);
        $data['alignment'] = $fields['mod_audio_alignment'] ?? 'start';
        $data['acceptanceLabels'] = $data['requiresAcceptance']
            ? \Modularity\Helper\AcceptanceLabels::getLabels()
            : null;

        return $data;
    }
}
