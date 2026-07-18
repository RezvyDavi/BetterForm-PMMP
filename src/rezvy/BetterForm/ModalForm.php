<?php

declare(strict_types=1);

namespace rezvy\BetterForm;

use pocketmine\form\FormValidationException;
use pocketmine\player\Player;

class ModalForm extends Form
{

    /** @var string */
    private string $content = "";

    /** @var (callable(Player): void)|null */
    private $onYesCallback = null;
    /** @var (callable(Player): void)|null */
    private $onNoCallback = null;

    /**
     * @param callable|null $callable
     */
    public function __construct(?callable $callable)
    {
        parent::__construct($callable);
        $this->data["type"] = "modal";
        $this->data["title"] = "";
        $this->data["content"] = $this->content;
        $this->data["button1"] = "";
        $this->data["button2"] = "";
    }

    public function processData(&$data): void
    {
        if ($data !== null && !is_bool($data)) {
            throw new FormValidationException("Expected a boolean response, got " . gettype($data));
        }
    }

    public function handleResponse(Player $player, $data): void
    {
        if ($data === null) {
            if ($this->onCloseCallback !== null) {
                ($this->onCloseCallback)($player);
            } else {
                $callable = $this->getCallable();
                if ($callable !== null) {
                    $callable($player, null);
                }
            }
            return;
        }

        $this->processData($data);

        if ($data === true && $this->onYesCallback !== null) {
            ($this->onYesCallback)($player);
            return;
        }

        if ($data === false && $this->onNoCallback !== null) {
            ($this->onNoCallback)($player);
            return;
        }

        $callable = $this->getCallable();
        if ($callable !== null) {
            $callable($player, $data);
        }
    }

    /**
     * Callback when Yes/Button 1 is clicked.
     */
    public function onYes(callable $callback): self
    {
        $this->onYesCallback = $callback;
        return $this;
    }

    /**
     * Callback when No/Button 2 is clicked.
     */
    public function onNo(callable $callback): self
    {
        $this->onNoCallback = $callback;
        return $this;
    }

    /**
     * Alias to set Yes button text.
     */
    public function setYesButton(string $text): self
    {
        $this->data["button1"] = $text;
        return $this;
    }

    /**
     * Alias to set No button text.
     */
    public function setNoButton(string $text): self
    {
        $this->data["button2"] = $text;
        return $this;
    }

    /**
     * @param string $title
     * @return $this
     */
    public function setTitle(string $title): self
    {
        $this->data["title"] = $title;
        return $this;
    }

    /**
     * @return string
     */
    public function getTitle(): string
    {
        return $this->data["title"];
    }

    /**
     * @return string
     */
    public function getContent(): string
    {
        return $this->data["content"];
    }

    /**
     * @param string $content
     * @return $this
     */
    public function setContent(string $content): self
    {
        $this->data["content"] = $content;
        return $this;
    }

    /**
     * @param string $text
     * @return $this
     */
    public function setButton1(string $text): self
    {
        $this->data["button1"] = $text;
        return $this;
    }

    /**
     * @return string
     */
    public function getButton1(): string
    {
        return $this->data["button1"];
    }

    /**
     * @param string $text
     * @return $this
     */
    public function setButton2(string $text): self
    {
        $this->data["button2"] = $text;
        return $this;
    }

    /**
     * @return string
     */
    public function getButton2(): string
    {
        return $this->data["button2"];
    }
}
