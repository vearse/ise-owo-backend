# Domain layer

Add one folder per bounded context as implementation progresses (`Auth`, `Users`, `Jobs`, …).

Each domain may contain:

- `Actions/` — single-purpose invokable classes
- `Services/` — orchestration
- `Data/` — DTOs / value objects
- `Exceptions/` — domain-specific errors

Eloquent models can remain in `app/Models/` with namespaces, or move under the domain when the team standardizes.
