<?php

declare(strict_types=1);

namespace rezvy\BetterForm;

use InvalidArgumentException;
use pocketmine\form\Form as IForm;
use pocketmine\player\Player;

abstract class Form implements IForm
{

    /** @var array */
    protected array $data = [];
    /** @var callable|null */
    private $callable;
    /** @var callable|null */
    protected $onCloseCallback = null;

    /**
     * @param callable|null $callable
     */
    public function __construct(?callable $callable)
    {
        $this->callable = $callable;
    }

    /**
     * @param Player $player
     * @throws InvalidArgumentException
     * @deprecated
     * @see Player::sendForm()
     */
    public function sendToPlayer(Player $player): void
    {
        $player->sendForm($this);
    }

    /**
     * Sends the form to the player (fluent helper).
     */
    public function send(Player $player): self
    {
        $player->sendForm($this);
        return $this;
    }

    /**
     * Set callback for when the form is closed/cancelled by the player.
     */
    public function onClose(callable $callback): self
    {
        $this->onCloseCallback = $callback;
        return $this;
    }

    public function getCallable(): ?callable
    {
        return $this->callable;
    }

    public function setCallable(?callable $callable)
    {
        $this->callable = $callable;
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
        $callable = $this->getCallable();
        if ($callable !== null) {
            $callable($player, $data);
        }
    }

    public function processData(&$data): void {}

    public function jsonSerialize(): array
    {
        return $this->data;
    }
}
