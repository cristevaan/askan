# Blade + Minimal Alpine.js with Shared Domain Services

Phase 1 (MVP) uses server-rendered Laravel Blade, Tailwind CSS v4, and minimal Alpine.js—without Livewire or a heavy auth starter kit—while isolating core **Ticket**, quota, status-transition, and notification rules inside a domain service layer. Keeping controllers and views thin ensures the Phase 2 REST API (`/api/v1/`) can invoke the exact same business logic without duplicating validation or state rules, and targets PostgreSQL 15+ in production with portable Eloquent migrations runnable on SQLite for local tests.

## Considered Options

- **Livewire**: Speeds up rich SPA-like interactivity, but couples interaction state to Livewire components that cannot be reused by external REST API clients or embedded widgets in Phase 2.
- **Auth starter kits (Breeze / Jetstream)**: Introduces unnecessary scaffolding, multi-feature boilerplate, and conventions we would have to strip out for solo-**Admin** role rules and suspended-account handling.
