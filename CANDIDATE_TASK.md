# Candidate Task

Implement support for optional exchange in internal transfers, using the existing mock exchange service in this repository.

## Scope

1. Implement optional exchange when doing an internal transfer.  
2. Extend the transfer-creation UI so users can choose whether to perform an exchange.  
3. Add a Laravel route that chains the full flow together, and make sure migrations support the new behavior (add new migrations if needed).  
4. Connect all new frontend and backend functionality end to end.  

## Notes

- Use the existing mock exchange service already in this codebase.
- Baseline app is intentionally EUR-only: create flow hardcodes currency in backend and UI does not expose currency fields.
- Part of the task is to introduce currency selection and exchange flow end to end.
- Treat the exchange provider layer as an external black box (do not modify it).
- Keep current behavior working for non-exchange transfers.
- Writing automated tests is not required for this assignment.
- You are expected to navigate and understand the codebase independently.
