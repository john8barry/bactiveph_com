# P1 · Stocked cart failures · #160

Production logged five cart stock exceptions on December 25 Philippine time and two on December 20. WooCommerce 11.3.2 grouped the original status list with additional statuses. The old cashier filter rejected that condition. Payment failure and partial stock reduction could also release unresolved holds.

The repair preserves WooCommerce's stock conditions and locks, counts claimed holds once, and protects unresolved cashier reservations from order-wide cleanup. Only the cashier stock class ships. No migration, settings, or vendor edits are needed.

In a disposable store, the original class reproduced the fatal error. The replacement passed 81 integration assertions on WooCommerce 11.3.2 and three contention scenarios. A synthetic guest completed cash-on-delivery checkout through the confirmation redirect. Two units were reserved and deducted once, with no remaining hold after retry. No live payment is part of verification.

Before closing, attach CI, deployed revision, backup and file checksums, stocked cart and payment selection, aggregate inventory checks, and fresh log review to #160. Follow the cashier runbook for rollback. Review the unrelated pre-existing register claim separately.
