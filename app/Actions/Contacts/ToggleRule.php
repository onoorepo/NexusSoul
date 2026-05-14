<?php

namespace App\Actions\Contacts;

use App\Models\ContactRule;

class ToggleRule
{
    /**
     * Enable or disable a behavior rule.
     */
    public function execute(int $ruleId): ContactRule
    {
        $rule = ContactRule::findOrFail($ruleId);
        $rule->update(['is_active' => !$rule->is_active]);

        return $rule;
    }
}
