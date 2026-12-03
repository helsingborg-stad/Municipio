<?php

declare(strict_types=1);

namespace Modularity\Module\Modal;

use Municipio\PostObject\PostObjectInterface;

/**
 * The view data for the content of a modal, read from the selected Modal Content post.
 */
class ModalContentViewData
{
    /**
     * Create the view data for a modal content post, or for no selected post.
     *
     * @return array{modalId: int, modalContentTitle: string|false, modalContent: string|false}
     */
    public function create(?PostObjectInterface $post): array
    {
        if ($post === null) {
            return ['modalId' => 0, 'modalContentTitle' => false, 'modalContent' => false];
        }

        return [
            'modalId'           => $post->getId(),
            'modalContentTitle' => $post->getTitle(),
            'modalContent'      => $post->getContent(),
        ];
    }
}
