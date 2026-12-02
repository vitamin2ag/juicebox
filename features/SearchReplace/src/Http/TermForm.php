<?php

declare(strict_types=1);

namespace Vitamin2\Juicebox\Features\SearchReplace\Http;

use Override;
use Statamic\Fieldtypes\Terms;

/**
 * The form a term opens in a stack with: the one Statamic's terms fieldtype opens its terms with.
 * It reads only the form getters of the fieldtype.
 * It lives outside `src/Fieldtypes`, so it is not registered as a fieldtype.
 */
class TermForm extends Terms
{
    /**
     * @return array{formComponent: string, formComponentProps: array<string, string>, formStackSize: string|null}
     */
    #[Override]
    public function toArray(): array
    {
        return [
            'formComponent' => $this->getFormComponent(),
            'formComponentProps' => $this->getFormComponentProps(),
            'formStackSize' => $this->getFormStackSize(),
        ];
    }
}
