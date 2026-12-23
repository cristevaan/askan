# Askan

A personal ticketing system where a single **Admin** receives, tracks, and resolves private questions, requests, and bug reports from **Customers**.

## Language

**Customer**:
An external person who registers to submit and follow up on their own private **Tickets**.
_Avoid_: User, Client, Requester

**Admin**:
The sole product owner who triages, replies to, and moderates all **Tickets** and **Customers**.
_Avoid_: Agent, Staff, Operator

**Ticket**:
A private support case between one **Customer** and the **Admin**, identified by a unique reference code and assigned to a **Category**.
_Avoid_: Issue, Request, Case

**Active Ticket**:
A **Ticket** whose status is not `Closed` and that has not been archived as spam—including tickets in `Resolved` status—and therefore counts toward a **Customer**'s active quota.
_Avoid_: Open Ticket (when referring to all non-closed statuses)

**Category**:
A subject grouping maintained by the **Admin** to classify each **Ticket**.
_Avoid_: Topic, Tag, Label

**Message**:
A permanent, chronological conversation entry posted inside a **Ticket** thread by either the **Customer** or the **Admin**, including the opening description submitted when the **Ticket** is created.
_Avoid_: Reply, Comment, Post

**Internal Note**:
A private note attached to a **Ticket** that is visible only to the **Admin** and never exposed to the **Customer**.
_Avoid_: Private Comment, Memo

**Internal Priority**:
An **Admin**-only urgency level (`Low`, `Normal`, `High`) used for triage ordering and kept hidden from the **Customer**.
_Avoid_: Priority (unqualified), Urgency

**Service Tier**:
The customer-facing service level of a **Ticket** (such as `Standard` or `Priority / Fast-Track`), kept distinct from **Internal Priority**.
_Avoid_: Plan (when referring to a single ticket's level), Priority
