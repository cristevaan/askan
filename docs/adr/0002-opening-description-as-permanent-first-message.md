# Opening Description as the First Permanent Message

The opening description and optional attachments submitted when creating a **Ticket** are stored as the first **Message** in the **Ticket** thread rather than as a separate field on the **Ticket** itself. Every **Message** is permanent (append-only) for both the **Customer** and the **Admin**—while **Internal Notes** remain editable and deletable by the **Admin**—so attachments follow one uniform model and thread history stays consistent with sent notifications and audit trails.

## Considered Options

- **Separate `description` column on `tickets`**: Splits thread rendering, forces polymorphic attachment ownership across two models, and complicates unread and `last_message_at` tracking.
- **Editable Admin messages**: Risks divergence between what a **Customer** already read or received via notification and what remains on the thread; corrections are posted as a follow-up **Message** instead.
