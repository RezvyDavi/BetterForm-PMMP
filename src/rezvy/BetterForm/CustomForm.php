<?php

declare(strict_types = 1);

namespace rezvy\BetterForm;

use pocketmine\form\FormValidationException;
use pocketmine\player\Player;
use function count;
use function var_dump;

class CustomForm extends Form {

    private array $labelMap = [];
    private array $validationMethods = [];
    /** @var (callable(Player, CustomFormResponse): void)|null */
    private $onSubmitCallback = null;

    /**
     * @param callable|null $callable
     */
    public function __construct(?callable $callable) {
        parent::__construct($callable);
        $this->data["type"] = "custom_form";
        $this->data["title"] = "";
        $this->data["content"] = [];
    }

    public function onSubmit(callable $callback): self
    {
        $this->onSubmitCallback = $callback;
        return $this;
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

        if ($this->onSubmitCallback !== null) {
            $response = new CustomFormResponse($data);
            ($this->onSubmitCallback)($player, $response);
            return;
        }

        $callable = $this->getCallable();
        if ($callable !== null) {
            $callable($player, $data);
        }
    }

    public function processData(&$data) : void {
        if($data !== null && !is_array($data)) {
            throw new FormValidationException("Expected an array response, got " . gettype($data));
        }
        if(is_array($data)) {
			$actual = count($data);
			$expected = count($this->validationMethods);
            if($actual > $expected) {
                throw new FormValidationException("Too many result elements, expected $expected, got $actual");
            }elseif($actual < $expected){
				//In 1.21.70, the client doesn't send nulls for labels, so we need to polyfill them here to
				//maintain the old behaviour
				$noLabelsIndexMapping = [];
				foreach($this->data["content"] as $index => ["type" => $r]){
					if($r !== "label"){
						$noLabelsIndexMapping[] = $index;
					}
				}
				$expectedWithoutLabels = count($noLabelsIndexMapping);
				if($actual !== $expectedWithoutLabels){
					throw new FormValidationException("Wrong number of result elements, expected either " .
						$expected .
						" (with label values, <1.21.70) or " .
						$expectedWithoutLabels .
						" (without label values, >=1.21.70), got " .
						$actual
					);
				}

				//polyfill the missing nulls
				$mappedData = array_fill(0, $expected, null);
				foreach($data as $givenIndex => $value){
					$internalIndex = $noLabelsIndexMapping[$givenIndex] ?? null;
					if($internalIndex === null){
						throw new FormValidationException("Can't map given offset $givenIndex to an internal element offset (while correcting for labels)");
					}
					//set the appropriate values according to the given index
					//this could (?) still leave unexpected nulls, but the validation below will catch that
					$mappedData[$internalIndex] = $value;
				}
				if(count($mappedData) !== $expected){
					throw new FormValidationException("This should always match");
				}
				$data = $mappedData;
			}
            $new = [];
            foreach($data as $i => $v) {
                $validationMethod = $this->validationMethods[$i] ?? null;
                if($validationMethod === null) {
                    throw new FormValidationException("Invalid element " . $i);
                }
                if(!$validationMethod($v)) {
                    throw new FormValidationException("Invalid type given for element " . $this->labelMap[$i]);
                }
                $new[$this->labelMap[$i]] = $v;
            }
            $data = $new;
        }
    }

    /**
     * @param string $title
     * @return $this
     */
    public function setTitle(string $title) : self {
        $this->data["title"] = $title;
        return $this;
    }

    /**
     * @return string
     */
    public function getTitle() : string {
        return $this->data["title"];
    }

    /**
     * @param string $text
     * @param string|null $label
     * @return $this
     */
    public function addLabel(string $text, ?string $label = null) : self {
        $this->addContent(["type" => "label", "text" => $text]);
        $this->labelMap[] = $label ?? count($this->labelMap);
        $this->validationMethods[] = static fn($v) => $v === null;
        return $this;
    }

