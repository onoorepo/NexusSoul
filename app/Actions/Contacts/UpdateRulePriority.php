<?php

namespace App\Actions\Contacts;

use App\Models\ContactRule;

class UpdateRulePriority
{
    /**
     * Update the priority of a behavior rule.
     */
    public function execute(int $ruleId, int $priority): ContactRule
    {
        $rule = ContactRule::findOrFail($ruleId);
        $rule->update(['priority' => $priority]);

        return $rule;
    }
}
