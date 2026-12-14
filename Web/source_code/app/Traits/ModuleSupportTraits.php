<?php

namespace App\Traits;

use App\Support\ConditionalTraitRegistry;

trait ModuleSupportTraits
{
    protected array $traits = [];

    public function initializeSupportsConditionalTraits(): void
    {
        $this->traits = ConditionalTraitRegistry::forModel($this);
    }

    public function __call($method, $arguments)
    {
        foreach ($this->traits as $trait) {
            if (method_exists($trait, $method)) {
                return $trait->$method(...$arguments);
            }
        }

        return parent::__call($method, $arguments);
    }
}
