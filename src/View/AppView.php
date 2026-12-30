<?php
declare(strict_types=1);

namespace App\View;

use Cake\View\View;

/**
 * Application View
 *
 * @property \Cake\View\Helper\FormHelper $Form
 */
class AppView extends View
{
    public function initialize(): void
    {
        parent::initialize();

        $this->Form->setTemplates([
            'inputContainer' => '<div class="field">{{content}}</div>',
            'inputContainerError' => '<div class="field">{{content}}{{error}}</div>',
            'error' => '<div class="error-message">{{content}}</div>',
            'errorList' => '{{content}}',
            'errorItem' => '{{text}}',
            'label' => '<label{{attrs}}>{{text}}</label>',
        ]);
    }
}
