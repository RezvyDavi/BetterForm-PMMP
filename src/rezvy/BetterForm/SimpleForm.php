<?php

declare(strict_types=1);

namespace rezvy\BetterForm;

use pocketmine\form\FormValidationException;
use pocketmine\player\Player;

class SimpleForm extends Form
{

    const IMAGE_TYPE_PATH = 0;
    const IMAGE_TYPE_URL = 1;

    /** @var string */
    private string $content = "";

    private array $labelMap = [];
    /** @var array */
    private array $buttonCallbacks = [];
    private ?int $submittedIndex = null;

    /**
     * @param callable|null $callable
     */
    public function __construct(?callable $callable)
    {
        parent::__construct($callable);
        $this->data["type"] = "form";
        $this->data["title"] = "";
        $this->data["content"] = $this->content;
        $this->data["buttons"] = [];
    }

    public function processData(&$data): void
    {
        if ($data !== null) {
            if (!is_int($data)) {
                throw new FormValidationException("Expected an integer response, got " . gettype($data));
            }
            $count = count($this->data["buttons"]);
            if ($data >= $count || $data < 0) {
                throw new FormValidationException("Button $data does not exist");
            }
            $this->submittedIndex = $data;
            $data = $this->labelMap[$data] ?? null;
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

        if ($this->submittedIndex !== null && isset($this->buttonCallbacks[$this->submittedIndex])) {
            $callback = $this->buttonCallbacks[$this->submittedIndex];
            if ($callback !== null) {
                $callback($player);
                return;
            }
        }

        $callable = $this->getCallable();
        if ($callable !== null) {
            $callable($player, $data);
        }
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
     * Adds a button to the simple form.
     * Supports:
     * - `addButton(string $text)`
     * - `addButton(string $text, callable $onClick)`
     * - `addButton(string $text, int $imageType, string $imagePath)`
     * - `addButton(string $text, int $imageType, string $imagePath, string $label)`
     * - `addButton(string $text, int $imageType, string $imagePath, callable $onClick)`
     * - `addButton(string $text, int $imageType, string $imagePath, string $label, callable $onClick)`
     *
     * @param string $text
     * @param int|callable $imageTypeOrOnClick
     * @param string $imagePath
     * @param string|callable|null $labelOrOnClick
     * @param callable|null $onClick
     * @return $this
     */
    public function addButton(string $text, $imageTypeOrOnClick = -1, string $imagePath = "", $labelOrOnClick = null, ?callable $onClick = null): self
    {
        $imageType = -1;
        $label = null;

        if (is_callable($imageTypeOrOnClick)) {
            $onClick = $imageTypeOrOnClick;
        } else {
            if (is_int($imageTypeOrOnClick)) {
                $imageType = $imageTypeOrOnClick;
            }
            if (is_callable($labelOrOnClick)) {
                $onClick = $labelOrOnClick;
            } elseif (is_string($labelOrOnClick)) {
                $label = $labelOrOnClick;
            }
        }

        $content = ["text" => $text];
        if ($imageType !== -1) {
            $content["image"]["type"] = $imageType === 0 ? "path" : "url";
            $content["image"]["data"] = $imagePath;
        }
        $this->data["buttons"][] = $content;

        $index = count($this->data["buttons"]) - 1;
        $this->labelMap[$index] = $label ?? $index;
        if ($onClick !== null) {
            $this->buttonCallbacks[$index] = $onClick;
        }

        return $this;
    }
}
