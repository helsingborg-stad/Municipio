<?php

namespace ComponentLibrary\Component\Chat__footer;

class Chat__footer extends \ComponentLibrary\Component\BaseController
{
    public function init()
    {
        extract($this->data);

        $this->data['classList'][] = $this->getBaseClass();
        $this->data['attributeList']['data-js-chat-footer'] = true;
    }
}
