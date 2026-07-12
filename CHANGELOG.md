## [1.0.0] - 2026-07-12
- DB-tracked agent action ledger, scoped per owner via owner-access
- Lifecycle status (proposed, confirmed, executed, rejected, expired, failed) with risk and auto-confirm
- Extensible handler registry dispatched on action_type, with a built-in noop handler
- Idempotent executor emitting executed and failed events for the host to bridge
- Immediate and time-scheduled actions, with RRULE-based recurrence and a process-due command