    /**
     * @param string $text
     * @param bool|null $default
     * @param string|null $label
     * @return $this
     */
    public function addToggle(string $text, bool $default = null, ?string $label = null) : self {
        $content = ["type" => "toggle", "text" => $text];
        if($default !== null) {
            $content["default"] = $default;
        }
        $this->addContent($content);
        $this->labelMap[] = $label ?? count($this->labelMap);
        $this->validationMethods[] = static fn($v) => is_bool($v);
        return $this;
    }

    /**
     * @param string $text
     * @param int $min
     * @param int $max
     * @param int $step
     * @param int $default
     * @param string|null $label
     * @return $this
     */
    public function addSlider(string $text, int $min, int $max, int $step = -1, int $default = -1, ?string $label = null) : self {
        $content = ["type" => "slider", "text" => $text, "min" => $min, "max" => $max];
        if($step !== -1) {
            $content["step"] = $step;
        }
        if($default !== -1) {
            $content["default"] = $default;
        }
        $this->addContent($content);
        $this->labelMap[] = $label ?? count($this->labelMap);
        $this->validationMethods[] = static fn($v) => (is_float($v) || is_int($v)) && $v >= $min && $v <= $max;
        return $this;
    }

    /**
     * @param string $text
     * @param array $steps
     * @param int $defaultIndex
     * @param string|null $label
     * @return $this
     */
    public function addStepSlider(string $text, array $steps, int $defaultIndex = -1, ?string $label = null) : self {
        $content = ["type" => "step_slider", "text" => $text, "steps" => $steps];
        if($defaultIndex !== -1) {
            $content["default"] = $defaultIndex;
        }
        $this->addContent($content);
        $this->labelMap[] = $label ?? count($this->labelMap);
        $this->validationMethods[] = static fn($v) => is_int($v) && isset($steps[$v]);
        return $this;
    }

    /**
     * @param string $text
     * @param array $options
     * @param int|null $default
     * @param string|null $label
     * @return $this
     */
    public function addDropdown(string $text, array $options, int $default = null, ?string $label = null) : self {
        $this->addContent(["type" => "dropdown", "text" => $text, "options" => $options, "default" => $default]);
        $this->labelMap[] = $label ?? count($this->labelMap);
        $this->validationMethods[] = static fn($v) => is_int($v) && isset($options[$v]);
        return $this;
    }

    /**
     * @param string $text
     * @param string $placeholder
     * @param string|null $default
     * @param string|null $label
     * @return $this
     */
    public function addInput(string $text, string $placeholder = "", string $default = null, ?string $label = null) : self {
        $this->addContent(["type" => "input", "text" => $text, "placeholder" => $placeholder, "default" => $default]);
        $this->labelMap[] = $label ?? count($this->labelMap);
        $this->validationMethods[] = static fn($v) => is_string($v);
        return $this;
    }

    /**
     * @param array $content
     * @return $this
     */
    private function addContent(array $content) : self {
        $this->data["content"][] = $content;
        return $this;
    }

    /**
     * Fluent helper to add an input field (key/name as first parameter).
     */
    public function addInputField(string $key, string $text, string $placeholder = "", ?string $default = null): self
    {
        return $this->addInput($text, $placeholder, $default, $key);
    }

    /**
     * Fluent helper to add a toggle field (key/name as first parameter).
     */
    public function addToggleField(string $key, string $text, ?bool $default = null): self
    {
        return $this->addToggle($text, $default, $key);
    }

    /**
     * Fluent helper to add a slider field (key/name as first parameter).
     */
    public function addSliderField(string $key, string $text, int $min, int $max, int $step = -1, int $default = -1): self
    {
        return $this->addSlider($text, $min, $max, $step, $default, $key);
    }

    /**
     * Fluent helper to add a step slider field (key/name as first parameter).
     */
    public function addStepSliderField(string $key, string $text, array $steps, int $defaultIndex = -1): self
    {
        return $this->addStepSlider($text, $steps, $defaultIndex, $key);
    }

    /**
     * Fluent helper to add a dropdown field (key/name as first parameter).
     */
    public function addDropdownField(string $key, string $text, array $options, ?int $default = null): self
    {
        return $this->addDropdown($text, $options, $default, $key);
    }

}
