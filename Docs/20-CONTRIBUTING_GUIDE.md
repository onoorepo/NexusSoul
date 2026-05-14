# 🤝 Contributing Guide: Extending NexusSoul

Welcome to the development of NexusSoul! This guide outlines how to add new capabilities to the system.

## 1. Adding a New "Tool" to NexusAgent
Tools are how the AI interacts with the real world (Web search, DB lookup, etc.).

1. **Create the Tool Class:** Place it in `app/Ai/Tools/`.
2. **Implement `execute()`:** This method should handle the logic and return a string.
3. **Define Metadata:** Every tool needs a name and description so the AI knows when to use it.
4. **Register:** Add the tool to the `$tools` array in `NexusAgent.php`.

```php
// Example: WeatherTool.php
public function execute(array $args): string {
    $city = $args['city'];
    return "The weather in {$city} is 25°C.";
}
```

## 2. Adding a New "Action"
Actions are for high-level logic orchestration (e.g., a new engagement mode).

1. **Create Action:** `app/Actions/NewEngagementAction.php`.
2. **Inject Services:** Use the constructor for `WhatsAppService` or `NexusAgent`.
3. **Register in Router:** Add a new case to the `match()` statement in `MessageRouterAction.php`.

## 3. Database Changes
1. **Migrations:** Always use `php artisan make:migration`.
2. **Models:** Ensure `fillable` properties are updated.
3. **Factories:** Add a factory for testing the new model.

## 4. Coding Standards
- **Clean Architecture:** Keep logic out of controllers. Use Actions or Services.
- **Strict Typing:** Use PHP 8.2+ property and return types.
- **Error Handling:** Wrap all API calls in `try/catch` blocks and log failures with `Log::error()`.
- **Naming:** 
    - Services: `XService.php`
    - Actions: `XAction.php`
    - Jobs: `XJob.php`

## 5. Testing Requirements
Before submitting a PR:
1. Ensure `php artisan test` passes.
2. Verify no secret keys are exposed in the code.
3. Update the relevant documentation in the `Docs/` folder.
