<?php

declare(strict_types=1);

namespace rezvy\BetterForm;

use pocketmine\plugin\PluginBase;

class BetterForm extends PluginBase {

    public static function simple(string $title = "", string $content = ""): SimpleForm {
        $form = new SimpleForm(null);
        $form->setTitle($title);
        $form->setContent($content);
        return $form;
    }

    public static function modal(string $title = "", string $content = ""): ModalForm {
        $form = new ModalForm(null);
        $form->setTitle($title);
        $form->setContent($content);
        return $form;
    }

    public static function custom(string $title = ""): CustomForm {
        $form = new CustomForm(null);
        $form->setTitle($title);
        return $form;
    }

}
