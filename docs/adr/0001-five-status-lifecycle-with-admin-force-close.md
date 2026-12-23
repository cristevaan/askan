# Five-Status Ticket Lifecycle with Admin Force-Close

An **Active Ticket** uses five statuses (`Open`, `In Progress`, `Waiting for Customer`, `Resolved`, `Closed`), where `Resolved` still counts against a **Customer**'s active quota and permits **Customer** replies (auto-reopening to `Open`) until the **Customer** confirms completion or a 7-day auto-close runs. The **Admin** may move freely among the four active statuses and may also force-close a **Ticket** directly to `Closed` (terminal and read-only), ensuring duplicates or out-of-scope cases can be closed immediately without deleting audit history.

## Considered Options

- **Four statuses (dropping `Resolved`)**: Simpler state machine, but removes the verification grace period where the **Customer** can push back if a proposed fix did not work.
- **Locking replies on `Resolved`**: Prevents a **Customer** from reporting that a fix failed, forcing them to falsely confirm `Closed` just to free their 1-ticket quota and start over.
- **Disallowing Admin force-close**: Leaves no non-destructive way to close duplicate or out-of-scope **Tickets** without marking them as spam or waiting 7 days.
