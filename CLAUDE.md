<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.5. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain—don't wait until you're stuck.

## Language

- All code must be written in English: class names, method names, variable names, table names, column names, routes, config keys, job names, and any other identifier.
- Exception: strings sent as messages to Chatwoot or WhatsApp (user-facing text) may be in Spanish.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Stack

This project uses **Tailwind CSS**, **Flowbite**, and **jQuery**. Alpine.js is not installed — do not use it.

- **Tailwind CSS** — utility-first styling.
- **Flowbite** — Tailwind component library. Imported via `import 'flowbite'` in `resources/js/app.js`.
- **jQuery** (`window.$` / `window.jQuery`) — DOM manipulation and AJAX. All interactive UI logic lives in `resources/js/app.js`.

Do not introduce Alpine.js directives (`x-data`, `x-bind`, `@click`, etc.).

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.

=== tests rules ===

# Test Enforcement

- Add or update tests for behavior and logic changes when a test provides meaningful regression coverage.
- Pure copy, styling, and layout-only changes do not require new or updated tests.
- When test coverage applies, run the affected tests and ensure they pass.
- Test the changed behavior and its important failure modes, but do not add tests beyond them.
- Read the `testing-best-practices` skill before writing tests.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== pest/core rules ===

# Pest

- This project uses Pest. Create tests with `php artisan make:test --pest {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.
- Do not delete tests or test files without approval. They are part of the application.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/pest` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

</laravel-boost-guidelines>

## Bot Architecture

This project is a WhatsApp bot for Página Web Guatemala, focused on presenting the IA Conversacional service and booking demo appointments.

### Message Pipeline (Chatwoot → Bot)

```
WhatsApp user → Chatwoot inbox → POST /api/chatwoot/webhook
  ↓ VerifyChatwootSignature (HMAC sha256, timestamp ± 5 min)
  ↓ ChatwootBotController::handle()
  ↓ RunAfterResponse middleware → returns 200 immediately
  ↓ (after response sent) dispatches job
```

Two job paths:
- `content_attributes.whatsapp_flow_response` present → `ProcessFlowSubmissionJob`
- Regular text message → `ProcessChatwootMessageJob`

Special event: `conversation_opened` → marks `BotConversation` as `handoff`, stops bot.

### Bot Tone & Persona

The bot speaks as a PWG team member, not as a virtual assistant. Key rules:
- Always say **PWG**, never "Página Web Guatemala".
- Use **tuteo** (tú). Greet by name. Use "con gusto", "claro", "perfecto".
- Never say "soy un asistente virtual", "seleccione una opción", "no entendí su solicitud".
- If something is unclear, ask naturally: "¿Me lo explicas un poco más?"
- If asked whether bot or human: "Soy el agente de IA de PWG, el mismo que podrías tener en tu negocio. Si prefieres, te paso con alguien del equipo." — no handoff unless they confirm.
- CTA button label: **"Agendar demo"** (never "Agendar cita").

### Bot Conversation Flow (ProcessChatwootMessageJob)

Gemini classifies each message into one category and returns `{categoria, mensaje}`:

| Category | Messages sent | Notes |
|---|---|---|
| `saludo` | 1 — interactive flow with Gemini greeting as body | Greeting + demo button in a single WhatsApp message |
| `informacion` | 2 — `INFO_MESSAGE` text + flow button | INFO_MESSAGE is a lorem ipsum placeholder; needs real content |
| `agendar` | 1 — flow button only | No preceding text |
| `identificacion` | 2 — Gemini answer + flow button | No handoff |
| `agente` | 1 — Gemini message + handoff | No flow button |
| `desconocido` | 2 — Gemini message + flow button | |

The flow button is sent after every non-handoff turn. For `saludo`, the Gemini text becomes the `body.text` of the interactive flow message (`ChatwootApiService::sendFlowButton($id, $phone, $bodyText)`).

Guards (before Gemini): message too long, too many bot messages → both trigger handoff with a friendly message.

### WhatsApp Flow Pipeline

```
User fills form in WhatsApp → submits
  → Chatwoot receives submission as message_created with content_attributes.whatsapp_flow_response
  → ChatwootBotController dispatches ProcessFlowSubmissionJob
  → Saves Appointment to DB
  → Creates Google Calendar event (with Google Meet link)
  → Sends confirmation message with date/time formatted in Spanish
  → Sends Google Meet link as second message
  → Handoff conversation
```

Flow screens: DATOS_EMPRESA (empresa, correo, mensajes) → DISPONIBILIDAD (fecha, hora).
`flow_token` is set to `conv_{chatwootConvId}` for correlation.

### Key Files

- `app/Jobs/ProcessChatwootMessageJob.php` — bot logic, Gemini routing, `INFO_MESSAGE` placeholder
- `app/Jobs/ProcessFlowSubmissionJob.php` — appointment saving, calendar event, confirmation
- `app/Services/GeminiService.php` — Gemini API call, system prompt, category definitions
- `app/Services/ChatwootApiService.php` — Chatwoot API + WhatsApp Cloud API (flow button)
- `app/Services/CalendarService.php` — Google Calendar event creation
- `app/Http/Controllers/Api/ChatwootBotController.php` — webhook entry, event routing
- `app/Http/Controllers/Api/WhatsAppFlowController.php` — flow screen navigation (not final submit)

## Git

- **Never commit without being explicitly asked.** Always wait for the user to say "haz commit" or equivalent before running `git commit`.

### Pending / Watch For

- `INFO_MESSAGE` in `ProcessChatwootMessageJob` is lorem ipsum — needs real content about IA Conversacional.
- System prompt is hardcoded in `GeminiService` — may move to DB for easier editing.
- `QUEUE_CONNECTION` must be `sync` on shared hosting (no persistent workers); jobs run via terminable middleware after response.
